<?php

namespace App\Domain\Enums;

enum UserRole: string
{
    case SUPER_ADMIN = 'super_admin';
    case STAFF = 'staff';
    case CUSTOMER = 'customer';

    public function labelAr(): string
    {
        return match ($this) {
            self::SUPER_ADMIN => 'مدير النظام',
            self::STAFF => 'موظف إدارة',
            self::CUSTOMER => 'عميلة',
        };
    }

    public function isAdmin(): bool
    {
        return $this === self::SUPER_ADMIN || $this === self::STAFF;
    }
}
