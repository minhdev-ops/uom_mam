<?php

namespace App\Exceptions;

use RuntimeException;

class DomainException extends RuntimeException
{
    public function __construct(string $message, public readonly string $errorCode = 'DOMAIN_RULE')
    {
        parent::__construct($message);
    }
}
