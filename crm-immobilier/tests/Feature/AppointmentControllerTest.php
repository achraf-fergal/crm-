<?php

namespace Tests\Feature;

use App\Models\Appointment;
use App\Models\Client;
use App\Models\Property;
use App\Models\PropertyStatus;
use App\Models\PropertyType;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AppointmentControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_to_login(): void
    {
        $response = $this->get(route('appointments.index'));

        $response->assertRedirect(route('login'));
    }

    public function test_user_without_permission_cannot_view_index(): void
    {
        $this->actingAsRestrictedUser([]);

        $response = $this->get(route('appointments.index'));

        $response->assertForbidden();
    }

    public function test_index_displays_appointments(): void
    {
        $this->actingAsSuperAdmin();
        Appointment::factory()->count(3)->create();

        $response = $this->get(route('appointments.index'));

        $response->assertOk();
    }

    public function test_index_can_search_appointments(): void
    {
        $this->actingAsSuperAdmin();
        $appointment = Appointment::factory()->create([
            'client_id' => Client::factory()->create(['first_name' => 'Jean', 'last_name' => 'Dupont'])->id,
        ]);
        Appointment::factory()->create([
            'client_id' => Client::factory()->create(['first_name' => 'Marie', 'last_name' => 'Durand'])->id,
        ]);

        $response = $this->get(route('appointments.index', ['search' => 'Dupont']));

        $response->assertOk()
            ->assertSee($appointment->reference)
            ->assertDontSee('Marie Durand');
    }

    public function test_index_can_filter_by_status_and_date(): void
    {
        $this->actingAsSuperAdmin();
        Appointment::factory()->create(['status' => 'Planifié', 'appointment_date' => now()->addDay()->format('Y-m-d')]);
        Appointment::factory()->create(['status' => 'Annulé']);

        $response = $this->get(route('appointments.index', [
            'status' => 'Planifié',
            'appointment_date' => now()->addDay()->format('Y-m-d'),
        ]));

        $response->assertOk();
    }

    public function test_create_displays_form(): void
    {
        $this->actingAsSuperAdmin();
        PropertyType::factory()->create();
        Client::factory()->create();
        Property::factory()->create();
        User::factory()->create();

        $response = $this->get(route('appointments.create'));

        $response->assertOk();
    }

    public function test_store_creates_appointment(): void
    {
        $this->actingAsSuperAdmin();
        PropertyType::factory()->create();
        $client = Client::factory()->create();
        $property = Property::factory()->create();
        $user = User::factory()->create();

        $payload = [
            'client_id' => $client->id,
            'property_id' => $property->id,
            'user_id' => $user->id,
            'appointment_date' => now()->addDay()->format('Y-m-d'),
            'start_time' => '10:00:00',
            'end_time' => '11:00:00',
            'status' => 'Planifié',
            'notes' => 'Notes du rendez-vous',
        ];

        $response = $this->post(route('appointments.store'), $payload);

        $response->assertRedirect(route('appointments.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('appointments', [
            'client_id' => $client->id,
            'property_id' => $property->id,
            'user_id' => $user->id,
            'status' => 'Planifié',
        ]);

        $this->assertDatabaseHas('audit_logs', [
            'action' => 'appointment_created',
        ]);
    }

    public function test_store_blocks_sold_property(): void
    {
        $this->actingAsSuperAdmin();
        PropertyType::factory()->create();
        $client = Client::factory()->create();
        $soldStatus = PropertyStatus::factory()->sold()->create();
        $property = Property::factory()->create(['property_status_id' => $soldStatus->id]);
        $user = User::factory()->create();

        $response = $this->post(route('appointments.store'), [
            'client_id' => $client->id,
            'property_id' => $property->id,
            'user_id' => $user->id,
            'appointment_date' => now()->addDay()->format('Y-m-d'),
            'start_time' => '10:00:00',
            'status' => 'Planifié',
        ]);

        $response->assertSessionHasErrors('property_id');
    }

    public function test_store_requires_client_property_user_date_start_time_and_status(): void
    {
        $this->actingAsSuperAdmin();

        $response = $this->post(route('appointments.store'), []);

        $response->assertSessionHasErrors([
            'client_id',
            'property_id',
            'user_id',
            'appointment_date',
            'start_time',
            'status',
        ]);
    }

    public function test_show_displays_appointment(): void
    {
        $this->actingAsSuperAdmin();
        $appointment = Appointment::factory()->create();

        $response = $this->get(route('appointments.show', $appointment));

        $response->assertOk()
            ->assertSee($appointment->reference);
    }

    public function test_edit_displays_form(): void
    {
        $this->actingAsSuperAdmin();
        $appointment = Appointment::factory()->create();

        $response = $this->get(route('appointments.edit', $appointment));

        $response->assertOk()
            ->assertSee($appointment->reference);
    }

    public function test_update_modifies_appointment(): void
    {
        $this->actingAsSuperAdmin();
        $appointment = Appointment::factory()->create(['status' => 'Planifié']);
        $newClient = Client::factory()->create();
        $newProperty = Property::factory()->create();
        $newUser = User::factory()->create();

        $payload = [
            'client_id' => $newClient->id,
            'property_id' => $newProperty->id,
            'user_id' => $newUser->id,
            'appointment_date' => now()->addDays(2)->format('Y-m-d'),
            'start_time' => '14:00:00',
            'end_time' => '15:00:00',
            'status' => 'Confirmé',
            'notes' => 'Notes mises à jour',
        ];

        $response = $this->put(route('appointments.update', $appointment), $payload);

        $response->assertRedirect(route('appointments.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('appointments', [
            'id' => $appointment->id,
            'client_id' => $newClient->id,
            'property_id' => $newProperty->id,
            'user_id' => $newUser->id,
            'status' => 'Confirmé',
        ]);

        $this->assertDatabaseHas('audit_logs', [
            'action' => 'appointment_updated',
        ]);
    }

    public function test_destroy_deletes_appointment(): void
    {
        $this->actingAsSuperAdmin();
        $appointment = Appointment::factory()->create();

        $response = $this->delete(route('appointments.destroy', $appointment));

        $response->assertRedirect(route('appointments.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('appointments', [
            'id' => $appointment->id,
        ]);

        $this->assertDatabaseHas('audit_logs', [
            'action' => 'appointment_deleted',
        ]);
    }

    public function test_calendar_displays_page(): void
    {
        $this->actingAsSuperAdmin();

        $response = $this->get(route('appointments.calendar'));

        $response->assertOk();
    }

    public function test_events_returns_json(): void
    {
        $this->actingAsSuperAdmin();
        Appointment::factory()->create([
            'status' => 'Planifié',
            'appointment_date' => now()->format('Y-m-d'),
            'start_time' => '10:00:00',
        ]);

        $response = $this->get(route('appointments.events'));

        $response->assertOk()
            ->assertJsonStructure([
                '*' => [
                    'id',
                    'title',
                    'start',
                    'color',
                    'url',
                ],
            ]);
    }

    public function test_update_date_changes_appointment_date_and_time(): void
    {
        $this->actingAsSuperAdmin();
        $appointment = Appointment::factory()->create([
            'appointment_date' => now()->format('Y-m-d'),
            'start_time' => '10:00:00',
            'end_time' => '11:00:00',
        ]);

        $newStart = now()->addDay()->setTime(14, 0)->toIso8601String();
        $newEnd = now()->addDay()->setTime(15, 0)->toIso8601String();

        $response = $this->post(route('appointments.updateDate'), [
            'id' => $appointment->id,
            'start' => $newStart,
            'end' => $newEnd,
        ]);

        $response->assertOk()
            ->assertJson(['success' => true]);

        $appointment->refresh();
        $this->assertSame(now()->addDay()->format('Y-m-d'), $appointment->appointment_date->format('Y-m-d'));
        $this->assertSame('14:00:00', $appointment->start_time);
        $this->assertSame('15:00:00', $appointment->end_time);
    }

    public function test_user_without_create_permission_cannot_store(): void
    {
        $this->actingAsRestrictedUser(['appointments.view']);
        PropertyType::factory()->create();
        $client = Client::factory()->create();
        $property = Property::factory()->create();
        $user = User::factory()->create();

        $response = $this->post(route('appointments.store'), [
            'client_id' => $client->id,
            'property_id' => $property->id,
            'user_id' => $user->id,
            'appointment_date' => now()->addDay()->format('Y-m-d'),
            'start_time' => '10:00:00',
            'status' => 'Planifié',
        ]);

        $response->assertForbidden();
    }
}
