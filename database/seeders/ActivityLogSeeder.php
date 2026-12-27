<?php

namespace Database\Seeders;

use App\Domain\Enums\ActivityEntity;
use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Database\Seeder;

class ActivityLogSeeder extends Seeder
{
    public function run(): void
    {
        if (ActivityLog::query()->exists()) {
            return;
        }

        $adminId = User::query()->where('email', 'superadmin@piovera.me')->value('id');

        $logs = [
            [
                'user_id' => $adminId,
                'actor' => 'Super Admin',
                'entity' => ActivityEntity::ORDER,
                'entity_id' => 'PV-1004',
                'action' => 'تأكيد طلب',
                'summary' => 'تمت الموافقة على الطلب PV-1004 وخصم المخزون تلقائياً',
                'old_value' => 'قيد المراجعة',
                'new_value' => 'تم التأكيد',
                'created_at' => '2026-12-20 09:30:00',
            ],
            [
                'user_id' => $adminId,
                'actor' => 'Super Admin',
                'entity' => ActivityEntity::PRODUCT,
                'entity_id' => 'prod-serum',
                'action' => 'تحديث سعر',
                'summary' => 'تعديل سعر سيروم الشعر GO SMOOTH',
                'old_value' => '420 ج.م',
                'new_value' => '390 ج.م',
                'created_at' => '2026-12-19 16:45:00',
            ],
            [
                'user_id' => $adminId,
                'actor' => 'Super Admin',
                'entity' => ActivityEntity::ORDER,
                'entity_id' => 'PV-1001',
                'action' => 'شحن طلب',
                'summary' => 'تحديث حالة الطلب PV-1001 إلى تم الشحن',
                'old_value' => 'تم التأكيد',
                'new_value' => 'تم الشحن',
                'created_at' => '2026-12-18 17:10:00',
            ],
        ];

        foreach ($logs as $log) {
            ActivityLog::query()->create($log);
        }
    }
}
