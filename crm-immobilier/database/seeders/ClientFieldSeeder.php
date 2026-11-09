<?php

namespace Database\Seeders;

use App\Models\ClientField;
use Illuminate\Database\Seeder;

class ClientFieldSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {

        ClientField::updateOrCreate(
            ['slug' => 'profession'],
            [
                'name' => 'Profession',
                'type' => 'text',
                'required' => false,
                'status' => true,
                'sort_order' => 1,
                'options' => null,
            ]
        );

        ClientField::updateOrCreate(
            ['slug' => 'cin'],
            [
                'name' => 'CIN',
                'type' => 'text',
                'required' => true,
                'status' => true,
                'sort_order' => 2,
                'options' => null,
            ]
        );

        ClientField::updateOrCreate(
            ['slug' => 'nationalite'],
            [
                'name' => 'Nationalité',
                'type' => 'text',
                'required' => false,
                'status' => true,
                'sort_order' => 3,
                'options' => null,
            ]
        );

        ClientField::updateOrCreate(
            ['slug' => 'source_prospect'],
            [
                'name' => 'Source du prospect',
                'type' => 'select',
                'required' => false,
                'status' => true,
                'sort_order' => 4,
                'options' => [
                    'Facebook',
                    'Instagram',
                    'Google',
                    'Site Web',
                    'Téléphone',
                    'Recommandation',
                ],
            ]
        );

        ClientField::updateOrCreate(
            ['slug' => 'date_naissance'],
            [
                'name' => 'Date de naissance',
                'type' => 'date',
                'required' => false,
                'status' => true,
                'sort_order' => 5,
                'options' => null,
            ]
        );

        ClientField::updateOrCreate(
            ['slug' => 'marie'],
            [
                'name' => 'Marié',
                'type' => 'checkbox',
                'required' => false,
                'status' => true,
                'sort_order' => 6,
                'options' => null,
            ]
        );
    }
}
