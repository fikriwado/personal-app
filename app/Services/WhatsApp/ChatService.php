<?php

namespace App\Services\WhatsApp;

use App\Models\WhatsAppChat;
use App\Models\WhatsAppDevice;
use App\Repositories\WhatsApp\ChatRepository;
use App\Repositories\WhatsApp\DeviceRepository;
use App\Services\WhatsApp\Exceptions\GowaException;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\ModelNotFoundException;

class ChatService
{
    public function __construct(
        private readonly GowaClient $client,
        private readonly ChatRepository $repository,
        private readonly DeviceRepository $devices,
        private readonly MessageService $messages,
    ) {}

    /**
     * The chat list always comes straight from GOWA so new conversations and
     * their last activity show up without opening anything. Stored previews are
     * layered on top until messages are backfilled.
     *
     * @return array{chats: Collection<int, WhatsAppChat>, gateway_available: bool}
     */
    public function chatsForDevice(WhatsAppDevice $device, bool $withMessages = false): array
    {
        if (! $device->isConnected()) {
            return [
                'chats' => $this->repository->forDevice($device),
                'gateway_available' => true,
            ];
        }

        $available = true;

        try {
            $result = $this->client->chats($device->gowa_device_id, ['limit' => 100]);
            $rows = $result['data'] ?? [];
            $changed = $this->repository->upsertFromGowa($device, is_array($rows) ? $rows : []);

            if ($withMessages) {
                $available = $this->refreshChangedMessages($changed);
            }
        } catch (GowaException) {
            return [
                'chats' => $this->repository->forDevice($device),
                'gateway_available' => false,
            ];
        }

        return [
            'chats' => $this->repository->forDevice($device),
            'gateway_available' => $available,
        ];
    }

    /**
     * Stored chats for polling, without touching the gateway.
     *
     * @return Collection<int, WhatsAppChat>
     */
    public function storedChatsForDevice(WhatsAppDevice $device): Collection
    {
        return $this->repository->forDevice($device);
    }

    public function resolveChat(string $gowaDeviceId, string $jid): WhatsAppChat
    {
        $device = $this->devices->findByGowaId($gowaDeviceId);

        if ($device === null) {
            throw (new ModelNotFoundException)->setModel(WhatsAppDevice::class, [$gowaDeviceId]);
        }

        $chat = $this->repository->findForDevice($device, $jid);

        if ($chat === null) {
            throw (new ModelNotFoundException)->setModel(WhatsAppChat::class, [$jid]);
        }

        return $chat;
    }

    public function markRead(WhatsAppChat $chat): void
    {
        $this->repository->markRead($chat);
    }

    /**
     * Pull messages only for chats whose last message advanced, so unread
     * badges stay accurate without polling every conversation.
     *
     * @param  Collection<int, WhatsAppChat>  $chats
     */
    private function refreshChangedMessages(Collection $chats): bool
    {
        $available = true;

        $targets = $chats
            ->sortByDesc(fn (WhatsAppChat $chat): int => $chat->last_message_at?->getTimestamp() ?? 0)
            ->take(5);

        foreach ($targets as $chat) {
            $available = $this->messages->refreshFromGowa($chat) && $available;
        }

        return $available;
    }
}
