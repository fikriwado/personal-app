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
            // GOWA sends offsets (usually +07:00); store everything in UTC so
            // comparisons with now() and the UI stay correct.
            return Carbon::parse($value)->utc();
        } catch (\Throwable) {
            return null;
        }
    }
}
