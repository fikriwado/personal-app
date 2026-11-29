<?php

namespace App\Models;

use Database\Factories\WhatsAppWebhookEventFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string|null $gowa_device_id
 * @property string $event
 * @property string $dedupe_key
 * @property array<string, mixed> $payload
 * @property Carbon|null $processed_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['gowa_device_id', 'event', 'dedupe_key', 'payload', 'processed_at'])]
class WhatsAppWebhookEvent extends Model
{
    /** @use HasFactory<WhatsAppWebhookEventFactory> */
    use HasFactory;

    protected $table = 'whatsapp_webhook_events';

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'payload' => 'array',
            'processed_at' => 'datetime',
        ];
    }

    public function isProcessed(): bool
    {
        return $this->processed_at !== null;
    }
}
