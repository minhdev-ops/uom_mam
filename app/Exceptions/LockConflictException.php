<?php

namespace App\Exceptions;

use RuntimeException;

class LockConflictException extends RuntimeException
{
    public function __construct(public readonly int $currentLockVersion)
    {
        parent::__construct('Dữ liệu vừa bị thay đổi ở nơi khác.');
    }
}
