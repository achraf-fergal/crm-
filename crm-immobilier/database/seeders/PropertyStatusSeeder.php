<?php

namespace Database\Seeders;

use App\Models\PropertyStatus;
use Illuminate\Database\Seeder;

class PropertyStatusSeeder extends Seeder
{
    public function run(): void
    {
        $statuses = [
            [
                'code' => 'available',
                'name' => 'Disponible',
                'color' => '#059669',
                'icon' => 'ri-check-line',
                'sort_order' => 1,
                'is_default' => true,
                'active' => true,
            ],
            [
                'code' => 'reserved',
                'name' => 'Réservé',
                'color' => '#D97706',
                'icon' => 'ri-lock-line',
                'sort_order' => 2,
                'is_default' => false,
                'active' => true,
            ],
            [
                'code' => 'sold',
                'name' => 'Vendu',
                'color' => '#DC2626',
                'icon' => 'ri-exchange-dollar-line',
                'sort_order' => 3,
                'is_default' => false,
                'active' => true,
            ],
            [
                'code' => 'negotiation',
                'name' => 'En négociation',
                'color' => '#2563EB',
                'icon' => 'ri-discuss-line',
                'sort_order' => 4,
                'is_default' => false,
                'active' => true,
            ],
            [
                'code' => 'under_contract',
                'name' => 'Sous compromis',
                'color' => '#7C3AED',
                'icon' => 'ri-file-text-line',
                'sort_order' => 5,
                'is_default' => false,
                'active' => true,
            ],
            [
                'code' => 'pending',
                'name' => 'En attente',
                'color' => '#6B7280',
                'icon' => 'ri-time-line',
                'sort_order' => 6,
                'is_default' => false,
                'active' => true,
            ],
            [
                'code' => 'to_renovate',
                'name' => 'À rénover',
                'color' => '#92400E',
                'icon' => 'ri-hammer-line',
                'sort_order' => 7,
                'is_default' => false,
                'active' => true,
            ],
            [
                'code' => 'rented',
                'name' => 'Loué',
                'color' => '#0891B2',
                'icon' => 'ri-key-line',
                'sort_order' => 8,
                'is_default' => false,
                'active' => true,
            ],
        ];

        foreach ($statuses as $status) {
            PropertyStatus::firstOrCreate(
                ['code' => $status['code']],
                $status
            );
        }

        // Sécurité : s'assurer qu'un et un seul statut est défini par défaut.
        if (PropertyStatus::where('is_default', true)->count() !== 1) {
            PropertyStatus::where('code', 'available')->update(['is_default' => true]);
            PropertyStatus::where('code', '!=', 'available')->update(['is_default' => false]);
        }
    }
}
