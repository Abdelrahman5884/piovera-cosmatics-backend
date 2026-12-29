<?php

namespace App\Services\Notifications;

use App\Domain\Enums\PaymentMethod;
use App\Models\AdminNotification;
use App\Models\Order;
use Illuminate\Support\Str;

class AdminNotificationService
{
    public function __construct(
        private readonly WebPushService $webPush,
    ) {
    }

    public function notifyNewOrder(Order $order): AdminNotification
    {
        $amount = number_format((float) $order->total, 0);
        $method = $order->payment_method === PaymentMethod::INSTAPAY ? 'InstaPay' : 'Vodafone Cash';

        $notification = AdminNotification::query()->create([
            'code' => 'ntf-'.Str::lower(Str::random(10)),
            'type' => 'new_order',
            'title' => "طلب جديد {$order->order_code}",
            'body' => "{$order->customer_name} • {$amount} ج.م • {$method}",
            'order_code' => $order->order_code,
            'meta' => [
                'orderCode' => $order->order_code,
                'customerName' => $order->customer_name,
                'governorate' => $order->governorate,
                'total' => (float) $order->total,
                'paymentMethod' => $method,
            ],
            'is_read' => false,
        ]);

        $this->webPush->sendToAll([
            'id' => $notification->code,
            'type' => 'new_order',
            'title' => $notification->title,
            'body' => "{$order->customer_name} — {$amount} ج.م ({$order->governorate})",
            'orderCode' => $order->order_code,
            'tag' => "piovera-order-{$order->order_code}-new",
            'url' => "/?order={$order->order_code}",
        ]);

        return $notification;
    }

    public function notifyOrderAddon(Order $order, float $addedAmount, string $itemsSummary): AdminNotification
    {
        $addedFormatted = number_format($addedAmount, 0);
        $totalFormatted = number_format((float) $order->total, 0);

        $notification = AdminNotification::query()->create([
            'code' => 'ntf-'.Str::lower(Str::random(10)),
            'type' => 'new_order',
            'title' => "إضافة على الطلب {$order->order_code}",
            'body' => "{$order->customer_name} أضافت ({$itemsSummary}) • +{$addedFormatted} ج.م (الإجمالي {$totalFormatted} ج.م)",
            'order_code' => $order->order_code,
            'meta' => [
                'orderCode' => $order->order_code,
                'customerName' => $order->customer_name,
                'governorate' => $order->governorate,
                'addedAmount' => $addedAmount,
                'total' => (float) $order->total,
                'itemsSummary' => $itemsSummary,
            ],
            'is_read' => false,
        ]);

        $this->webPush->sendToAll([
            'id' => $notification->code,
            'type' => 'new_order',
            'title' => $notification->title,
            'body' => "{$order->customer_name} — +{$addedFormatted} ج.م (إيصال جديد للمراجعة)",
            'orderCode' => $order->order_code,
            'tag' => "piovera-order-{$order->order_code}-addon-".time(),
            'url' => "/?order={$order->order_code}",
        ]);

        return $notification;
    }

    public function notifyOrderApproved(Order $order): AdminNotification
    {
        $amount = number_format((float) $order->total, 0);

        $notification = AdminNotification::query()->create([
            'code' => 'ntf-'.Str::lower(Str::random(10)),
            'type' => 'order_approved',
            'title' => "تم تأكيد الطلب {$order->order_code}",
            'body' => "{$order->customer_name} • {$amount} ج.م — {$order->governorate}",
            'order_code' => $order->order_code,
            'meta' => [
                'orderCode' => $order->order_code,
                'customerName' => $order->customer_name,
                'governorate' => $order->governorate,
                'total' => (float) $order->total,
            ],
            'is_read' => false,
        ]);

        $this->webPush->sendToAll([
            'id' => $notification->code,
            'type' => 'order_approved',
            'title' => $notification->title,
            'body' => "{$order->customer_name} — {$amount} ج.م ({$order->governorate})",
            'orderCode' => $order->order_code,
            'tag' => "piovera-order-{$order->order_code}-approved",
            'url' => "/?order={$order->order_code}",
        ]);

        return $notification;
    }

    public function notifyDeliveryRefused(Order $order, string $reason): AdminNotification
    {
        $amount = number_format((float) $order->total, 0);

        $notification = AdminNotification::query()->create([
            'code' => 'ntf-'.Str::lower(Str::random(10)),
            'type' => 'order_rejected',
            'title' => "رفض استلام الطلب {$order->order_code}",
            'body' => "{$order->customer_name} • {$amount} ج.م — {$reason}",
            'order_code' => $order->order_code,
            'meta' => [
                'orderCode' => $order->order_code,
                'customerName' => $order->customer_name,
                'governorate' => $order->governorate,
                'total' => (float) $order->total,
                'reason' => $reason,
            ],
            'is_read' => false,
        ]);

        $this->webPush->sendToAll([
            'id' => $notification->code,
            'type' => 'order_rejected',
            'title' => $notification->title,
            'body' => "{$order->customer_name} — {$reason}",
            'orderCode' => $order->order_code,
            'tag' => "piovera-order-{$order->order_code}-refused",
            'url' => "/?order={$order->order_code}",
        ]);

        return $notification;
    }

    /**
     * @return array{sent: int, failed: int, total: int}
     */
    public function sendTestPush(): array
    {
        return $this->webPush->sendToAll([
            'id' => 'test-'.Str::lower(Str::random(6)),
            'type' => 'test',
            'title' => 'Piovera',
            'body' => 'إشعار تجريبي — تنبيهات الطلبات مفعّلة على هذا الجهاز',
            'tag' => 'piovera-test-push',
            'url' => '/',
        ]);
    }
}
