<?php

namespace Tests\Feature\Api;

use App\Models\Appointment;
use App\Models\Client;
use App\Models\Property;
use App\Models\PropertyType;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class AppointmentControllerTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Crée un utilisateur authentifié avec le rôle Super Administrateur.
     */
    private function apiUser(): array
    {
        $role = Role::firstOrCreate(
            ['name' => 'Super Administrateur', 'guard_name' => 'web'],
            ['name' => 'Super Administrateur', 'guard_name' => 'web']
        );

        $user = User::factory()->create([
            'password' => Hash::make('password'),
        ]);

        $user->assignRole($role);

        $token = $user->createToken('crm-api')->plainTextToken;

        return [
            'Authorization' => 'Bearer '.$token,
        ];
    }

    /**
     * Prépare les modèles liés nécessaires à un rendez-vous.
     */
    private function appointmentPayload(): array
    {
        $propertyType = PropertyType::factory()->create();

        $client = Client::factory()->create([
            'property_type_id' => $propertyType->id,
        ]);

        $property = Property::factory()->create([
            'property_type_id' => $propertyType->id,
        ]);

        $agent = User::factory()->create();

        return [
            'client_id' => $client->id,
            'property_id' => $property->id,
            'user_id' => $agent->id,
            'appointment_date' => now()->addWeek()->format('Y-m-d'),
            'start_time' => '10:00:00',
            'end_time' => '11:00:00',
            'status' => 'Planifié',
            'notes' => 'Visite de pré-qualification.',
        ];
    }

    public function test_can_list_appointments(): void
    {
        $headers = $this->apiUser();
        $payload = $this->appointmentPayload();

        Appointment::factory()->create($payload);

        $response = $this->withHeaders($headers)
            ->getJson('/api/appointments');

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

    public function test_can_create_appointment(): void
    {
        $headers = $this->apiUser();
        $payload = $this->appointmentPayload();

        $response = $this->withHeaders($headers)
            ->postJson('/api/appointments', $payload);

        $response->assertCreated()
            ->assertJsonPath('success', true)
            ->assertJsonStructure([
                'success',
                'message',
                'data',
            ]);

        $this->assertDatabaseHas('appointments', [
            'client_id' => $payload['client_id'],
            'property_id' => $payload['property_id'],
            'user_id' => $payload['user_id'],
            'status' => $payload['status'],
        ]);
    }

    public function test_can_show_appointment(): void
    {
        $headers = $this->apiUser();
        $payload = $this->appointmentPayload();

        $appointment = Appointment::factory()->create($payload);

        $response = $this->withHeaders($headers)
            ->getJson('/api/appointments/'.$appointment->id);

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.id', $appointment->id)
            ->assertJsonStructure([
                'success',
                'data',
            ]);
    }

    public function test_can_update_appointment(): void
    {
        $headers = $this->apiUser();
        $payload = $this->appointmentPayload();

        $appointment = Appointment::factory()->create($payload);

        $newAgent = User::factory()->create();

        $update = [
            'client_id' => $payload['client_id'],
            'property_id' => $payload['property_id'],
            'user_id' => $newAgent->id,
            'appointment_date' => now()->addDays(3)->format('Y-m-d'),
            'start_time' => '14:00:00',
            'end_time' => '15:30:00',
            'status' => 'Confirmé',
            'notes' => 'Visite confirmée avec le client.',
        ];

        $response = $this->withHeaders($headers)
            ->putJson('/api/appointments/'.$appointment->id, $update);

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonStructure([
                'success',
                'message',
                'data',
            ]);

        $this->assertDatabaseHas('appointments', [
            'id' => $appointment->id,
            'user_id' => $newAgent->id,
            'status' => 'Confirmé',
        ]);

        $this->assertEquals(
            $update['appointment_date'],
            $appointment->fresh()->appointment_date->format('Y-m-d')
        );
    }

    public function test_can_delete_appointment(): void
    {
        $headers = $this->apiUser();
        $payload = $this->appointmentPayload();

        $appointment = Appointment::factory()->create($payload);

        $response = $this->withHeaders($headers)
            ->deleteJson('/api/appointments/'.$appointment->id);

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonStructure([
                'success',
                'message',
            ]);

        $this->assertDatabaseMissing('appointments', [
            'id' => $appointment->id,
        ]);
    }
}
