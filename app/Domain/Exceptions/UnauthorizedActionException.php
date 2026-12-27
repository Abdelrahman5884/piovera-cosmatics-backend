<?php

namespace App\Domain\Exceptions;

final class UnauthorizedActionException extends DomainException
{
    public function __construct(string $message = 'غير مصرح لك بتنفيذ هذا الإجراء', array $context = [])
    {
        parent::__construct($message, 403, 'UNAUTHORIZED_ACTION', $context);
    }
}
