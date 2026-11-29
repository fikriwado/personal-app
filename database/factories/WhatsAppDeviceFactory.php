<?php

namespace Database\Factories;

use App\Enums\WhatsAppDeviceStatus;
use App\Models\WhatsAppDevice;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Auth;

/**
 * @extends Factory<WhatsAppDevice>
 */
class WhatsAppDeviceFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => Auth::id(),
            'gowa_device_id' => fake()->unique()->slug(2),
            'name' => fake()->randomElement(['Pribadi', 'Kantor', 'Jualan']),
            'phone_number' => fake()->unique()->numerify('+628##########'),
            'status' => WhatsAppDeviceStatus::Connected,
            'last_connected_at' => now(),
        ];
    }

    public function disconnected(): static
    {
        return $this->state(fn (): array => [
            'status' => WhatsAppDeviceStatus::Disconnected,
            'phone_number' => null,
            'last_connected_at' => null,
        ]);
    }

    public function pairing(): static
    {
        return $this->state(fn (): array => [
            'status' => WhatsAppDeviceStatus::Pairing,
            'phone_number' => null,
            'last_connected_at' => null,
        ]);
    }
}
