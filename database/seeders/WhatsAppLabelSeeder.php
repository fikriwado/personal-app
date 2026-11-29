<?php

namespace Database\Seeders;

use App\Models\User;
use App\Services\WhatsApp\LabelService;
use Illuminate\Database\Seeder;

class WhatsAppLabelSeeder extends Seeder
{
    public function run(LabelService $labels): void
    {
        User::query()->each(
            fn (User $user) => $labels->ensureDefaultsForUser($user),
        );
    }
}
