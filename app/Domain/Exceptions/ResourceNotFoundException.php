<?php

namespace App\Domain\Exceptions;

final class ResourceNotFoundException extends DomainException
{
    public function __construct(string $message = 'العنصر المطلوب غير موجود', array $context = [])
    {
        parent::__construct($message, 404, 'RESOURCE_NOT_FOUND', $context);
    }
}
