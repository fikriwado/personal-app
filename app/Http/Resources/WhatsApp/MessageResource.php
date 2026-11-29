<?php

namespace App\Http\Resources\WhatsApp;

use App\Enums\WhatsAppMessageDirection;
use App\Enums\WhatsAppMessageStatus;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Carbon;

/**
 * @property-read int $id
 * @property-read string|null $gowa_message_id
 * @property-read WhatsAppMessageDirection $direction
 * @property-read string $type
 * @property-read string|null $body
 * @property-read string|null $media_filename
 * @property-read int|null $media_size
 * @property-read WhatsAppMessageStatus $status
 * @property-read Carbon $sent_at
 */
class MessageResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'gowa_message_id' => $this->gowa_message_id,
            'direction' => $this->direction->value,
            'type' => $this->type,
            'body' => $this->body,
            'media_filename' => $this->media_filename,
            'media_size' => $this->media_size !== null ? (int) $this->media_size : null,
            'status' => $this->status->value,
            'sent_at' => $this->sent_at->toIso8601String(),
            'is_outgoing' => $this->direction->isOutgoing(),
        ];
    }
}
