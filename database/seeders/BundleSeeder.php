<?php

namespace Database\Seeders;

use App\Models\Bundle;
use App\Models\Product;
use Illuminate\Database\Seeder;

class BundleSeeder extends Seeder
{
    public function run(): void
    {
        $products = Product::query()->pluck('id', 'code');

        $bundles = [
            [
                'code' => 'bundle-gosmooth-full',
                'name' => 'مجموعة PIOVERA GO SMOOTH الكاملة (4 منتجات)',
                'slug' => 'piovera-go-smooth-complete-bundle',
                'subtitle' => 'تنظيف + ترطيب + تغذية + لمعان — بعطر المسك الأبيض + شحن مجاني',
                'description' => 'العناية الكاملة لشعر أكثر صحة ونعومة ولمعان: الشامبو 500مل + البلسم 500مل + حمام الكريم 500مل + السيروم 100مل بسعر موفر مع شحن مجاني لجميع المحافظات.',
                'price' => 1290,
                'old_price' => 1570,
                'badge' => 'وفر 280 ج.م',
                'highlight' => true,
                'is_active' => true,
                'sort_order' => 1,
                'image' => '/images/gosmooth-collection.jpg',
                'product_codes' => ['prod-shampoo', 'prod-conditioner', 'prod-mask', 'prod-serum'],
            ],
            [
                'code' => 'bundle-repair-duo',
                'name' => 'ثنائي الإصلاح واللمعان (حمام كريم + سيروم)',
                'slug' => 'piovera-repair-shine-duo',
                'subtitle' => 'إصلاح مكثف للتلف + حماية الأطراف ولمعان فوري',
                'description' => 'مثالي للشعر الجاف والمتقصف لاستعادة الطراوة والانسيابية من أول أسبوع.',
                'price' => 740,
                'old_price' => 830,
                'badge' => 'وفر 90 ج.م',
                'highlight' => false,
                'is_active' => true,
                'sort_order' => 2,
                'image' => '/images/gosmooth-mask.jpg',
                'product_codes' => ['prod-mask', 'prod-serum'],
            ],
            [
                'code' => 'bundle-daily-wash',
                'name' => 'ثنائي الغسيل اليومي (شامبو 500مل + بلسم 500مل)',
                'slug' => 'piovera-daily-wash-duo',
                'subtitle' => 'تنظيف عميق وترطيب يومي متوازن بعطر المسك الأبيض',
                'description' => 'عبوات اقتصادية 500 مل تمنح شعركِ نظافة لطيفة وترطيباً يدوم طويلاً.',
                'price' => 660,
                'old_price' => 740,
                'badge' => 'وفر 80 ج.م',
                'highlight' => false,
                'is_active' => true,
                'sort_order' => 3,
                'image' => '/images/gosmooth-shampoo.jpg',
                'product_codes' => ['prod-shampoo', 'prod-conditioner'],
            ],
        ];

        foreach ($bundles as $bundleData) {
            $codes = $bundleData['product_codes'];
            unset($bundleData['product_codes']);

            $bundle = Bundle::query()->updateOrCreate(
                ['code' => $bundleData['code']],
                $bundleData
            );

            $syncData = [];
            foreach ($codes as $code) {
                if (isset($products[$code])) {
                    $syncData[$products[$code]] = ['quantity' => 1];
                }
            }

            $bundle->products()->sync($syncData);
        }
    }
}
