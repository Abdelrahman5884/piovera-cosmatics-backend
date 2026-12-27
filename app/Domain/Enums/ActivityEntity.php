<?php

namespace App\Domain\Enums;

enum ActivityEntity: string
{
    case ORDER = 'order';
    case PRODUCT = 'product';
    case CATEGORY = 'category';
    case BUNDLE = 'bundle';
    case COUPON = 'coupon';
    case PAYMENT = 'payment';
    case SHIPPING = 'shipping';
    case REVIEW = 'review';
    case FAQ = 'faq';
    case FINANCE = 'finance';
    case AUTH = 'auth';

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
