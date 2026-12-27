<?php

namespace Database\Seeders;

use App\Domain\Enums\ProductStatus;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Database\Seeder;

class ProductSeeder extends Seeder
{
    public function run(): void
    {
        $categories = Category::query()->pluck('id', 'code');

        $products = [
            [
                'code' => 'prod-shampoo',
                'category_id' => $categories['cat-cleanse'] ?? null,
                'name' => 'شامبو الشعر GO SMOOTH',
                'english_name' => 'PIOVERA GO SMOOTH • Hair Shampoo',
                'slug' => 'piovera-go-smooth-hair-shampoo',
                'short_description' => 'تنظيف عميق وتغذية وإصلاح للشعر بعطر المسك الأبيض الفاخر — مناسب لجميع أنواع الشعر.',
                'full_description' => 'شامبو Piovera GO SMOOTH بحجم عائلي 500 مل، مصمم بتركيبة Nourishing & Repair Care لتنظيف فروة الرأس والشعر بعمق ولطف دون تجفيف، مع تغذية مكثفة ولمسة عطر المسك الأبيض (White Musk Fragrance) التي تدوم طويلاً.',
                'price' => 360,
                'old_price' => 440,
                'cost_price' => 145,
                'stock' => 32,
                'size' => '500 مل',
                'hair_type' => 'جميع أنواع الشعر (All Hair Types) — مثالي للشعر الجاف والتالف',
                'ingredients' => [
                    'تركيبة Nourishing & Repair Care للتغذية والإصلاح',
                    'عطر المسك الأبيض الفاخر (White Musk Fragrance)',
                    'عناصر ترطيب لطيفة تحافظ على نعومة الشعرة',
                    'خالٍ من السلفات القاسية والبارابين',
                ],
                'usage_steps' => [
                    'بلّلي الشعر جيداً بالماء الفاتر.',
                    'ضعي كمية مناسبة ودلكي فروة الرأس والشعر بلطف لمدة دقيقتين.',
                    'اشطفي جيداً بالماء ثم اتبعيه ببلسم أو حمام كريم GO SMOOTH.',
                ],
                'image' => '/images/gosmooth-shampoo.jpg',
                'gallery' => ['/images/gosmooth-shampoo.jpg', '/images/gosmooth-collection.jpg'],
                'badge' => '500 مل • المسك الأبيض',
                'status' => ProductStatus::APPROVED,
                'featured' => true,
                'rating' => 4.9,
                'reviews_count' => 168,
            ],
            [
                'code' => 'prod-conditioner',
                'category_id' => $categories['cat-hydration'] ?? null,
                'name' => 'بلسم الشعر GO SMOOTH',
                'english_name' => 'PIOVERA GO SMOOTH • Hair Conditioner',
                'slug' => 'piovera-go-smooth-hair-conditioner',
                'short_description' => 'ترطيب عميق وترميم للشعر الجاف والتالف ولون أكثر حيوية — عطر المسك الأبيض.',
                'full_description' => 'بلسم Piovera GO SMOOTH (500 مل) بتركيبة Deep Hydration & Hair Repair التي تعتني بالشعر من الجذور حتى الأطراف. يفك التشابك فوراً، يمنح ترطيباً عميقاً، ويعيد المرونة والحيوية للشعر الجاف والمجهد بعبير المسك الأبيض.',
                'price' => 380,
                'old_price' => 460,
                'cost_price' => 155,
                'stock' => 27,
                'size' => '500 مل',
                'hair_type' => 'جميع أنواع الشعر — خاصة الشعر الجاف والتالف (Dry & Damaged Hair)',
                'ingredients' => [
                    'مركّب الترطيب العميق (Deep Hydration Complex)',
                    'عناصر ترميم وإصلاح ألياف الشعر التالف',
                    'عطر المسك الأبيض (White Musk Fragrance)',
                    'مكوّنات منعمّة تمنع التشابك والهيشان',
                ],
                'usage_steps' => [
                    'بعد غسل الشعر بشامبو GO SMOOTH، وزعي البلسم على منتصف الشعر والأطراف.',
                    'اتركيه من 3 إلى 5 دقائق ليتغلغل الترطيب داخل الشعرة.',
                    'اشطفي جيداً بالماء الفاتر للحصول على نعومة فورية.',
                ],
                'image' => '/images/gosmooth-conditioner.jpg',
                'gallery' => ['/images/gosmooth-conditioner.jpg', '/images/gosmooth-collection.jpg'],
                'badge' => 'ترطيب عميق',
                'status' => ProductStatus::APPROVED,
                'featured' => true,
                'rating' => 4.9,
                'reviews_count' => 145,
            ],
            [
                'code' => 'prod-mask',
                'category_id' => $categories['cat-repair'] ?? null,
                'name' => 'حمام كريم وماسك الشعر GO SMOOTH',
                'english_name' => 'PIOVERA GO SMOOTH • Hair Treatment Mask',
                'slug' => 'piovera-go-smooth-hair-treatment-mask',
                'short_description' => 'إصلاح مكثف وتغذية عميقة للشعر الجاف والتالف مع نعومة ولمعان فوري.',
                'full_description' => 'حمام كريم Piovera GO SMOOTH Hair Treatment Mask (500 مل) بقوام كريمي غني يمنح Deep Nourishment للشعر الجاف والتالف. يرمّم الألياف المتضررة، يقلل الهيشان، ويعيد الانسيابية واللمعان الحريري من أول جلسة.',
                'price' => 440,
                'old_price' => 540,
                'cost_price' => 185,
                'stock' => 21,
                'size' => '500 مل',
                'hair_type' => 'الشعر الجاف، التالف، والمصبوغ (Damaged & Dry Hair)',
                'ingredients' => [
                    'مركّب التغذية العميقة (Deep Nourishment Formula)',
                    'عوامل ترميم وإصلاح التلف والتقصف',
                    'زبدة وزيوت نباتية مرطبة فائقة النعومة',
                    'عطر المسك الأبيض الفاخر',
                ],
                'usage_steps' => [
                    'يُوضع على شعر نظيف ورطب بعد الشامبو من المنتصف حتى الأطراف.',
                    'يُترك لمدة 10 إلى 15 دقيقة لتغذية وإصلاح عميق.',
                    'يُشطف جيداً بالماء الفاتر، ويُستخدم مرة إلى مرتين أسبوعياً.',
                ],
                'image' => '/images/gosmooth-mask.jpg',
                'gallery' => ['/images/gosmooth-mask.jpg', '/images/gosmooth-collection.jpg'],
                'badge' => 'إصلاح مكثف',
                'status' => ProductStatus::APPROVED,
                'featured' => true,
                'rating' => 4.9,
                'reviews_count' => 192,
            ],
            [
                'code' => 'prod-serum',
                'category_id' => $categories['cat-shine'] ?? null,
                'name' => 'سيروم الشعر GO SMOOTH',
                'english_name' => 'PIOVERA GO SMOOTH • Hair Serum',
                'slug' => 'piovera-go-smooth-hair-serum',
                'short_description' => 'لمعان طبيعي وتقليل التقصف وحماية أطراف الشعر مع تغذية مكثفة دون إثقال.',
                'full_description' => 'سيروم Piovera GO SMOOTH (100 مل) بتركيبة Nourishing & Repair Care خفيفة وسريعة الامتصاص. يمنح الشعر لمعاناً طبيعياً، يغلق الأطراف المتقصفة، ويحمي الشعر من الحرارة والعوامل الخارجية مع ثبات رائحة المسك الأبيض.',
                'price' => 390,
                'old_price' => 480,
                'cost_price' => 160,
                'stock' => 25,
                'size' => '100 مل',
                'hair_type' => 'جميع أنواع الشعر — مثالي للأطراف المتقصفة والهايشة',
                'ingredients' => [
                    'زيوت حريرية خفيفة للتغذية والإصلاح (Nourishing & Repair Care)',
                    'عوامل حماية لأطراف الشعر من التقصف والحرارة',
                    'فيتامين E للمعان الطبيعي ومقاومة الهيشان',
                    'عطر المسك الأبيض (White Musk Fragrance)',
                ],
                'usage_steps' => [
                    'ضعي 2 إلى 3 ضخات على راحة اليد ووزعيها على منتصف الشعر والأطراف.',
                    'يُستخدم على الشعر الرطب بعد الاستحمام أو الجاف قبل التصفيف.',
                ],
                'image' => '/images/gosmooth-serum.jpg',
                'gallery' => ['/images/gosmooth-serum.jpg', '/images/gosmooth-collection.jpg'],
                'badge' => 'لمعان وحماية',
                'status' => ProductStatus::APPROVED,
                'featured' => true,
                'rating' => 5.0,
                'reviews_count' => 214,
            ],
        ];

        foreach ($products as $product) {
            Product::query()->updateOrCreate(
                ['code' => $product['code']],
                $product
            );
        }
    }
}
