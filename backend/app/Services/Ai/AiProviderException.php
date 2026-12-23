<?php

namespace App\Services\Ai;

use RuntimeException;
use Throwable;

class AiProviderException extends RuntimeException
{
    public function __construct(
        private readonly string $reasonCode,
        string $message = '',
        ?Throwable $previous = null,
    ) {
        parent::__construct($message !== '' ? $message : $reasonCode, 0, $previous);
    }

    public function getReasonCode(): string
    {
        return $this->reasonCode;
    }
}
