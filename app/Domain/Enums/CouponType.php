<?php

namespace App\Domain\Enums;

enum CouponType: string
{
    case PERCENT = 'percent';
    case FIXED = 'fixed';

    public function labelAr(): string
    {
        return match ($this) {
            self::PERCENT => 'نسبة مئوية',
            self::FIXED => 'مبلغ ثابت',
        };
    }

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
