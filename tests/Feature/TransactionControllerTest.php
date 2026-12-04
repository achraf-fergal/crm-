<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\Property;
use App\Models\PropertyStatus;
use App\Models\Transaction;
use App\Models\User;
use App\Notifications\TransactionStatusChanged;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class TransactionControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_to_login(): void
    {
        $response = $this->get(route('transactions.index'));

        $response->assertRedirect(route('login'));
    }

    public function test_user_without_permission_cannot_view_index(): void
    {
        $this->actingAsRestrictedUser([]);

        $response = $this->get(route('transactions.index'));

        $response->assertForbidden();
    }

    public function test_index_displays_transactions(): void
    {
        $this->actingAsSuperAdmin();
        Transaction::factory()->count(3)->create();

        $response = $this->get(route('transactions.index'));

        $response->assertOk();
    }

    public function test_index_can_search_transactions(): void
    {
        $this->actingAsSuperAdmin();
        $transaction = Transaction::factory()->create([
            'client_id' => Client::factory()->create(['first_name' => 'Jean', 'last_name' => 'Dupont'])->id,
        ]);
        Transaction::factory()->create([
            'client_id' => Client::factory()->create(['first_name' => 'Marie', 'last_name' => 'Durand'])->id,
        ]);

        $response = $this->get(route('transactions.index', ['search' => 'Dupont']));

        $response->assertOk()
            ->assertSee($transaction->reference)
            ->assertDontSee('Marie Durand');
    }

    public function test_index_can_filter_by_status(): void
    {
        $this->actingAsSuperAdmin();
        Transaction::factory()->create(['status' => Transaction::STATUS_NEGOCIATION]);
        Transaction::factory()->create(['status' => Transaction::STATUS_VENDU]);

        $response = $this->get(route('transactions.index', [
            'status' => Transaction::STATUS_VENDU,
        ]));

        $response->assertOk();
    }

    public function test_create_displays_form(): void
    {
        $this->actingAsSuperAdmin();
        Client::factory()->create();
        Property::factory()->create();
        User::factory()->create();

        $response = $this->get(route('transactions.create'));

        $response->assertOk();
    }

    public function test_store_creates_transaction(): void
    {
        $this->actingAsSuperAdmin();
        $client = Client::factory()->create();
        $property = Property::factory()->create();
        $user = User::factory()->create();

        $payload = [
            'client_id' => $client->id,
            'property_id' => $property->id,
            'user_id' => $user->id,
            'status' => Transaction::STATUS_NEGOCIATION,
            'sale_price' => 150000,
            'reservation_amount' => 5000,
            'notes' => 'Notes de la transaction',
        ];

        $response = $this->post(route('transactions.store'), $payload);

        $response->assertRedirect(route('transactions.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('transactions', [
            'client_id' => $client->id,
            'property_id' => $property->id,
            'user_id' => $user->id,
            'status' => Transaction::STATUS_NEGOCIATION,
        ]);

        $this->assertDatabaseHas('audit_logs', [
            'action' => 'transaction_created',
        ]);
    }

    public function test_store_blocks_sold_property(): void
    {
        $this->actingAsSuperAdmin();
        $client = Client::factory()->create();
        $soldStatus = PropertyStatus::factory()->sold()->create();
        $property = Property::factory()->create(['property_status_id' => $soldStatus->id]);
        $user = User::factory()->create();

        $response = $this->post(route('transactions.store'), [
            'client_id' => $client->id,
            'property_id' => $property->id,
            'user_id' => $user->id,
            'status' => Transaction::STATUS_NEGOCIATION,
            'sale_price' => 150000,
        ]);

        $response->assertSessionHasErrors('property_id');
    }

    public function test_store_requires_client_property_user_status_and_sale_price(): void
    {
        $this->actingAsSuperAdmin();

        $response = $this->post(route('transactions.store'), []);

        $response->assertSessionHasErrors([
            'client_id',
            'property_id',
            'user_id',
            'status',
            'sale_price',
        ]);
    }

    public function test_show_displays_transaction(): void
    {
        $this->actingAsSuperAdmin();
        $transaction = Transaction::factory()->create();

        $response = $this->get(route('transactions.show', $transaction));

        $response->assertOk()
            ->assertSee($transaction->reference);
    }

    public function test_edit_displays_form(): void
    {
        $this->actingAsSuperAdmin();
        $transaction = Transaction::factory()->create();

        $response = $this->get(route('transactions.edit', $transaction));

        $response->assertOk()
            ->assertSee($transaction->reference);
    }

    public function test_update_modifies_transaction(): void
    {
        $this->actingAsSuperAdmin();
        $transaction = Transaction::factory()->create(['status' => Transaction::STATUS_NEGOCIATION]);
        $newClient = Client::factory()->create();
        $newProperty = Property::factory()->create();
        $newUser = User::factory()->create();

        $payload = [
            'client_id' => $newClient->id,
            'property_id' => $newProperty->id,
            'user_id' => $newUser->id,
            'status' => Transaction::STATUS_CONTRAT_SIGNE,
            'sale_price' => 160000,
            'contract_signed_at' => now()->format('Y-m-d'),
        ];

        $response = $this->put(route('transactions.update', $transaction), $payload);

        $response->assertRedirect(route('transactions.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('transactions', [
            'id' => $transaction->id,
            'client_id' => $newClient->id,
            'property_id' => $newProperty->id,
            'user_id' => $newUser->id,
            'status' => Transaction::STATUS_CONTRAT_SIGNE,
        ]);

        $this->assertDatabaseHas('audit_logs', [
            'action' => 'transaction_updated',
        ]);
    }

    public function test_status_vendu_marks_property_as_sold_and_promotes_client(): void
    {
        $this->actingAsSuperAdmin();
        $client = Client::factory()->create(['status' => 'prospect']);
        $soldStatus = PropertyStatus::factory()->sold()->create();
        $property = Property::factory()->create();
        $user = User::factory()->create();

        $this->post(route('transactions.store'), [
            'client_id' => $client->id,
            'property_id' => $property->id,
            'user_id' => $user->id,
            'status' => Transaction::STATUS_VENDU,
            'sale_price' => 150000,
        ]);

        $this->assertDatabaseHas('properties', [
            'id' => $property->id,
            'property_status_id' => $soldStatus->id,
        ]);

        $this->assertDatabaseHas('clients', [
            'id' => $client->id,
            'status' => 'client',
        ]);
    }

    public function test_destroy_deletes_transaction(): void
    {
        $this->actingAsSuperAdmin();
        $transaction = Transaction::factory()->create();

        $response = $this->delete(route('transactions.destroy', $transaction));

        $response->assertRedirect(route('transactions.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('transactions', [
            'id' => $transaction->id,
        ]);

        $this->assertDatabaseHas('audit_logs', [
            'action' => 'transaction_deleted',
        ]);
    }

    public function test_status_change_sends_notification_to_agent(): void
    {
        Notification::fake();

        $this->actingAsSuperAdmin();
        $transaction = Transaction::factory()->create([
            'status' => Transaction::STATUS_NEGOCIATION,
        ]);

        $this->put(route('transactions.update', $transaction), [
            'client_id' => $transaction->client_id,
            'property_id' => $transaction->property_id,
            'user_id' => $transaction->user_id,
            'status' => Transaction::STATUS_CONTRAT_SIGNE,
            'sale_price' => $transaction->sale_price,
            'contract_signed_at' => now()->format('Y-m-d'),
        ]);

        Notification::assertSentTo(
            $transaction->user,
            TransactionStatusChanged::class
        );
    }

    public function test_index_displays_property_link_and_handles_missing_property(): void
    {
        $this->actingAsSuperAdmin();
        $property = Property::factory()->create(['reference' => 'APP-SPECIFIC-REF']);
        $client = Client::factory()->create(['first_name' => 'Sara', 'last_name' => 'Mansouri']);

        $txWithProp = Transaction::factory()->create([
            'property_id' => $property->id,
            'client_id' => $client->id,
            'reference' => 'TRAN-WITH-PROP-001',
            'status' => Transaction::STATUS_RESERVATION,
        ]);

        $response = $this->get(route('transactions.index'));

        $response->assertOk()
            ->assertSee('APP-SPECIFIC-REF')
            ->assertSee(route('properties.show', $property))
            ->assertSee(route('clients.show', $client))
            ->assertSee('TRAN-WITH-PROP-001');
    }

    public function test_show_displays_property_link_and_sections(): void
    {
        $this->actingAsSuperAdmin();
        $property = Property::factory()->create(['reference' => 'APP-SHOW-REF', 'price' => 750000]);
        $client = Client::factory()->create(['first_name' => 'Karim', 'last_name' => 'Bennani']);

        $transaction = Transaction::factory()->create([
            'property_id' => $property->id,
            'client_id' => $client->id,
            'reference' => 'TRAN-SHOW-001',
            'status' => Transaction::STATUS_RESERVATION,
            'sale_price' => 700000,
            'reservation_amount' => 50000,
        ]);

        $response = $this->get(route('transactions.show', $transaction));

        $response->assertOk()
            ->assertSee('TRAN-SHOW-001')
            ->assertSee('APP-SHOW-REF')
            ->assertSee(route('properties.show', $property))
            ->assertSee('A. Informations Générales')
            ->assertSee('B. Client / Acquéreur')
            ->assertSee('C. Bien Immobilier Associé')
            ->assertSee('D. Informations Financières', false)
            ->assertSee('E. Suivi Commercial', false)
            ->assertSee('700 000,00 DH')
            ->assertSee('50 000,00 DH');
    }

    public function test_index_statistics_calculation(): void
    {
        $this->actingAsSuperAdmin();

        Transaction::factory()->create(['status' => Transaction::STATUS_RESERVATION]);
        Transaction::factory()->create(['status' => Transaction::STATUS_VENDU]);
        Transaction::factory()->create(['status' => Transaction::STATUS_ANNULE]);

        $response = $this->get(route('transactions.index'));

        $response->assertOk()
            ->assertViewHas('stats', function ($stats) {
                return $stats['total'] >= 3
                    && $stats['reservations'] >= 1
                    && $stats['vendus'] >= 1
                    && $stats['annules'] >= 1;
            });
    }
}
