<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Setting;

class SettingSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Ensure the Maquette API base URL setting exists with a sensible default.
        Setting::setValue(
            'maquette_api_base_url',
            env('MAQUETTE_API_BASE_URL', 'http://127.0.0.1:9001/api'),
            [
                'type'  => 'string',
                'group' => 'maquette',
                'label' => 'Maquette API Base URL',
                'description' => 'Base URL for the Maquette API used by the application.',
            ]
        );
    }
}
