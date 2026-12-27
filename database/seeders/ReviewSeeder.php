<?php

namespace Database\Seeders;

use App\Models\Product;
use App\Models\Review;
use Illuminate\Database\Seeder;

class ReviewSeeder extends Seeder
{
    public function run(): void
    {
        $products = Product::query()->pluck('id', 'code');

        $reviews = [
            [
                'product_id' => null,
                'customer_name' => 'د. هاجر السعيد',
                'city' => 'القاهرة — المعادي',
                'rating' => 5,
                'product_label' => 'مجموعة GO SMOOTH الكاملة',
                'comment' => 'مجموعة GO SMOOTH فرقت مع شعري من أول أسبوع! النعومة واللمعان خياليين وعطر المسك الأبيض ثابت في الشعر لأيام.',
                'is_verified' => true,
                'is_approved' => true,
                'display_date' => 'منذ أسبوع',
            ],
            [
                'product_id' => $products['prod-serum'] ?? null,
                'customer_name' => 'نادين الشافعي',
                'city' => 'الإسكندرية',
                'rating' => 5,
                'product_label' => 'سيروم الشعر GO SMOOTH',
                'comment' => 'أخف سيروم جربته! مش بيدهنن نهائياً وبيطفي الهيشان في ثواني وبيحمي الأطراف من التقصف والحرارة.',
                'is_verified' => true,
                'is_approved' => true,
                'display_date' => 'منذ أسبوعين',
            ],
            [
                'product_id' => $products['prod-mask'] ?? null,
                'customer_name' => 'ميادة الجندي',
                'city' => 'الجيزة — الشيخ زايد',
                'rating' => 5,
                'product_label' => 'حمام كريم GO SMOOTH',
                'comment' => 'شعري كان مجهد جداً من الصبغة، وحمام الكريم رجّعله طراوة ولمعة رهيبة من أول استخدام والعبوة 500 مل كبيرة جداً.',
                'is_verified' => true,
                'is_approved' => true,
                'display_date' => 'منذ 3 أسابيع',
            ],
            [
                'product_id' => $products['prod-shampoo'] ?? null,
                'customer_name' => 'فرح مصطفى',
                'city' => 'المنصورة',
                'rating' => 5,
                'product_label' => 'شامبو وبلسم GO SMOOTH',
                'comment' => 'الشامبو بينضف بلطف من غير ما ينشّف الشعر، والبلسم بيفك التشابك فوراً. التغليف راقي جداً والتوصيل سريع.',
                'is_verified' => true,
                'is_approved' => true,
                'display_date' => 'منذ شهر',
            ],
        ];

        foreach ($reviews as $review) {
            Review::query()->updateOrCreate(
                [
                    'customer_name' => $review['customer_name'],
                    'product_label' => $review['product_label'],
                ],
                $review
            );
        }
    }
}
