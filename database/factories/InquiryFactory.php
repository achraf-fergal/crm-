<?php

namespace Database\Factories;

use App\Models\Client;
use App\Models\Inquiry;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Inquiry>
 */
class InquiryFactory extends Factory
{
    protected $model = Inquiry::class;

    public function definition(): array
    {
        return [
            'client_id' => Client::factory(),
            'inquiry_type' => $this->faker->randomElement(['contact', 'visit', 'info_property', 'info_project']),
            'project_id' => null,
            'property_id' => null,
            'subject' => $this->faker->sentence(4),
            'message' => $this->faker->paragraph(),
            'status' => $this->faker->randomElement(['new', 'contacted', 'in_progress', 'processed', 'cancelled']),
            'notes' => null,
            'processed_at' => null,
        ];
    }
}
