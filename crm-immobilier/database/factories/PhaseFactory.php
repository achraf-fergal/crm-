<?php

namespace Database\Factories;

use App\Models\Phase;
use App\Models\Project;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Phase>
 */
class PhaseFactory extends Factory
{
    /**
     * The name of the factory's corresponding model.
     *
     * @var class-string<Phase>
     */
    protected $model = Phase::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'project_id' => Project::factory(),
            'reference' => $this->faker->unique()->bothify('PHS-####'),
            'name' => $this->faker->words(2, true),
            'description' => $this->faker->optional()->paragraph(),
            'status' => $this->faker->boolean(),
        ];
    }
}
