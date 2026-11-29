<?php

namespace App\Repositories\WhatsApp;

use App\Models\WhatsAppDevice;
use Illuminate\Database\Eloquent\Collection;

class DeviceRepository
{
    /**
     * @return Collection<int, WhatsAppDevice>
     */
    public function allWithChatCounts(): Collection
    {
        return WhatsAppDevice::query()
            ->withCount('chats')
            ->withSum('chats', 'unread_count')
            ->orderBy('name')
            ->get();
    }

    public function findByGowaId(string $gowaDeviceId): ?WhatsAppDevice
    {
        return WhatsAppDevice::query()
            ->where('gowa_device_id', $gowaDeviceId)
            ->first();
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function create(array $attributes): WhatsAppDevice
    {
        return WhatsAppDevice::query()->create($attributes);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function update(WhatsAppDevice $device, array $attributes): WhatsAppDevice
    {
        $device->update($attributes);

        return $device->refresh();
    }

    public function delete(WhatsAppDevice $device): void
    {
        $device->delete();
    }
}
