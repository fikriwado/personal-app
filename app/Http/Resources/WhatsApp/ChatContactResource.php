<?php

namespace App\Http\Resources\WhatsApp;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/**
 * @property-read int $id
 * @property-read string $jid
 * @property-read string $name
 * @property-read bool $is_group
 * @property-read int $unread_count
 * @property-read Carbon|null $last_message_at
 */
class ChatContactResource extends JsonResource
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
            'jid' => $this->jid,
            'name' => $this->name,
            'is_group' => (bool) $this->is_group,
            'phone' => $this->phoneFromJid($this->jid),
            'unread_count' => (int) $this->unread_count,
            'last_message_at' => $this->last_message_at?->toIso8601String(),
        ];
    }

    private function phoneFromJid(string $jid): ?string
    {
        $server = Str::after($jid, '@');

        if (! in_array($server, ['s.whatsapp.net', 'c.us'], true)) {
            return null;
        }

        $user = Str::before($jid, '@');

        return preg_match('/^\d+$/', $user) === 1 ? '+'.$user : null;
    }
}
