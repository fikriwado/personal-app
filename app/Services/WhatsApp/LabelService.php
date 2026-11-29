<?php

namespace App\Services\WhatsApp;

use App\Enums\WhatsAppLabelColor;
use App\Models\WhatsAppChat;
use App\Models\WhatsAppLabel;
use App\Repositories\WhatsApp\LabelRepository;
use Illuminate\Database\Eloquent\Collection;

class LabelService
{
    public function __construct(private readonly LabelRepository $repository) {}

    /**
     * @return Collection<int, WhatsAppLabel>
     */
    public function all(): Collection
    {
        return $this->repository->all();
    }

    /**
     * @param  array<int, array{name: string, color: WhatsAppLabelColor}>  $labels
     */
    public function ensureDefaults(array $labels): void
    {
        $this->repository->ensure($labels);
    }

    /**
     * @param  array{name: string, color: string}  $data
     */
    public function create(array $data): WhatsAppLabel
    {
        return $this->repository->create($data);
    }

    /**
     * @param  array{name: string, color: string}  $data
     */
    public function update(WhatsAppLabel $label, array $data): WhatsAppLabel
    {
        return $this->repository->update($label, $data);
    }

    public function delete(WhatsAppLabel $label): void
    {
        $this->repository->delete($label);
    }

    /**
     * @param  array<int, int>  $labelIds
     */
    public function syncForChat(WhatsAppChat $chat, array $labelIds): WhatsAppChat
    {
        $this->repository->syncForChat($chat, $labelIds);

        return $chat->load('labels');
    }
}
