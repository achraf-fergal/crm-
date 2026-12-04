<?php

namespace Tests\Feature;

use App\Models\PropertyType;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PropertyTypeControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_to_login(): void
    {
        $response = $this->get(route('property-types.index'));

        $response->assertRedirect(route('login'));
    }

    public function test_user_without_permission_cannot_view_index(): void
    {
        $this->actingAsRestrictedUser([]);

        $response = $this->get(route('property-types.index'));

        $response->assertForbidden();
    }

    public function test_index_displays_property_types(): void
    {
        $this->actingAsSuperAdmin();
        PropertyType::factory()->count(3)->create();

        $response = $this->get(route('property-types.index'));

        $response->assertOk();
    }

    public function test_index_can_search_property_types(): void
    {
        $this->actingAsSuperAdmin();
        PropertyType::factory()->create(['name' => 'Villa luxe']);
        PropertyType::factory()->create(['name' => 'Appartement standard']);

        $response = $this->get(route('property-types.index', ['search' => 'Villa']));

        $response->assertOk()
            ->assertSee('Villa luxe')
            ->assertDontSee('Appartement standard');
    }

    public function test_create_displays_form(): void
    {
        $this->actingAsSuperAdmin();

        $response = $this->get(route('property-types.create'));

        $response->assertOk();
    }

    public function test_store_creates_property_type(): void
    {
        $this->actingAsSuperAdmin();

        $payload = [
            'name' => 'Penthouse',
            'description' => 'Un penthouse de luxe',
            'status' => '1',
            'fields' => [
                'name' => ['Surface', 'Terrasse'],
                'type' => ['number', 'text'],
            ],
        ];

        $response = $this->post(route('property-types.store'), $payload);

        $response->assertRedirect(route('property-types.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('property_types', [
            'name' => 'Penthouse',
            'description' => 'Un penthouse de luxe',
            'status' => true,
        ]);

        $this->assertDatabaseHas('audit_logs', [
            'action' => 'property_type_created',
        ]);
    }

    public function test_store_requires_name(): void
    {
        $this->actingAsSuperAdmin();

        $response = $this->post(route('property-types.store'), [
            'status' => '1',
        ]);

        $response->assertSessionHasErrors('name');
    }

    public function test_store_requires_unique_name(): void
    {
        $this->actingAsSuperAdmin();
        PropertyType::factory()->create(['name' => 'Unique Type']);

        $response = $this->post(route('property-types.store'), [
            'name' => 'Unique Type',
            'status' => '1',
        ]);

        $response->assertSessionHasErrors('name');
    }

    public function test_show_displays_property_type(): void
    {
        $this->actingAsSuperAdmin();
        $propertyType = PropertyType::factory()->create();

        $response = $this->get(route('property-types.show', $propertyType));

        $response->assertOk()
            ->assertSee($propertyType->name);
    }

    public function test_edit_displays_form(): void
    {
        $this->actingAsSuperAdmin();
        $propertyType = PropertyType::factory()->create();

        $response = $this->get(route('property-types.edit', $propertyType));

        $response->assertOk()
            ->assertSee($propertyType->name);
    }

    public function test_update_modifies_property_type(): void
    {
        $this->actingAsSuperAdmin();
        $propertyType = PropertyType::factory()->create(['name' => 'Old Name']);

        $payload = [
            'name' => 'New Name',
            'description' => 'Updated description',
            'status' => '0',
        ];

        $response = $this->put(route('property-types.update', $propertyType), $payload);

        $response->assertRedirect(route('property-types.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('property_types', [
            'id' => $propertyType->id,
            'name' => 'New Name',
            'status' => false,
        ]);

        $this->assertDatabaseHas('audit_logs', [
            'action' => 'property_type_updated',
        ]);
    }

    public function test_destroy_deletes_property_type(): void
    {
        $this->actingAsSuperAdmin();
        $propertyType = PropertyType::factory()->create();

        $response = $this->delete(route('property-types.destroy', $propertyType));

        $response->assertRedirect(route('property-types.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('property_types', [
            'id' => $propertyType->id,
        ]);

        $this->assertDatabaseHas('audit_logs', [
            'action' => 'property_type_deleted',
        ]);
    }

    public function test_user_without_create_permission_cannot_access_store(): void
    {
        $this->actingAsRestrictedUser(['property-types.view']);

        $response = $this->post(route('property-types.store'), [
            'name' => 'Test',
            'status' => '1',
        ]);

        $response->assertForbidden();
    }
}
