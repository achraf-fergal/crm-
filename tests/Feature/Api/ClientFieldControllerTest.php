<?php

namespace Tests\Feature\Api;

use App\Models\ClientField;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class ClientFieldControllerTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Crée un utilisateur API authentifié avec le rôle Super Administrateur.
     */
    private function apiUser(): array
    {
        $role = Role::firstOrCreate(
            ['name' => 'Super Administrateur', 'guard_name' => 'web']
        );

        $user = User::factory()->create([
            'password' => Hash::make('password'),
        ]);

        $user->assignRole($role);

        $token = $user->createToken('crm-api')->plainTextToken;

        return [
            'user' => $user,
            'headers' => [
                'Authorization' => "Bearer {$token}",
            ],
        ];
    }

    public function test_can_list_client_fields(): void
    {
        $auth = $this->apiUser();
        ClientField::factory()->count(3)->create();

        $response = $this->withHeaders($auth['headers'])
            ->getJson('/api/client-fields');

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonStructure([
                'success',
                'data' => [
                    '*' => [
                        'id',
                        'name',
                        'slug',
                        'type',
                        'sort_order',
                        'status',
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
            ]);
    }

    public function test_can_search_client_fields(): void
    {
        $auth = $this->apiUser();
        $field = ClientField::factory()->create(['name' => 'Champ recherche']);
        ClientField::factory()->count(2)->create();

        $response = $this->withHeaders($auth['headers'])
            ->getJson('/api/client-fields?search=recherche');

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.id', $field->id);
    }

    public function test_can_store_client_field(): void
    {
        $auth = $this->apiUser();

        $payload = [
            'name' => 'Nom du champ',
            'slug' => 'nom-du-champ',
            'type' => 'text',
            'options' => null,
            'required' => true,
            'status' => true,
            'sort_order' => 5,
        ];

        $response = $this->withHeaders($auth['headers'])
            ->postJson('/api/client-fields', $payload);

        $response->assertCreated()
            ->assertJsonPath('success', true)
            ->assertJsonPath('message', 'Champ créé avec succès.')
            ->assertJsonStructure([
                'success',
                'message',
                'data' => [
                    'id',
                    'name',
                    'slug',
                    'type',
                    'sort_order',
                    'status',
                    'created_at',
                    'updated_at',
                ],
            ]);

        $this->assertDatabaseHas('client_fields', [
            'name' => 'Nom du champ',
            'slug' => 'nom-du-champ',
            'type' => 'text',
        ]);
    }

    public function test_store_client_field_requires_unique_slug(): void
    {
        $auth = $this->apiUser();
        ClientField::factory()->create(['slug' => 'slug-existant']);

        $response = $this->withHeaders($auth['headers'])
            ->postJson('/api/client-fields', [
                'name' => 'Nouveau champ',
                'slug' => 'slug-existant',
                'type' => 'text',
            ]);

        $response->assertUnprocessable()
            ->assertJsonValidationErrors(['slug']);
    }

    public function test_can_show_client_field(): void
    {
        $auth = $this->apiUser();
        $field = ClientField::factory()->create();

        $response = $this->withHeaders($auth['headers'])
            ->getJson("/api/client-fields/{$field->id}");

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.id', $field->id)
            ->assertJsonPath('data.name', $field->name)
            ->assertJsonStructure([
                'success',
                'data' => [
                    'id',
                    'name',
                    'slug',
                    'type',
                    'sort_order',
                    'status',
                    'created_at',
                    'updated_at',
                ],
            ]);
    }

    public function test_can_update_client_field(): void
    {
        $auth = $this->apiUser();
        $field = ClientField::factory()->create([
            'name' => 'Ancien nom',
            'slug' => 'ancien-nom',
        ]);

        $payload = [
            'name' => 'Nouveau nom',
            'slug' => 'nouveau-nom',
            'type' => 'textarea',
            'options' => null,
            'required' => false,
            'status' => true,
            'sort_order' => 10,
        ];

        $response = $this->withHeaders($auth['headers'])
            ->putJson("/api/client-fields/{$field->id}", $payload);

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('message', 'Champ modifié avec succès.')
            ->assertJsonPath('data.name', 'Nouveau nom')
            ->assertJsonPath('data.slug', 'nouveau-nom');

        $this->assertDatabaseHas('client_fields', [
            'id' => $field->id,
            'name' => 'Nouveau nom',
            'slug' => 'nouveau-nom',
            'type' => 'textarea',
        ]);

        $this->assertDatabaseMissing('client_fields', [
            'id' => $field->id,
            'name' => 'Ancien nom',
            'slug' => 'ancien-nom',
        ]);
    }

    public function test_can_update_client_field_with_select_options(): void
    {
        $auth = $this->apiUser();
        $field = ClientField::factory()->create(['type' => 'text']);

        $response = $this->withHeaders($auth['headers'])
            ->putJson("/api/client-fields/{$field->id}", [
                'name' => 'Type de bien',
                'slug' => $field->slug,
                'type' => 'select',
                'options' => ['Maison', 'Appartement'],
                'required' => true,
                'status' => true,
                'sort_order' => 1,
            ]);

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.type', 'select');

        $this->assertDatabaseHas('client_fields', [
            'id' => $field->id,
            'name' => 'Type de bien',
            'type' => 'select',
        ]);
    }

    public function test_can_destroy_client_field(): void
    {
        $auth = $this->apiUser();
        $field = ClientField::factory()->create();

        $response = $this->withHeaders($auth['headers'])
            ->deleteJson("/api/client-fields/{$field->id}");

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('message', 'Champ supprimé avec succès.');

        $this->assertDatabaseMissing('client_fields', [
            'id' => $field->id,
        ]);
    }

    public function test_guest_cannot_access_client_fields(): void
    {
        $response = $this->getJson('/api/client-fields');

        $response->assertUnauthorized();
    }

    public function test_user_without_permission_cannot_view_client_fields(): void
    {
        $user = User::factory()->create();
        $token = $user->createToken('crm-api')->plainTextToken;

        $response = $this->withHeader('Authorization', "Bearer {$token}")
            ->getJson('/api/client-fields');

        $response->assertForbidden();
    }
}
