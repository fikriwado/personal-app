<?php

namespace App\Enums;

enum WhatsAppMessageDirection: string
{
    case Incoming = 'incoming';
    case Outgoing = 'outgoing';

    public function isOutgoing(): bool
    {
        return $this === self::Outgoing;
    }
}
