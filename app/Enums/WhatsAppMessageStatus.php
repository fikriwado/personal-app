<?php

namespace App\Enums;

enum WhatsAppMessageStatus: string
{
    case Pending = 'pending';
    case Sent = 'sent';
    case Delivered = 'delivered';
    case Read = 'read';
    case Failed = 'failed';

    public function isFinal(): bool
    {
        return in_array($this, [self::Read, self::Failed], true);
    }
}
