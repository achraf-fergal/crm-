<?php

namespace Tests\Feature;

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

    public function test_guest_is_redirected_to_login(): void
    {
        $response = $this->get(route('documents.index'));

        $response->assertRedirect(route('login'));
    }

    public function test_user_without_permission_cannot_view_index(): void
    {
        $this->actingAsRestrictedUser([]);

        $response = $this->get(route('documents.index'));

        $response->assertForbidden();
    }

    public function test_index_displays_documents(): void
    {
        $this->actingAsSuperAdmin();
        Document::factory()->count(3)->create();

        $response = $this->get(route('documents.index'));

        $response->assertOk();
    }

    public function test_index_can_search_documents(): void
    {
        $this->actingAsSuperAdmin();
        $document = Document::factory()->create(['title' => 'Contrat de vente']);
        Document::factory()->create(['title' => 'Facture électricité']);

        $response = $this->get(route('documents.index', ['search' => 'Contrat']));

        $response->assertOk()
            ->assertSee($document->title)
            ->assertDontSee('Facture électricité');
    }

    public function test_create_displays_form(): void
    {
        $this->actingAsSuperAdmin();
        Client::factory()->create();
        Property::factory()->create();

        $response = $this->get(route('documents.create'));

        $response->assertOk();
    }

    public function test_store_creates_document(): void
    {
        $this->actingAsSuperAdmin();
        $client = Client::factory()->create();
        $category = DocumentCategory::factory()->create();
        $file = UploadedFile::fake()->create('contrat.pdf', 100);

        $payload = [
            'documentable_type' => 'App\\Models\\Client',
            'documentable_id' => $client->id,
            'document_category_id' => $category->id,
            'title' => 'Contrat de vente',
            'file' => $file,
            'notes' => 'Notes du document',
        ];

        $response = $this->post(route('documents.store'), $payload);

        $response->assertRedirect(route('documents.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('documents', [
            'documentable_type' => 'App\\Models\\Client',
            'documentable_id' => $client->id,
            'document_category_id' => $category->id,
            'title' => 'Contrat de vente',
        ]);

        $this->assertDatabaseHas('audit_logs', [
            'action' => 'document_created',
        ]);
    }

    public function test_store_requires_file_and_title_and_category(): void
    {
        $this->actingAsSuperAdmin();

        $response = $this->post(route('documents.store'), []);

        $response->assertSessionHasErrors([
            'file',
            'title',
            'document_category_id',
            'documentable_type',
            'documentable_id',
        ]);
    }

    public function test_show_displays_document(): void
    {
        $this->actingAsSuperAdmin();
        $document = Document::factory()->create();

        $response = $this->get(route('documents.show', $document));

        $response->assertOk()
            ->assertSee($document->reference);
    }

    public function test_edit_displays_form(): void
    {
        $this->actingAsSuperAdmin();
        $document = Document::factory()->create();

        $response = $this->get(route('documents.edit', $document));

        $response->assertOk()
            ->assertSee($document->reference);
    }

    public function test_update_modifies_document(): void
    {
        $this->actingAsSuperAdmin();
        $document = Document::factory()->create(['title' => 'Ancien titre']);
        $newCategory = DocumentCategory::factory()->create();

        $response = $this->put(route('documents.update', $document), [
            'document_category_id' => $newCategory->id,
            'title' => 'Nouveau titre',
            'notes' => 'Notes mises à jour',
        ]);

        $response->assertRedirect(route('documents.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('documents', [
            'id' => $document->id,
            'title' => 'Nouveau titre',
            'document_category_id' => $newCategory->id,
        ]);

        $this->assertDatabaseHas('audit_logs', [
            'action' => 'document_updated',
        ]);
    }

    public function test_update_can_replace_file(): void
    {
        $this->actingAsSuperAdmin();
        $document = Document::factory()->create();
        $newFile = UploadedFile::fake()->create('nouveau.pdf', 150);

        $response = $this->put(route('documents.update', $document), [
            'document_category_id' => $document->document_category_id,
            'title' => $document->title,
            'file' => $newFile,
        ]);

        $response->assertRedirect(route('documents.index'))
            ->assertSessionHas('success');

        $document->refresh();
        Storage::disk('local')->assertExists($document->path);
    }

    public function test_destroy_deletes_document_and_file(): void
    {
        $this->actingAsSuperAdmin();
        $document = Document::factory()->create();
        $path = $document->path;

        $response = $this->delete(route('documents.destroy', $document));

        $response->assertRedirect(route('documents.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('documents', [
            'id' => $document->id,
        ]);

        Storage::disk('local')->assertMissing($path);

        $this->assertDatabaseHas('audit_logs', [
            'action' => 'document_deleted',
        ]);
    }

    public function test_download_returns_file(): void
    {
        $this->actingAsSuperAdmin();
        $document = Document::factory()->create();

        $response = $this->get(route('documents.download', $document));

        $response->assertOk()
            ->assertHeader('content-disposition', 'attachment; filename='.$document->original_name);
    }
}
