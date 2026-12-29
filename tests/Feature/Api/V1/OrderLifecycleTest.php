<?php

namespace Tests\Feature\Api\V1;

use App\Models\Coupon;
use App\Models\Product;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class OrderLifecycleTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
        $this->seed(DatabaseSeeder::class);
        $this->admin = User::query()->where('email', 'superadmin@piovera.me')->firstOrFail();
    }

    public function test_complete_order_checkout_tracking_approval_shipping_delivery_and_csv_export(): void
    {
        $shampooBefore = Product::query()->where('code', 'prod-shampoo')->firstOrFail()->stock;
        $serumBefore = Product::query()->where('code', 'prod-serum')->firstOrFail()->stock;
        $couponBefore = Coupon::query()->where('code', 'PIOVERA10')->firstOrFail()->usage_count;

        // 1x1 valid PNG data URI
        $base64Png = 'data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+X2mEAAAAASUVORK5CYII=';

        // Create order using camelCase payload matching React storefront
        $createResponse = $this->postJson('/api/v1/store/orders', [
            'customer' => [
                'fullName' => 'سارة محمود علي',
                'phone' => '01011223344',
                'backupPhone' => '01122334455',
                'governorate' => 'القاهرة',
                'city' => 'المعادي',
                'address' => 'شارع 9، عمارة 15، الدور الرابع، شقة 8',
                'notes' => 'الاتصال قبل الوصول',
            ],
            'items' => [
                ['id' => 'prod-shampoo', 'quantity' => 1, 'isBundle' => false],
                ['id' => 'prod-serum', 'quantity' => 2, 'isBundle' => false],
            ],
            'couponCode' => 'PIOVERA10',
            'payment' => [
                'method' => 'instapay',
                'senderIdentifier' => 'sara.mahmoud@instapay',
                'receiptImage' => $base64Png,
                'receiptName' => 'receipt-sara.png',
            ],
        ]);

        // Subtotal = 360 + (390 * 2) = 1140; Discount 10% = 114; Cairo shipping = 60 (< 1200 threshold); Total = 1086
        $createResponse->assertCreated()
            ->assertJsonPath('data.orderCode', 'PV-1001')
            ->assertJsonPath('data.status', 'pending')
            ->assertJsonPath('data.subtotal', 1140)
            ->assertJsonPath('data.discount', 114)
            ->assertJsonPath('data.shippingFee', 60)
            ->assertJsonPath('data.total', 1086);

        // Coupon usage incremented
        $this->assertSame($couponBefore + 1, Coupon::query()->where('code', 'PIOVERA10')->firstOrFail()->usage_count);

        // Stock is NOT deducted while pending
        $this->assertSame($shampooBefore, Product::query()->where('code', 'prod-shampoo')->firstOrFail()->stock);

        // Track order by phone & code
        $this->getJson('/api/v1/store/orders/track?q=01011223344')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.orderCode', 'PV-1001');

        // Admin approves order -> stock deducted atomically
        $this->actingAs($this->admin, 'sanctum')
            ->patchJson('/api/v1/admin/orders/PV-1001/approve')
            ->assertOk()
            ->assertJsonPath('data.status', 'approved');

        $this->assertSame($shampooBefore - 1, Product::query()->where('code', 'prod-shampoo')->firstOrFail()->stock);
        $this->assertSame($serumBefore - 2, Product::query()->where('code', 'prod-serum')->firstOrFail()->stock);

        // Admin marks shipped -> stock NOT double-deducted
        $this->actingAs($this->admin, 'sanctum')
            ->patchJson('/api/v1/admin/orders/PV-1001/ship')
            ->assertOk()
            ->assertJsonPath('data.status', 'shipped');

        $this->assertSame($shampooBefore - 1, Product::query()->where('code', 'prod-shampoo')->firstOrFail()->stock);

        // Customer confirms delivery with rating & note
        $this->postJson('/api/v1/store/orders/PV-1001/confirm-delivery', [
            'rating' => 5,
            'note' => 'تغليف فخم جداً والتوصيل سريع',
            'phone' => '01011223344',
        ])
            ->assertOk()
            ->assertJsonPath('data.status', 'delivered')
            ->assertJsonPath('data.deliveryRating', 5);

        // Export approved CSV includes UTF-8 BOM and PV-1001
        $csvResponse = $this->actingAs($this->admin, 'sanctum')
            ->get('/api/v1/admin/orders/export');

        $csvResponse->assertOk();
        $this->assertStringStartsWith("\xEF\xBB\xBF", $csvResponse->getContent());
        $this->assertStringContainsString('PV-1001', $csvResponse->getContent());
    }

    public function test_bundle_order_qualifies_for_free_shipping_and_reject_restores_deducted_stock(): void
    {
        $productCodes = ['prod-shampoo', 'prod-conditioner', 'prod-mask', 'prod-serum'];
        $beforeStocks = Product::query()->whereIn('code', $productCodes)->pluck('stock', 'code')->all();

        $pngBinary = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+X2mEAAAAASUVORK5CYII=');
        $receiptFile = UploadedFile::fake()->createWithContent('receipt.png', $pngBinary);

        $response = $this->post('/api/v1/store/orders', [
            'customer' => [
                'fullName' => 'هبة الله حسن',
                'phone' => '01200998877',
                'governorate' => 'الإسكندرية',
                'city' => 'سموحة',
                'address' => 'شارع فوزي معاذ عمارة 20 الدور الثاني',
            ],
            'items' => [
                ['id' => 'bundle-gosmooth-full', 'quantity' => 1, 'isBundle' => true],
            ],
            'payment' => [
                'method' => 'vodafone_cash',
                'senderIdentifier' => '01099887766',
            ],
            'receipt_file' => $receiptFile,
        ], ['Accept' => 'application/json']);

        // Bundle price 1290 >= 1200 free shipping threshold -> shippingFee = 0!
        $response->assertCreated()
            ->assertJsonPath('data.subtotal', 1290)
            ->assertJsonPath('data.shippingFee', 0)
            ->assertJsonPath('data.total', 1290);

        $orderCode = $response->json('data.orderCode');

        // Approve deducts 1 unit from all 4 bundle products
        $this->actingAs($this->admin, 'sanctum')
            ->patchJson("/api/v1/admin/orders/{$orderCode}/approve")
            ->assertOk();

        foreach ($productCodes as $code) {
            $this->assertSame($beforeStocks[$code] - 1, Product::query()->where('code', $code)->firstOrFail()->stock);
        }

        // Reject later restores stock back to original levels!
        $this->actingAs($this->admin, 'sanctum')
            ->patchJson("/api/v1/admin/orders/{$orderCode}/reject", [
                'reason' => 'إيصال التحويل غير مطابق للمبلغ المطلوب',
            ])
            ->assertOk()
            ->assertJsonPath('data.status', 'rejected')
            ->assertJsonPath('data.rejectionReason', 'إيصال التحويل غير مطابق للمبلغ المطلوب');

        foreach ($productCodes as $code) {
            $this->assertSame($beforeStocks[$code], Product::query()->where('code', $code)->firstOrFail()->stock);
        }
    }

    public function test_checkout_validates_egyptian_phone_and_stock_availability(): void
    {
        $base64Png = 'data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+X2mEAAAAASUVORK5CYII=';

        $this->postJson('/api/v1/store/orders', [
            'customer' => [
                'fullName' => 'عميلة اختبار',
                'phone' => '12345',
                'governorate' => 'القاهرة',
                'city' => 'مدينة نصر',
                'address' => 'شارع مكرم عبيد عمارة 10 الدور 3',
            ],
            'items' => [['id' => 'prod-shampoo', 'quantity' => 1]],
            'payment' => [
                'method' => 'instapay',
                'senderIdentifier' => 'test@instapay',
                'receiptImage' => $base64Png,
            ],
        ])
            ->assertStatus(422)
            ->assertJsonPath('errorCode', 'VALIDATION_ERROR');

        $this->postJson('/api/v1/store/orders', [
            'customer' => [
                'fullName' => 'عميلة اختبار مخزون',
                'phone' => '01055443322',
                'governorate' => 'القاهرة',
                'city' => 'مدينة نصر',
                'address' => 'شارع مكرم عبيد عمارة 10 الدور 3',
            ],
            'items' => [['id' => 'prod-mask', 'quantity' => 99]],
            'payment' => [
                'method' => 'instapay',
                'senderIdentifier' => 'test@instapay',
                'receiptImage' => $base64Png,
            ],
        ])
            ->assertStatus(422)
            ->assertJsonPath('errorCode', 'INSUFFICIENT_STOCK');
    }

    public function test_customer_can_refuse_delivery_on_shipped_order_and_restore_stock(): void
    {
        $shampooBefore = Product::query()->where('code', 'prod-shampoo')->firstOrFail()->stock;
        $base64Png = 'data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+X2mEAAAAASUVORK5CYII=';

        $createRes = $this->postJson('/api/v1/store/orders', [
            'customer' => [
                'fullName' => 'ندى سمير',
                'phone' => '01022334455',
                'governorate' => 'الجيزة',
                'city' => 'الدقي',
                'address' => 'شارع التحرير عمارة 12 الدور 3',
            ],
            'items' => [
                ['id' => 'prod-shampoo', 'quantity' => 2, 'isBundle' => false],
            ],
            'payment' => [
                'method' => 'instapay',
                'senderIdentifier' => 'nada@instapay',
                'receiptImage' => $base64Png,
            ],
        ])->assertCreated();

        $orderCode = $createRes->json('data.orderCode');

        // Cannot refuse while still pending
        $this->postJson("/api/v1/store/orders/{$orderCode}/refuse-delivery", [
            'reason' => 'تغيير الرأي عند الاستلام',
        ])->assertStatus(422);

        // Approve & ship -> deducts 2 from stock
        $this->actingAs($this->admin, 'sanctum')
            ->patchJson("/api/v1/admin/orders/{$orderCode}/ship")
            ->assertOk();

        $this->assertSame($shampooBefore - 2, Product::query()->where('code', 'prod-shampoo')->firstOrFail()->stock);

        // Customer refuses delivery -> status rejected, stock restored, admin notified
        $this->postJson("/api/v1/store/orders/{$orderCode}/refuse-delivery", [
            'reason' => 'الطلب وصل تالفاً أو به مشكلة بالتغليف',
            'phone' => '01022334455',
        ])
            ->assertOk()
            ->assertJsonPath('data.status', 'rejected')
            ->assertJsonPath('data.rejectionReason', 'رفض عند الاستلام: الطلب وصل تالفاً أو به مشكلة بالتغليف');

        $this->assertSame($shampooBefore, Product::query()->where('code', 'prod-shampoo')->firstOrFail()->stock);
        $this->assertDatabaseHas('admin_notifications', [
            'order_code' => $orderCode,
            'type' => 'order_rejected',
        ]);
    }

    public function test_public_tracking_never_leaks_other_customers_orders(): void
    {
        $base64Png = 'data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+X2mEAAAAASUVORK5CYII=';

        $firstOrder = $this->postJson('/api/v1/store/orders', [
            'customer' => [
                'fullName' => 'عميلة أولى',
                'phone' => '01011112222',
                'governorate' => 'القاهرة',
                'city' => 'المعادي',
                'address' => 'شارع 9 عمارة 1',
            ],
            'items' => [['id' => 'prod-shampoo', 'quantity' => 1]],
            'payment' => [
                'method' => 'instapay',
                'senderIdentifier' => 'c1@instapay',
                'receiptImage' => $base64Png,
            ],
        ])->assertCreated()->json('data.orderCode');

        $secondOrder = $this->postJson('/api/v1/store/orders', [
            'customer' => [
                'fullName' => 'عميلة ثانية',
                'phone' => '01033334444',
                'governorate' => 'القاهرة',
                'city' => 'مدينة نصر',
                'address' => 'شارع عباس العقاد عمارة 5',
            ],
            'items' => [['id' => 'prod-serum', 'quantity' => 1]],
            'payment' => [
                'method' => 'instapay',
                'senderIdentifier' => 'c2@instapay',
                'receiptImage' => $base64Png,
            ],
        ])->assertCreated()->json('data.orderCode');

        // Empty query returns ZERO orders (no public dump)
        $this->getJson('/api/v1/store/orders/track')
            ->assertOk()
            ->assertJsonCount(0, 'data');

        // Broad substring like governorate or phone prefix returns ZERO orders
        $this->getJson('/api/v1/store/orders/track?q=القاهرة')
            ->assertOk()
            ->assertJsonCount(0, 'data');

        $this->getJson('/api/v1/store/orders/track?q=010')
            ->assertOk()
            ->assertJsonCount(0, 'data');

        // Exact order code returns ONLY that customer's order
        $this->getJson("/api/v1/store/orders/track?q={$firstOrder}")
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.orderCode', $firstOrder);

        // Saved codes list returns ONLY the requested customer's orders
        $this->getJson("/api/v1/store/orders/track?codes={$secondOrder}")
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.orderCode', $secondOrder);

        // Exact customer phone returns ONLY that customer's orders
        $this->getJson('/api/v1/store/orders/track?q=01011112222')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.orderCode', $firstOrder);
    }

    public function test_delivery_confirmation_supports_invoice_barcode_and_confirmation_code(): void
    {
        $base64Png = 'data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+X2mEAAAAASUVORK5CYII=';

        $createRes = $this->postJson('/api/v1/store/orders', [
            'customer' => [
                'fullName' => 'مريم طارق',
                'phone' => '01099881122',
                'governorate' => 'القاهرة',
                'city' => 'الزمالك',
                'address' => 'شارع 26 يوليو عمارة 10 الدور 5',
            ],
            'items' => [['id' => 'prod-shampoo', 'quantity' => 1]],
            'payment' => [
                'method' => 'instapay',
                'senderIdentifier' => 'mariam@instapay',
                'receiptImage' => $base64Png,
            ],
        ])->assertCreated();

        $orderCode = $createRes->json('data.orderCode');

        // Public track hides the secret confirmation code before delivery
        $this->getJson("/api/v1/store/orders/track?q={$orderCode}")
            ->assertOk()
            ->assertJsonPath('data.0.deliveryConfirmationCode', null)
            ->assertJsonPath('data.0.requiresConfirmationCode', true);

        // Admin receives the 6-digit delivery confirmation code & barcode value for printing the invoice
        $adminOrderRes = $this->actingAs($this->admin, 'sanctum')
            ->patchJson("/api/v1/admin/orders/{$orderCode}/ship")
            ->assertOk();

        $confirmationCode = $adminOrderRes->json('data.deliveryConfirmationCode');
        $barcodeValue = $adminOrderRes->json('data.barcodeValue');

        $this->assertMatchesRegularExpression('/^\d{6}$/', (string) $confirmationCode);
        $this->assertSame("{$orderCode}-{$confirmationCode}", $barcodeValue);

        // Wrong confirmation code is rejected
        $this->postJson("/api/v1/store/orders/{$orderCode}/confirm-delivery", [
            'confirmationCode' => '000000',
            'verificationMethod' => 'manual_code',
        ])
            ->assertStatus(422)
            ->assertJsonPath('errorCode', 'INVALID_CONFIRMATION_CODE');

        // Missing both code and phone is rejected
        $this->postJson("/api/v1/store/orders/{$orderCode}/confirm-delivery", [
            'rating' => 5,
        ])
            ->assertStatus(422)
            ->assertJsonPath('errorCode', 'CONFIRMATION_CODE_REQUIRED');

        // Tracking by full scanned barcode finds the order
        $this->getJson("/api/v1/store/orders/track?q={$barcodeValue}")
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.orderCode', $orderCode);

        // Scanning the full invoice barcode confirms delivery (and still hides barcode/code from public customer response)
        $this->postJson("/api/v1/store/orders/{$orderCode}/confirm-delivery", [
            'scannedCode' => $barcodeValue,
            'verificationMethod' => 'barcode_scan',
            'rating' => 5,
            'note' => 'تم التأكيد عبر مسح باركود الفاتورة',
        ])
            ->assertOk()
            ->assertJsonPath('data.status', 'delivered')
            ->assertJsonPath('data.deliveryConfirmationCode', null)
            ->assertJsonPath('data.barcodeValue', null);

        // Super Admin still sees the confirmation code & barcode value
        $this->actingAs($this->admin, 'sanctum')
            ->getJson("/api/v1/admin/orders/{$orderCode}")
            ->assertOk()
            ->assertJsonPath('data.deliveryConfirmationCode', $confirmationCode)
            ->assertJsonPath('data.barcodeValue', $barcodeValue);
    }
}
