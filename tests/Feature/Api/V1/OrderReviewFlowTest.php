<?php

namespace Tests\Feature\Api\V1;

use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class OrderReviewFlowTest extends TestCase
{
    use RefreshDatabase;

    private const TINY_PNG_BASE64 = 'data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+A8AAQUBAScY42YAAAAASUVORK5CYII=';

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_paid_order_comment_publishes_to_reviews_can_be_edited_by_customer_and_deleted_by_super_admin(): void
    {
        // 1. Customer places a paid order with a review comment
        $orderRes = $this->postJson('/api/v1/store/orders', [
            'customer' => [
                'full_name' => 'نورهان أحمد محمد',
                'phone' => '01012345678',
                'governorate' => 'القاهرة',
                'city' => 'التجمع الخامس',
                'address' => 'شارع التسعين الشمالي عمارة 12 الدور الثالث',
                'notes' => 'التوصيل بعد الساعة 4 عصراً',
            ],
            'items' => [
                ['id' => 'prod-shampoo', 'quantity' => 1, 'is_bundle' => false],
            ],
            'payment' => [
                'method' => 'instapay',
                'sender_identifier' => 'nourhan@instapay',
                'receipt_image' => self::TINY_PNG_BASE64,
                'receipt_name' => 'receipt.png',
            ],
            'review' => [
                'text' => 'تجربة طلب رائعة وسهلة جداً ومنتظرين المنتجات بحماس!',
                'rating' => 5,
            ],
        ]);

        $orderRes->assertCreated();
        $orderCode = $orderRes->json('data.orderCode');
        $reviewId = $orderRes->json('data.customerReview.id');
        $editToken = $orderRes->json('data.customerReview.editToken');

        $this->assertNotEmpty($orderCode);
        $this->assertNotEmpty($reviewId);
        $this->assertNotEmpty($editToken);

        // 2. Public storefront reviews immediately include the comment WITHOUT leaking editToken or customerPhone
        $publicReviews = $this->getJson('/api/v1/store/reviews');
        $publicReviews->assertOk();
        $createdPublic = collect($publicReviews->json('data'))->firstWhere('id', $reviewId);
        $this->assertNotNull($createdPublic);
        $this->assertSame('تجربة طلب رائعة وسهلة جداً ومنتظرين المنتجات بحماس!', $createdPublic['text']);
        $this->assertSame($orderCode, $createdPublic['orderCode']);
        $this->assertArrayNotHasKey('editToken', $createdPublic);
        $this->assertArrayNotHasKey('customerPhone', $createdPublic);

        // 3. Unauthorized user cannot edit the customer's review
        $this->putJson("/api/v1/store/reviews/{$reviewId}", [
            'text' => 'محاولة تعديل غير مصرح بها',
            'rating' => 1,
            'edit_token' => 'wrong-token-value',
        ])->assertStatus(403);

        // 4. Customer edits their review anytime using their edit_token
        $editRes = $this->putJson("/api/v1/store/reviews/{$reviewId}", [
            'text' => 'المنتج وصل وجربته وفعلاً ممتاز جداً والريحة تحفة!',
            'rating' => 5,
            'edit_token' => $editToken,
        ]);
        $editRes->assertOk()
            ->assertJsonPath('data.text', 'المنتج وصل وجربته وفعلاً ممتاز جداً والريحة تحفة!');

        // 5. Customer can also look up and edit from another device using orderCode + phone
        $lookupRes = $this->postJson('/api/v1/store/reviews/lookup', [
            'orderCode' => $orderCode,
            'phone' => '01012345678',
        ]);
        $lookupRes->assertOk()
            ->assertJsonPath('data.review.id', $reviewId)
            ->assertJsonPath('data.review.editToken', $editToken);

        $phoneEditRes = $this->putJson("/api/v1/store/reviews/{$reviewId}", [
            'text' => 'تعديل تاني من موبايل تاني برقم الطلب والموبايل',
            'rating' => 4,
            'orderCode' => $orderCode,
            'phone' => '01012345678',
        ]);
        $phoneEditRes->assertOk()
            ->assertJsonPath('data.rating', 4)
            ->assertJsonPath('data.text', 'تعديل تاني من موبايل تاني برقم الطلب والموبايل');

        // 6. Super Admin can delete the review permanently
        $admin = User::query()->where('role', 'super_admin')->firstOrFail();
        Sanctum::actingAs($admin);

        $this->deleteJson("/api/v1/admin/reviews/{$reviewId}")->assertOk();

        // 7. Deleted review no longer appears in public storefront reviews
        $afterDelete = $this->getJson('/api/v1/store/reviews');
        $afterDelete->assertOk();
        $stillThere = collect($afterDelete->json('data'))->firstWhere('id', $reviewId);
        $this->assertNull($stillThere);
    }

    public function test_customer_can_add_review_after_paying_on_confirmation_or_tracking(): void
    {
        $orderRes = $this->postJson('/api/v1/store/orders', [
            'customer' => [
                'full_name' => 'سلمى محمود',
                'phone' => '01123456789',
                'governorate' => 'الإسكندرية',
                'city' => 'سموحة',
                'address' => 'شارع فوزي معاذ برج 4 شقة 10',
            ],
            'items' => [
                ['id' => 'prod-serum', 'quantity' => 1, 'is_bundle' => false],
            ],
            'payment' => [
                'method' => 'vodafone_cash',
                'sender_identifier' => '01123456789',
                'receipt_image' => self::TINY_PNG_BASE64,
                'receipt_name' => 'vf.png',
            ],
        ]);
        $orderRes->assertCreated();
        $orderCode = $orderRes->json('data.orderCode');

        $postReview = $this->postJson("/api/v1/store/orders/{$orderCode}/review", [
            'text' => 'خدمة ممتازة وطلب سهل وسريع جداً',
            'rating' => 5,
            'phone' => '01123456789',
        ]);
        $postReview->assertOk()
            ->assertJsonPath('data.orderCode', $orderCode)
            ->assertJsonPath('data.text', 'خدمة ممتازة وطلب سهل وسريع جداً');
    }
}
