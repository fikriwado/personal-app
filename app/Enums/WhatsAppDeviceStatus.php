<?php

namespace App\Enums;

enum WhatsAppDeviceStatus: string
{
    case Connected = 'connected';
    case Pairing = 'pairing';
    case Disconnected = 'disconnected';

    public function label(): string
    {
        return match ($this) {
            self::Connected => 'Terhubung',
            self::Pairing => 'Pairing',
            self::Disconnected => 'Belum tertaut',
        };
    }

    public function isConnected(): bool
    {
        return $this === self::Connected;
    }
}
