<?php

namespace Database\Factories;

use App\Models\Phase;
use App\Models\Project;
use App\Models\Property;
use App\Models\PropertyStatus;
use App\Models\PropertyType;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Database\Eloquent\Model;

class PropertyFactory extends Factory
{
    /**
     * The name of the factory's corresponding model.
     *
     * @var class-string<Model>
     */
    protected $model = Property::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            // Création à la volée d'une phase et de son projet associé.
            'phase_id' => function () {
                $project = Project::create([
                    'reference' => fake()->unique()->bothify('PRJ-####'),
                    'label' => fake()->company(),
                    'opening_date' => fake()->date(),
                    'address' => fake()->streetAddress(),
                    'city' => fake()->city(),
                    'description' => fake()->optional()->paragraph(),
                    'status' => fake()->boolean(),
                ]);

                return Phase::create([
                    'project_id' => $project->id,
                    'reference' => fake()->unique()->bothify('PHS-####'),
                    'name' => fake()->words(3, true),
                    'description' => fake()->optional()->paragraph(),
                    'status' => fake()->boolean(),
                ])->id;
            },

            // Création à la volée d'un type de bien.
            'property_type_id' => function () {
                return PropertyType::create([
                    'name' => fake()->unique()->words(3, true),
                    'description' => fake()->optional()->paragraph(),
                    'status' => fake()->boolean(),
                ])->id;
            },

            'reference' => fake()->unique()->bothify('PROP-####'),
            'title' => fake()->sentence(4),
            'description' => fake()->optional()->paragraph(),
            'surface' => fake()->randomFloat(2, 20, 500),
            'price' => fake()->randomFloat(2, 50000, 2000000),

            'property_status_id' => function () {
                $status = PropertyStatus::where('code', 'available')->first()
                    ?? PropertyStatus::factory()->available()->create();

                return $status->id;
            },

            // Champs dynamiques encodés automatiquement en JSON par le cast du modèle.
            'dynamic_fields' => function () {
                return [
                    'Piscine' => fake()->boolean(),
                    'Jardin' => fake()->boolean(),
                    'Surface terrasse' => fake()->optional()->numberBetween(10, 100),
                ];
            },
        ];
    }
}
