<?php

namespace Tests\Feature\Api;

use App\Models\Client;
use App\Models\Property;
use App\Models\PropertyStatus;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TransactionControllerTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Prépare les modèles liés pour une transaction.
     */
    private function transactionPayload(array $overrides = []): array
    {
        $client = Client::factory()->create([
            'status' => 'prospect',
        ]);

        $property = Property::factory()->create();

        $agent = User::factory()->create();

        return array_merge([
            'client_id' => $client->id,
            'property_id' => $property->id,
            'user_id' => $agent->id,
            'status' => Transaction::STATUS_NEGOCIATION,
            'sale_price' => 150000,
            'reservation_amount' => 5000,
            'notes' => 'Transaction en cours de négociation.',
        ], $overrides);
    }

    public function test_can_list_transactions(): void
    {
        $this->actingAsSuperAdmin();

        Transaction::factory()->count(3)->create();

        $response = $this->getJson('/api/transactions');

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

    public function test_can_create_transaction(): void
    {
        $this->actingAsSuperAdmin();
        $payload = $this->transactionPayload();

        $response = $this->postJson('/api/transactions', $payload);

        $response->assertCreated()
            ->assertJsonPath('success', true)
            ->assertJsonStructure([
                'success',
                'message',
                'data',
            ]);

        $this->assertDatabaseHas('transactions', [
            'client_id' => $payload['client_id'],
            'property_id' => $payload['property_id'],
            'user_id' => $payload['user_id'],
            'status' => $payload['status'],
            'sale_price' => $payload['sale_price'],
        ]);
    }

    public function test_cannot_create_transaction_on_sold_property(): void
    {
        $this->actingAsSuperAdmin();

        $client = Client::factory()->create();
        $soldStatus = PropertyStatus::factory()->sold()->create();
        $property = Property::factory()->create([
            'property_status_id' => $soldStatus->id,
        ]);
        $agent = User::factory()->create();

        $payload = [
            'client_id' => $client->id,
            'property_id' => $property->id,
            'user_id' => $agent->id,
            'status' => Transaction::STATUS_NEGOCIATION,
            'sale_price' => 200000,
        ];

        $response = $this->postJson('/api/transactions', $payload);

        $response->assertUnprocessable()
            ->assertJsonValidationErrors(['property_id']);

        $this->assertDatabaseMissing('transactions', [
            'property_id' => $property->id,
        ]);
    }

    public function test_status_vendu_marks_property_as_sold(): void
    {
        $this->actingAsSuperAdmin();
        $soldStatus = PropertyStatus::factory()->sold()->create();
        $payload = $this->transactionPayload([
            'status' => Transaction::STATUS_VENDU,
        ]);

        $response = $this->postJson('/api/transactions', $payload);

        $response->assertCreated()
            ->assertJsonPath('success', true);

        $this->assertDatabaseHas('properties', [
            'id' => $payload['property_id'],
            'property_status_id' => $soldStatus->id,
        ]);
    }

    public function test_status_vendu_promotes_prospect_to_client(): void
    {
        $this->actingAsSuperAdmin();
        $payload = $this->transactionPayload([
            'status' => Transaction::STATUS_VENDU,
        ]);

        $this->postJson('/api/transactions', $payload);

        $this->assertDatabaseHas('clients', [
            'id' => $payload['client_id'],
            'status' => 'client',
        ]);
    }

    public function test_can_show_transaction(): void
    {
        $this->actingAsSuperAdmin();

        $transaction = Transaction::factory()->create();

        $response = $this->getJson('/api/transactions/'.$transaction->id);

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.id', $transaction->id);
    }

    public function test_can_update_transaction(): void
    {
        $this->actingAsSuperAdmin();

        $transaction = Transaction::factory()->create([
            'status' => Transaction::STATUS_NEGOCIATION,
        ]);

        $update = [
            'client_id' => $transaction->client_id,
            'property_id' => $transaction->property_id,
            'user_id' => $transaction->user_id,
            'status' => Transaction::STATUS_CONTRAT_SIGNE,
            'sale_price' => 160000,
            'contract_signed_at' => now()->format('Y-m-d'),
        ];

        $response = $this->putJson('/api/transactions/'.$transaction->id, $update);

        $response->assertOk()
            ->assertJsonPath('success', true);

        $this->assertDatabaseHas('transactions', [
            'id' => $transaction->id,
            'status' => Transaction::STATUS_CONTRAT_SIGNE,
            'sale_price' => 160000,
        ]);
    }

    public function test_can_delete_transaction(): void
    {
        $this->actingAsSuperAdmin();

        $transaction = Transaction::factory()->create();

        $response = $this->deleteJson('/api/transactions/'.$transaction->id);

        $response->assertOk()
            ->assertJsonPath('success', true);

        $this->assertDatabaseMissing('transactions', [
            'id' => $transaction->id,
        ]);
    }

    public function test_existing_client_can_buy_another_property(): void
    {
        $this->actingAsSuperAdmin();

        $client = Client::factory()->create([
            'status' => 'client',
        ]);

        $soldStatus = PropertyStatus::factory()->sold()->create();
        $property = Property::factory()->create();
        $agent = User::factory()->create();

        $response = $this->postJson('/api/transactions', [
            'client_id' => $client->id,
            'property_id' => $property->id,
            'user_id' => $agent->id,
            'status' => Transaction::STATUS_VENDU,
            'sale_price' => 200000,
        ]);

        $response->assertCreated()
            ->assertJsonPath('success', true);

        $this->assertDatabaseHas('transactions', [
            'client_id' => $client->id,
            'property_id' => $property->id,
            'status' => Transaction::STATUS_VENDU,
        ]);

        $this->assertDatabaseHas('properties', [
            'id' => $property->id,
            'property_status_id' => $soldStatus->id,
        ]);

        // Le client reste client
        $this->assertDatabaseHas('clients', [
            'id' => $client->id,
            'status' => 'client',
        ]);
    }
}
