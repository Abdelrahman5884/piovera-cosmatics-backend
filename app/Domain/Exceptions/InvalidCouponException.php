<?php

namespace App\Domain\Exceptions;

final class InvalidCouponException extends DomainException
{
    public function __construct(string $message = 'كود الخصم غير صالح', array $context = [])
    {
        parent::__construct($message, 422, 'INVALID_COUPON', $context);
    }
}
