<?php

namespace Tests\Feature;

use App\Models\DocumentCategory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DocumentCategoryControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_to_login(): void
    {
        $response = $this->get(route('document-categories.index'));

        $response->assertRedirect(route('login'));
    }

    public function test_user_without_permission_cannot_view_index(): void
    {
        $this->actingAsRestrictedUser([]);

        $response = $this->get(route('document-categories.index'));

        $response->assertForbidden();
    }

    public function test_index_displays_categories(): void
    {
        $this->actingAsSuperAdmin();
        DocumentCategory::factory()->count(3)->create();

        $response = $this->get(route('document-categories.index'));

        $response->assertOk();
    }

    public function test_index_can_search_categories(): void
    {
        $this->actingAsSuperAdmin();
        $category = DocumentCategory::factory()->create(['name' => 'Contrat de vente']);
        DocumentCategory::factory()->create(['name' => 'Facture']);

        $response = $this->get(route('document-categories.index', ['search' => 'Contrat']));

        $response->assertOk()
            ->assertSee($category->name)
            ->assertDontSee('Facture');
    }

    public function test_create_displays_form(): void
    {
        $this->actingAsSuperAdmin();

        $response = $this->get(route('document-categories.create'));

        $response->assertOk();
    }

    public function test_store_creates_category(): void
    {
        $this->actingAsSuperAdmin();

        $payload = [
            'name' => 'Acte notarié',
            'slug' => 'acte-notarie',
            'description' => 'Actes authentiques',
            'status' => true,
            'sort_order' => 10,
        ];

        $response = $this->post(route('document-categories.store'), $payload);

        $response->assertRedirect(route('document-categories.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('document_categories', [
            'name' => 'Acte notarié',
            'slug' => 'acte-notarie',
        ]);

        $this->assertDatabaseHas('audit_logs', [
            'action' => 'document_category_created',
        ]);
    }

    public function test_store_requires_name(): void
    {
        $this->actingAsSuperAdmin();

        $response = $this->post(route('document-categories.store'), []);

        $response->assertSessionHasErrors(['name']);
    }

    public function test_show_displays_category(): void
    {
        $this->actingAsSuperAdmin();
        $category = DocumentCategory::factory()->create();

        $response = $this->get(route('document-categories.show', $category));

        $response->assertOk()
            ->assertSee($category->name);
    }

    public function test_edit_displays_form(): void
    {
        $this->actingAsSuperAdmin();
        $category = DocumentCategory::factory()->create();

        $response = $this->get(route('document-categories.edit', $category));

        $response->assertOk()
            ->assertSee($category->name);
    }

    public function test_update_modifies_category(): void
    {
        $this->actingAsSuperAdmin();
        $category = DocumentCategory::factory()->create(['name' => 'Ancien nom']);

        $response = $this->put(route('document-categories.update', $category), [
            'name' => 'Nouveau nom',
            'slug' => $category->slug,
            'status' => true,
        ]);

        $response->assertRedirect(route('document-categories.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('document_categories', [
            'id' => $category->id,
            'name' => 'Nouveau nom',
        ]);

        $this->assertDatabaseHas('audit_logs', [
            'action' => 'document_category_updated',
        ]);
    }

    public function test_destroy_deletes_category(): void
    {
        $this->actingAsSuperAdmin();
        $category = DocumentCategory::factory()->create();

        $response = $this->delete(route('document-categories.destroy', $category));

        $response->assertRedirect(route('document-categories.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('document_categories', [
            'id' => $category->id,
        ]);

        $this->assertDatabaseHas('audit_logs', [
            'action' => 'document_category_deleted',
        ]);
    }
}
