<?php

namespace App\Domain\Exceptions;

final class InsufficientStockException extends DomainException
{
    public function __construct(string $message = 'الكمية المطلوبة غير متوفرة في المخزون حالياً', array $context = [])
    {
        parent::__construct($message, 422, 'INSUFFICIENT_STOCK', $context);
    }
}
