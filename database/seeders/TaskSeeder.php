<?php

namespace Database\Seeders;

use App\Models\Appointment;
use App\Models\Client;
use App\Models\Property;
use App\Models\Task;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Database\Seeder;

class TaskSeeder extends Seeder
{
    public function run(): void
    {
        $users = User::all();

        if ($users->count() < 2) {
            return;
        }

        $clients = Client::all();
        $properties = Property::all();
        $transactions = Transaction::all();
        $appointments = Appointment::all();

        $priorities = ['faible', 'normale', 'haute', 'urgente'];
        $statuses = ['à faire', 'en cours', 'terminée', 'annulée'];

        $tasks = [
            ['title' => 'Contacter Ahmed pour signature contrat', 'priority' => 'haute'],
            ['title' => 'Préparer le contrat de vente', 'priority' => 'haute'],
            ['title' => 'Vérifier les documents du bien', 'priority' => 'normale'],
            ['title' => 'Programmer une visite', 'priority' => 'normale'],
            ['title' => 'Relancer le client sur l’offre', 'priority' => 'urgente'],
            ['title' => 'Envoyer l’email de confirmation', 'priority' => 'faible'],
            ['title' => 'Mettre à jour les photos du bien', 'priority' => 'faible'],
            ['title' => 'Finaliser la fiche transaction', 'priority' => 'haute'],
            ['title' => 'Appeler le propriétaire', 'priority' => 'normale'],
            ['title' => 'Rappeler le client après visite', 'priority' => 'normale'],
        ];

        foreach ($tasks as $index => $taskData) {
            $status = $statuses[array_rand($statuses)];
            $dueDate = now()->addDays(rand(-5, 14));

            $taskable = null;

            if ($clients->isNotEmpty() && rand(1, 100) <= 40) {
                $taskable = $clients->random();
            } elseif ($properties->isNotEmpty() && rand(1, 100) <= 40) {
                $taskable = $properties->random();
            } elseif ($transactions->isNotEmpty() && rand(1, 100) <= 30) {
                $taskable = $transactions->random();
            } elseif ($appointments->isNotEmpty() && rand(1, 100) <= 20) {
                $taskable = $appointments->random();
            }

            Task::create([
                'reference' => Task::generateReference(),
                'title' => $taskData['title'],
                'description' => 'Tâche générée automatiquement pour démonstration.',
                'status' => $status,
                'priority' => $taskData['priority'] ?? $priorities[array_rand($priorities)],
                'due_date' => $dueDate,
                'completed_at' => $status === 'terminée' ? now()->subDays(rand(0, 3)) : null,
                'assigned_to' => $users->random()->id,
                'created_by' => $users->random()->id,
                'taskable_type' => $taskable ? get_class($taskable) : null,
                'taskable_id' => $taskable?->id,
            ]);
        }
    }
}
