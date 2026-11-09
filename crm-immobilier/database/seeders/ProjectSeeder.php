<?php

namespace Database\Seeders;

use App\Models\Project;
use Illuminate\Database\Seeder;

class ProjectSeeder extends Seeder
{
    /**
     * Crée des projets immobiliers de démonstration.
     */
    public function run(): void
    {
        $projects = [
            [
                'reference' => 'PRJ-001',
                'label' => 'Résidence Al Andalous',
                'opening_date' => '2024-03-15',
                'address' => 'Boulevard Mohammed VI',
                'city' => 'Marrakech',
                'description' => 'Projet immobilier résidentiel haut standing avec villas et appartements.',
                'status' => true,
                'is_published' => true,
                'published_at' => now(),
                'is_featured' => true,
            ],
            [
                'reference' => 'PRJ-002',
                'label' => 'Résidence Les Jardins',
                'opening_date' => '2024-06-01',
                'address' => 'Hay Hassani',
                'city' => 'Casablanca',
                'description' => 'Projet de logements modernes proche des commodités et écoles.',
                'status' => true,
                'is_published' => true,
                'published_at' => now(),
                'is_featured' => true,
            ],
            [
                'reference' => 'PRJ-003',
                'label' => 'Les Orangers de Tanger',
                'opening_date' => '2025-01-10',
                'address' => 'Route de Malabata',
                'city' => 'Tanger',
                'description' => 'Résidence avec vue sur mer comprenant duplex et penthouse.',
                'status' => true,
                'is_published' => true,
                'published_at' => now(),
                'is_featured' => true,
            ],
        ];

        foreach ($projects as $project) {
            Project::updateOrCreate(
                ['reference' => $project['reference']],
                $project
            );
        }
    }
}
