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
        $this->admin = User::query()->where('email', 'admin@piovera.com')->firstOrFail();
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
}
