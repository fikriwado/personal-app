<?php

namespace Database\Factories;

use App\Models\WhatsAppWebhookEvent;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<WhatsAppWebhookEvent>
 */
class WhatsAppWebhookEventFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'gowa_device_id' => fake()->slug(2),
            'event' => 'message',
            'dedupe_key' => fake()->unique()->uuid(),
            'payload' => ['event' => 'message', 'payload' => []],
            'processed_at' => null,
        ];
    }

    public function processed(): static
    {
        return $this->state(fn (): array => [
            'processed_at' => now(),
        ]);
    }
}
