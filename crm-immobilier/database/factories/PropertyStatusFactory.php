<?php

namespace Database\Factories;

use App\Models\PropertyStatus;
use Illuminate\Database\Eloquent\Factories\Factory;

class PropertyStatusFactory extends Factory
{
    protected $model = PropertyStatus::class;

    public function definition(): array
    {
        return [
            'code' => fake()->unique()->word(),
            'name' => fake()->words(2, true),
            'color' => fake()->hexColor(),
            'icon' => 'ri-check-line',
            'sort_order' => fake()->randomDigit(),
            'is_default' => false,
            'active' => true,
        ];
    }

    public function available(): static
    {
        return $this->state(fn () => [
            'code' => 'available',
            'name' => 'Disponible',
            'color' => '#059669',
            'is_default' => true,
        ]);
    }

    public function reserved(): static
    {
        return $this->state(fn () => [
            'code' => 'reserved',
            'name' => 'Réservé',
            'color' => '#D97706',
        ]);
    }

    public function sold(): static
    {
        return $this->state(fn () => [
            'code' => 'sold',
            'name' => 'Vendu',
            'color' => '#DC2626',
        ]);
    }
}
