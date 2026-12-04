<?php

namespace Database\Factories;

use App\Models\Client;
use App\Models\PropertyType;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Client>
 */
class ClientFactory extends Factory
{
    /**
     * The name of the factory's corresponding model.
     *
     * @var class-string<Client>
     */
    protected $model = Client::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'reference' => fake()->unique()->regexify('CLI-[0-9]{6}'),
            'first_name' => fake()->firstName(),
            'last_name' => fake()->lastName(),
            'phone' => fake()->phoneNumber(),
            'email' => fake()->optional()->safeEmail(),
            'budget' => fake()->randomFloat(2, 50_000, 2_000_000),
            'property_type_id' => PropertyType::inRandomOrder()->value('id'),
            'city' => fake()->optional()->city(),
            'address' => fake()->optional()->address(),
            'status' => fake()->randomElement(['prospect', 'client']),
            'is_active' => true,
            'source' => fake()->optional()->word(),
            'last_contact_at' => fake()->optional()->date(),
            'assigned_to' => User::inRandomOrder()->value('id'),
            'notes' => fake()->optional()->text(500),
            'campaign_id' => null,
            'created_by' => User::factory(),
        ];
    }
}
