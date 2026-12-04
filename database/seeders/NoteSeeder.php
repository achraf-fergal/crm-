<?php

namespace Database\Seeders;

use App\Models\Client;
use App\Models\Note;
use App\Models\Property;
use App\Models\User;
use Illuminate\Database\Seeder;

class NoteSeeder extends Seeder
{
    public function run(): void
    {
        $users = User::all();
        $clients = Client::all();
        $properties = Property::all();

        if ($users->isEmpty() || $clients->isEmpty()) {
            return;
        }

        // Notes sur clients
        foreach ($clients->take(5) as $client) {
            Note::factory()->count(rand(1, 3))->create([
                'user_id' => $users->random()->id,
                'noteable_type' => Client::class,
                'noteable_id' => $client->id,
            ]);
        }

        // Notes sur biens
        if ($properties->isNotEmpty()) {
            foreach ($properties->take(3) as $property) {
                Note::factory()->count(rand(1, 2))->create([
                    'user_id' => $users->random()->id,
                    'noteable_type' => Property::class,
                    'noteable_id' => $property->id,
                ]);
            }
        }
    }
}
