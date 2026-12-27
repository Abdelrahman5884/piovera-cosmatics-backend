<?php

namespace App\Domain\Enums;

enum OrderStatus: string
{
    case PENDING = 'pending';
    case APPROVED = 'approved';
    case SHIPPED = 'shipped';
    case DELIVERED = 'delivered';
    case REJECTED = 'rejected';

    public function labelAr(): string
    {
        return match ($this) {
            self::PENDING => 'قيد المراجعة',
            self::APPROVED => 'تم التأكيد',
            self::SHIPPED => 'تم الشحن',
            self::DELIVERED => 'تم الاستلام',
            self::REJECTED => 'مرفوض',
        };
    }

    public function isConfirmed(): bool
    {
        return in_array($this, [self::APPROVED, self::SHIPPED, self::DELIVERED], true);
    }

    public function requiresStockDeduction(): bool
    {
        return $this->isConfirmed();
    }

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
