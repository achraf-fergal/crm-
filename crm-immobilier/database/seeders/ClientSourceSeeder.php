<?php

namespace Database\Seeders;

use App\Models\ClientSource;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class ClientSourceSeeder extends Seeder
{
    public function run(): void
    {
        $sources = [
            ['name' => 'Site Web', 'color' => '#3B82F6', 'sort_order' => 1],
            ['name' => 'Facebook', 'color' => '#1877F2', 'sort_order' => 2],
            ['name' => 'Instagram', 'color' => '#E1306C', 'sort_order' => 3],
            ['name' => 'WhatsApp', 'color' => '#25D366', 'sort_order' => 4],
            ['name' => 'Téléphone', 'color' => '#F59E0B', 'sort_order' => 5],
            ['name' => 'Référence', 'color' => '#8B5CF6', 'sort_order' => 6],
            ['name' => 'Recommandation', 'color' => '#EC4899', 'sort_order' => 7],
            ['name' => 'Agence partenaire', 'color' => '#10B981', 'sort_order' => 8],
            ['name' => 'Portail public', 'color' => '#2563EB', 'sort_order' => 9],
        ];

        foreach ($sources as $source) {
            ClientSource::firstOrCreate(
                ['slug' => Str::slug($source['name'])],
                $source
            );
        }
    }
}
