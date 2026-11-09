<?php

namespace Database\Factories;

use App\Models\ClientField;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

class ClientFieldFactory extends Factory
{
    protected $model = ClientField::class;

    public function definition(): array
    {
        $type = $this->faker->randomElement([
            'text',
            'textarea',
            'number',
            'date',
            'email',
            'phone',
            'select',
            'checkbox',
        ]);

        $name = $this->faker->unique()->words(2, true);

        return [
            'name' => ucfirst($name),
            'slug' => Str::slug($name),
            'type' => $type,
            'options' => $this->optionsForType($type),
            'required' => $this->faker->boolean(),
            'status' => $this->faker->boolean(80),
            'sort_order' => $this->faker->numberBetween(0, 100),
        ];
    }

    /**
     * Génère des options cohérentes avec le type de champ.
     */
    private function optionsForType(string $type): ?array
    {
        return match ($type) {
            'select', 'checkbox' => $this->faker->words($this->faker->numberBetween(2, 5)),
            default => null,
        };
    }
}
