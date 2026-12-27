<?php

namespace Database\Seeders;

use App\Domain\Enums\CouponType;
use App\Models\Coupon;
use Illuminate\Database\Seeder;

class CouponSeeder extends Seeder
{
    public function run(): void
    {
        $coupons = [
            [
                'code' => 'PIOVERA10',
                'type' => CouponType::PERCENT,
                'value' => 10,
                'min_order' => 300,
                'active' => true,
                'is_gift_coupon' => false,
                'gift_weight' => 0,
                'expires_at' => '2027-12-31',
                'usage_count' => 24,
                'description' => 'خصم 10% على جميع منتجات GO SMOOTH',
            ],
            [
                'code' => 'SMOOTH50',
                'type' => CouponType::FIXED,
                'value' => 50,
                'min_order' => 600,
                'active' => true,
                'is_gift_coupon' => false,
                'gift_weight' => 0,
                'expires_at' => '2027-06-30',
                'usage_count' => 9,
                'description' => 'خصم فوري 50 ج.م للطلبات فوق 600 ج.م',
            ],
            [
                'code' => 'GIFT10',
                'type' => CouponType::PERCENT,
                'value' => 10,
                'min_order' => 0,
                'active' => true,
                'is_gift_coupon' => true,
                'gift_weight' => 25,
                'expires_at' => '2027-12-31',
                'usage_count' => 0,
                'description' => 'هدية صندوق الخصم المفاجئ — خصم 10%',
            ],
            [
                'code' => 'GIFT15',
                'type' => CouponType::PERCENT,
                'value' => 15,
                'min_order' => 0,
                'active' => true,
                'is_gift_coupon' => true,
                'gift_weight' => 40,
                'expires_at' => '2027-12-31',
                'usage_count' => 0,
                'description' => 'هدية صندوق الخصم المفاجئ — خصم 15%',
            ],
            [
                'code' => 'GIFT20',
                'type' => CouponType::PERCENT,
                'value' => 20,
                'min_order' => 0,
                'active' => true,
                'is_gift_coupon' => true,
                'gift_weight' => 25,
                'expires_at' => '2027-12-31',
                'usage_count' => 0,
                'description' => 'هدية صندوق الخصم المفاجئ — خصم 20%',
            ],
            [
                'code' => 'GIFT25',
                'type' => CouponType::PERCENT,
                'value' => 25,
                'min_order' => 0,
                'active' => true,
                'is_gift_coupon' => true,
                'gift_weight' => 10,
                'expires_at' => '2027-12-31',
                'usage_count' => 0,
                'description' => 'هدية صندوق الخصم المفاجئ — خصم 25%',
            ],
        ];

        foreach ($coupons as $coupon) {
            Coupon::query()->updateOrCreate(
                ['code' => $coupon['code']],
                $coupon
            );
        }
    }
}
