<?php

namespace Database\Seeders;

use App\Models\Appointment;
use App\Models\VisitReport;
use Illuminate\Database\Seeder;

class VisitReportSeeder extends Seeder
{
    public function run(): void
    {
        // On ne prend que les RDV "Effectué" qui n'ont pas encore de compte rendu
        $appointments = Appointment::where('status', 'Effectué')
            ->whereDoesntHave('report')
            ->get();

        if ($appointments->isEmpty()) {
            return;
        }

        $interestLevels = [
            'Très intéressé',
            'Intéressé',
            'À réfléchir',
            'Pas intéressé',
        ];

        $comments = [
            'Le client a beaucoup apprécié la luminosité du bien.',
            'Client hésitant, souhaite comparer avec d\'autres biens.',
            'Très bon retour, souhaite passer à la négociation.',
            'Le client trouve le prix un peu élevé.',
            'Bonne impression générale, à recontacter rapidement.',
        ];

        $nextActions = [
            'Envoyer une proposition de prix',
            'Recontacter dans une semaine',
            'Envoyer le dossier complet du bien',
            'Programmer une seconde visite',
            'Relancer par téléphone',
            null,
        ];

        foreach ($appointments as $appointment) {

            $clientPresent = (bool) rand(0, 1) ?: true; // majorité de présents

            VisitReport::create([

                'appointment_id' => $appointment->id,

                'client_present' => rand(1, 10) > 2, // ~80% de présence

                'interest_level' => $interestLevels[array_rand($interestLevels)],

                'comments' => $comments[array_rand($comments)],

                'next_action' => $nextActions[array_rand($nextActions)],

                'follow_up_date' => rand(0, 1)
                    ? now()->addDays(rand(2, 15))->toDateString()
                    : null,

            ]);
        }
    }
}
