<?php

namespace Database\Seeders;

use App\Models\Conversation;
use App\Models\Message;
use App\Models\User;
use Illuminate\Database\Seeder;

class ConversationSeeder extends Seeder
{
    public function run(): void
    {
        $users = User::all();

        if ($users->count() < 2) {
            return;
        }

        Conversation::factory()->count(3)->create()->each(function ($conversation) use ($users) {
            // Associer 2 à 4 participants
            $participants = $users->random(min(4, max(2, $users->count())));
            $conversation->users()->attach($participants->pluck('id'));

            // Créer 3 à 6 messages
            $messageCount = rand(3, 6);
            for ($i = 0; $i < $messageCount; $i++) {
                Message::factory()->create([
                    'conversation_id' => $conversation->id,
                    'sender_id' => $participants->random()->id,
                ]);
            }
        });
    }
}
