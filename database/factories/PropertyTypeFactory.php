<?php

namespace Database\Factories;

use App\Models\PropertyType;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PropertyType>
 */
class PropertyTypeFactory extends Factory
{
    /**
     * The name of the factory's corresponding model.
     *
     * @var class-string<PropertyType>
     */
    protected $model = PropertyType::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => sprintf(
                '%s %d',
                fake()->randomElement([
                    'Appartement',
                    'Maison',
                    'Villa',
                    'Terrain',
                    'Bureau',
                    'Commerce',
                    'Parking',
                    'Loft',
                    'Duplex',
                    'Chalet',
                ]),
                fake()->unique()->numberBetween(1, 99999)
            ),
            'description' => fake()->optional(80)->sentence(),
            'status' => fake()->boolean(80),
            'fields' => fake()->optional(70, null)->randomElements(
                ['surface', 'rooms', 'bedrooms', 'bathrooms', 'garage', 'garden', 'terrace', 'pool'],
                fake()->numberBetween(2, 5)
            ),
        ];
    }
}
