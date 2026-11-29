<?php

namespace Database\Factories;

use App\Models\WhatsAppChat;
use App\Models\WhatsAppDevice;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<WhatsAppChat>
 */
class WhatsAppChatFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $lastMessageAt = fake()->dateTimeBetween('-7 days');

        return [
            'whatsapp_device_id' => WhatsAppDevice::factory(),
            'jid' => fake()->unique()->numerify('628##########@s.whatsapp.net'),
            'name' => fake()->name(),
            'is_group' => false,
            'unread_count' => fake()->numberBetween(0, 9),
            'last_message_preview' => fake()->sentence(4),
            'last_message_at' => $lastMessageAt,
        ];
    }

    public function group(): static
    {
        return $this->state(fn (): array => [
            'jid' => fake()->unique()->numerify('120363##########@g.us'),
            'is_group' => true,
        ]);
    }
}
