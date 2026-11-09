<?php

namespace Tests\Feature\Api;

use App\Models\Client;
use App\Models\Document;
use App\Models\DocumentCategory;
use App\Models\Property;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class DocumentControllerTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
    }

    private function documentPayload(array $overrides = []): array
    {
        $client = Client::factory()->create();
        $category = DocumentCategory::factory()->create();

        return array_merge([
            'documentable_type' => 'App\\Models\\Client',
            'documentable_id' => $client->id,
            'document_category_id' => $category->id,
            'title' => 'Contrat de vente',
            'file' => UploadedFile::fake()->create('contrat.pdf', 100),
            'notes' => 'Notes du document',
        ], $overrides);
    }

    public function test_can_list_documents(): void
    {
        $this->actingAsSuperAdmin();
        Document::factory()->count(3)->create();

        $response = $this->getJson('/api/documents');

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

    public function test_can_create_document(): void
    {
        $this->actingAsSuperAdmin();
        $payload = $this->documentPayload();

        $response = $this->postJson('/api/documents', $payload);

        $response->assertCreated()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.title', 'Contrat de vente');

        $this->assertDatabaseHas('documents', [
            'title' => 'Contrat de vente',
            'documentable_type' => 'App\\Models\\Client',
        ]);
    }

    public function test_cannot_create_document_without_file(): void
    {
        $this->actingAsSuperAdmin();
        $client = Client::factory()->create();
        $category = DocumentCategory::factory()->create();

        $response = $this->postJson('/api/documents', [
            'documentable_type' => 'App\\Models\\Client',
            'documentable_id' => $client->id,
            'document_category_id' => $category->id,
            'title' => 'Contrat',
        ]);

        $response->assertUnprocessable()
            ->assertJsonValidationErrors(['file']);
    }

    public function test_can_show_document(): void
    {
        $this->actingAsSuperAdmin();
        $document = Document::factory()->create();

        $response = $this->getJson('/api/documents/'.$document->id);

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.id', $document->id);
    }

    public function test_can_update_document(): void
    {
        $this->actingAsSuperAdmin();
        $document = Document::factory()->create(['title' => 'Ancien titre']);
        $newCategory = DocumentCategory::factory()->create();

        $response = $this->putJson('/api/documents/'.$document->id, [
            'document_category_id' => $newCategory->id,
            'title' => 'Nouveau titre',
            'notes' => 'Notes mises à jour',
        ]);

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.title', 'Nouveau titre');

        $this->assertDatabaseHas('documents', [
            'id' => $document->id,
            'title' => 'Nouveau titre',
            'document_category_id' => $newCategory->id,
        ]);
    }

    public function test_can_replace_file_on_update(): void
    {
        $this->actingAsSuperAdmin();
        $document = Document::factory()->create();
        $newFile = UploadedFile::fake()->create('nouveau.pdf', 150);

        $response = $this->putJson('/api/documents/'.$document->id, [
            'document_category_id' => $document->document_category_id,
            'title' => $document->title,
            'file' => $newFile,
        ]);

        $response->assertOk()
            ->assertJsonPath('success', true);

        $document->refresh();
        Storage::disk('local')->assertExists($document->path);
    }

    public function test_can_delete_document(): void
    {
        $this->actingAsSuperAdmin();
        $document = Document::factory()->create();
        $path = $document->path;

        $response = $this->deleteJson('/api/documents/'.$document->id);

        $response->assertOk()
            ->assertJsonPath('success', true);

        $this->assertDatabaseMissing('documents', [
            'id' => $document->id,
        ]);

        Storage::disk('local')->assertMissing($path);
    }

    public function test_can_download_document(): void
    {
        $this->actingAsSuperAdmin();
        $document = Document::factory()->create();

        $response = $this->get('/api/documents/'.$document->id.'/download');

        $response->assertOk()
            ->assertHeader('content-disposition', 'attachment; filename='.$document->original_name);
    }

    public function test_can_attach_document_to_property(): void
    {
        $this->actingAsSuperAdmin();
        $property = Property::factory()->create();
        $category = DocumentCategory::factory()->create();

        $response = $this->postJson('/api/documents', [
            'documentable_type' => 'App\\Models\\Property',
            'documentable_id' => $property->id,
            'document_category_id' => $category->id,
            'title' => 'Plan du bien',
            'file' => UploadedFile::fake()->create('plan.pdf', 80),
        ]);

        $response->assertCreated()
            ->assertJsonPath('success', true);

        $this->assertDatabaseHas('documents', [
            'documentable_type' => 'App\\Models\\Property',
            'documentable_id' => $property->id,
            'title' => 'Plan du bien',
        ]);
    }
}
