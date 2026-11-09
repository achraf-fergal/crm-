<?php

namespace Tests\Feature\Api;

use App\Models\Client;
use App\Models\Property;
use App\Models\PropertyType;
use App\Models\Task;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class TaskControllerTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Crée un utilisateur authentifié avec le rôle Super Administrateur.
     */
    private function apiUser(): array
    {
        $role = Role::firstOrCreate(
            ['name' => 'Super Administrateur', 'guard_name' => 'web'],
            ['name' => 'Super Administrateur', 'guard_name' => 'web']
        );

        $user = User::factory()->create([
            'password' => Hash::make('password'),
        ]);

        $user->assignRole($role);

        $token = $user->createToken('crm-api')->plainTextToken;

        return [
            'Authorization' => 'Bearer '.$token,
        ];
    }

    /**
     * Prépare un payload valide pour une tâche.
     */
    private function taskPayload(): array
    {
        $propertyType = PropertyType::factory()->create();
        $client = Client::factory()->create(['property_type_id' => $propertyType->id]);
        $property = Property::factory()->create(['property_type_id' => $propertyType->id]);
        $transaction = Transaction::factory()->create();
        $user = User::factory()->create();

        return [
            'title' => 'Contacter le client',
            'description' => 'Confirmer la signature du contrat.',
            'assigned_to' => $user->id,
            'due_date' => now()->addDay()->format('Y-m-d\TH:i'),
            'status' => 'à faire',
            'priority' => 'haute',
            'taskable_type' => 'client',
            'taskable_id' => $client->id,
        ];
    }

    public function test_can_list_tasks(): void
    {
        $headers = $this->apiUser();
        Task::factory()->count(3)->create();

        $response = $this->withHeaders($headers)
            ->getJson('/api/tasks');

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonStructure([
                'success',
                'data',
                'meta' => [
                    'current_page',
                    'last_page',
                    'per_page',
                    'total',
                ],
            ]);
    }

    public function test_can_create_task(): void
    {
        $headers = $this->apiUser();
        $payload = $this->taskPayload();

        $response = $this->withHeaders($headers)
            ->postJson('/api/tasks', $payload);

        $response->assertCreated()
            ->assertJsonPath('success', true)
            ->assertJsonStructure([
                'success',
                'message',
                'data',
            ]);

        $this->assertDatabaseHas('tasks', [
            'title' => $payload['title'],
            'assigned_to' => $payload['assigned_to'],
            'status' => $payload['status'],
            'priority' => $payload['priority'],
        ]);
    }

    public function test_can_show_task(): void
    {
        $headers = $this->apiUser();
        $task = Task::factory()->create();

        $response = $this->withHeaders($headers)
            ->getJson('/api/tasks/'.$task->id);

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.id', $task->id)
            ->assertJsonStructure([
                'success',
                'data',
            ]);
    }

    public function test_can_update_task(): void
    {
        $headers = $this->apiUser();
        $task = Task::factory()->create(['status' => 'à faire']);
        $newUser = User::factory()->create();

        $update = [
            'title' => 'Titre mis à jour',
            'description' => 'Nouvelle description.',
            'assigned_to' => $newUser->id,
            'due_date' => now()->addDays(2)->format('Y-m-d\TH:i'),
            'status' => 'terminée',
            'priority' => 'normale',
        ];

        $response = $this->withHeaders($headers)
            ->putJson('/api/tasks/'.$task->id, $update);

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonStructure([
                'success',
                'message',
                'data',
            ]);

        $this->assertDatabaseHas('tasks', [
            'id' => $task->id,
            'title' => 'Titre mis à jour',
            'assigned_to' => $newUser->id,
            'status' => 'terminée',
            'priority' => 'normale',
        ]);
    }

    public function test_can_delete_task(): void
    {
        $headers = $this->apiUser();
        $task = Task::factory()->create();

        $response = $this->withHeaders($headers)
            ->deleteJson('/api/tasks/'.$task->id);

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonStructure([
                'success',
                'message',
            ]);

        $this->assertDatabaseMissing('tasks', [
            'id' => $task->id,
        ]);
    }

    public function test_can_filter_tasks_by_status_priority_and_assigned_to(): void
    {
        $headers = $this->apiUser();
        $user = User::factory()->create();
        Task::factory()->create(['status' => 'en cours', 'priority' => 'haute', 'assigned_to' => $user->id]);
        Task::factory()->create(['status' => 'terminée']);

        $response = $this->withHeaders($headers)
            ->getJson('/api/tasks?status=en cours&priority=haute&assigned_to='.$user->id);

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('meta.total', 1);
    }

    public function test_can_search_tasks(): void
    {
        $headers = $this->apiUser();
        Task::factory()->create(['title' => 'Relancer le client']);
        Task::factory()->create(['title' => 'Préparer contrat']);

        $response = $this->withHeaders($headers)
            ->getJson('/api/tasks?search=Relancer');

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('meta.total', 1);
    }

    public function test_task_can_be_linked_to_property(): void
    {
        $headers = $this->apiUser();
        $property = Property::factory()->create();
        $user = User::factory()->create();

        $payload = [
            'title' => 'Visiter le bien',
            'assigned_to' => $user->id,
            'due_date' => now()->addDay()->format('Y-m-d\TH:i'),
            'status' => 'à faire',
            'priority' => 'normale',
            'taskable_type' => 'property',
            'taskable_id' => $property->id,
        ];

        $response = $this->withHeaders($headers)
            ->postJson('/api/tasks', $payload);

        $response->assertCreated()
            ->assertJsonPath('success', true);

        $this->assertDatabaseHas('tasks', [
            'title' => 'Visiter le bien',
            'taskable_type' => Property::class,
            'taskable_id' => $property->id,
        ]);
    }

    public function test_task_can_be_linked_to_transaction(): void
    {
        $headers = $this->apiUser();
        $transaction = Transaction::factory()->create();
        $user = User::factory()->create();

        $payload = [
            'title' => 'Préparer transaction',
            'assigned_to' => $user->id,
            'due_date' => now()->addDay()->format('Y-m-d\TH:i'),
            'status' => 'en cours',
            'priority' => 'haute',
            'taskable_type' => 'transaction',
            'taskable_id' => $transaction->id,
        ];

        $response = $this->withHeaders($headers)
            ->postJson('/api/tasks', $payload);

        $response->assertCreated()
            ->assertJsonPath('success', true);

        $this->assertDatabaseHas('tasks', [
            'title' => 'Préparer transaction',
            'taskable_type' => Transaction::class,
            'taskable_id' => $transaction->id,
        ]);
    }
}
