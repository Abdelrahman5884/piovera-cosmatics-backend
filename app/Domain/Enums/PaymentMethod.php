<?php

namespace App\Domain\Enums;

enum PaymentMethod: string
{
    case INSTAPAY = 'instapay';
    case VODAFONE_CASH = 'vodafone_cash';

    public function label(): string
    {
        return match ($this) {
            self::INSTAPAY => 'InstaPay',
            self::VODAFONE_CASH => 'Vodafone Cash',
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
