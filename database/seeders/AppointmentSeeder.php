<?php

namespace Database\Seeders;

use App\Models\Appointment;
use App\Models\Client;
use App\Models\Property;
use App\Models\User;
use Illuminate\Database\Seeder;

class AppointmentSeeder extends Seeder
{
    /**
     * Crée des rendez-vous de démonstration cohérents.
     */
    public function run(): void
    {
        $clients = Client::all();
        $properties = Property::all();

        // Agents : Administrateur + Commercial
        $agents = User::role(['Administrateur', 'Commercial', 'Super Administrateur'])->get();

        if ($clients->isEmpty() || $properties->isEmpty() || $agents->isEmpty()) {
            return;
        }

        $statuses = [
            'Planifié',
            'Planifié',
            'Confirmé',
            'Confirmé',
            'Effectué',
            'Effectué',
            'Reporté',
            'Annulé',
        ];

        for ($i = 1; $i <= 25; $i++) {
            $startHour = rand(9, 16);
            $startMinute = fake()->randomElement([0, 30]);
            $duration = fake()->randomElement([30, 60, 90, 120]);

            $startTime = sprintf('%02d:%02d:00', $startHour, $startMinute);
            $endDateTime = \DateTime::createFromFormat('H:i:s', $startTime);
            $endDateTime->modify("+{$duration} minutes");
            $endTime = $endDateTime->format('H:i:s');

            $appointmentDate = fake()->dateTimeBetween('-1 month', '+1 month')->format('Y-m-d');

            Appointment::create([
                'reference' => Appointment::generateReference(),
                'client_id' => $clients->random()->id,
                'property_id' => $properties->random()->id,
                'user_id' => $agents->random()->id,
                'appointment_date' => $appointmentDate,
                'start_time' => $startTime,
                'end_time' => $endTime,
                'status' => fake()->randomElement($statuses),
                'notes' => 'Visite programmée avec le client.',
            ]);
        }
    }
}
