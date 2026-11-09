<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\Note;
use App\Models\Property;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NoteControllerTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->artisan('migrate');
        $this->seed(RolePermissionSeeder::class);
    }

    protected function adminUser(): User
    {
        $user = User::factory()->create();
        $user->assignRole('Administrateur');

        return $user;
    }

    public function test_user_with_permission_can_list_notes(): void
    {
        $user = $this->adminUser();
        $note = Note::factory()->create(['content' => 'Note de test visible dans la liste']);

        $response = $this->actingAs($user)
            ->get(route('notes.index'));

        $response->assertOk();
        $response->assertViewIs('notes.index');
        $response->assertSee('Note de test visible dans la liste');
    }

    public function test_user_can_search_notes(): void
    {
        $user = $this->adminUser();
        $note = Note::factory()->create(['content' => 'Note très spécifique Atlas']);
        Note::factory()->create(['content' => 'Autre note']);

        $response = $this->actingAs($user)
            ->get(route('notes.index', ['search' => 'Atlas']));

        $response->assertOk();
        $response->assertSee('Note très spécifique Atlas');
        $response->assertDontSee('Autre note');
    }

    public function test_user_with_permission_can_create_note_on_client(): void
    {
        $user = $this->adminUser();
        $client = Client::factory()->create();

        $response = $this->actingAs($user)
            ->post(route('notes.store'), [
                'noteable_type' => 'client',
                'noteable_id' => $client->id,
                'content' => 'Nouvelle note sur le client',
            ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('notes', [
            'noteable_type' => Client::class,
            'noteable_id' => $client->id,
            'content' => 'Nouvelle note sur le client',
            'user_id' => $user->id,
        ]);
    }

    public function test_user_can_create_note_on_property(): void
    {
        $user = $this->adminUser();
        $property = Property::factory()->create();

        $response = $this->actingAs($user)
            ->post(route('notes.store'), [
                'noteable_type' => 'property',
                'noteable_id' => $property->id,
                'content' => 'Note sur le bien',
            ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('notes', [
            'noteable_type' => Property::class,
            'noteable_id' => $property->id,
            'content' => 'Note sur le bien',
        ]);
    }

    public function test_note_creation_requires_content(): void
    {
        $user = $this->adminUser();
        $client = Client::factory()->create();

        $response = $this->actingAs($user)
            ->post(route('notes.store'), [
                'noteable_type' => 'client',
                'noteable_id' => $client->id,
                'content' => '',
            ]);

        $response->assertSessionHasErrors('content');
    }

    public function test_note_creation_rejects_invalid_type(): void
    {
        $user = $this->adminUser();
        $client = Client::factory()->create();

        $response = $this->actingAs($user)
            ->post(route('notes.store'), [
                'noteable_type' => 'invalid_type',
                'noteable_id' => $client->id,
                'content' => 'Note',
            ]);

        $response->assertSessionHasErrors('noteable_type');
    }

    public function test_note_creation_fails_for_nonexistent_entity(): void
    {
        $user = $this->adminUser();

        $response = $this->actingAs($user)
            ->post(route('notes.store'), [
                'noteable_type' => 'client',
                'noteable_id' => 99999,
                'content' => 'Note',
            ]);

        $response->assertNotFound();
    }

    public function test_user_with_permission_can_delete_note(): void
    {
        $user = $this->adminUser();
        $note = Note::factory()->create();

        $response = $this->actingAs($user)
            ->delete(route('notes.destroy', $note));

        $response->assertRedirect();
        $this->assertDatabaseMissing('notes', ['id' => $note->id]);
    }

    public function test_user_without_permission_cannot_access_notes(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)
            ->get(route('notes.index'));

        $response->assertForbidden();
    }

    public function test_user_without_permission_cannot_create_note(): void
    {
        $user = User::factory()->create();
        $client = Client::factory()->create();

        $response = $this->actingAs($user)
            ->post(route('notes.store'), [
                'noteable_type' => 'client',
                'noteable_id' => $client->id,
                'content' => 'Note non autorisée',
            ]);

        $response->assertForbidden();
    }

    public function test_notes_are_visible_on_client_show_page(): void
    {
        $user = $this->adminUser();
        $client = Client::factory()->create();
        $note = Note::factory()->create([
            'noteable_type' => Client::class,
            'noteable_id' => $client->id,
            'content' => 'Note visible sur fiche client',
        ]);

        $response = $this->actingAs($user)
            ->get(route('clients.show', $client));

        $response->assertOk();
        $response->assertSee('Note visible sur fiche client');
    }
}
