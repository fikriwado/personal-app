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
    ) {}

    /**
     * @return array{chats: Collection<int, WhatsAppChat>, gateway_available: bool}
     */
    public function chatsForDevice(WhatsAppDevice $device): array
    {
        $available = true;

        if ($device->isConnected()) {
            try {
                $result = $this->client->chats($device->gowa_device_id, ['limit' => 100]);
                $rows = $result['data'] ?? [];
                $this->repository->upsertFromGowa($device, is_array($rows) ? $rows : []);
            } catch (GowaException) {
                $available = false;
            }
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
}
