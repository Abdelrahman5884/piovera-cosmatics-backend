<?php

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Seeder;

class CategorySeeder extends Seeder
{
    public function run(): void
    {
        $categories = [
            [
                'code' => 'cat-cleanse',
                'name' => 'تنظيف وتغذية',
                'slug' => 'cleanse',
                'description' => 'تنظيف عميق ولطيف للشعر وفروة الرأس مع تغذية فورية.',
                'sort_order' => 1,
                'visible' => true,
            ],
            [
                'code' => 'cat-hydration',
                'name' => 'ترطيب عميق',
                'slug' => 'hydration',
                'description' => 'ترطيب مكثف يعيد الحيوية والنعومة للشعر الجاف والتالف.',
                'sort_order' => 2,
                'visible' => true,
            ],
            [
                'code' => 'cat-repair',
                'name' => 'إصلاح وترميم',
                'slug' => 'repair',
                'description' => 'علاج مكثف للشعر التالف والمتقصف من الجذور حتى الأطراف.',
                'sort_order' => 3,
                'visible' => true,
            ],
            [
                'code' => 'cat-shine',
                'name' => 'لمعان وحماية',
                'slug' => 'shine',
                'description' => 'لمعان طبيعي وحماية متكاملة لأطراف الشعر من التقصف والحرارة.',
                'sort_order' => 4,
                'visible' => true,
            ],
        ];

        foreach ($categories as $category) {
            Category::query()->updateOrCreate(
                ['code' => $category['code']],
                $category
            );
        }
    }
}
