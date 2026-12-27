<?php

namespace Database\Seeders;

use App\Models\FinancialCost;
use Illuminate\Database\Seeder;

class FinancialCostSeeder extends Seeder
{
    public function run(): void
    {
        $costs = [
            [
                'code' => 'cost-ads-dec',
                'title' => 'حملة إعلانات Meta & Instagram — مجموعة GO SMOOTH',
                'category' => 'ads',
                'amount' => 420,
                'cost_date' => '2026-12-18',
                'is_recurring' => true,
                'notes' => 'إعلانات ممولة للباقة الكاملة والسيروم',
            ],
            [
                'code' => 'cost-pack-dec',
                'title' => 'تغليف فاخر وصناديق شحن وكروت إهداء',
                'category' => 'packaging',
                'amount' => 165,
                'cost_date' => '2026-12-19',
                'is_recurring' => false,
                'notes' => 'كراتين بيوفيرا + ورق حماية + شريط هدايا',
            ],
            [
                'code' => 'cost-ship-subsidy',
                'title' => 'تكلفة الشحن المجاني ودعم التوصيل للمحافظات',
                'category' => 'shipping',
                'amount' => 110,
                'cost_date' => '2026-12-20',
                'is_recurring' => false,
                'notes' => 'فرق شركة الشحن للطلبات المشمولة بالشحن المجاني',
            ],
        ];

        foreach ($costs as $cost) {
            FinancialCost::query()->updateOrCreate(
                ['code' => $cost['code']],
                $cost
            );
        }
    }
}
