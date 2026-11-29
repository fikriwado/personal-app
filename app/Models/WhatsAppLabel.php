<?php

namespace App\Models;

use App\Enums\WhatsAppLabelColor;
use App\Models\Concerns\ScopedToAuthenticatedUser;
use Database\Factories\WhatsAppLabelFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int|null $user_id
 * @property string $name
 * @property WhatsAppLabelColor $color
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['user_id', 'name', 'color'])]
class WhatsAppLabel extends Model
{
    /** @use HasFactory<WhatsAppLabelFactory> */
    use HasFactory, ScopedToAuthenticatedUser;

    protected $table = 'whatsapp_labels';

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'color' => WhatsAppLabelColor::class,
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return BelongsToMany<WhatsAppChat, $this>
     */
    public function chats(): BelongsToMany
    {
        return $this->belongsToMany(WhatsAppChat::class, 'whatsapp_chat_label', 'whatsapp_label_id', 'whatsapp_chat_id')
            ->withTimestamps();
    }
}
