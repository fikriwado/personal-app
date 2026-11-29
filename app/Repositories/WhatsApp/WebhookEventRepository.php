<?php

namespace App\Repositories\WhatsApp;

use App\Models\WhatsAppWebhookEvent;

class WebhookEventRepository
{
    /**
     * @param  array<string, mixed>  $payload
     * @return array{0: WhatsAppWebhookEvent, 1: bool}
     */
    public function record(string $dedupeKey, ?string $deviceId, string $event, array $payload): array
    {
        $record = WhatsAppWebhookEvent::query()->firstOrCreate(
            ['dedupe_key' => $dedupeKey],
            [
                'gowa_device_id' => $deviceId,
                'event' => $event,
                'payload' => $payload,
            ],
        );

        return [$record, $record->wasRecentlyCreated];
    }

    public function markProcessed(WhatsAppWebhookEvent $event): void
    {
        $event->update(['processed_at' => now()]);
    }
}
