<?php

namespace Database\Seeders;

use App\Models\Phase;
use App\Models\Property;
use App\Models\PropertyStatus;
use App\Models\PropertyType;
use Illuminate\Database\Seeder;

class PropertySeeder extends Seeder
{
    /**
     * Crée des biens de démonstration cohérents avec les types et statuts.
     */
    public function run(): void
    {
        $phaseA = Phase::where('reference', 'TR-001')->first();
        $phaseB = Phase::where('reference', 'TR-002')->first();
        $phaseC = Phase::where('reference', 'TR-003')->first();
        $phaseD = Phase::where('reference', 'TR-004')->first();
        $phaseE = Phase::where('reference', 'TR-005')->first();
        $phaseF = Phase::where('reference', 'TR-006')->first();

        $types = PropertyType::all()->keyBy('name');

        $availableStatusId = PropertyStatus::where('code', 'available')->value('id');
        $reservedStatusId = PropertyStatus::where('code', 'reserved')->value('id');
        $soldStatusId = PropertyStatus::where('code', 'sold')->value('id');
        $negotiationStatusId = PropertyStatus::where('code', 'negotiation')->value('id');

        $properties = [
            [
                'reference' => 'BIEN-001',
                'phase' => 'TR-001',
                'type' => 'Appartement',
                'status' => 'available',
                'title' => 'Appartement A101',
                'description' => 'Bel appartement de standing avec terrasse, situé au 3ème étage.',
                'surface' => 95,
                'price' => 850000,
                'fields' => [
                    'Surface terrasse' => 18,
                    'Étage' => 3,
                    'Nombre de chambres' => 2,
                    'Nombre de salles de bain' => 1,
                    'Balcon' => true,
                ],
            ],
            [
                'reference' => 'BIEN-002',
                'phase' => 'TR-001',
                'type' => 'Appartement',
                'status' => 'reserved',
                'title' => 'Appartement A102',
                'description' => 'Appartement lumineux avec balcon et vue sur la piscine.',
                'surface' => 110,
                'price' => 980000,
                'fields' => [
                    'Surface terrasse' => 25,
                    'Étage' => 5,
                    'Nombre de chambres' => 3,
                    'Nombre de salles de bain' => 2,
                    'Balcon' => true,
                ],
            ],
            [
                'reference' => 'BIEN-003',
                'phase' => 'TR-002',
                'type' => 'Villa',
                'status' => 'available',
                'title' => 'Villa V01',
                'description' => 'Villa moderne isolée avec jardin et piscine privée.',
                'surface' => 320,
                'price' => 3900000,
                'fields' => [
                    'Type villa' => 'Isolée',
                    'Piscine' => true,
                    'Jardin' => true,
                    'Garage' => true,
                    'Nombre d\'étages' => 2,
                ],
            ],
            [
                'reference' => 'BIEN-004',
                'phase' => 'TR-002',
                'type' => 'Villa',
                'status' => 'sold',
                'title' => 'Villa V02',
                'description' => 'Villa en bande avec jardin, idéale pour famille.',
                'surface' => 280,
                'price' => 3200000,
                'fields' => [
                    'Type villa' => 'En bande',
                    'Piscine' => false,
                    'Jardin' => true,
                    'Garage' => true,
                    'Nombre d\'étages' => 2,
                ],
            ],
            [
                'reference' => 'BIEN-005',
                'phase' => 'TR-001',
                'type' => 'Studio',
                'status' => 'available',
                'title' => 'Studio S201',
                'description' => 'Studio meublé au 2ème étage, parfait pour investissement locatif.',
                'surface' => 45,
                'price' => 420000,
                'fields' => [
                    'Meublé' => true,
                    'Étage' => 2,
                ],
            ],
            [
                'reference' => 'BIEN-006',
                'phase' => 'TR-003',
                'type' => 'Duplex',
                'status' => 'negotiation',
                'title' => 'Duplex D301',
                'description' => 'Duplex contemporain avec terrasse privative.',
                'surface' => 165,
                'price' => 1450000,
                'fields' => [
                    'Nombre d\'étages' => 2,
                    'Terrasse' => true,
                ],
            ],
            [
                'reference' => 'BIEN-007',
                'phase' => 'TR-003',
                'type' => 'Penthouse',
                'status' => 'available',
                'title' => 'Penthouse P501',
                'description' => 'Penthouse d\'exception avec vue panoramique et piscine privée.',
                'surface' => 210,
                'price' => 2800000,
                'fields' => [
                    'Surface terrasse' => 80,
                    'Piscine privée' => true,
                    'Vue panoramique' => true,
                ],
            ],
            [
                'reference' => 'BIEN-008',
                'phase' => 'TR-004',
                'type' => 'Terrain',
                'status' => 'available',
                'title' => 'Terrain T401',
                'description' => 'Terrain constructible avec belle façade.',
                'surface' => 500,
                'price' => 1200000,
                'fields' => [
                    'Façade' => 18.5,
                    'Zone' => 'Résidentielle',
                    'Constructible' => true,
                ],
            ],
            [
                'reference' => 'BIEN-009',
                'phase' => 'TR-003',
                'type' => 'Bureau',
                'status' => 'available',
                'title' => 'Bureau B101',
                'description' => 'Bureau au 1er étage avec ascenseur et 3 bureaux cloisonnés.',
                'surface' => 85,
                'price' => 950000,
                'fields' => [
                    'Étage' => 1,
                    'Ascenseur' => true,
                    'Nombre de bureaux' => 3,
                ],
            ],
            [
                'reference' => 'BIEN-010',
                'phase' => 'TR-004',
                'type' => 'Local commercial',
                'status' => 'available',
                'title' => 'Local Commercial C101',
                'description' => 'Local commercial avec vitrine et réserve.',
                'surface' => 120,
                'price' => 1800000,
                'fields' => [
                    'Vitrine' => true,
                    'Réserve' => true,
                    'Façade' => 8.0,
                ],
            ],
            [
                'reference' => 'BIEN-011',
                'phase' => 'TR-001',
                'type' => 'Maison',
                'status' => 'available',
                'title' => 'Maison M101',
                'description' => 'Maison individuelle avec jardin et garage.',
                'surface' => 180,
                'price' => 1350000,
                'fields' => [
                    'Jardin' => true,
                    'Garage' => true,
                    'Nombre d\'étages' => 2,
                ],
            ],
            [
                'reference' => 'BIEN-012',
                'phase' => 'TR-003',
                'type' => 'Magasin',
                'status' => 'available',
                'title' => 'Magasin MG101',
                'description' => 'Magasin avec grande vitrine et surface de stockage.',
                'surface' => 150,
                'price' => 2100000,
                'fields' => [
                    'Vitrine' => true,
                    'Surface stockage' => 45.0,
                ],
            ],
            [
                'reference' => 'BIEN-013',
                'phase' => 'TR-005',
                'type' => 'Penthouse',
                'status' => 'available',
                'title' => 'Penthouse Vue Mer P201',
                'description' => 'Penthouse avec vue imprenable sur la mer de Tanger.',
                'surface' => 240,
                'price' => 3500000,
                'fields' => [
                    'Surface terrasse' => 120.0,
                    'Piscine privée' => true,
                    'Vue panoramique' => true,
                ],
            ],
            [
                'reference' => 'BIEN-014',
                'phase' => 'TR-006',
                'type' => 'Villa',
                'status' => 'available',
                'title' => 'Villa Jardin V301',
                'description' => 'Villa avec jardin paysager et accès piscine commune.',
                'surface' => 300,
                'price' => 4200000,
                'fields' => [
                    'Type villa' => 'Jumelée',
                    'Piscine' => false,
                    'Jardin' => true,
                    'Garage' => true,
                    'Nombre d\'étages' => 2,
                ],
            ],
            [
                'reference' => 'BIEN-015',
                'phase' => 'TR-005',
                'type' => 'Appartement',
                'status' => 'available',
                'title' => 'Appartement A501',
                'description' => 'Appartement avec balcon vue mer, 5ème étage.',
                'surface' => 105,
                'price' => 1100000,
                'fields' => [
                    'Surface terrasse' => 22.0,
                    'Étage' => 5,
                    'Nombre de chambres' => 3,
                    'Nombre de salles de bain' => 2,
                    'Balcon' => true,
                ],
            ],
        ];

        $statusMap = [
            'available' => $availableStatusId,
            'reserved' => $reservedStatusId,
            'sold' => $soldStatusId,
            'negotiation' => $negotiationStatusId,
        ];

        $featuredReferences = ['BIEN-001', 'BIEN-003', 'BIEN-007', 'BIEN-013'];

        foreach ($properties as $data) {
            $phase = match ($data['phase']) {
                'TR-001' => $phaseA,
                'TR-002' => $phaseB,
                'TR-003' => $phaseC,
                'TR-004' => $phaseD,
                'TR-005' => $phaseE,
                'TR-006' => $phaseF,
                default => null,
            };

            $type = $types->get($data['type']);
            $statusId = $statusMap[$data['status']] ?? $availableStatusId;

            if (! $phase || ! $type || ! $statusId) {
                continue;
            }

            Property::updateOrCreate(
                ['reference' => $data['reference']],
                [
                    'phase_id' => $phase->id,
                    'property_type_id' => $type->id,
                    'property_status_id' => $statusId,
                    'title' => $data['title'],
                    'description' => $data['description'],
                    'surface' => $data['surface'],
                    'price' => $data['price'],
                    'dynamic_fields' => $data['fields'],
                    'is_published' => true,
                    'published_at' => now(),
                    'is_featured' => in_array($data['reference'], $featuredReferences),
                ]
            );
        }
    }
}
