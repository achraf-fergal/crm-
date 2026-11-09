<?php

namespace Database\Seeders;

use App\Models\Phase;
use App\Models\Project;
use Illuminate\Database\Seeder;

class PhaseSeeder extends Seeder
{
    /**
     * Crée des tranches de démonstration liées aux projets.
     */
    public function run(): void
    {
        $phases = [
            ['project' => 'PRJ-001', 'reference' => 'TR-001', 'name' => 'Tranche A', 'description' => 'Première tranche du projet Al Andalous.', 'status' => true, 'is_published' => true, 'published_at' => now()],
            ['project' => 'PRJ-001', 'reference' => 'TR-002', 'name' => 'Tranche B', 'description' => 'Deuxième tranche avec villas et jardins.', 'status' => true, 'is_published' => true, 'published_at' => now()],
            ['project' => 'PRJ-002', 'reference' => 'TR-003', 'name' => 'Tranche 1', 'description' => 'Première tranche de la résidence Les Jardins.', 'status' => true, 'is_published' => true, 'published_at' => now()],
            ['project' => 'PRJ-002', 'reference' => 'TR-004', 'name' => 'Tranche 2', 'description' => 'Deuxième tranche commerciale et bureaux.', 'status' => false, 'is_published' => false, 'published_at' => null],
            ['project' => 'PRJ-003', 'reference' => 'TR-005', 'name' => 'Tranche Mer', 'description' => 'Tranche avec vue panoramique sur la mer.', 'status' => true, 'is_published' => true, 'published_at' => now()],
            ['project' => 'PRJ-003', 'reference' => 'TR-006', 'name' => 'Tranche Jardin', 'description' => 'Tranche avec espaces verts et piscine commune.', 'status' => true, 'is_published' => true, 'published_at' => now()],
        ];

        foreach ($phases as $phase) {
            $project = Project::where('reference', $phase['project'])->first();

            if (! $project) {
                continue;
            }

            Phase::updateOrCreate(
                ['reference' => $phase['reference']],
                [
                    'project_id' => $project->id,
                    'name' => $phase['name'],
                    'description' => $phase['description'],
                    'status' => $phase['status'],
                    'is_published' => $phase['is_published'] ?? false,
                    'published_at' => $phase['published_at'] ?? null,
                ]
            );
        }
    }
}
