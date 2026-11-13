<?php

namespace Database\Seeders;

use App\Models\Phase;
use App\Models\Property;
use App\Models\PropertyStatus;
use App\Models\PropertyType;
use Illuminate\Database\Seeder;

class MouzouneSamplePropertiesSeeder extends Seeder
{
    /**
     * Crée ou met à jour 3 biens échantillons correspondant exactement à la Maquette Mouzoune.
     */
    public function run(): void
    {
        $phase = Phase::first() ?? Phase::create([
            'project_id' => 1,
            'reference'  => 'TR-001',
            'name'       => 'Tranche A',
            'status'     => true,
        ]);

        $typeAppart = PropertyType::where('name', 'like', '%Appart%')->first()
            ?? PropertyType::first();

        $statusAvailable = PropertyStatus::where('code', 'available')->first();

        $samples = [
            [
                'reference'          => 'I1A01',
                'maquette_reference' => 'I1A01',
                'title'              => 'Appartement I1A01 (F2 - RDC)',
                'description'        => 'Appartement F2 au RDC - Résidence Mouzoune.',
                'phase_id'           => $phase->id,
                'property_type_id'   => $typeAppart->id,
                'property_status_id' => $statusAvailable->id,
                'surface'            => 37,
                'price'              => 450000,
                'dynamic_fields'     => [
                    'Étage'            => 0,
                    'Surface terrasse' => 4,
                    'Immeuble'         => 1,
                    'Typologie'        => 'F2',
                ],
                'is_published'       => true,
            ],
            [
                'reference'          => 'I1A02',
                'maquette_reference' => 'I1A02',
                'title'              => 'Appartement I1A02 (F4 - RDC)',
                'description'        => 'Grand appartement F4 au RDC avec terrasse - Résidence Mouzoune.',
                'phase_id'           => $phase->id,
                'property_type_id'   => $typeAppart->id,
                'property_status_id' => $statusAvailable->id,
                'surface'            => 103,
                'price'              => 950000,
                'dynamic_fields'     => [
                    'Étage'            => 0,
                    'Surface terrasse' => 28,
                    'Immeuble'         => 1,
                    'Typologie'        => 'F4',
                ],
                'is_published'       => true,
            ],
            [
                'reference'          => 'I1M01',
                'maquette_reference' => 'I1M01',
                'title'              => 'Magasin I1M01 (RDC)',
                'description'        => 'Local commercial au rez-de-chaussée - Résidence Mouzoune.',
                'phase_id'           => $phase->id,
                'property_type_id'   => $typeAppart->id,
                'property_status_id' => $statusAvailable->id,
                'surface'            => 30,
                'price'              => 600000,
                'dynamic_fields'     => [
                    'Étage'     => 0,
                    'Immeuble'  => 1,
                    'Typologie' => 'MAG',
                ],
                'is_published'       => true,
            ],
        ];

        foreach ($samples as $item) {
            Property::updateOrCreate(
                ['reference' => $item['reference']],
                $item
            );
        }
    }
}
