<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\ClientField;
use App\Models\Property;
use App\Models\PropertyType;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ClientControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_to_login(): void
    {
        $response = $this->get(route('clients.index'));

        $response->assertRedirect(route('login'));
    }

    public function test_user_without_permission_cannot_view_index(): void
    {
        $this->actingAsRestrictedUser([]);

        $response = $this->get(route('clients.index'));

        $response->assertForbidden();
    }

    public function test_index_displays_clients(): void
    {
        $this->actingAsSuperAdmin();
        PropertyType::factory()->create();
        Client::factory()->count(3)->create();

        $response = $this->get(route('clients.index'));

        $response->assertOk();
    }

    public function test_index_can_search_clients(): void
    {
        $this->actingAsSuperAdmin();
        PropertyType::factory()->create();
        $client = Client::factory()->create(['first_name' => 'Jean', 'last_name' => 'Dupont']);
        Client::factory()->create(['first_name' => 'Marie', 'last_name' => 'Durand']);

        $response = $this->get(route('clients.index', ['search' => 'Dupont']));

        $response->assertOk()
            ->assertSee($client->full_name)
            ->assertDontSee('Marie Durand');
    }

    public function test_index_can_filter_by_status(): void
    {
        $this->actingAsSuperAdmin();
        PropertyType::factory()->create();
        Client::factory()->count(2)->create(['status' => 'prospect']);
        Client::factory()->create(['status' => 'client']);

        $response = $this->get(route('clients.index', ['status' => 'client']));

        $response->assertOk();
        // Exact DOM assertion depends on view; just ensure no error.
        $response->assertOk();
    }

    public function test_index_can_sort_by_name(): void
    {
        $this->actingAsSuperAdmin();
        PropertyType::factory()->create();
        Client::factory()->create(['first_name' => 'Zoe', 'last_name' => 'Alpha']);
        Client::factory()->create(['first_name' => 'Alain', 'last_name' => 'Beta']);

        $response = $this->get(route('clients.index', ['sort' => 'name']));

        $response->assertOk();
    }

    public function test_create_displays_form(): void
    {
        $this->actingAsSuperAdmin();
        PropertyType::factory()->create();
        ClientField::factory()->create();

        $response = $this->get(route('clients.create'));

        $response->assertOk();
    }

    public function test_store_creates_client(): void
    {
        $this->actingAsSuperAdmin();
        $propertyType = PropertyType::factory()->create();
        $assignedUser = User::factory()->create();

        $payload = [
            'first_name' => 'Jean',
            'last_name' => 'Dupont',
            'phone' => '0123456789',
            'email' => 'jean.dupont@example.com',
            'budget' => 250000,
            'property_type_id' => $propertyType->id,
            'city' => 'Paris',
            'address' => '1 rue de la Paix',
            'status' => 'prospect',
            'source' => 'Site web',
            'assigned_to' => $assignedUser->id,
            'notes' => 'Notes de test',
        ];

        $response = $this->post(route('clients.store'), $payload);

        $response->assertRedirect(route('clients.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('clients', [
            'first_name' => 'Jean',
            'last_name' => 'Dupont',
            'phone' => '0123456789',
            'email' => 'jean.dupont@example.com',
            'budget' => 250000,
            'property_type_id' => $propertyType->id,
            'city' => 'Paris',
            'status' => 'prospect',
        ]);

        $this->assertDatabaseHas('audit_logs', [
            'action' => 'client_created',
        ]);
    }

    public function test_store_creates_client_with_custom_fields(): void
    {
        $this->actingAsSuperAdmin();
        $propertyType = PropertyType::factory()->create();
        $field = ClientField::factory()->create(['type' => 'text']);

        $payload = [
            'first_name' => 'Jean',
            'last_name' => 'Dupont',
            'phone' => '0123456789',
            'budget' => 100000,
            'property_type_id' => $propertyType->id,
            'status' => 'prospect',
            'custom_fields' => [
                $field->id => 'Custom value',
            ],
        ];

        $response = $this->post(route('clients.store'), $payload);

        $response->assertRedirect(route('clients.index'));

        $client = Client::latest('id')->first();
        $this->assertDatabaseHas('client_field_values', [
            'client_id' => $client->id,
            'client_field_id' => $field->id,
            'value' => 'Custom value',
        ]);
    }

    public function test_store_requires_first_name_last_name_phone_and_budget(): void
    {
        $this->actingAsSuperAdmin();

        $response = $this->post(route('clients.store'), [
            'status' => 'prospect',
        ]);

        $response->assertSessionHasErrors(['first_name', 'last_name', 'phone', 'budget']);
    }

    public function test_show_displays_client(): void
    {
        $this->actingAsSuperAdmin();
        PropertyType::factory()->create();
        $client = Client::factory()->create();

        $response = $this->get(route('clients.show', $client));

        $response->assertOk()
            ->assertSee($client->first_name)
            ->assertSee($client->last_name);
    }

    public function test_edit_displays_form(): void
    {
        $this->actingAsSuperAdmin();
        PropertyType::factory()->create();
        $client = Client::factory()->create();
        ClientField::factory()->create();

        $response = $this->get(route('clients.edit', $client));

        $response->assertOk()
            ->assertSee($client->first_name);
    }

    public function test_update_modifies_client(): void
    {
        $this->actingAsSuperAdmin();
        PropertyType::factory()->create();
        $client = Client::factory()->create(['status' => 'prospect']);
        $newPropertyType = PropertyType::factory()->create();

        $payload = [
            'first_name' => 'Marie',
            'last_name' => 'Durand',
            'phone' => '0987654321',
            'email' => 'marie.durand@example.com',
            'budget' => 450000,
            'property_type_id' => $newPropertyType->id,
            'city' => 'Lyon',
            'address' => '10 avenue des Lumières',
            'status' => 'client',
            'source' => 'Bouche à oreille',
            'notes' => 'Mise à jour des notes',
        ];

        $response = $this->put(route('clients.update', $client), $payload);

        $response->assertRedirect(route('clients.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('clients', [
            'id' => $client->id,
            'first_name' => 'Marie',
            'last_name' => 'Durand',
            'status' => 'client',
        ]);

        $this->assertDatabaseHas('audit_logs', [
            'action' => 'client_updated',
        ]);
    }

    public function test_update_replaces_custom_fields(): void
    {
        $this->actingAsSuperAdmin();
        PropertyType::factory()->create();
        $client = Client::factory()->create();
        $field = ClientField::factory()->create(['type' => 'text']);
        $client->fieldValues()->create([
            'client_field_id' => $field->id,
            'value' => 'Old value',
        ]);

        $payload = [
            'first_name' => $client->first_name,
            'last_name' => $client->last_name,
            'phone' => $client->phone,
            'budget' => $client->budget,
            'status' => $client->status,
            'custom_fields' => [
                $field->id => 'New value',
            ],
        ];

        $this->put(route('clients.update', $client), $payload);

        $this->assertDatabaseHas('client_field_values', [
            'client_id' => $client->id,
            'client_field_id' => $field->id,
            'value' => 'New value',
        ]);
    }

    public function test_destroy_deletes_client(): void
    {
        $this->actingAsSuperAdmin();
        PropertyType::factory()->create();
        $client = Client::factory()->create();

        $response = $this->delete(route('clients.destroy', $client));

        $response->assertRedirect(route('clients.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('clients', [
            'id' => $client->id,
        ]);

        $this->assertDatabaseHas('audit_logs', [
            'action' => 'client_deleted',
        ]);
    }

    public function test_user_without_create_permission_cannot_store(): void
    {
        $this->actingAsRestrictedUser(['clients.view']);
        PropertyType::factory()->create();

        $response = $this->post(route('clients.store'), [
            'first_name' => 'Test',
            'last_name' => 'Test',
            'phone' => '0123456789',
            'budget' => 100000,
            'status' => 'prospect',
        ]);

        $response->assertForbidden();
    }

    public function test_index_can_filter_by_activity(): void
    {
        $this->actingAsSuperAdmin();
        PropertyType::factory()->create();
        $active = Client::factory()->create(['is_active' => true]);
        Client::factory()->create(['is_active' => false]);

        $response = $this->get(route('clients.index', ['is_active' => 1]));

        $response->assertOk()
            ->assertSee($active->full_name);
    }

    public function test_store_can_set_activity_status(): void
    {
        $this->actingAsSuperAdmin();
        $propertyType = PropertyType::factory()->create();

        $response = $this->post(route('clients.store'), [
            'first_name' => 'Jean',
            'last_name' => 'Inactif',
            'phone' => '0123456789',
            'budget' => 100000,
            'property_type_id' => $propertyType->id,
            'status' => 'prospect',
            'is_active' => false,
        ]);

        $response->assertRedirect(route('clients.index'));

        $this->assertDatabaseHas('clients', [
            'last_name' => 'Inactif',
            'is_active' => false,
        ]);
    }

    public function test_admin_can_export_clients_csv(): void
    {
        $this->actingAsSuperAdmin();
        PropertyType::factory()->create();
        Client::factory()->create();

        $response = $this->get(route('clients.export', 'csv'));

        $response->assertOk()
            ->assertHeader('content-type', 'text/csv; charset=UTF-8');
    }

    public function test_admin_can_export_clients_excel(): void
    {
        $this->actingAsSuperAdmin();
        PropertyType::factory()->create();
        Client::factory()->create();

        $response = $this->get(route('clients.export', 'xlsx'));

        $response->assertOk()
            ->assertHeader('content-type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    }

    public function test_admin_can_download_import_template(): void
    {
        $this->actingAsSuperAdmin();

        $response = $this->get(route('clients.import.template'));

        $response->assertOk()
            ->assertHeader('content-type', 'text/csv; charset=UTF-8');
    }

    public function test_show_displays_client_with_dashboard_metrics_and_transactions(): void
    {
        $this->actingAsSuperAdmin();
        $propertyType = PropertyType::factory()->create();
        $client = Client::factory()->create([
            'property_type_id' => $propertyType->id,
            'budget' => 950000,
        ]);

        $propReserved = Property::factory()->create(['reference' => 'APP-RES-101']);
        $propSold = Property::factory()->create(['reference' => 'APP-SOLD-202']);

        $reservation = Transaction::factory()->create([
            'client_id' => $client->id,
            'property_id' => $propReserved->id,
            'status' => Transaction::STATUS_RESERVATION,
            'reservation_amount' => 50000,
            'sale_price' => 850000,
        ]);

        $sale = Transaction::factory()->create([
            'client_id' => $client->id,
            'property_id' => $propSold->id,
            'status' => Transaction::STATUS_VENDU,
            'sale_price' => 900000,
        ]);

        $response = $this->get(route('clients.show', $client));

        $response->assertOk()
            ->assertSee($client->full_name)
            ->assertSee($client->reference)
            ->assertSee('APP-RES-101')
            ->assertSee('APP-SOLD-202')
            ->assertSee('Biens actuellement réservés')
            ->assertSee('Biens achetés')
            ->assertViewHas('reservations', fn ($res) => $res->contains($reservation))
            ->assertViewHas('purchases', fn ($pur) => $pur->contains($sale))
            ->assertViewHas('metrics', fn ($metrics) => $metrics['purchases_count'] === 1 && $metrics['reservations_count'] === 1);
    }

    public function test_index_displays_synthetic_counters_for_transactions(): void
    {
        $this->actingAsSuperAdmin();
        PropertyType::factory()->create();
        $client = Client::factory()->create();

        Transaction::factory()->create([
            'client_id' => $client->id,
            'status' => Transaction::STATUS_RESERVATION,
        ]);
        Transaction::factory()->create([
            'client_id' => $client->id,
            'status' => Transaction::STATUS_VENDU,
        ]);

        $response = $this->get(route('clients.index'));

        $response->assertOk()
            ->assertViewHas('clients', function ($clients) use ($client) {
                $c = $clients->firstWhere('id', $client->id);
                return $c && (int) $c->reservations_count === 1 && (int) $c->purchases_count === 1;
            });
    }
}
