<?php

namespace App\Domain\Exceptions;

final class InvalidOrderTransitionException extends DomainException
{
    public function __construct(string $message = 'لا يمكن تغيير حالة الطلب إلى هذه الحالة', array $context = [])
    {
        parent::__construct($message, 422, 'INVALID_ORDER_TRANSITION', $context);
    }
}
