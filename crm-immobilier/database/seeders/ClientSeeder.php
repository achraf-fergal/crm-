<?php

namespace Database\Seeders;

use App\Models\Client;
use App\Models\ClientField;
use App\Models\ClientSource;
use App\Models\PropertyType;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class ClientSeeder extends Seeder
{
    /**
     * Crée des prospects et clients de démonstration cohérents.
     */
    public function run(): void
    {
        $users = User::pluck('id');
        $commercialUsers = User::role(['Commercial', 'Administrateur', 'Super Administrateur'])->pluck('id');
        $defaultUser = $commercialUsers->first() ?? $users->first();

        $propertyTypes = PropertyType::all()->keyBy('name');
        $sources = ClientSource::all()->keyBy('slug');

        $clients = [
            [
                'first_name' => 'Ahmed',
                'last_name' => 'Benali',
                'phone' => '0612345678',
                'email' => 'ahmed.benali@example.com',
                'budget' => 850000,
                'property_type' => 'Appartement',
                'city' => 'Marrakech',
                'address' => 'Gueliz, Rue Mohammed V',
                'status' => 'prospect',
                'source' => 'Facebook',
                'notes' => 'Prospect intéressé par un appartement de standing à Gueliz.',
                'fields' => [
                    'profession' => 'Ingénieur',
                    'cin' => 'AB123456',
                    'nationalite' => 'Marocaine',
                    'date_naissance' => '1985-04-12',
                    'marie' => true,
                ],
            ],
            [
                'first_name' => 'Fatima',
                'last_name' => 'El Idrissi',
                'phone' => '0623456789',
                'email' => 'fatima.elidrissi@example.com',
                'budget' => 1200000,
                'property_type' => 'Villa',
                'city' => 'Casablanca',
                'address' => 'Maarif, Avenue Hassan II',
                'status' => 'client',
                'source' => 'Site Web',
                'notes' => 'Cliente confirmée, villa achetée via le projet Les Jardins.',
                'fields' => [
                    'profession' => 'Médecin',
                    'cin' => 'FI654321',
                    'nationalite' => 'Marocaine',
                    'date_naissance' => '1978-09-23',
                    'marie' => true,
                ],
            ],
            [
                'first_name' => 'Youssef',
                'last_name' => 'Alaoui',
                'phone' => '0634567890',
                'email' => 'youssef.alaoui@example.com',
                'budget' => 650000,
                'property_type' => 'Appartement',
                'city' => 'Agadir',
                'address' => 'Hay Salam, Rue 20 Août',
                'status' => 'prospect',
                'source' => 'Téléphone',
                'notes' => 'Prospect à relancer, budget serré.',
                'fields' => [
                    'profession' => 'Comptable',
                    'cin' => 'YA987654',
                    'nationalite' => 'Marocaine',
                    'date_naissance' => '1992-11-05',
                    'marie' => false,
                ],
            ],
            [
                'first_name' => 'Salma',
                'last_name' => 'Bennani',
                'phone' => '0645678901',
                'email' => 'salma.bennani@example.com',
                'budget' => 2300000,
                'property_type' => 'Villa',
                'city' => 'Rabat',
                'address' => 'Hay Riad, Quartier Administratif',
                'status' => 'client',
                'source' => 'Recommandation',
                'notes' => 'Cliente VIP, recherche une villa avec piscine.',
                'fields' => [
                    'profession' => 'Avocate',
                    'cin' => 'SB112233',
                    'nationalite' => 'Marocaine',
                    'date_naissance' => '1983-02-18',
                    'marie' => true,
                ],
            ],
            [
                'first_name' => 'Omar',
                'last_name' => 'Lahlou',
                'phone' => '0656789012',
                'email' => 'omar.lahlou@example.com',
                'budget' => 450000,
                'property_type' => 'Terrain',
                'city' => 'Essaouira',
                'address' => 'Centre-ville, Derb Laalouj',
                'status' => 'prospect',
                'source' => 'Agence partenaire',
                'notes' => 'Prospect cherche un terrain pour construction.',
                'fields' => [
                    'profession' => 'Architecte',
                    'cin' => 'OL445566',
                    'nationalite' => 'Marocaine',
                    'date_naissance' => '1989-07-30',
                    'marie' => false,
                ],
            ],
            [
                'first_name' => 'Nadia',
                'last_name' => 'Fassi',
                'phone' => '0667890123',
                'email' => 'nadia.fassi@example.com',
                'budget' => 980000,
                'property_type' => 'Duplex',
                'city' => 'Marrakech',
                'address' => 'Hivernage, Avenue Echouhada',
                'status' => 'prospect',
                'source' => 'WhatsApp',
                'notes' => 'Prospect intéressée par un duplex moderne.',
                'fields' => [
                    'profession' => 'Designer',
                    'cin' => 'NF778899',
                    'nationalite' => 'Marocaine',
                    'date_naissance' => '1995-12-03',
                    'marie' => false,
                ],
            ],
            [
                'first_name' => 'Hassan',
                'last_name' => 'Tazi',
                'phone' => '0678901234',
                'email' => 'hassan.tazi@example.com',
                'budget' => 1500000,
                'property_type' => 'Penthouse',
                'city' => 'Tanger',
                'address' => 'Boulevard Mohamed VI',
                'status' => 'prospect',
                'source' => 'Référence',
                'notes' => 'Cherche un penthouse avec vue sur mer.',
                'fields' => [
                    'profession' => 'Entrepreneur',
                    'cin' => 'HT334455',
                    'nationalite' => 'Marocaine',
                    'date_naissance' => '1980-06-14',
                    'marie' => true,
                ],
            ],
            [
                'first_name' => 'Khadija',
                'last_name' => 'Moussaoui',
                'phone' => '0689012345',
                'email' => 'khadija.moussaoui@example.com',
                'budget' => 750000,
                'property_type' => 'Studio',
                'city' => 'Fès',
                'address' => 'Ville Nouvelle, Avenue des FAR',
                'status' => 'client',
                'source' => 'Site Web',
                'notes' => 'A confirmé l\'achat d\'un studio pour investissement locatif.',
                'fields' => [
                    'profession' => 'Professeure',
                    'cin' => 'KM667788',
                    'nationalite' => 'Marocaine',
                    'date_naissance' => '1975-03-28',
                    'marie' => false,
                ],
            ],
        ];

        foreach ($clients as $index => $data) {
            $source = $sources->get(Str::slug($data['source']));
            $propertyType = $propertyTypes->get($data['property_type']);

            $client = Client::updateOrCreate(
                ['email' => $data['email']],
                [
                    'reference' => 'CLI-'.str_pad($index + 1, 6, '0', STR_PAD_LEFT),
                    'first_name' => $data['first_name'],
                    'last_name' => $data['last_name'],
                    'phone' => $data['phone'],
                    'budget' => $data['budget'],
                    'property_type_id' => $propertyType?->id,
                    'client_source_id' => $source?->id,
                    'city' => $data['city'],
                    'address' => $data['address'],
                    'status' => $data['status'],
                    'is_active' => true,
                    'source' => $data['source'],
                    'notes' => $data['notes'],
                    'assigned_to' => $commercialUsers->random(),
                    'created_by' => $defaultUser,
                ]
            );

            $this->seedFieldValues($client, $data['fields'] ?? []);
        }
    }

    /**
     * Crée les valeurs des champs personnalisés pour un client.
     */
    private function seedFieldValues(Client $client, array $fields): void
    {
        $clientFields = ClientField::where('status', true)->get()->keyBy('slug');

        foreach ($fields as $slug => $value) {
            $field = $clientFields->get($slug);

            if (! $field) {
                continue;
            }

            $client->fieldValues()->updateOrCreate(
                ['client_field_id' => $field->id],
                ['value' => is_bool($value) ? ($value ? '1' : '0') : (string) $value]
            );
        }
    }
}
