<?php

namespace Tests\Feature\Api\V1;

use App\Models\Product;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class OrderAddonFlowTest extends TestCase
{
    use RefreshDatabase;

    private const TINY_PNG_BASE64 = 'data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+A8AAQUBAScY42YAAAAASUVORK5CYII=';

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_customer_can_add_items_and_new_receipt_to_pending_and_approved_order_with_exact_stock(): void
    {
        $shampoo = Product::query()->where('code', 'prod-shampoo')->firstOrFail();
        $serum = Product::query()->where('code', 'prod-serum')->firstOrFail();
        $initialShampooStock = $shampoo->stock;
        $initialSerumStock = $serum->stock;

        // 1. Place initial order for 1 Shampoo
        $orderRes = $this->postJson('/api/v1/store/orders', [
            'customer' => [
                'full_name' => 'مريم طارق',
                'phone' => '01099887766',
                'governorate' => 'القاهرة',
                'city' => 'مدينة نصر',
                'address' => 'شارع عباس العقاد عمارة 8 شقة 4',
            ],
            'items' => [
                ['id' => 'prod-shampoo', 'quantity' => 1, 'is_bundle' => false],
            ],
            'payment' => [
                'method' => 'instapay',
                'sender_identifier' => 'mariam@instapay',
                'receipt_image' => self::TINY_PNG_BASE64,
                'receipt_name' => 'receipt-1.png',
            ],
        ]);
        $orderRes->assertCreated();
        $orderCode = $orderRes->json('data.orderCode');
        $initialSubtotal = (float) $orderRes->json('data.subtotal');
        $initialShipping = (float) $orderRes->json('data.shippingFee');
        $initialTotal = (float) $orderRes->json('data.total');

        // 2. Super Admin approves initial order (deducts 1 shampoo)
        $admin = User::query()->where('role', 'super_admin')->firstOrFail();
        Sanctum::actingAs($admin);
        $this->patchJson("/api/v1/admin/orders/{$orderCode}/approve")->assertOk();
        $this->assertSame($initialShampooStock - 1, $shampoo->fresh()->stock);

        // 3. Wrong phone cannot add items to this order
        $this->postJson("/api/v1/store/orders/{$orderCode}/add-items", [
            'phone' => '01011111111',
            'items' => [
                ['id' => 'prod-serum', 'quantity' => 1, 'is_bundle' => false],
            ],
            'payment' => [
                'method' => 'vodafone_cash',
                'sender_identifier' => '01011111111',
                'receipt_image' => self::TINY_PNG_BASE64,
                'receipt_name' => 'receipt-bad.png',
            ],
        ])->assertStatus(422);

        // 4. Customer adds 1 Serum + 1 more Shampoo with a new payment screenshot on the approved order
        $addonRes = $this->postJson("/api/v1/store/orders/{$orderCode}/add-items", [
            'phone' => '01099887766',
            'items' => [
                ['id' => 'prod-serum', 'quantity' => 1, 'is_bundle' => false],
                ['id' => 'prod-shampoo', 'quantity' => 1, 'is_bundle' => false],
            ],
            'payment' => [
                'method' => 'vodafone_cash',
                'sender_identifier' => '01099887766',
                'receipt_image' => self::TINY_PNG_BASE64,
                'receipt_name' => 'receipt-2.png',
            ],
        ]);
        $addonRes->assertOk();

        $expectedAdded = (float) $serum->price + (float) $shampoo->price;
        $addonRes->assertJsonPath('data.status', 'pending')
            ->assertJsonPath('data.customer.fullName', 'مريم طارق');

        $this->assertEquals($initialShipping, (float) $addonRes->json('data.shippingFee'));
        $this->assertEquals(round($initialSubtotal + $expectedAdded, 2), (float) $addonRes->json('data.subtotal'));
        $this->assertEquals(round($initialTotal + $expectedAdded, 2), (float) $addonRes->json('data.total'));

        // Original receipt preserved + new additional payment saved
        $this->assertNotEmpty($addonRes->json('data.payment.receiptImage'));
        $additionalPayments = $addonRes->json('data.payment.additionalPayments');
        $this->assertCount(1, $additionalPayments);
        $this->assertSame('vodafone_cash', $additionalPayments[0]['method']);
        $this->assertEquals(round($expectedAdded, 2), (float) $additionalPayments[0]['addedAmount']);
        $this->assertNotEmpty($additionalPayments[0]['receiptImage']);

        // Merged items: 2 Shampoo + 1 Serum
        $items = collect($addonRes->json('data.items'));
        $this->assertSame(2, $items->firstWhere('id', 'prod-shampoo')['quantity']);
        $this->assertSame(1, $items->firstWhere('id', 'prod-serum')['quantity']);

        // 5. Super Admin re-approves -> stock deducted accurately ONCE for 2 Shampoos and 1 Serum
        $this->patchJson("/api/v1/admin/orders/{$orderCode}/approve")->assertOk();
        $this->assertSame($initialShampooStock - 2, $shampoo->fresh()->stock);
        $this->assertSame($initialSerumStock - 1, $serum->fresh()->stock);

        // 6. Once shipped, customer can no longer add items
        $this->patchJson("/api/v1/admin/orders/{$orderCode}/ship")->assertOk();
        $this->postJson("/api/v1/store/orders/{$orderCode}/add-items", [
            'phone' => '01099887766',
            'items' => [
                ['id' => 'prod-serum', 'quantity' => 1, 'is_bundle' => false],
            ],
            'payment' => [
                'method' => 'instapay',
                'sender_identifier' => 'mariam@instapay',
                'receipt_image' => self::TINY_PNG_BASE64,
                'receipt_name' => 'receipt-3.png',
            ],
        ])->assertStatus(422);
    }
}
