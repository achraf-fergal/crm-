<?php

namespace Database\Seeders;

use App\Models\Client;
use App\Models\Newsletter;
use App\Models\NewsletterLog;
use Illuminate\Database\Seeder;

class NewsletterSeeder extends Seeder
{
    public function run(): void
    {
        // Brouillons
        Newsletter::factory()->draft()->count(2)->create();

        // Envoyées
        $sent = Newsletter::factory()->sent()->count(2)->create();

        // Planifiées
        Newsletter::factory()->count(1)->create([
            'status' => 'scheduled',
            'scheduled_at' => now()->addDays(3),
        ]);

        // Créer des logs pour les newsletters envoyées
        foreach ($sent as $newsletter) {
            for ($i = 0; $i < 5; $i++) {
                $client = Client::factory()->create([
                    'email' => fake()->unique()->safeEmail(),
                ]);

                NewsletterLog::factory()->create([
                    'newsletter_id' => $newsletter->id,
                    'recipient_email' => $client->email,
                    'recipient_name' => $client->full_name,
                    'recipient_type' => $client->getMorphClass(),
                    'recipient_id' => $client->id,
                ]);
            }
        }
    }
}
