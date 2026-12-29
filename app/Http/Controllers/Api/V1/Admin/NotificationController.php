<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Domain\Exceptions\ResourceNotFoundException;
use App\Http\Controllers\Controller;
use App\Http\Resources\Api\V1\AdminNotificationResource;
use App\Models\AdminNotification;
use App\Models\PushSubscription;
use App\Services\Notifications\AdminNotificationService;
use App\Services\Notifications\WebPushService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class NotificationController extends Controller
{
    use ApiResponse;

    public function __construct(
        private readonly AdminNotificationService $notificationService,
        private readonly WebPushService $webPushService,
    ) {
    }

    public function index(Request $request): JsonResponse
    {
        $limit = min(80, max(10, (int) $request->query('limit', 40)));
        $items = AdminNotification::query()
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->limit($limit)
            ->get();

        $unreadCount = AdminNotification::query()->where('is_read', false)->count();
        $subscribedDevices = PushSubscription::query()->count();

        return $this->successResponse([
            'items' => AdminNotificationResource::collection($items)->resolve($request),
            'unreadCount' => $unreadCount,
            'subscribedDevices' => $subscribedDevices,
            'vapidPublicKey' => $this->webPushService->getPublicKey(),
        ], 'تم جلب الإشعارات');
    }

    public function markRead(string $identifier): JsonResponse
    {
        $item = $this->findOrFail($identifier);
        if (! $item->is_read) {
            $item->forceFill([
                'is_read' => true,
                'read_at' => now(),
            ])->save();
        }

        return $this->resourceResponse(new AdminNotificationResource($item), 'تم تحديث الإشعار');
    }

    public function markAllRead(): JsonResponse
    {
        AdminNotification::query()
            ->where('is_read', false)
            ->update([
                'is_read' => true,
                'read_at' => now(),
            ]);

        return $this->successResponse(['unreadCount' => 0], 'تم تحديد جميع الإشعارات كمقروءة');
    }

    public function destroy(string $identifier): JsonResponse
    {
        $item = $this->findOrFail($identifier);
        $item->delete();

        return $this->successResponse(null, 'تم حذف الإشعار');
    }

    public function vapidKey(): JsonResponse
    {
        return $this->successResponse([
            'publicKey' => $this->webPushService->getPublicKey(),
            'subscribedDevices' => PushSubscription::query()->count(),
        ]);
    }

    public function subscribe(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'endpoint' => ['required', 'string', 'max:2000'],
            'keys' => ['required', 'array'],
            'keys.p256dh' => ['required', 'string', 'max:255'],
            'keys.auth' => ['required', 'string', 'max:255'],
            'contentEncoding' => ['nullable', 'string', 'max:32'],
            'deviceLabel' => ['nullable', 'string', 'max:120'],
        ]);

        $endpoint = trim($validated['endpoint']);
        $hash = hash('sha256', $endpoint);

        $sub = PushSubscription::query()->updateOrCreate(
            ['endpoint_hash' => $hash],
            [
                'user_id' => $request->user()?->id,
                'endpoint' => $endpoint,
                'public_key' => $validated['keys']['p256dh'],
                'auth_token' => $validated['keys']['auth'],
                'content_encoding' => $validated['contentEncoding'] ?? 'aes128gcm',
                'device_label' => $validated['deviceLabel'] ?? null,
                'user_agent' => substr((string) $request->userAgent(), 0, 295),
                'last_used_at' => now(),
            ]
        );

        return $this->successResponse([
            'id' => $sub->id,
            'subscribedDevices' => PushSubscription::query()->count(),
        ], 'تم تفعيل إشعارات الجهاز بنجاح', 201);
    }

    public function unsubscribe(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'endpoint' => ['required', 'string', 'max:2000'],
        ]);

        $hash = hash('sha256', trim($validated['endpoint']));
        PushSubscription::query()->where('endpoint_hash', $hash)->delete();

        return $this->successResponse([
            'subscribedDevices' => PushSubscription::query()->count(),
        ], 'تم إيقاف إشعارات هذا الجهاز');
    }

    public function sendTest(Request $request): JsonResponse
    {
        $asAlarm = $request->input('mode') === 'alarm';
        $result = $this->notificationService->sendTestPush($asAlarm);

        return $this->successResponse(
            $result,
            $asAlarm ? 'تم إرسال إنذار تجريبي للأجهزة المفعّلة' : 'تم إرسال إشعار تجريبي للأجهزة المفعّلة'
        );
    }

    private function findOrFail(string $identifier): AdminNotification
    {
        $item = is_numeric($identifier)
            ? AdminNotification::query()->find((int) $identifier)
            : AdminNotification::query()->where('code', $identifier)->first();

        if (! $item) {
            throw new ResourceNotFoundException('الإشعار المطلوب غير موجود');
        }

        return $item;
    }
}
