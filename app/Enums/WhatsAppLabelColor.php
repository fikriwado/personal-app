<?php

namespace App\Enums;

enum WhatsAppLabelColor: string
{
    case Slate = 'slate';
    case Red = 'red';
    case Orange = 'orange';
    case Amber = 'amber';
    case Green = 'green';
    case Teal = 'teal';
    case Blue = 'blue';
    case Purple = 'purple';
    case Pink = 'pink';

    /**
     * Hex value used by the client to draw the label dot and chip.
     */
    public function hex(): string
    {
        return match ($this) {
            self::Slate => '#64748b',
            self::Red => '#ef4444',
            self::Orange => '#f97316',
            self::Amber => '#f59e0b',
            self::Green => '#22c55e',
            self::Teal => '#14b8a6',
            self::Blue => '#3b82f6',
            self::Purple => '#a855f7',
            self::Pink => '#ec4899',
        };
    }
}
