<?php

namespace Tests\Feature\Api\V1;

use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminManagementTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        $this->admin = User::query()->where('email', 'superadmin@piovera.me')->firstOrFail();
    }

    public function test_admin_can_manage_categories_and_reorder(): void
    {
        $create = $this->actingAs($this->admin, 'sanctum')
            ->postJson('/api/v1/admin/categories', [
                'name' => 'عناية بالشعر الكيرلي',
                'description' => 'منتجات مرطبة للشعر الكيرلي',
                'visible' => true,
            ]);

        $create->assertCreated()
            ->assertJsonPath('data.name', 'عناية بالشعر الكيرلي');

        $newCode = $create->json('data.id');

        $this->actingAs($this->admin, 'sanctum')
            ->putJson('/api/v1/admin/categories/reorder', [
                'orderedIds' => [$newCode, 'cat-cleanse', 'cat-hydration', 'cat-repair', 'cat-shine'],
            ])
            ->assertOk()
            ->assertJsonPath('data.0.id', $newCode)
            ->assertJsonPath('data.0.order', 1);

        $this->actingAs($this->admin, 'sanctum')
            ->deleteJson("/api/v1/admin/categories/{$newCode}")
            ->assertOk();
    }

    public function test_admin_can_crud_product_inline_update_price_and_status(): void
    {
        $create = $this->actingAs($this->admin, 'sanctum')
            ->postJson('/api/v1/admin/products', [
                'name' => 'ليف إن كريم GO SMOOTH',
                'englishName' => 'PIOVERA GO SMOOTH Leave-in Cream',
                'categoryId' => 'cat-hydration',
                'shortDescription' => 'كريم ترطيب يومي للشعر',
                'price' => 320,
                'oldPrice' => 380,
                'stock' => 18,
                'size' => '250 مل',
                'status' => 'pending',
                'ingredients' => "زبدة الشيا\nزيت الأرجان",
                'usage' => "يوضع على شعر رطب\nيمشط بلطف",
            ]);

        $create->assertCreated()
            ->assertJsonPath('data.status', 'pending')
            ->assertJsonCount(2, 'data.ingredients');

        $code = $create->json('data.id');

        // Inline price update
        $this->actingAs($this->admin, 'sanctum')
            ->patchJson("/api/v1/admin/products/{$code}/price", [
                'price' => 340,
                'oldPrice' => 400,
            ])
            ->assertOk()
            ->assertJsonPath('data.price', 340)
            ->assertJsonPath('data.oldPrice', 400);

        // Approve product so it appears on storefront
        $this->actingAs($this->admin, 'sanctum')
            ->patchJson("/api/v1/admin/products/{$code}/status", [
                'status' => 'approved',
            ])
            ->assertOk()
            ->assertJsonPath('data.status', 'approved');

        $this->getJson("/api/v1/store/products/{$code}")
            ->assertOk()
            ->assertJsonPath('data.price', 340);
    }

    public function test_admin_can_manage_coupons_payment_and_shipping_settings(): void
    {
        $couponRes = $this->actingAs($this->admin, 'sanctum')
            ->postJson('/api/v1/admin/coupons', [
                'code' => 'VIP2027',
                'type' => 'percent',
                'value' => 15,
                'minOrder' => 500,
                'expiresAt' => '2027-12-31',
                'description' => 'خصم خاص',
            ]);

        $couponRes->assertCreated()->assertJsonPath('data.code', 'VIP2027');

        // Duplicate code rejected
        $this->actingAs($this->admin, 'sanctum')
            ->postJson('/api/v1/admin/coupons', [
                'code' => 'VIP2027',
                'type' => 'percent',
                'value' => 15,
            ])
            ->assertStatus(422)
            ->assertJsonPath('errorCode', 'DUPLICATE_COUPON_CODE');

        // Update payment settings
        $this->actingAs($this->admin, 'sanctum')
            ->putJson('/api/v1/admin/settings/payment', [
                'vodafoneCashNumber' => '01099998888',
                'vodafoneCashName' => 'PIOVERA Official',
                'instaPayHandle' => 'piovera.vip@instapay',
                'instaPayNumber' => '01099998888',
                'instaPayName' => 'PIOVERA Maison',
                'instaPayLink' => 'https://ipn.eg/S/piovera.vip/instapay',
            ])
            ->assertOk()
            ->assertJsonPath('data.payment.vodafoneCashNumber', '01099998888')
            ->assertJsonPath('data.payment.instaPayHandle', 'piovera.vip@instapay');

        // Update shipping settings
        $this->actingAs($this->admin, 'sanctum')
            ->putJson('/api/v1/admin/settings/shipping', [
                'freeShippingThreshold' => 1500,
                'shippingZones' => [
                    ['id' => 'gov-cairo', 'name' => 'القاهرة', 'fee' => 65],
                    ['id' => 'gov-giza', 'name' => 'الجيزة', 'fee' => 65],
                ],
            ])
            ->assertOk()
            ->assertJsonPath('data.freeShippingThreshold', 1500);

        // Public settings reflect immediately
        $this->getJson('/api/v1/store/settings')
            ->assertOk()
            ->assertJsonPath('data.freeShippingThreshold', 1500)
            ->assertJsonPath('data.payment.vodafoneCashNumber', '01099998888');
    }

    public function test_dashboard_overview_and_activity_logs_work_correctly(): void
    {
        $this->actingAs($this->admin, 'sanctum')
            ->getJson('/api/v1/admin/dashboard/overview')
            ->assertOk()
            ->assertJsonPath('data.totalOrders', 0)
            ->assertJsonPath('data.confirmedCount', 0)
            ->assertJsonPath('data.pendingCount', 0)
            ->assertJsonPath('data.rejectedCount', 0)
            ->assertJsonPath('data.totalRevenue', 0)
            ->assertJsonStructure([
                'data' => [
                    'totalRevenue',
                    'confirmedCount',
                    'topProducts',
                    'paymentBreakdown',
                    'recentPendingOrders',
                    'lowStockProducts',
                ],
            ]);

        // Activity logs start empty until real actions occur
        $this->actingAs($this->admin, 'sanctum')
            ->getJson('/api/v1/admin/activity-logs')
            ->assertOk()
            ->assertJsonCount(0, 'data');
    }

    public function test_admin_can_crud_bundles_reviews_and_faqs(): void
    {
        // Bundles CRUD
        $bundleRes = $this->actingAs($this->admin, 'sanctum')
            ->postJson('/api/v1/admin/bundles', [
                'name' => 'باقة العناية الصيفية',
                'subtitle' => 'شامبو + سيروم',
                'price' => 699,
                'oldPrice' => 750,
                'badge' => 'عرض الصيف',
                'productIds' => ['prod-shampoo', 'prod-serum'],
            ]);

        $bundleRes->assertCreated()
            ->assertJsonPath('data.price', 699)
            ->assertJsonCount(2, 'data.productIds');

        $bundleCode = $bundleRes->json('data.id');

        $this->actingAs($this->admin, 'sanctum')
            ->patchJson("/api/v1/admin/bundles/{$bundleCode}", ['price' => 650])
            ->assertOk()
            ->assertJsonPath('data.price', 650);

        $this->actingAs($this->admin, 'sanctum')
            ->deleteJson("/api/v1/admin/bundles/{$bundleCode}")
            ->assertOk();

        // Reviews CRUD
        $reviewRes = $this->actingAs($this->admin, 'sanctum')
            ->postJson('/api/v1/admin/reviews', [
                'name' => 'ندى سامي',
                'city' => 'الجيزة',
                'rating' => 5,
                'product' => 'شامبو GO SMOOTH',
                'text' => 'شامبو ممتاز جداً ورائحته رائعة.',
            ]);
        $reviewRes->assertCreated()->assertJsonPath('data.isApproved', true);
        $reviewId = $reviewRes->json('data.id');

        $this->actingAs($this->admin, 'sanctum')
            ->deleteJson("/api/v1/admin/reviews/{$reviewId}")
            ->assertOk();

        // FAQs CRUD
        $faqRes = $this->actingAs($this->admin, 'sanctum')
            ->postJson('/api/v1/admin/faqs', [
                'question' => 'هل تتوفر خدمة الدفع عبر إنستاباي؟',
                'answer' => 'نعم، يمكنك التحويل عبر إنستاباي أو فودافون كاش بسهولة.',
            ]);
        $faqRes->assertCreated();
        $faqId = $faqRes->json('data.id');

        $this->actingAs($this->admin, 'sanctum')
            ->patchJson("/api/v1/admin/faqs/{$faqId}", ['isActive' => false])
            ->assertOk()
            ->assertJsonPath('data.isActive', false);

        $this->actingAs($this->admin, 'sanctum')
            ->deleteJson("/api/v1/admin/faqs/{$faqId}")
            ->assertOk();
    }

    public function test_admin_can_manage_financial_costs_and_product_unit_cost(): void
    {
        // Update product unit cost
        $this->actingAs($this->admin, 'sanctum')
            ->patchJson('/api/v1/admin/products/prod-shampoo', [
                'costPrice' => 150,
            ])
            ->assertOk()
            ->assertJsonPath('data.costPrice', 150);

        // Financial costs start completely clean (no static seed data)
        $this->actingAs($this->admin, 'sanctum')
            ->getJson('/api/v1/admin/costs')
            ->assertOk()
            ->assertJsonCount(0, 'data');

        // Create new cost
        $create = $this->actingAs($this->admin, 'sanctum')
            ->postJson('/api/v1/admin/costs', [
                'title' => 'تصوير إعلاني جديد',
                'category' => 'ads',
                'amount' => 350,
                'date' => '2026-12-27',
                'isRecurring' => false,
                'notes' => 'جلسة تصوير للمجموعة',
            ]);

        $create->assertCreated()
            ->assertJsonPath('data.title', 'تصوير إعلاني جديد')
            ->assertJsonPath('data.amount', 350);

        $costCode = $create->json('data.id');

        // Update cost
        $this->actingAs($this->admin, 'sanctum')
            ->patchJson("/api/v1/admin/costs/{$costCode}", [
                'amount' => 400,
                'isRecurring' => true,
            ])
            ->assertOk()
            ->assertJsonPath('data.amount', 400)
            ->assertJsonPath('data.isRecurring', true);

        // Delete cost
        $this->actingAs($this->admin, 'sanctum')
            ->deleteJson("/api/v1/admin/costs/{$costCode}")
            ->assertOk();
    }

    public function test_order_creation_and_approval_trigger_notifications_and_push_subscriptions(): void
    {
        // VAPID key available automatically
        $vapid = $this->actingAs($this->admin, 'sanctum')
            ->getJson('/api/v1/admin/push/vapid-key')
            ->assertOk();
        $this->assertNotEmpty($vapid->json('data.publicKey'));

        // Subscribe an admin device for background Web Push
        $endpoint = 'https://fcm.googleapis.com/fcm/send/sample-device-token-123';
        $this->actingAs($this->admin, 'sanctum')
            ->postJson('/api/v1/admin/push/subscribe', [
                'endpoint' => $endpoint,
                'keys' => [
                    'p256dh' => 'BEl62iUYgUivxIkv69yViEuiBIa-Ib9-SkvMeAtA3LFgDzkrxZJjSgSnfckjBJuBkr3qBUYIHBQFLXYp5Nksh8U',
                    'auth' => 'tBHItJI5svbpez7KI4CCXg',
                ],
                'deviceLabel' => 'Admin Phone',
            ])
            ->assertCreated()
            ->assertJsonPath('data.subscribedDevices', 1);

        // Place a customer order -> triggers 'new_order' notification
        $base64Png = 'data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+X2mEAAAAASUVORK5CYII=';
        $orderRes = $this->postJson('/api/v1/store/orders', [
            'customer' => [
                'fullName' => 'ندى محمود حسن',
                'phone' => '01033445566',
                'governorate' => 'القاهرة',
                'city' => 'المعادي',
                'address' => 'شارع 9، عمارة 12، شقة 4',
            ],
            'items' => [['id' => 'prod-shampoo', 'quantity' => 1]],
            'payment' => [
                'method' => 'instapay',
                'senderIdentifier' => 'nada@instapay',
                'receiptImage' => $base64Png,
            ],
        ])->assertCreated();

        $orderCode = $orderRes->json('data.orderCode');

        // Approve order -> triggers 'order_approved' notification
        $this->actingAs($this->admin, 'sanctum')
            ->patchJson("/api/v1/admin/orders/{$orderCode}/approve")
            ->assertOk();

        // Admin notifications list contains both events (approved + new_order)
        $list = $this->actingAs($this->admin, 'sanctum')
            ->getJson('/api/v1/admin/notifications')
            ->assertOk()
            ->assertJsonPath('data.unreadCount', 2)
            ->assertJsonCount(2, 'data.items');

        $types = array_column($list->json('data.items'), 'type');
        $this->assertContains('new_order', $types);
        $this->assertContains('order_approved', $types);

        // Test push (normal + alarm mode) & mark all read
        $this->actingAs($this->admin, 'sanctum')
            ->postJson('/api/v1/admin/push/test')
            ->assertOk()
            ->assertJsonPath('data.sent', 1);

        $this->actingAs($this->admin, 'sanctum')
            ->postJson('/api/v1/admin/push/test', ['mode' => 'alarm'])
            ->assertOk()
            ->assertJsonPath('data.sent', 1);

        $this->actingAs($this->admin, 'sanctum')
            ->patchJson('/api/v1/admin/notifications/read-all')
            ->assertOk()
            ->assertJsonPath('data.unreadCount', 0);

        // Unsubscribe device
        $this->actingAs($this->admin, 'sanctum')
            ->postJson('/api/v1/admin/push/unsubscribe', ['endpoint' => $endpoint])
            ->assertOk()
            ->assertJsonPath('data.subscribedDevices', 0);
    }

    public function test_admin_can_configure_gift_box_discount_range_fixed_and_duration(): void
    {
        // Configure fixed 12% discount + 45 min offer + 60 min coupon validity
        $this->actingAs($this->admin, 'sanctum')
            ->putJson('/api/v1/admin/settings/gift-box', [
                'enabled' => true,
                'mode' => 'fixed',
                'minPercent' => 10,
                'maxPercent' => 25,
                'fixedPercent' => 12,
                'offerDurationMinutes' => 45,
                'couponValidityMinutes' => 60,
                'minOrder' => 200,
            ])
            ->assertOk()
            ->assertJsonPath('data.giftBox.mode', 'fixed')
            ->assertJsonPath('data.giftBox.fixedPercent', 12)
            ->assertJsonPath('data.giftBox.offerDurationMinutes', 45)
            ->assertJsonPath('data.giftBox.couponValidityMinutes', 60);

        // Unboxing always grants GIFT12 and it validates at checkout
        $unboxFixed = $this->postJson('/api/v1/store/gift-box/unbox')
            ->assertOk()
            ->assertJsonPath('data.code', 'GIFT12')
            ->assertJsonPath('data.percent', 12);

        $this->postJson('/api/v1/store/coupons/validate', [
            'code' => 'GIFT12',
            'subtotal' => 500,
        ])
            ->assertOk()
            ->assertJsonPath('data.valid', true)
            ->assertJsonPath('data.discount', 60);

        // Configure custom range 7% - 11%
        $this->actingAs($this->admin, 'sanctum')
            ->putJson('/api/v1/admin/settings/gift-box', [
                'enabled' => true,
                'mode' => 'range',
                'minPercent' => 7,
                'maxPercent' => 11,
                'fixedPercent' => 12,
                'offerDurationMinutes' => 15,
                'couponValidityMinutes' => 25,
                'minOrder' => 0,
            ])
            ->assertOk()
            ->assertJsonPath('data.giftBox.mode', 'range')
            ->assertJsonPath('data.giftBox.minPercent', 7)
            ->assertJsonPath('data.giftBox.maxPercent', 11);

        $unboxRange = $this->postJson('/api/v1/store/gift-box/unbox')->assertOk();
        $wonPercent = (int) $unboxRange->json('data.percent');
        $this->assertGreaterThanOrEqual(7, $wonPercent);
        $this->assertLessThanOrEqual(11, $wonPercent);

        // Disable gift box -> unboxing returns 422
        $this->actingAs($this->admin, 'sanctum')
            ->putJson('/api/v1/admin/settings/gift-box', [
                'enabled' => false,
                'mode' => 'range',
                'minPercent' => 7,
                'maxPercent' => 11,
                'fixedPercent' => 12,
                'offerDurationMinutes' => 15,
                'couponValidityMinutes' => 25,
                'minOrder' => 0,
            ])
            ->assertOk()
            ->assertJsonPath('data.giftBox.enabled', false);

        $this->postJson('/api/v1/store/gift-box/unbox')
            ->assertStatus(422)
            ->assertJsonPath('errorCode', 'GIFT_BOX_DISABLED');
    }
}
