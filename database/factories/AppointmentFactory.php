<?php

namespace Database\Factories;

use App\Models\Appointment;
use App\Models\Client;
use App\Models\Property;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Appointment>
 */
class AppointmentFactory extends Factory
{
    /**
     * The name of the factory's corresponding model.
     *
     * @var class-string<Appointment>
     */
    protected $model = Appointment::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $startTime = $this->faker->dateTimeBetween('08:00', '17:00');
        $endTime = (clone $startTime)->modify('+'.rand(30, 120).' minutes');

        return [
            'client_id' => Client::factory(),
            'property_id' => Property::factory(),
            'user_id' => User::factory(),
            'appointment_date' => $this->faker->dateTimeBetween('now', '+3 months')->format('Y-m-d'),
            'start_time' => $startTime->format('H:i:s'),
            'end_time' => $endTime->format('H:i:s'),
            'status' => $this->faker->randomElement([
                'Planifié',
                'Confirmé',
                'Effectué',
                'Annulé',
                'Reporté',
            ]),
            'notes' => $this->faker->optional(0.7)->paragraph(),
        ];
    }
}
