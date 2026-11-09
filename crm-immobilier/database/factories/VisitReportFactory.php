<?php

namespace Database\Factories;

use App\Models\Appointment;
use App\Models\Client;
use App\Models\Phase;
use App\Models\Project;
use App\Models\Property;
use App\Models\PropertyStatus;
use App\Models\PropertyType;
use App\Models\User;
use App\Models\VisitReport;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<VisitReport>
 */
class VisitReportFactory extends Factory
{
    /**
     * The name of the factory's corresponding model.
     *
     * @var class-string<VisitReport>
     */
    protected $model = VisitReport::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'appointment_id' => $this->resolveAppointmentId(),
            'client_present' => fake()->boolean(80),
            'interest_level' => fake()->randomElement([
                'Très intéressé',
                'Intéressé',
                'À réfléchir',
                'Pas intéressé',
            ]),
            'comments' => fake()->optional(0.7)->paragraph(),
            'next_action' => fake()->optional(0.5)->sentence(),
            'follow_up_date' => fake()->optional(0.6)->dateTimeBetween('+1 day', '+3 months'),
        ];
    }

    /**
     * Use an existing appointment or create one with its required relations.
     */
    private function resolveAppointmentId(): int
    {
        $existing = Appointment::inRandomOrder()->value('id');

        if ($existing) {
            return $existing;
        }

        $userId = User::inRandomOrder()->value('id') ?? User::factory()->create()->id;

        $clientId = Client::inRandomOrder()->value('id') ?? Client::create([
            'first_name' => fake()->firstName(),
            'last_name' => fake()->lastName(),
            'phone' => fake()->phoneNumber(),
            'email' => fake()->optional()->safeEmail(),
            'created_by' => $userId,
        ])->id;

        $propertyId = Property::inRandomOrder()->value('id') ?? $this->createProperty()->id;

        $appointment = Appointment::create([
            'client_id' => $clientId,
            'property_id' => $propertyId,
            'user_id' => $userId,
            'appointment_date' => fake()->date(),
            'start_time' => fake()->time(),
            'end_time' => fake()->optional()->time(),
            'status' => fake()->randomElement([
                'Planifié',
                'Confirmé',
                'Effectué',
                'Annulé',
                'Reporté',
            ]),
            'notes' => fake()->optional()->sentence(),
        ]);

        return $appointment->id;
    }

    /**
     * Create a minimal property with its required relations if needed.
     */
    private function createProperty(): Property
    {
        $phaseId = Phase::inRandomOrder()->value('id') ?? $this->createPhase()->id;

        $propertyTypeId = PropertyType::inRandomOrder()->value('id') ?? PropertyType::create([
            'name' => fake()->words(2, true),
            'description' => fake()->optional()->sentence(),
            'fields' => [],
            'status' => true,
        ])->id;

        $availableStatusId = PropertyStatus::where('code', 'available')->value('id')
            ?? PropertyStatus::factory()->available()->create()->id;

        return Property::create([
            'phase_id' => $phaseId,
            'property_type_id' => $propertyTypeId,
            'reference' => fake()->unique()->bothify('PRP-#####'),
            'title' => fake()->sentence(3),
            'description' => fake()->optional()->paragraph(),
            'surface' => fake()->randomFloat(2, 20, 500),
            'price' => fake()->randomFloat(2, 50000, 1000000),
            'property_status_id' => $availableStatusId,
            'dynamic_fields' => [],
        ]);
    }

    /**
     * Create a minimal phase linked to a project if needed.
     */
    private function createPhase(): Phase
    {
        $projectId = Project::inRandomOrder()->value('id') ?? Project::factory()->create()->id;

        return Phase::create([
            'project_id' => $projectId,
            'reference' => fake()->unique()->bothify('PHS-#####'),
            'name' => fake()->sentence(2),
            'description' => fake()->optional()->paragraph(),
            'status' => true,
        ]);
    }
}
