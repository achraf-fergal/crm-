<?php

namespace Database\Factories;

use App\Models\Client;
use App\Models\Property;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class TransactionFactory extends Factory
{
    /**
     * The name of the factory's corresponding model.
     *
     * @var class-string<Transaction>
     */
    protected $model = Transaction::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'reference' => fake()->unique()->bothify('TRAN-########-###'),
            'client_id' => Client::factory(),
            'property_id' => Property::factory(),
            'user_id' => User::factory(),
            'appointment_id' => null,
            'status' => Transaction::STATUS_NEGOCIATION,
            'sale_price' => fake()->randomFloat(2, 50000, 2000000),
            'reservation_amount' => fake()->optional()->randomFloat(2, 1000, 50000),
            'contract_signed_at' => fake()->optional()->date(),
            'payment_completed_at' => fake()->optional()->date(),
            'sold_at' => null,
            'notes' => fake()->optional()->text(500),
            'created_by' => User::factory(),
        ];
    }
}
