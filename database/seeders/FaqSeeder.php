<?php

namespace Database\Seeders;

use App\Models\Faq;
use Illuminate\Database\Seeder;

class FaqSeeder extends Seeder
{
    public function run(): void
    {
        $faqs = [
            [
                'question' => 'هل مجموعة GO SMOOTH مناسبة للشعر المعالج بالبروتين أو المصبوغ؟',
                'answer' => 'نعم بالتأكيد! جميع منتجات Piovera GO SMOOTH مصممة لجميع أنواع الشعر وخالية من السلفات القاسية والبارابين، مما يجعلها مثالية للحفاظ على نتائج البروتين وثبات الصبغة.',
                'sort_order' => 1,
                'is_active' => true,
            ],
            [
                'question' => 'ما هو حجم عبوات مجموعة GO SMOOTH؟',
                'answer' => 'عبوات الشامبو والبلسم وحمام الكريم تأتي بحجم عائلي كبير 500 مل لتكفيكِ لفترة طويلة، وسيروم الشعر يأتي بحجم 100 مل بضغاط عملي.',
                'sort_order' => 2,
                'is_active' => true,
            ],
            [
                'question' => 'كيف يتم تأكيد الطلب والدفع عبر إنستاباي أو فودافون كاش؟',
                'answer' => 'بعد اختيار المنتجات وإدخال بيانات الشحن، ستظهر لكِ بيانات الحساب الرسمي لـ PIOVERA مع زر نسخ سريع. بعد التحويل ترفعين صورة الإيصال داخل النموذج ليتم مراجعته وتأكيده خلال ساعات قليلة.',
                'sort_order' => 3,
                'is_active' => true,
            ],
            [
                'question' => 'كم تستغرق مدة الشحن لجميع محافظات مصر؟',
                'answer' => 'يصل الطلب داخل القاهرة والجيزة خلال 1 إلى 2 يوم عمل من تأكيد الدفع، وللإسكندرية والدلتا خلال 2 إلى 3 أيام عمل، وللصعيد والمحافظات الحدودية خلال 3 إلى 4 أيام عمل.',
                'sort_order' => 4,
                'is_active' => true,
            ],
        ];

        foreach ($faqs as $faq) {
            Faq::query()->updateOrCreate(
                ['question' => $faq['question']],
                $faq
            );
        }
    }
}
