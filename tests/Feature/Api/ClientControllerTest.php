<?php

namespace Tests\Feature\Api;

use App\Models\Client;
use App\Models\PropertyType;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class ClientControllerTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Crée un utilisateur "Super Administrateur" authentifié via Sanctum
     * et retourne le header Authorization Bearer.
     */
    private function apiUser(): array
    {
        $role = Role::findOrCreate('Super Administrateur', 'web');

        $role->syncPermissions(Permission::all());

        $user = User::factory()->create([
            'name' => 'Super Administrateur',
            'email' => 'super.admin@example.com',
            'password' => Hash::make('password'),
        ]);

        $user->assignRole($role);

        $token = $user->createToken('crm-api')->plainTextToken;

        return ['Authorization' => "Bearer {$token}"];
    }
private function apiUserWithPermissions(array $permissions): array
{
    $role = Role::findOrCreate('API Restricted User', 'web');

    $permissionModels = collect($permissions)
        ->map(fn ($name) => Permission::findOrCreate($name, 'web'))
        ->all();

    $role->syncPermissions($permissionModels);

    $user = User::factory()->create();
    $user->assignRole($role);

    $token = $user->createToken('crm-api')->plainTextToken;

    return [
        $user,
        ['Authorization' => "Bearer {$token}"],
    ];
}
    public function test_index_paginates_clients(): void
    {
        PropertyType::factory()->create();
        Client::factory()->count(3)->create();

        $response = $this->withHeaders($this->apiUser())
            ->getJson('/api/clients');

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonStructure([
                'success',
                'data' => [
                    '*' => [
                        'id',
                        'reference',
                        'first_name',
                        'last_name',
                        'full_name',
                        'phone',
                        'email',
                        'city',
                        'budget',
                        'status',
                        'property_type',
                        'created_at',
                        'updated_at',
                    ],
                ],
                'meta' => [
                    'current_page',
                    'last_page',
                    'per_page',
                    'total',
                ],
            ])
            ->assertJsonPath('meta.total', 3);
    }

    public function test_statistics_returns_client_counts(): void
    {
        PropertyType::factory()->create();

        Client::factory()->count(2)->create(['status' => 'prospect']);
        Client::factory()->count(3)->create(['status' => 'client']);

        $response = $this->withHeaders($this->apiUser())
            ->getJson('/api/clients-statistics');

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.total', 5)
            ->assertJsonPath('data.prospects', 2)
            ->assertJsonPath('data.clients', 3)
            ->assertJsonStructure([
                'success',
                'data' => [
                    'total',
                    'prospects',
                    'clients',
                    'cities',
                ],
            ]);
    }

    public function test_store_creates_client(): void
    {
        $propertyType = PropertyType::factory()->create();
        $assignedUser = User::factory()->create();

        $payload = [
            'first_name' => 'Jean',
            'last_name' => 'Dupont',
            'phone' => '0123456789',
            'email' => 'jean.dupont@example.com',
            'budget' => 250000,
            'property_type_id' => $propertyType->id,
            'city' => 'Paris',
            'address' => '1 rue de la Paix',
            'status' => 'prospect',
            'source' => 'Site web',
            'assigned_to' => $assignedUser->id,
            'notes' => 'Notes de test',
        ];

        $response = $this->withHeaders($this->apiUser())
            ->postJson('/api/clients', $payload);

        $response->assertCreated()
            ->assertJsonPath('success', true)
            ->assertJsonPath('message', 'Client créé avec succès.')
            ->assertJsonStructure([
                'success',
                'message',
                'data' => [
                    'id',
                    'reference',
                    'first_name',
                    'last_name',
                    'full_name',
                    'phone',
                    'email',
                    'city',
                    'budget',
                    'status',
                    'property_type',
                    'custom_fields',
                    'created_at',
                    'updated_at',
                ],
            ])
            ->assertJsonPath('data.first_name', 'Jean')
            ->assertJsonPath('data.last_name', 'Dupont');

        $this->assertDatabaseHas('clients', [
            'first_name' => 'Jean',
            'last_name' => 'Dupont',
            'phone' => '0123456789',
            'email' => 'jean.dupont@example.com',
            'budget' => 250000,
            'property_type_id' => $propertyType->id,
            'city' => 'Paris',
            'status' => 'prospect',
        ]);
    }

    public function test_show_returns_client(): void
    {
        PropertyType::factory()->create();
        $client = Client::factory()->create();

        $response = $this->withHeaders($this->apiUser())
            ->getJson("/api/clients/{$client->id}");

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.id', $client->id)
            ->assertJsonPath('data.reference', $client->reference)
            ->assertJsonPath('data.first_name', $client->first_name)
            ->assertJsonPath('data.last_name', $client->last_name)
            ->assertJsonStructure([
                'success',
                'data' => [
                    'id',
                    'reference',
                    'first_name',
                    'last_name',
                    'full_name',
                    'phone',
                    'email',
                    'city',
                    'budget',
                    'status',
                    'property_type',
                    'creator',
                    'assigned_to',
                    'custom_fields',
                    'created_at',
                    'updated_at',
                ],
            ]);
    }

    public function test_update_updates_client(): void
    {
        PropertyType::factory()->create();
        $client = Client::factory()->create(['status' => 'prospect']);
        $newPropertyType = PropertyType::factory()->create();

        $payload = [
            'first_name' => 'Marie',
            'last_name' => 'Durand',
            'phone' => '0987654321',
            'email' => 'marie.durand@example.com',
            'budget' => 450000,
            'property_type_id' => $newPropertyType->id,
            'city' => 'Lyon',
            'address' => '10 avenue des Lumières',
            'status' => 'client',
            'source' => 'Bouche à oreille',
            'notes' => 'Mise à jour des notes',
        ];

        $response = $this->withHeaders($this->apiUser())
            ->putJson("/api/clients/{$client->id}", $payload);

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('message', 'Client modifié avec succès.')
            ->assertJsonPath('data.first_name', 'Marie')
            ->assertJsonPath('data.last_name', 'Durand')
            ->assertJsonPath('data.status', 'client');

        $this->assertDatabaseHas('clients', [
            'id' => $client->id,
            'first_name' => 'Marie',
            'last_name' => 'Durand',
            'phone' => '0987654321',
            'email' => 'marie.durand@example.com',
            'budget' => 450000,
            'property_type_id' => $newPropertyType->id,
            'city' => 'Lyon',
            'status' => 'client',
        ]);
    }

    public function test_destroy_deletes_client(): void
    {
        PropertyType::factory()->create();
        $client = Client::factory()->create();

        $response = $this->withHeaders($this->apiUser())
            ->deleteJson("/api/clients/{$client->id}");

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('message', 'Client/prospect supprimé avec succès.')
            ->assertJsonStructure([
                'success',
                'message',
            ]);

        $this->assertDatabaseMissing('clients', [
            'id' => $client->id,
        ]);
    }
    public function test_index_only_returns_clients_visible_to_user(): void
{
    PropertyType::factory()->create();

    [$user, $headers] = $this->apiUserWithPermissions([
        'clients.view',
    ]);

    $otherUser = User::factory()->create();

    $visibleClient = Client::factory()->create([
        'assigned_to' => $user->id,
        'created_by' => $otherUser->id,
    ]);

    Client::factory()->create([
        'assigned_to' => $otherUser->id,
        'created_by' => $otherUser->id,
    ]);

    $response = $this->withHeaders($headers)
        ->getJson('/api/clients');

    $response->assertOk()
        ->assertJsonPath('meta.total', 1)
        ->assertJsonPath('data.0.id', $visibleClient->id);
}

public function test_statistics_only_count_visible_clients(): void
{
    PropertyType::factory()->create();

    [$user, $headers] = $this->apiUserWithPermissions([
        'clients.view',
    ]);

    Client::factory()->create([
        'assigned_to' => $user->id,
        'status' => 'prospect',
    ]);

    $otherUser = User::factory()->create();

    Client::factory()->create([
        'assigned_to' => $otherUser->id,
        'created_by' => $otherUser->id,
        'status' => 'client',
    ]);

    $response = $this->withHeaders($headers)
        ->getJson('/api/clients-statistics');

    $response->assertOk()
        ->assertJsonPath('data.total', 1)
        ->assertJsonPath('data.prospects', 1)
        ->assertJsonPath('data.clients', 0);
}

public function test_user_cannot_view_another_users_client(): void
{
    PropertyType::factory()->create();

    [$user, $headers] = $this->apiUserWithPermissions([
        'clients.view',
    ]);

    $otherUser = User::factory()->create();

    $client = Client::factory()->create([
        'assigned_to' => $otherUser->id,
        'created_by' => $otherUser->id,
    ]);

    $response = $this->withHeaders($headers)
        ->getJson("/api/clients/{$client->id}");

    $response->assertForbidden();
}
}
