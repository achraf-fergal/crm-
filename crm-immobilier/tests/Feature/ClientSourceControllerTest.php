<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\ClientSource;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ClientSourceControllerTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolePermissionSeeder::class);
        $this->user = User::factory()->create();
        $this->user->assignRole('Super Administrateur');
    }

    public function test_index_page_is_accessible(): void
    {
        ClientSource::factory()->count(3)->create();

        $response = $this->actingAs($this->user)->get(route('client-sources.index'));

        $response->assertOk();
        $response->assertViewIs('client-sources.index');
    }

    public function test_source_can_be_created(): void
    {
        $response = $this->actingAs($this->user)->post(route('client-sources.store'), [
            'name' => 'WhatsApp',
            'color' => '#25D366',
            'status' => true,
            'sort_order' => 1,
        ]);

        $response->assertRedirect(route('client-sources.index'));
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('client_sources', [
            'name' => 'WhatsApp',
            'slug' => 'whatsapp',
            'color' => '#25D366',
        ]);
    }

    public function test_source_can_be_updated(): void
    {
        $source = ClientSource::factory()->create(['name' => 'Ancien nom']);

        $response = $this->actingAs($this->user)->put(route('client-sources.update', $source), [
            'name' => 'Nouveau nom',
            'color' => '#000000',
            'status' => false,
            'sort_order' => 5,
        ]);

        $response->assertRedirect(route('client-sources.index'));

        $this->assertDatabaseHas('client_sources', [
            'id' => $source->id,
            'name' => 'Nouveau nom',
            'slug' => 'nouveau-nom',
            'status' => false,
        ]);
    }

    public function test_source_with_clients_cannot_be_deleted(): void
    {
        $source = ClientSource::factory()->create();
        Client::factory()->create(['client_source_id' => $source->id]);

        $response = $this->actingAs($this->user)->delete(route('client-sources.destroy', $source));

        $response->assertRedirect(route('client-sources.index'));
        $response->assertSessionHas('error');

        $this->assertDatabaseHas('client_sources', ['id' => $source->id]);
    }

    public function test_source_without_clients_can_be_deleted(): void
    {
        $source = ClientSource::factory()->create();

        $response = $this->actingAs($this->user)->delete(route('client-sources.destroy', $source));

        $response->assertRedirect(route('client-sources.index'));
        $response->assertSessionHas('success');

        $this->assertDatabaseMissing('client_sources', ['id' => $source->id]);
    }

    public function test_client_form_uses_source_dropdown(): void
    {
        $source = ClientSource::factory()->create(['name' => 'Facebook', 'status' => true]);

        $response = $this->actingAs($this->user)->get(route('clients.create'));

        $response->assertOk();
        $response->assertSee('client_source_id');
        $response->assertSee($source->name);
    }

    public function test_client_can_be_created_with_source(): void
    {
        $source = ClientSource::factory()->create(['name' => 'Site Web']);

        $response = $this->actingAs($this->user)->post(route('clients.store'), [
            'first_name' => 'Youssef',
            'last_name' => 'Alaoui',
            'phone' => '0612345678',
            'email' => 'test@example.com',
            'budget' => 500000,
            'status' => 'prospect',
            'client_source_id' => $source->id,
        ]);

        $response->assertRedirect();

        $this->assertDatabaseHas('clients', [
            'first_name' => 'Youssef',
            'client_source_id' => $source->id,
        ]);
    }
}
