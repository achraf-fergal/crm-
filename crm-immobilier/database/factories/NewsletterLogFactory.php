<?php

namespace Database\Factories;

use App\Models\Client;
use App\Models\Newsletter;
use App\Models\NewsletterLog;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<NewsletterLog>
 */
class NewsletterLogFactory extends Factory
{
    protected $model = NewsletterLog::class;

    public function definition(): array
    {
        $client = Client::factory()->create();

        return [
            'newsletter_id' => Newsletter::factory(),
            'recipient_email' => $client->email,
            'recipient_name' => $client->full_name,
            'recipient_type' => $client->getMorphClass(),
            'recipient_id' => $client->id,
            'status' => $this->faker->randomElement(['pending', 'sent', 'failed']),
            'sent_at' => null,
            'error_message' => null,
        ];
    }
}
