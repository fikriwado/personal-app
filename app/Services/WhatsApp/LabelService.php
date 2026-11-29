<?php

namespace App\Services\WhatsApp;

use App\Enums\WhatsAppLabelColor;
use App\Models\User;
use App\Models\WhatsAppChat;
use App\Models\WhatsAppLabel;
use App\Repositories\WhatsApp\LabelRepository;
use Illuminate\Database\Eloquent\Collection;

class LabelService
{
    /**
     * Labels every new user starts with. They can rename or delete them.
     *
     * @var array<int, array{name: string, color: WhatsAppLabelColor}>
     */
    public const DEFAULTS = [
        ['name' => 'Mendesak', 'color' => WhatsAppLabelColor::Red],
        ['name' => 'Sedang', 'color' => WhatsAppLabelColor::Amber],
        ['name' => 'Biasa', 'color' => WhatsAppLabelColor::Blue],
    ];

    public function __construct(private readonly LabelRepository $repository) {}

    /**
     * @return Collection<int, WhatsAppLabel>
     */
    public function all(User $user): Collection
    {
        return $this->repository->all($user);
    }

    public function ensureDefaultsForUser(User $user): void
    {
        $this->repository->ensureForUser($user, self::DEFAULTS);
    }

    /**
     * @param  array{name: string, color: string}  $data
     */
    public function create(User $user, array $data): WhatsAppLabel
    {
        return $this->repository->create($user, $data);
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
    public function syncForChat(User $user, WhatsAppChat $chat, array $labelIds): WhatsAppChat
    {
        $this->repository->syncForChat($user, $chat, $labelIds);

        return $chat->load('labels');
    }
}
