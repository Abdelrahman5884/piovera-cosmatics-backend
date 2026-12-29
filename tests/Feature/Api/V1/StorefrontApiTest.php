<?php

namespace Tests\Feature\Api\V1;

use App\Domain\Enums\ProductStatus;
use App\Models\Product;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StorefrontApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_health_and_bootstrap_endpoints_return_complete_store_payload(): void
    {
        $this->getJson('/api/v1/health')
            ->assertOk()
            ->assertJsonPath('success', true);

        $response = $this->getJson('/api/v1/store/bootstrap');

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonCount(4, 'data.categories')
            ->assertJsonCount(4, 'data.products')
            ->assertJsonCount(3, 'data.bundles')
            ->assertJsonCount(4, 'data.reviews')
            ->assertJsonCount(4, 'data.faqs')
            ->assertJsonPath('data.settings.freeShippingThreshold', 1200)
            ->assertJsonPath('data.settings.payment.instaPayHandle', 'mon33em2025@instapay')
            ->assertJsonPath('data.settings.payment.instaPayLink', 'https://ipn.eg/S/mon33em2025/instapay/5gD3sZ')
            ->assertJsonCount(24, 'data.settings.shippingZones');
    }

    public function test_storefront_only_exposes_approved_products(): void
    {
        Product::query()->where('code', 'prod-serum')->update(['status' => ProductStatus::HIDDEN]);

        $this->getJson('/api/v1/store/products')
            ->assertOk()
            ->assertJsonCount(3, 'data');

        $this->getJson('/api/v1/store/products/prod-serum')
            ->assertStatus(404);
    }

    public function test_coupon_validation_evaluates_rules_correctly(): void
    {
        $this->postJson('/api/v1/store/coupons/validate', [
            'code' => 'piovera10',
            'subtotal' => 800,
        ])
            ->assertOk()
            ->assertJsonPath('data.valid', true)
            ->assertJsonPath('data.discount', 80);

        $this->postJson('/api/v1/store/coupons/validate', [
            'code' => 'SMOOTH50',
            'subtotal' => 400,
        ])
            ->assertStatus(422)
            ->assertJsonPath('data.valid', false);

        $this->postJson('/api/v1/store/coupons/validate', [
            'code' => 'UNKNOWN99',
            'subtotal' => 1000,
        ])
            ->assertStatus(422)
            ->assertJsonPath('data.valid', false);
    }

    public function test_gift_box_unbox_returns_valid_gift_coupon(): void
    {
        $response = $this->postJson('/api/v1/store/gift-box/unbox');

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonStructure([
                'data' => ['code', 'percent', 'badge', 'vip', 'title', 'subtitle', 'expiresAt'],
            ]);

        $this->assertContains($response->json('data.code'), ['GIFT10', 'GIFT15', 'GIFT20', 'GIFT25']);
    }

    public function test_customer_can_submit_review_pending_moderation(): void
    {
        $this->postJson('/api/v1/store/reviews', [
            'name' => 'أمل عبد الله',
            'city' => 'القاهرة',
            'rating' => 5,
            'product' => 'سيروم الشعر GO SMOOTH',
            'text' => 'المنتج رائع جداً وخلى شعري ناعم ولمعانه طبيعي.',
        ])
            ->assertCreated()
            ->assertJsonPath('data.isApproved', false);

        // Storefront still only returns the 4 approved reviews
        $this->getJson('/api/v1/store/reviews')
            ->assertOk()
            ->assertJsonCount(4, 'data');
    }
}
