<?php

namespace Database\Factories;

use App\Models\Client;
use App\Models\Property;
use App\Models\Task;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Task>
 */
class TaskFactory extends Factory
{
    /**
     * The name of the factory's corresponding model.
     *
     * @var class-string<Task>
     */
    protected $model = Task::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $status = $this->faker->randomElement([
            'à faire',
            'en cours',
            'terminée',
            'annulée',
        ]);

        return [
            'title' => $this->faker->sentence(rand(3, 6)),
            'description' => $this->faker->optional(0.7)->paragraph(),
            'status' => $status,
            'priority' => $this->faker->randomElement([
                'faible',
                'normale',
                'haute',
                'urgente',
            ]),
            'due_date' => $this->faker->dateTimeBetween('now', '+2 weeks'),
            'completed_at' => $status === 'terminée' ? $this->faker->dateTimeBetween('-1 week', 'now') : null,
            'assigned_to' => User::factory(),
            'created_by' => User::factory(),
            'taskable_type' => null,
            'taskable_id' => null,
        ];
    }

    /**
     * Attach the task to a random client.
     */
    public function forClient(): static
    {
        return $this->state(fn () => [
            'taskable_type' => Client::class,
            'taskable_id' => Client::factory(),
        ]);
    }

    /**
     * Attach the task to a random property.
     */
    public function forProperty(): static
    {
        return $this->state(fn () => [
            'taskable_type' => Property::class,
            'taskable_id' => Property::factory(),
        ]);
    }

    /**
     * Attach the task to a random transaction.
     */
    public function forTransaction(): static
    {
        return $this->state(fn () => [
            'taskable_type' => Transaction::class,
            'taskable_id' => Transaction::factory(),
        ]);
    }
}
