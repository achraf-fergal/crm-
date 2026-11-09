<?php

namespace Database\Seeders;

use App\Models\PropertyType;
use Illuminate\Database\Seeder;

class PropertyTypeSeeder extends Seeder
{
    public function run(): void
    {
        $types = [

            [
                'name' => 'Appartement',
                'description' => 'Appartement',
                'fields' => [
                    'Surface terrasse' => 'decimal',
                    'Étage' => 'integer',
                    'Nombre de chambres' => 'integer',
                    'Nombre de salles de bain' => 'integer',
                    'Balcon' => 'boolean',
                ],
                'status' => true,
            ],

            [
                'name' => 'Villa',
                'description' => 'Villa',
                'fields' => [
                    'Type villa' => 'text',
                    'Piscine' => 'boolean',
                    'Jardin' => 'boolean',
                    'Garage' => 'boolean',
                    'Nombre d’étages' => 'integer',
                ],
                'status' => true,
            ],

            [
                'name' => 'Maison',
                'description' => 'Maison individuelle',
                'fields' => [
                    'Jardin' => 'boolean',
                    'Garage' => 'boolean',
                    'Nombre d’étages' => 'integer',
                ],
                'status' => true,
            ],

            [
                'name' => 'Studio',
                'description' => 'Studio',
                'fields' => [
                    'Meublé' => 'boolean',
                    'Étage' => 'integer',
                ],
                'status' => true,
            ],

            [
                'name' => 'Duplex',
                'description' => 'Duplex',
                'fields' => [
                    'Nombre d’étages' => 'integer',
                    'Terrasse' => 'boolean',
                ],
                'status' => true,
            ],

            [
                'name' => 'Penthouse',
                'description' => 'Penthouse',
                'fields' => [
                    'Surface terrasse' => 'decimal',
                    'Piscine privée' => 'boolean',
                    'Vue panoramique' => 'boolean',
                ],
                'status' => true,
            ],

            [
                'name' => 'Terrain',
                'description' => 'Terrain',
                'fields' => [
                    'Façade' => 'decimal',
                    'Zone' => 'text',
                    'Constructible' => 'boolean',
                ],
                'status' => true,
            ],

            [
                'name' => 'Bureau',
                'description' => 'Bureau',
                'fields' => [
                    'Étage' => 'integer',
                    'Ascenseur' => 'boolean',
                    'Nombre de bureaux' => 'integer',
                ],
                'status' => true,
            ],

            [
                'name' => 'Local commercial',
                'description' => 'Local commercial',
                'fields' => [
                    'Vitrine' => 'boolean',
                    'Réserve' => 'boolean',
                    'Façade' => 'decimal',
                ],
                'status' => true,
            ],

            [
                'name' => 'Magasin',
                'description' => 'Magasin',
                'fields' => [
                    'Vitrine' => 'boolean',
                    'Surface stockage' => 'decimal',
                ],
                'status' => true,
            ],

            [
                'name' => 'Entrepôt',
                'description' => 'Entrepôt',
                'fields' => [
                    'Hauteur plafond' => 'decimal',
                    'Quai de chargement' => 'boolean',
                    'Surface stockage' => 'decimal',
                ],
                'status' => true,
            ],

        ];

        foreach ($types as $type) {

            PropertyType::updateOrCreate(

                [
                    'name' => $type['name'],
                ],

                $type

            );

        }
    }
}
