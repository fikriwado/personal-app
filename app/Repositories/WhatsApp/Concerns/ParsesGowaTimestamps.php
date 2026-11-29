<?php

namespace App\Repositories\WhatsApp\Concerns;

use Illuminate\Support\Carbon;

trait ParsesGowaTimestamps
{
    private function parseTimestamp(mixed $value): ?Carbon
    {
        if (! is_string($value) || trim($value) === '') {
            return null;
        }

        try {
            return Carbon::parse($value);
        } catch (\Throwable) {
            return null;
        }
    }
}
