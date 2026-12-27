<?php

namespace App\Domain\Exceptions;

final class BusinessRuleException extends DomainException
{
    public function __construct(string $message, string $errorCode = 'BUSINESS_RULE_VIOLATION', array $context = [])
    {
        parent::__construct($message, 422, $errorCode, $context);
    }
}
