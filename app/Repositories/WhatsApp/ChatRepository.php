<?php

namespace App\Repositories\WhatsApp;

use App\Models\WhatsAppChat;
use App\Models\WhatsAppDevice;
use App\Repositories\WhatsApp\Concerns\ParsesGowaTimestamps;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Collection;

class ChatRepository
{
    use ParsesGowaTimestamps;

    /**
     * @return Collection<int, WhatsAppChat>
     */
    public function forDevice(WhatsAppDevice $device): Collection
    {
        return WhatsAppChat::query()
            ->where('whatsapp_device_id', $device->id)
            ->with('device')
            ->orderByRaw('last_message_at is null')
            ->orderByDesc('last_message_at')
            ->orderBy('name')
            ->get();
    }

    public function findForDevice(WhatsAppDevice $device, string $jid): ?WhatsAppChat
    {
        return WhatsAppChat::query()
            ->where('whatsapp_device_id', $device->id)
            ->where('jid', $jid)
            ->with('device')
            ->first();
    }

    /**
     * @param  array<int, array<string, mixed>>  $rows
     */
    public function upsertFromGowa(WhatsAppDevice $device, array $rows): void
    {
        foreach ($rows as $row) {
            if (! is_array($row) || ! isset($row['jid'])) {
                continue;
            }

            $jid = (string) $row['jid'];
            $lastMessageAt = $this->parseTimestamp($row['last_message_time'] ?? null);

            $attributes = [
                'name' => (string) ($row['name'] ?? $jid),
                'is_group' => str_ends_with($jid, '@g.us'),
            ];

            if ($lastMessageAt !== null) {
                $attributes['last_message_at'] = $lastMessageAt;
            }

            $chat = WhatsAppChat::query()
                ->where('whatsapp_device_id', $device->id)
                ->where('jid', $jid)
                ->first();

            if ($chat === null) {
                WhatsAppChat::query()->create([
                    'whatsapp_device_id' => $device->id,
                    'jid' => $jid,
                    'unread_count' => 0,
                    ...$attributes,
                ]);

                continue;
            }

            $chat->update($attributes);
        }
    }

    public function updatePreview(WhatsAppChat $chat, ?string $preview, ?CarbonInterface $sentAt): WhatsAppChat
    {
        $chat->update([
            'last_message_preview' => $preview,
            'last_message_at' => $sentAt,
        ]);

        return $chat->refresh();
    }

    public function findOrCreateForJid(WhatsAppDevice $device, string $jid, string $name, bool $isGroup): WhatsAppChat
    {
        return WhatsAppChat::query()->firstOrCreate(
            [
                'whatsapp_device_id' => $device->id,
                'jid' => $jid,
            ],
            [
                'name' => $name,
                'is_group' => $isGroup,
                'unread_count' => 0,
            ],
        );
    }

    public function incrementUnread(WhatsAppChat $chat): void
    {
        $chat->increment('unread_count');
    }
}
