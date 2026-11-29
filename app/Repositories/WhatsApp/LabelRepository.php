<?php

namespace App\Repositories\WhatsApp;

use App\Enums\WhatsAppLabelColor;
use App\Models\WhatsAppChat;
use App\Models\WhatsAppLabel;
use Illuminate\Database\Eloquent\Collection;

class LabelRepository
{
    /**
     * @return Collection<int, WhatsAppLabel>
     */
    public function all(): Collection
    {
        return WhatsAppLabel::query()->orderBy('name')->get();
    }

    /**
     * @param  array{name: string, color: string}  $attributes
     */
    public function create(array $attributes): WhatsAppLabel
    {
        return WhatsAppLabel::query()->create($attributes);
    }

    /**
     * Make sure every default label exists without touching labels the user
     * already created, renamed, or deleted.
     *
     * @param  array<int, array{name: string, color: WhatsAppLabelColor}>  $labels
     */
    public function ensure(array $labels): void
    {
        foreach ($labels as $label) {
            WhatsAppLabel::query()->firstOrCreate(
                ['name' => $label['name']],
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
    public function syncForChat(WhatsAppChat $chat, array $labelIds): void
    {
        $chat->labels()->sync($labelIds);
    }
}
