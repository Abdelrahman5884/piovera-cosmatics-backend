<?php

namespace Database\Seeders;

use App\Models\ShippingZone;
use Illuminate\Database\Seeder;

class ShippingZoneSeeder extends Seeder
{
    public function run(): void
    {
        $zones = [
            ['code' => 'gov-cairo', 'name' => 'القاهرة', 'fee' => 60],
            ['code' => 'gov-giza', 'name' => 'الجيزة', 'fee' => 60],
            ['code' => 'gov-alex', 'name' => 'الإسكندرية', 'fee' => 70],
            ['code' => 'gov-qalyubia', 'name' => 'القليوبية', 'fee' => 70],
            ['code' => 'gov-sharqia', 'name' => 'الشرقية', 'fee' => 75],
            ['code' => 'gov-dakahlia', 'name' => 'الدقهلية', 'fee' => 75],
            ['code' => 'gov-gharbia', 'name' => 'الغربية', 'fee' => 75],
            ['code' => 'gov-menoufia', 'name' => 'المنوفية', 'fee' => 75],
            ['code' => 'gov-beheira', 'name' => 'البحيرة', 'fee' => 80],
            ['code' => 'gov-damietta', 'name' => 'دمياط', 'fee' => 80],
            ['code' => 'gov-portsaid', 'name' => 'بورسعيد', 'fee' => 80],
            ['code' => 'gov-ismailia', 'name' => 'الإسماعيلية', 'fee' => 80],
            ['code' => 'gov-suez', 'name' => 'السويس', 'fee' => 80],
            ['code' => 'gov-fayoum', 'name' => 'الفيوم', 'fee' => 85],
            ['code' => 'gov-benisuef', 'name' => 'بني سويف', 'fee' => 85],
            ['code' => 'gov-minya', 'name' => 'المنيا', 'fee' => 90],
            ['code' => 'gov-asyut', 'name' => 'أسيوط', 'fee' => 95],
            ['code' => 'gov-sohag', 'name' => 'سوهاج', 'fee' => 95],
            ['code' => 'gov-qena', 'name' => 'قنا', 'fee' => 100],
            ['code' => 'gov-luxor', 'name' => 'الأقصر', 'fee' => 100],
            ['code' => 'gov-aswan', 'name' => 'أسوان', 'fee' => 110],
            ['code' => 'gov-redsea', 'name' => 'البحر الأحمر', 'fee' => 110],
            ['code' => 'gov-matrouh', 'name' => 'مطروح', 'fee' => 115],
            ['code' => 'gov-southsinai', 'name' => 'جنوب سيناء', 'fee' => 120],
        ];

        foreach ($zones as $idx => $zone) {
            ShippingZone::query()->updateOrCreate(
                ['code' => $zone['code']],
                [
                    'name' => $zone['name'],
                    'fee' => $zone['fee'],
                    'is_active' => true,
                    'sort_order' => $idx + 1,
                ]
            );
        }
    }
}
