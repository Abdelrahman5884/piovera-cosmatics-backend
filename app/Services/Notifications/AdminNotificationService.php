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

    private function unreadCount(): int
    {
        return AdminNotification::query()->where('is_read', false)->count();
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
            'isAlarm' => true,
            'alarmDurationSec' => 60,
            'unreadCount' => $this->unreadCount(),
            'title' => "🔔 {$notification->title}",
            'body' => "{$order->customer_name} • {$amount} ج.م • {$method} ({$order->governorate})",
            'orderCode' => $order->order_code,
            'customerName' => $order->customer_name,
            'governorate' => $order->governorate,
            'total' => (float) $order->total,
            'paymentMethod' => $method,
            'createdAt' => $notification->created_at?->toISOString() ?? now()->toISOString(),
            'tag' => "piovera-ntf-{$notification->code}",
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
            'isAlarm' => true,
            'alarmDurationSec' => 60,
            'unreadCount' => $this->unreadCount(),
            'title' => "🔔 {$notification->title}",
            'body' => "{$order->customer_name} — +{$addedFormatted} ج.م (إيصال جديد للمراجعة)",
            'orderCode' => $order->order_code,
            'customerName' => $order->customer_name,
            'governorate' => $order->governorate,
            'total' => (float) $order->total,
            'addedAmount' => $addedAmount,
            'itemsSummary' => $itemsSummary,
            'createdAt' => $notification->created_at?->toISOString() ?? now()->toISOString(),
            'tag' => "piovera-ntf-{$notification->code}",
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
            'isAlarm' => false,
            'unreadCount' => $this->unreadCount(),
            'title' => $notification->title,
            'body' => "{$order->customer_name} — {$amount} ج.م ({$order->governorate})",
            'orderCode' => $order->order_code,
            'createdAt' => $notification->created_at?->toISOString() ?? now()->toISOString(),
            'tag' => "piovera-ntf-{$notification->code}",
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
            'isAlarm' => false,
            'unreadCount' => $this->unreadCount(),
            'title' => $notification->title,
            'body' => "{$order->customer_name} — {$reason}",
            'orderCode' => $order->order_code,
            'createdAt' => $notification->created_at?->toISOString() ?? now()->toISOString(),
            'tag' => "piovera-ntf-{$notification->code}",
            'url' => "/?order={$order->order_code}",
        ]);

        return $notification;
    }

    /**
     * @return array{sent: int, failed: int, total: int}
     */
    public function sendTestPush(bool $asAlarm = false): array
    {
        $id = ($asAlarm ? 'test-alarm-' : 'test-').Str::lower(Str::random(6));

        return $this->webPush->sendToAll([
            'id' => $id,
            'type' => $asAlarm ? 'test_alarm' : 'test',
            'isAlarm' => $asAlarm,
            'alarmDurationSec' => $asAlarm ? 60 : 0,
            'unreadCount' => $this->unreadCount(),
            'title' => $asAlarm ? '🔔 تجربة إنذار طلب جديد — Piovera' : 'Piovera — إشعارات الجهاز',
            'body' => $asAlarm
                ? 'هكذا يعمل إنذار الطلبات الجديدة على جهازك ويستمر لمدة دقيقة حتى ترد'
                : 'إشعار تجريبي — إشعارات الجهاز مفعّلة وتظهر خارج التطبيق بنجاح',
            'createdAt' => now()->toISOString(),
            'tag' => "piovera-{$id}",
            'url' => '/',
        ]);
    }
}
