<?php

namespace Database\Factories;

use App\Enums\WhatsAppMessageDirection;
use App\Enums\WhatsAppMessageStatus;
use App\Models\WhatsAppChat;
use App\Models\WhatsAppMessage;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<WhatsAppMessage>
 */
class WhatsAppMessageFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'whatsapp_chat_id' => WhatsAppChat::factory(),
            'gowa_message_id' => fake()->unique()->uuid(),
            'direction' => WhatsAppMessageDirection::Incoming,
            'type' => 'text',
            'body' => fake()->sentence(),
            'media_path' => null,
            'media_filename' => null,
            'media_size' => null,
            'status' => WhatsAppMessageStatus::Delivered,
            'sent_at' => fake()->dateTimeBetween('-1 day'),
        ];
    }

    public function outgoing(): static
    {
        return $this->state(fn (): array => [
            'direction' => WhatsAppMessageDirection::Outgoing,
            'status' => WhatsAppMessageStatus::Sent,
        ]);
    }

    public function image(string $filename = 'photo.jpg'): static
    {
        return $this->state(fn (): array => [
            'type' => 'image',
            'body' => null,
            'media_filename' => $filename,
            'media_size' => 1024,
        ]);
    }

    public function document(string $filename = 'laporan.pdf'): static
    {
        return $this->state(fn (): array => [
            'type' => 'document',
            'body' => null,
            'media_filename' => $filename,
            'media_size' => 204800,
        ]);
    }

    public function pending(): static
    {
        return $this->state(fn (): array => [
            'direction' => WhatsAppMessageDirection::Outgoing,
            'gowa_message_id' => null,
            'status' => WhatsAppMessageStatus::Pending,
        ]);
    }
}
