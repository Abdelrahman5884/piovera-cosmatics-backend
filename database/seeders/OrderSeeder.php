<?php

namespace Database\Seeders;

use App\Domain\Enums\OrderStatus;
use App\Domain\Enums\PaymentMethod;
use App\Models\Bundle;
use App\Models\Coupon;
use App\Models\Order;
use App\Models\Product;
use App\Models\ShippingZone;
use Illuminate\Database\Seeder;

class OrderSeeder extends Seeder
{
    public function run(): void
    {
        $products = Product::query()->get()->keyBy('code');
        $bundles = Bundle::query()->with('products')->get()->keyBy('code');
        $zones = ShippingZone::query()->pluck('id', 'name');
        $coupons = Coupon::query()->pluck('id', 'code');

        $orders = [
            [
                'order_code' => 'PV-1001',
                'created_at' => '2026-12-18 14:20:00',
                'status' => OrderStatus::SHIPPED,
                'stock_deducted' => true,
                'approved_at' => '2026-12-18 15:00:00',
                'shipped_at' => '2026-12-18 17:10:00',
                'rejection_reason' => null,
                'customer_name' => 'نورهان أحمد المنشاوي',
                'customer_phone' => '01012345678',
                'customer_backup_phone' => '01122334455',
                'shipping_zone_id' => $zones['القاهرة'] ?? null,
                'governorate' => 'القاهرة',
                'city' => 'التجمع الخامس',
                'address' => 'شارع التسعين الشمالي، كمبوند ميفيدا، فيلا 42',
                'notes' => 'الاتصال قبل الوصول بساعة',
                'subtotal' => 1290,
                'discount' => 129,
                'coupon_id' => $coupons['PIOVERA10'] ?? null,
                'coupon_code' => 'PIOVERA10',
                'shipping_fee' => 0,
                'total' => 1161,
                'payment_method' => PaymentMethod::INSTAPAY,
                'payment_sender_identifier' => 'nourhan.manshawy@instapay',
                'payment_receipt_path' => '/images/gosmooth-collection.jpg',
                'payment_receipt_name' => 'instapay-pv1001.jpg',
                'items' => [
                    [
                        'bundle_code' => 'bundle-gosmooth-full',
                        'quantity' => 1,
                    ],
                ],
            ],
            [
                'order_code' => 'PV-1002',
                'created_at' => '2026-12-20 11:05:00',
                'status' => OrderStatus::PENDING,
                'stock_deducted' => false,
                'rejection_reason' => null,
                'customer_name' => 'سلمى طارق عبد الرحمن',
                'customer_phone' => '01098765432',
                'customer_backup_phone' => null,
                'shipping_zone_id' => $zones['الجيزة'] ?? null,
                'governorate' => 'الجيزة',
                'city' => 'الشيخ زايد',
                'address' => 'الحي الثامن، مجاورة 3، عمارة 14، الدور الثالث',
                'notes' => 'يرجى تغليف المنتجات كهدية',
                'subtotal' => 830,
                'discount' => 83,
                'coupon_id' => $coupons['PIOVERA10'] ?? null,
                'coupon_code' => 'PIOVERA10',
                'shipping_fee' => 60,
                'total' => 807,
                'payment_method' => PaymentMethod::INSTAPAY,
                'payment_sender_identifier' => 'salma.tarek@instapay',
                'payment_receipt_path' => '/images/gosmooth-mask.jpg',
                'payment_receipt_name' => 'instapay-receipt-salma.jpg',
                'items' => [
                    ['product_code' => 'prod-mask', 'quantity' => 1],
                    ['product_code' => 'prod-serum', 'quantity' => 1],
                ],
            ],
            [
                'order_code' => 'PV-1003',
                'created_at' => '2026-12-20 18:40:00',
                'status' => OrderStatus::PENDING,
                'stock_deducted' => false,
                'rejection_reason' => null,
                'customer_name' => 'مريم خالد الشريف',
                'customer_phone' => '01223456789',
                'customer_backup_phone' => '01066554433',
                'shipping_zone_id' => $zones['الإسكندرية'] ?? null,
                'governorate' => 'الإسكندرية',
                'city' => 'سموحة',
                'address' => 'شارع فوزي معاذ، برج النخيل، شقة 802',
                'notes' => null,
                'subtotal' => 740,
                'discount' => 0,
                'coupon_id' => null,
                'coupon_code' => null,
                'shipping_fee' => 70,
                'total' => 810,
                'payment_method' => PaymentMethod::VODAFONE_CASH,
                'payment_sender_identifier' => '01094827163',
                'payment_receipt_path' => '/images/gosmooth-shampoo.jpg',
                'payment_receipt_name' => 'vfc-receipt-mariam.jpg',
                'items' => [
                    ['product_code' => 'prod-shampoo', 'quantity' => 1],
                    ['product_code' => 'prod-conditioner', 'quantity' => 1],
                ],
            ],
            [
                'order_code' => 'PV-1004',
                'created_at' => '2026-12-19 09:15:00',
                'status' => OrderStatus::APPROVED,
                'stock_deducted' => true,
                'approved_at' => '2026-12-20 09:30:00',
                'rejection_reason' => null,
                'customer_name' => 'ياسمين هشام نصار',
                'customer_phone' => '01145678901',
                'customer_backup_phone' => null,
                'shipping_zone_id' => $zones['الدقهلية'] ?? null,
                'governorate' => 'الدقهلية',
                'city' => 'المنصورة',
                'address' => 'شارع الجمهورية، أمام بوابة الجامعة، عمارة 7',
                'notes' => 'التسليم بعد الساعة 3 عصراً',
                'subtotal' => 780,
                'discount' => 50,
                'coupon_id' => $coupons['SMOOTH50'] ?? null,
                'coupon_code' => 'SMOOTH50',
                'shipping_fee' => 75,
                'total' => 805,
                'payment_method' => PaymentMethod::VODAFONE_CASH,
                'payment_sender_identifier' => '01055112233',
                'payment_receipt_path' => '/images/gosmooth-serum.jpg',
                'payment_receipt_name' => 'vfc-pv1004.jpg',
                'items' => [
                    ['product_code' => 'prod-serum', 'quantity' => 2],
                ],
            ],
            [
                'order_code' => 'PV-1005',
                'created_at' => '2026-12-17 20:10:00',
                'status' => OrderStatus::REJECTED,
                'stock_deducted' => false,
                'rejection_reason' => 'المبلغ المحوّل في الإيصال لا يطابق إجمالي الطلب — يرجى التواصل معنا عبر الدعم أو إعادة إرسال إيصال التحويل الكامل.',
                'customer_name' => 'رنا محمود فتحي',
                'customer_phone' => '01551234567',
                'customer_backup_phone' => null,
                'shipping_zone_id' => $zones['القاهرة'] ?? null,
                'governorate' => 'القاهرة',
                'city' => 'مدينة نصر',
                'address' => 'شارع عباس العقاد، عمارة 28، الدور الخامس',
                'notes' => null,
                'subtotal' => 440,
                'discount' => 0,
                'coupon_id' => null,
                'coupon_code' => null,
                'shipping_fee' => 60,
                'total' => 500,
                'payment_method' => PaymentMethod::VODAFONE_CASH,
                'payment_sender_identifier' => '01011229988',
                'payment_receipt_path' => '/images/gosmooth-mask.jpg',
                'payment_receipt_name' => 'vfc-pv1005.jpg',
                'items' => [
                    ['product_code' => 'prod-mask', 'quantity' => 1],
                ],
            ],
        ];

        foreach ($orders as $orderData) {
            $itemsData = $orderData['items'];
            unset($orderData['items']);

            $order = Order::query()->updateOrCreate(
                ['order_code' => $orderData['order_code']],
                $orderData
            );

            $order->items()->delete();

            foreach ($itemsData as $itemRow) {
                if (isset($itemRow['bundle_code']) && isset($bundles[$itemRow['bundle_code']])) {
                    $bundle = $bundles[$itemRow['bundle_code']];
                    $order->items()->create([
                        'bundle_id' => $bundle->id,
                        'item_code' => $bundle->code,
                        'name' => $bundle->name,
                        'unit_price' => $bundle->price,
                        'quantity' => $itemRow['quantity'],
                        'line_total' => $bundle->price * $itemRow['quantity'],
                        'image' => $bundle->image,
                        'is_bundle' => true,
                        'bundle_product_ids' => $bundle->products->pluck('id')->all(),
                    ]);
                } elseif (isset($itemRow['product_code']) && isset($products[$itemRow['product_code']])) {
                    $product = $products[$itemRow['product_code']];
                    $order->items()->create([
                        'product_id' => $product->id,
                        'item_code' => $product->code,
                        'name' => $product->name,
                        'unit_price' => $product->price,
                        'quantity' => $itemRow['quantity'],
                        'line_total' => $product->price * $itemRow['quantity'],
                        'image' => $product->image,
                        'is_bundle' => false,
                        'bundle_product_ids' => [],
                    ]);
                }
            }
        }
    }
}
