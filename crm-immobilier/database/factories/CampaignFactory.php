<?php

namespace Database\Factories;

use App\Models\Campaign;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Campaign>
 */
class CampaignFactory extends Factory
{
    protected $model = Campaign::class;

    public function definition(): array
    {
        return [
            'reference' => 'CMP-'.now()->format('Y').'-'.strtoupper($this->faker->bothify('??????')),
            'name' => $this->faker->sentence(3),
            'description' => $this->faker->paragraph(),
            'type' => $this->faker->randomElement(array_keys(Campaign::$types)),
            'channel' => $this->faker->randomElement(array_keys(Campaign::$channels)),
            'budget' => $this->faker->randomFloat(2, 1000, 100000),
            'start_date' => $this->faker->date(),
            'end_date' => $this->faker->date(),
            'status' => $this->faker->randomElement(array_keys(Campaign::$statuses)),
            'target_audience' => $this->faker->sentence(4),
            'landing_url' => $this->faker->optional()->url(),
            'created_by' => User::factory(),
        ];
    }
}
