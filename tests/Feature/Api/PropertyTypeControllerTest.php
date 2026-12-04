<?php

namespace Tests\Feature\Api;

use App\Models\PropertyType;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\Fluent\AssertableJson;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class PropertyTypeControllerTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Crée un utilisateur authentifié avec le rôle Super Administrateur.
     */
    private function apiUser(): array
    {
        $role = Role::findOrCreate('Super Administrateur', 'web');

        foreach (['property-types.view', 'property-types.create', 'property-types.edit', 'property-types.delete'] as $permission) {
            Permission::findOrCreate($permission, 'web');
        }

        $role->syncPermissions(Permission::whereIn('name', [
            'property-types.view',
            'property-types.create',
            'property-types.edit',
            'property-types.delete',
        ])->get());

        $user = User::factory()->create([
            'status' => true,
        ]);

        $user->assignRole($role);

        $token = $user->createToken('test-api')->plainTextToken;

        return [
            'Authorization' => "Bearer {$token}",
        ];
    }

    public function test_can_list_property_types(): void
    {
        PropertyType::factory()->count(3)->create();

        $response = $this->withHeaders($this->apiUser())
            ->getJson('/api/property-types');

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJson(fn (AssertableJson $json) => $json
                ->where('success', true)
                ->has('data', 3)
                ->has('data.0', fn (AssertableJson $item) => $item
                    ->hasAll(['id', 'name', 'description', 'fields', 'status', 'created_at', 'updated_at'])
                )
                ->has('meta', fn (AssertableJson $meta) => $meta
                    ->hasAll(['current_page', 'last_page', 'per_page', 'total'])
                )
            );
    }

    public function test_can_create_property_type(): void
    {
        $payload = [
            'name' => 'Penthouse',
            'description' => 'Un penthouse de luxe.',
            'status' => true,
            'fields' => [
                'name' => ['surface', 'rooms', 'terrace'],
                'type' => ['number', 'number', 'boolean'],
            ],
        ];

        $response = $this->withHeaders($this->apiUser())
            ->postJson('/api/property-types', $payload);

        $response->assertCreated()
            ->assertJsonPath('success', true)
            ->assertJsonPath('message', 'Type de bien ajouté avec succès.')
            ->assertJsonPath('data.name', 'Penthouse')
            ->assertJsonPath('data.status', true)
            ->assertJsonPath('data.fields.surface', 'number')
            ->assertJsonPath('data.fields.rooms', 'number')
            ->assertJsonPath('data.fields.terrace', 'boolean');

        $this->assertDatabaseHas('property_types', [
            'name' => 'Penthouse',
            'description' => 'Un penthouse de luxe.',
            'status' => 1,
        ]);
    }

    public function test_can_show_property_type(): void
    {
        $propertyType = PropertyType::factory()->create([
            'name' => 'Villa',
        ]);

        $response = $this->withHeaders($this->apiUser())
            ->getJson("/api/property-types/{$propertyType->id}");

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.id', $propertyType->id)
            ->assertJsonPath('data.name', 'Villa')
            ->assertJson(fn (AssertableJson $json) => $json
                ->where('success', true)
                ->has('data', fn (AssertableJson $data) => $data
                    ->hasAll(['id', 'name', 'description', 'fields', 'status', 'created_at', 'updated_at'])
                )
            );
    }

    public function test_can_update_property_type(): void
    {
        $propertyType = PropertyType::factory()->create([
            'name' => 'Appartement ancien',
            'status' => false,
        ]);

        $payload = [
            'name' => 'Appartement rénové',
            'description' => 'Description mise à jour.',
            'status' => true,
            'fields' => [
                'name' => ['bedrooms', 'bathrooms'],
                'type' => ['number', 'number'],
            ],
        ];

        $response = $this->withHeaders($this->apiUser())
            ->putJson("/api/property-types/{$propertyType->id}", $payload);

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('message', 'Type de bien modifié avec succès.')
            ->assertJsonPath('data.name', 'Appartement rénové')
            ->assertJsonPath('data.status', true)
            ->assertJsonPath('data.fields.bedrooms', 'number')
            ->assertJsonPath('data.fields.bathrooms', 'number');

        $this->assertDatabaseHas('property_types', [
            'id' => $propertyType->id,
            'name' => 'Appartement rénové',
            'description' => 'Description mise à jour.',
            'status' => 1,
        ]);

        $this->assertDatabaseMissing('property_types', [
            'id' => $propertyType->id,
            'name' => 'Appartement ancien',
        ]);
    }

    public function test_can_delete_property_type(): void
    {
        $propertyType = PropertyType::factory()->create([
            'name' => 'Type à supprimer',
        ]);

        $response = $this->withHeaders($this->apiUser())
            ->deleteJson("/api/property-types/{$propertyType->id}");

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('message', 'Type de bien supprimé avec succès.');

        $this->assertDatabaseMissing('property_types', [
            'id' => $propertyType->id,
        ]);
    }
}
