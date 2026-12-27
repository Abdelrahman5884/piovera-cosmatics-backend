<?php

namespace App\Domain\Enums;

enum ProductStatus: string
{
    case APPROVED = 'approved';
    case PENDING = 'pending';
    case HIDDEN = 'hidden';

    public function labelAr(): string
    {
        return match ($this) {
            self::APPROVED => 'معروض للعملاء',
            self::PENDING => 'قيد المراجعة',
            self::HIDDEN => 'مخفي',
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
