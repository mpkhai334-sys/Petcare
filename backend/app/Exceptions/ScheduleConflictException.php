<?php

namespace App\Exceptions;

use RuntimeException;

class ScheduleConflictException extends RuntimeException
{
    public function __construct(
        string $message,
        public readonly int $conflictingBookingsCount = 0,
    ) {
        parent::__construct($message, 409);
    }
}
