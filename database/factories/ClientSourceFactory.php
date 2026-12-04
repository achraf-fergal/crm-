<?php

namespace Database\Factories;

use App\Models\ClientSource;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

class ClientSourceFactory extends Factory
{
    protected $model = ClientSource::class;

    public function definition(): array
    {
        $name = $this->faker->unique()->words(2, true);

        return [
            'name' => ucfirst($name),
            'slug' => Str::slug($name),
            'description' => $this->faker->sentence(),
            'color' => $this->faker->hexColor(),
            'status' => true,
            'sort_order' => 0,
        ];
    }
}
