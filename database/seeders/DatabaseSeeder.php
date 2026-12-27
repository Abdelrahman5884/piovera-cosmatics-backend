<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            AdminSeeder::class,
            CategorySeeder::class,
            ProductSeeder::class,
            BundleSeeder::class,
            ShippingZoneSeeder::class,
            SettingSeeder::class,
            CouponSeeder::class,
            OrderSeeder::class,
            ReviewSeeder::class,
            FaqSeeder::class,
            FinancialCostSeeder::class,
            ActivityLogSeeder::class,
        ]);
    }
}
