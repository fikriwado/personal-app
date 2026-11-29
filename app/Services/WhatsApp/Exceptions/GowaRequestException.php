<?php

namespace App\Services\WhatsApp\Exceptions;

class GowaRequestException extends GowaException
{
    public function __construct(
        public readonly string $gowaCode,
        string $message,
        public readonly int $status,
    ) {
        parent::__construct($message);
    }
}
