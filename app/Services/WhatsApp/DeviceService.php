<?php

namespace App\Services\WhatsApp;

use App\Enums\WhatsAppDeviceStatus;
use App\Models\User;
use App\Models\WhatsAppDevice;
use App\Repositories\WhatsApp\DeviceRepository;
use App\Services\WhatsApp\Exceptions\GowaRequestException;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Str;

class DeviceService
{
    public function __construct(
        private readonly GowaClient $client,
        private readonly DeviceRepository $repository,
    ) {}

    /**
     * @return Collection<int, WhatsAppDevice>
     */
    public function devicesForIndex(User $user): Collection
    {
        return $this->repository->allWithChatCounts($user);
    }

    public function findForUser(User $user, string $gowaDeviceId): WhatsAppDevice
    {
        $device = $this->repository->findForUser($user, $gowaDeviceId);

        if ($device === null) {
            throw (new ModelNotFoundException)->setModel(WhatsAppDevice::class, [$gowaDeviceId]);
        }

        return $device;
    }

    public function create(User $user, string $name): WhatsAppDevice
    {
        $gowaDeviceId = $this->uniqueDeviceId($name);

        $this->client->addDevice($gowaDeviceId);

        return $this->repository->create([
            'user_id' => $user->id,
            'gowa_device_id' => $gowaDeviceId,
            'name' => $name,
            'status' => WhatsAppDeviceStatus::Disconnected,
        ]);
    }

    /**
     * @return array{qr_data_url: string|null, expires_in: int}
     */
    public function startQr(WhatsAppDevice $device): array
    {
        $result = $this->client->login($device->gowa_device_id);

        $this->repository->update($device, ['status' => WhatsAppDeviceStatus::Pairing]);

        $qrLink = (string) ($result['qr_link'] ?? '');
        $image = $qrLink === '' ? null : $this->client->download($qrLink);

        return [
            'qr_data_url' => $image === null
                ? null
                : 'data:'.$image['content_type'].';base64,'.base64_encode($image['content']),
            'expires_in' => (int) ($result['qr_duration'] ?? 30),
        ];
    }

    /**
     * @return array{pair_code: string}
     */
    public function startPairing(WhatsAppDevice $device, string $phoneNumber): array
    {
        $result = $this->client->loginWithCode($device->gowa_device_id, $phoneNumber);

        $this->repository->update($device, ['status' => WhatsAppDeviceStatus::Pairing]);

        return [
            'pair_code' => (string) ($result['pair_code'] ?? ''),
        ];
    }

    public function refreshStatus(WhatsAppDevice $device): WhatsAppDevice
    {
        $result = $this->client->status($device->gowa_device_id);

        $isLoggedIn = (bool) ($result['is_logged_in'] ?? false);
        $jid = (string) ($result['jid'] ?? '');

        $status = match (true) {
            $isLoggedIn => WhatsAppDeviceStatus::Connected,
            $device->status === WhatsAppDeviceStatus::Pairing => WhatsAppDeviceStatus::Pairing,
            default => WhatsAppDeviceStatus::Disconnected,
        };

        $attributes = ['status' => $status];

        if ($isLoggedIn && $jid !== '') {
            $attributes['phone_number'] = Str::before($jid, '@');
        }

        if ($isLoggedIn && $device->last_connected_at === null) {
            $attributes['last_connected_at'] = now();
        }

        return $this->repository->update($device, $attributes);
    }

    public function rename(WhatsAppDevice $device, string $name): WhatsAppDevice
    {
        return $this->repository->update($device, ['name' => $name]);
    }

    public function disconnect(WhatsAppDevice $device): WhatsAppDevice
    {
        try {
            $this->client->logout($device->gowa_device_id);
        } catch (GowaRequestException) {
            // Device may already be logged out on the GOWA side.
        }

        return $this->repository->update($device, ['status' => WhatsAppDeviceStatus::Disconnected]);
    }

    public function delete(WhatsAppDevice $device): void
    {
        try {
            $this->client->removeDevice($device->gowa_device_id);
        } catch (GowaRequestException) {
            // Removing a slot that no longer exists should not block cleanup.
        }

        $this->repository->delete($device);
    }

    private function uniqueDeviceId(string $name): string
    {
        $base = Str::slug($name) ?: 'device';

        do {
            $candidate = $base.'-'.Str::lower(Str::random(6));
        } while ($this->repository->findByGowaId($candidate) !== null);

        return $candidate;
    }
}
