<?php

namespace Database\Seeders;

use App\Enums\WhatsAppLabelColor;
use App\Services\WhatsApp\LabelService;
use Illuminate\Database\Seeder;

class WhatsAppLabelSeeder extends Seeder
{
    /**
     * Labels every fresh install starts with. Users can rename or delete them.
     *
     * @var array<int, array{name: string, color: WhatsAppLabelColor}>
     */
    public const Defaults = [
        ['name' => 'Mendesak', 'color' => WhatsAppLabelColor::Red],
        ['name' => 'Sedang', 'color' => WhatsAppLabelColor::Amber],
        ['name' => 'Biasa', 'color' => WhatsAppLabelColor::Blue],
    ];

    public function run(LabelService $labels): void
    {
        $labels->ensureDefaults(self::Defaults);
    }
}
