<?php

namespace Tests\Feature\Api;

use App\Models\DocumentCategory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DocumentCategoryControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_can_list_categories(): void
    {
        $this->actingAsSuperAdmin();
        DocumentCategory::factory()->count(3)->create();

        $response = $this->getJson('/api/document-categories');

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonStructure([
                'success',
                'data',
            ]);
    }

    public function test_can_create_category(): void
    {
        $this->actingAsSuperAdmin();

        $payload = [
            'name' => 'Acte notarié',
            'slug' => 'acte-notarie',
            'description' => 'Actes authentiques',
            'status' => true,
            'sort_order' => 10,
        ];

        $response = $this->postJson('/api/document-categories', $payload);

        $response->assertCreated()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.name', 'Acte notarié');

        $this->assertDatabaseHas('document_categories', [
            'slug' => 'acte-notarie',
        ]);
    }

    public function test_cannot_create_category_without_name(): void
    {
        $this->actingAsSuperAdmin();

        $response = $this->postJson('/api/document-categories', []);

        $response->assertUnprocessable()
            ->assertJsonValidationErrors(['name']);
    }

    public function test_can_show_category(): void
    {
        $this->actingAsSuperAdmin();
        $category = DocumentCategory::factory()->create();

        $response = $this->getJson('/api/document-categories/'.$category->id);

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.id', $category->id);
    }

    public function test_can_update_category(): void
    {
        $this->actingAsSuperAdmin();
        $category = DocumentCategory::factory()->create(['name' => 'Ancien nom']);

        $response = $this->putJson('/api/document-categories/'.$category->id, [
            'name' => 'Nouveau nom',
            'slug' => $category->slug,
            'status' => true,
        ]);

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.name', 'Nouveau nom');

        $this->assertDatabaseHas('document_categories', [
            'id' => $category->id,
            'name' => 'Nouveau nom',
        ]);
    }

    public function test_can_delete_category(): void
    {
        $this->actingAsSuperAdmin();
        $category = DocumentCategory::factory()->create();

        $response = $this->deleteJson('/api/document-categories/'.$category->id);

        $response->assertOk()
            ->assertJsonPath('success', true);

        $this->assertDatabaseMissing('document_categories', [
            'id' => $category->id,
        ]);
    }
}
