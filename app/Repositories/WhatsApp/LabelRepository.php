<?php

namespace App\Repositories\WhatsApp;

use App\Enums\WhatsAppLabelColor;
use App\Models\User;
use App\Models\WhatsAppChat;
use App\Models\WhatsAppLabel;
use Illuminate\Database\Eloquent\Collection;

class LabelRepository
{
    /**
     * @return Collection<int, WhatsAppLabel>
     */
    public function all(User $user): Collection
    {
        return WhatsAppLabel::query()
            ->where('user_id', $user->id)
            ->orderBy('name')
            ->get();
    }

    /**
     * @param  array{name: string, color: string}  $attributes
     */
    public function create(User $user, array $attributes): WhatsAppLabel
    {
        return WhatsAppLabel::query()->create([
            ...$attributes,
            'user_id' => $user->id,
        ]);
    }

    /**
     * Make sure every default label exists for the user without touching
     * labels they already created, renamed, or deleted.
     *
     * @param  array<int, array{name: string, color: WhatsAppLabelColor}>  $labels
     */
    public function ensureForUser(User $user, array $labels): void
    {
        foreach ($labels as $label) {
            WhatsAppLabel::query()->firstOrCreate(
                ['user_id' => $user->id, 'name' => $label['name']],
                ['color' => $label['color']],
            );
        }
    }

    /**
     * @param  array{name: string, color: string}  $attributes
     */
    public function update(WhatsAppLabel $label, array $attributes): WhatsAppLabel
    {
        $label->update($attributes);

        return $label;
    }

    public function delete(WhatsAppLabel $label): void
    {
        $label->delete();
    }

    /**
     * @param  array<int, int>  $labelIds
     */
    public function syncForChat(User $user, WhatsAppChat $chat, array $labelIds): void
    {
        $ownedIds = WhatsAppLabel::query()
            ->where('user_id', $user->id)
            ->whereKey($labelIds)
            ->pluck('id')
            ->all();

        $chat->labels()->sync($ownedIds);
    }
}
