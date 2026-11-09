<?php

namespace Tests\Feature\Api;

use App\Models\Phase;
use App\Models\Property;
use App\Models\PropertyImage;
use App\Models\PropertyStatus;
use App\Models\PropertyType;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class PropertyControllerTest extends TestCase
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

        $permissions = [
            'properties.view',
            'properties.create',
            'properties.edit',
            'properties.delete',
            'property-images.delete',
        ];

        foreach ($permissions as $permission) {
            Permission::firstOrCreate(
                ['name' => $permission, 'guard_name' => 'web'],
                ['name' => $permission, 'guard_name' => 'web']
            );
        }

        $role->syncPermissions($permissions);

        $user = User::factory()->create();
        $user->assignRole('Super Administrateur');

        $token = $user->createToken('crm-api')->plainTextToken;

        return [
            'user' => $user,
            'headers' => ['Authorization' => "Bearer {$token}"],
        ];
    }

    public function test_can_list_properties(): void
    {
        $auth = $this->apiUser();
        Property::factory()->count(3)->create();

        $response = $this->withHeaders($auth['headers'])
            ->getJson('/api/properties');

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonStructure([
                'success',
                'data' => [
                    '*' => [
                        'id',
                        'reference',
                        'title',
                        'surface',
                        'price',
                        'status',
                        'phase',
                        'property_type',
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

    public function test_can_search_properties(): void
    {
        $auth = $this->apiUser();
        $property = Property::factory()->create(['title' => 'Villa moderne avec piscine']);
        Property::factory()->count(2)->create();

        $response = $this->withHeaders($auth['headers'])
            ->getJson('/api/properties?search=Villa moderne');

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.id', $property->id);
    }

    public function test_can_filter_properties_by_status_and_type(): void
    {
        $auth = $this->apiUser();
        $type = PropertyType::factory()->create();
        $availableStatus = PropertyStatus::factory()->available()->create();
        $reservedStatus = PropertyStatus::factory()->reserved()->create();

        $property = Property::factory()->create([
            'property_status_id' => $availableStatus->id,
            'property_type_id' => $type->id,
        ]);
        Property::factory()->count(2)->create(['property_status_id' => $reservedStatus->id]);

        $response = $this->withHeaders($auth['headers'])
            ->getJson("/api/properties?property_status_id={$availableStatus->id}&property_type_id={$type->id}");

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.id', $property->id);
    }

    public function test_can_create_property(): void
    {
        $auth = $this->apiUser();
        $phase = Phase::factory()->create();
        $type = PropertyType::factory()->create();
        $status = PropertyStatus::factory()->available()->create();

        $payload = [
            'phase_id' => $phase->id,
            'property_type_id' => $type->id,
            'property_status_id' => $status->id,
            'reference' => 'PROP-TEST-001',
            'title' => 'Appartement T3',
            'description' => 'Superbe appartement lumineux',
            'surface' => 75.5,
            'price' => 250000,
            'dynamic_fields' => [
                'Piscine' => true,
                'Jardin' => false,
            ],
        ];

        $response = $this->withHeaders($auth['headers'])
            ->postJson('/api/properties', $payload);

        $response->assertCreated()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.reference', 'PROP-TEST-001')
            ->assertJsonPath('data.title', 'Appartement T3')
            ->assertJsonStructure([
                'success',
                'message',
                'data' => [
                    'id',
                    'reference',
                    'title',
                    'description',
                    'surface',
                    'price',
                    'status',
                    'dynamic_fields',
                    'phase',
                    'property_type',
                    'images',
                    'cover_image',
                    'created_at',
                    'updated_at',
                ],
            ]);

        $this->assertDatabaseHas('properties', [
            'reference' => 'PROP-TEST-001',
            'title' => 'Appartement T3',
            'surface' => 75.5,
            'price' => 250000,
            'phase_id' => $phase->id,
            'property_type_id' => $type->id,
            'property_status_id' => $status->id,
        ]);
    }

    public function test_can_create_property_with_images(): void
    {
        if (! extension_loaded('gd')) {
            $this->markTestSkipped('L\'extension GD n\'est pas installée.');
        }

        Storage::fake('public');

        $auth = $this->apiUser();
        $phase = Phase::factory()->create();
        $type = PropertyType::factory()->create();
        $status = PropertyStatus::factory()->available()->create();

        $image = UploadedFile::fake()->image('property.jpg');

        $payload = [
            'phase_id' => $phase->id,
            'property_type_id' => $type->id,
            'property_status_id' => $status->id,
            'reference' => 'PROP-IMG-001',
            'title' => 'Maison avec images',
            'description' => 'Maison test',
            'surface' => 120,
            'price' => 350000,
            'images' => [$image],
        ];

        $response = $this->withHeaders($auth['headers'])
            ->postJson('/api/properties', $payload);

        $response->assertCreated()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.reference', 'PROP-IMG-001');

        $propertyId = $response->json('data.id');

        $this->assertDatabaseHas('properties', [
            'id' => $propertyId,
            'reference' => 'PROP-IMG-001',
        ]);

        $this->assertDatabaseHas('property_images', [
            'property_id' => $propertyId,
            'is_cover' => true,
        ]);
    }

    public function test_can_show_property(): void
    {
        $auth = $this->apiUser();
        $property = Property::factory()->create();

        $response = $this->withHeaders($auth['headers'])
            ->getJson("/api/properties/{$property->id}");

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.id', $property->id)
            ->assertJsonPath('data.reference', $property->reference)
            ->assertJsonStructure([
                'success',
                'data' => [
                    'id',
                    'reference',
                    'title',
                    'description',
                    'surface',
                    'price',
                    'status',
                    'dynamic_fields',
                    'phase',
                    'property_type',
                    'images',
                    'cover_image',
                    'created_at',
                    'updated_at',
                    'visit_reports',
                ],
            ]);
    }

    public function test_can_update_property(): void
    {
        $auth = $this->apiUser();
        $property = Property::factory()->create();
        $newPhase = Phase::factory()->create();
        $newType = PropertyType::factory()->create();
        $newStatus = PropertyStatus::factory()->reserved()->create();

        $payload = [
            'phase_id' => $newPhase->id,
            'property_type_id' => $newType->id,
            'property_status_id' => $newStatus->id,
            'reference' => $property->reference,
            'title' => 'Titre mis à jour',
            'description' => 'Description mise à jour',
            'surface' => 95,
            'price' => 300000,
            'dynamic_fields' => [
                'Terrasse' => true,
            ],
        ];

        $response = $this->withHeaders($auth['headers'])
            ->putJson("/api/properties/{$property->id}", $payload);

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.title', 'Titre mis à jour')
            ->assertJsonPath('data.status.name', 'Réservé')
            ->assertJsonStructure([
                'success',
                'message',
                'data',
            ]);

        $this->assertDatabaseHas('properties', [
            'id' => $property->id,
            'title' => 'Titre mis à jour',
            'description' => 'Description mise à jour',
            'surface' => 95,
            'price' => 300000,
            'property_status_id' => $newStatus->id,
            'phase_id' => $newPhase->id,
            'property_type_id' => $newType->id,
        ]);
    }

    public function test_can_update_property_with_cover_image(): void
    {
        if (! extension_loaded('gd')) {
            $this->markTestSkipped('L\'extension GD n\'est pas installée.');
        }

        Storage::fake('public');

        $auth = $this->apiUser();
        $property = Property::factory()->create();
        $image = PropertyImage::create([
            'property_id' => $property->id,
            'path' => 'properties/test.jpg',
            'original_name' => 'test.jpg',
            'is_cover' => false,
            'sort_order' => 1,
        ]);

        $payload = [
            'phase_id' => $property->phase_id,
            'property_type_id' => $property->property_type_id,
            'property_status_id' => $property->property_status_id,
            'reference' => $property->reference,
            'title' => $property->title,
            'surface' => $property->surface,
            'price' => $property->price,
            'cover_image_id' => $image->id,
        ];

        $response = $this->withHeaders($auth['headers'])
            ->putJson("/api/properties/{$property->id}", $payload);

        $response->assertOk()
            ->assertJsonPath('success', true);

        $this->assertDatabaseHas('property_images', [
            'id' => $image->id,
            'property_id' => $property->id,
            'is_cover' => true,
        ]);
    }

    public function test_can_delete_property(): void
    {
        $auth = $this->apiUser();
        $property = Property::factory()->create();

        $response = $this->withHeaders($auth['headers'])
            ->deleteJson("/api/properties/{$property->id}");

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonStructure([
                'success',
                'message',
            ]);

        $this->assertDatabaseMissing('properties', [
            'id' => $property->id,
        ]);
    }

    public function test_can_delete_property_image(): void
    {
        Storage::fake('public');

        $auth = $this->apiUser();
        $property = Property::factory()->create();
        $image = PropertyImage::create([
            'property_id' => $property->id,
            'path' => 'properties/test-image.jpg',
            'original_name' => 'test-image.jpg',
            'is_cover' => true,
            'sort_order' => 1,
        ]);

        $response = $this->withHeaders($auth['headers'])
            ->deleteJson("/api/property-images/{$image->id}");

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonStructure([
                'success',
                'message',
            ]);

        $this->assertDatabaseMissing('property_images', [
            'id' => $image->id,
        ]);
    }

    public function test_guest_cannot_access_properties(): void
    {
        $response = $this->getJson('/api/properties');

        $response->assertUnauthorized();
    }

    public function test_user_without_permission_cannot_create_property(): void
    {
        $user = User::factory()->create();
        $token = $user->createToken('crm-api')->plainTextToken;

        $phase = Phase::factory()->create();
        $type = PropertyType::factory()->create();
        $status = PropertyStatus::factory()->available()->create();

        $response = $this->withHeader('Authorization', "Bearer {$token}")
            ->postJson('/api/properties', [
                'phase_id' => $phase->id,
                'property_type_id' => $type->id,
                'property_status_id' => $status->id,
                'reference' => 'PROP-FORBIDDEN-001',
                'title' => 'Test',
                'surface' => 50,
                'price' => 100000,
            ]);

        $response->assertForbidden();
    }
}
