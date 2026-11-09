<?php

namespace Tests\Feature;

use App\Models\ClientField;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ClientFieldControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_to_login(): void
    {
        $response = $this->get(route('client-fields.index'));

        $response->assertRedirect(route('login'));
    }

    public function test_user_without_permission_cannot_view_index(): void
    {
        $this->actingAsRestrictedUser([]);

        $response = $this->get(route('client-fields.index'));

        $response->assertForbidden();
    }

    public function test_index_displays_client_fields(): void
    {
        $this->actingAsSuperAdmin();
        ClientField::factory()->count(3)->create();

        $response = $this->get(route('client-fields.index'));

        $response->assertOk();
    }

    public function test_index_can_search_client_fields(): void
    {
        $this->actingAsSuperAdmin();
        ClientField::factory()->create(['name' => 'Field Alpha', 'slug' => 'field-alpha']);
        ClientField::factory()->create(['name' => 'Field Beta', 'slug' => 'field-beta']);

        $response = $this->get(route('client-fields.index', ['search' => 'Alpha']));

        $response->assertOk()
            ->assertSee('Field Alpha')
            ->assertDontSee('Field Beta');
    }

    public function test_create_displays_form(): void
    {
        $this->actingAsSuperAdmin();

        $response = $this->get(route('client-fields.create'));

        $response->assertOk();
    }

    public function test_store_creates_client_field(): void
    {
        $this->actingAsSuperAdmin();

        $payload = [
            'name' => 'Date de naissance',
            'slug' => 'date-de-naissance',
            'type' => 'date',
            'options' => null,
            'required' => '1',
            'status' => '1',
            'sort_order' => '5',
        ];

        $response = $this->post(route('client-fields.store'), $payload);

        $response->assertRedirect(route('client-fields.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('client_fields', [
            'name' => 'Date de naissance',
            'slug' => 'date-de-naissance',
            'type' => 'date',
            'required' => true,
            'status' => true,
            'sort_order' => 5,
        ]);

        $this->assertDatabaseHas('audit_logs', [
            'action' => 'client_field_created',
        ]);
    }

    public function test_store_requires_unique_slug(): void
    {
        $this->actingAsSuperAdmin();
        ClientField::factory()->create(['slug' => 'unique-slug']);

        $response = $this->post(route('client-fields.store'), [
            'name' => 'Test',
            'slug' => 'unique-slug',
            'type' => 'text',
        ]);

        $response->assertSessionHasErrors('slug');
    }

    public function test_show_displays_client_field(): void
    {
        $this->actingAsSuperAdmin();
        $clientField = ClientField::factory()->create();

        $response = $this->get(route('client-fields.show', $clientField));

        $response->assertOk()
            ->assertSee($clientField->name);
    }

    public function test_edit_displays_form(): void
    {
        $this->actingAsSuperAdmin();
        $clientField = ClientField::factory()->create();

        $response = $this->get(route('client-fields.edit', $clientField));

        $response->assertOk()
            ->assertSee($clientField->name);
    }

    public function test_update_modifies_client_field(): void
    {
        $this->actingAsSuperAdmin();
        $clientField = ClientField::factory()->create(['name' => 'Old Field']);

        $payload = [
            'name' => 'Updated Field',
            'slug' => $clientField->slug,
            'type' => 'text',
            'required' => '0',
            'status' => '0',
            'sort_order' => '10',
        ];

        $response = $this->put(route('client-fields.update', $clientField), $payload);

        $response->assertRedirect(route('client-fields.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('client_fields', [
            'id' => $clientField->id,
            'name' => 'Updated Field',
            'status' => false,
            'sort_order' => 10,
        ]);

        $this->assertDatabaseHas('audit_logs', [
            'action' => 'client_field_updated',
        ]);
    }

    public function test_destroy_deletes_client_field(): void
    {
        $this->actingAsSuperAdmin();
        $clientField = ClientField::factory()->create();

        $response = $this->delete(route('client-fields.destroy', $clientField));

        $response->assertRedirect(route('client-fields.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('client_fields', [
            'id' => $clientField->id,
        ]);

        $this->assertDatabaseHas('audit_logs', [
            'action' => 'client_field_deleted',
        ]);
    }

    public function test_user_without_create_permission_cannot_store(): void
    {
        $this->actingAsRestrictedUser(['client-fields.view']);

        $response = $this->post(route('client-fields.store'), [
            'name' => 'Test',
            'slug' => 'test',
            'type' => 'text',
        ]);

        $response->assertForbidden();
    }
}
