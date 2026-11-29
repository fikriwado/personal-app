<?php

namespace Database\Factories;

use App\Enums\WhatsAppLabelColor;
use App\Models\WhatsAppLabel;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Auth;

/**
 * @extends Factory<WhatsAppLabel>
 */
class WhatsAppLabelFactory extends Factory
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
            'name' => fake()->unique()->word(),
            'color' => fake()->randomElement(WhatsAppLabelColor::cases()),
        ];
    }
}
