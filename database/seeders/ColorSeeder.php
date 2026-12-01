<?php

namespace Database\Seeders;

use App\Models\Color;
use Illuminate\Database\Seeder;

class ColorSeeder extends Seeder
{
    /**
     * Seed the catalog colors.
     */
    public function run(): void
    {
        $colors = [
            'Black' => '#000000',
            'White' => '#FFFFFF',
            'Navy' => '#1B2A4A',
            'Beige' => '#D9C7A7',
            'Red' => '#C62828',
            'Green' => '#2E7D32',
            'Blue' => '#1565C0',
            'Grey' => '#757575',
            'Brown' => '#6D4C41',
            'Pink' => '#EC407A',
        ];

        foreach ($colors as $name => $hex) {
            Color::query()->updateOrCreate(['name' => $name], ['hex' => $hex]);
        }
    }
}
