<?php

namespace Tests\Feature;

use App\Models\Appointment;
use App\Models\Client;
use App\Models\PropertyType;
use App\Models\VisitReport;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class VisitReportControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_to_login(): void
    {
        $response = $this->get(route('visit-reports.index'));

        $response->assertRedirect(route('login'));
    }

    public function test_user_without_permission_cannot_view_index(): void
    {
        $this->actingAsRestrictedUser([]);

        $response = $this->get(route('visit-reports.index'));

        $response->assertForbidden();
    }

    public function test_index_displays_visit_reports(): void
    {
        $this->actingAsSuperAdmin();
        VisitReport::factory()->count(3)->create();

        $response = $this->get(route('visit-reports.index'));

        $response->assertOk();
    }

    public function test_index_can_search_visit_reports(): void
    {
        $this->actingAsSuperAdmin();
        $appointment = Appointment::factory()->create([
            'status' => 'Effectué',
            'client_id' => Client::factory()->create(['first_name' => 'Jean', 'last_name' => 'Dupont'])->id,
        ]);
        $report = VisitReport::factory()->create(['appointment_id' => $appointment->id]);

        $otherClient = Client::factory()->create(['first_name' => 'Marie', 'last_name' => 'Durand']);
        $otherAppointment = Appointment::factory()->create([
            'status' => 'Effectué',
            'client_id' => $otherClient->id,
        ]);
        $otherReport = VisitReport::factory()->create(['appointment_id' => $otherAppointment->id]);

        $response = $this->get(route('visit-reports.index', ['search' => 'Dupont']));

        $response->assertOk()
            ->assertSee($appointment->reference)
            ->assertDontSee($otherAppointment->reference);
    }

    public function test_create_displays_form(): void
    {
        $this->actingAsSuperAdmin();
        PropertyType::factory()->create();
        Appointment::factory()->create(['status' => 'Effectué']);

        $response = $this->get(route('visit-reports.create'));

        $response->assertOk();
    }

    public function test_store_creates_visit_report(): void
    {
        $this->actingAsSuperAdmin();
        PropertyType::factory()->create();
        $appointment = Appointment::factory()->create(['status' => 'Effectué']);

        $payload = [
            'appointment_id' => $appointment->id,
            'client_present' => '1',
            'interest_level' => 'Très intéressé',
            'comments' => 'Le client a adoré le bien.',
            'next_action' => 'Envoyer un devis',
            'follow_up_date' => now()->addDay()->format('Y-m-d'),
        ];

        $response = $this->post(route('visit-reports.store'), $payload);

        $response->assertRedirect(route('visit-reports.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('visit_reports', [
            'appointment_id' => $appointment->id,
            'client_present' => true,
            'interest_level' => 'Très intéressé',
        ]);

        $this->assertDatabaseHas('audit_logs', [
            'action' => 'visit_report_created',
        ]);
    }

    public function test_store_requires_appointment_id_client_present_and_interest_level(): void
    {
        $this->actingAsSuperAdmin();

        $response = $this->post(route('visit-reports.store'), []);

        $response->assertSessionHasErrors([
            'appointment_id',
            'client_present',
            'interest_level',
        ]);
    }

    public function test_show_displays_visit_report(): void
    {
        $this->actingAsSuperAdmin();
        $report = VisitReport::factory()->create();

        $response = $this->get(route('visit-reports.show', $report));

        $response->assertOk()
            ->assertSee($report->appointment->reference);
    }

    public function test_show_displays_create_transaction_button_when_interested(): void
    {
        $this->actingAsSuperAdmin();
        $report = VisitReport::factory()->create([
            'interest_level' => 'Très intéressé',
        ]);

        $response = $this->get(route('visit-reports.show', $report));

        $response->assertOk()
            ->assertSee('Créer une transaction')
            ->assertSee(route('transactions.create', [
                'appointment_id' => $report->appointment_id,
                'client_id' => $report->appointment->client_id,
                'property_id' => $report->appointment->property_id,
            ]));
    }

    public function test_show_hides_create_transaction_button_when_not_interested(): void
    {
        $this->actingAsSuperAdmin();
        $report = VisitReport::factory()->create([
            'interest_level' => 'Pas intéressé',
        ]);

        $response = $this->get(route('visit-reports.show', $report));

        $response->assertOk()
            ->assertDontSee('Créer une transaction');
    }

    public function test_edit_displays_form(): void
    {
        $this->actingAsSuperAdmin();
        $report = VisitReport::factory()->create();

        $response = $this->get(route('visit-reports.edit', $report));

        $response->assertOk()
            ->assertSee($report->appointment->reference);
    }

    public function test_update_modifies_visit_report(): void
    {
        $this->actingAsSuperAdmin();
        $report = VisitReport::factory()->create([
            'interest_level' => 'Intéressé',
        ]);
        PropertyType::factory()->create();
        $newAppointment = Appointment::factory()->create(['status' => 'Effectué']);

        $payload = [
            'appointment_id' => $newAppointment->id,
            'client_present' => '0',
            'interest_level' => 'Pas intéressé',
            'comments' => 'Le client n\'est pas intéressé.',
            'next_action' => 'Archiver',
            'follow_up_date' => now()->addDays(2)->format('Y-m-d'),
        ];

        $response = $this->put(route('visit-reports.update', $report), $payload);

        $response->assertRedirect(route('visit-reports.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('visit_reports', [
            'id' => $report->id,
            'appointment_id' => $newAppointment->id,
            'client_present' => false,
            'interest_level' => 'Pas intéressé',
        ]);

        $this->assertDatabaseHas('audit_logs', [
            'action' => 'visit_report_updated',
        ]);
    }

    public function test_destroy_deletes_visit_report(): void
    {
        $this->actingAsSuperAdmin();
        $report = VisitReport::factory()->create();

        $response = $this->delete(route('visit-reports.destroy', $report));

        $response->assertRedirect(route('visit-reports.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('visit_reports', [
            'id' => $report->id,
        ]);

        $this->assertDatabaseHas('audit_logs', [
            'action' => 'visit_report_deleted',
        ]);
    }

    public function test_user_without_create_permission_cannot_store(): void
    {
        $this->actingAsRestrictedUser(['visit_reports.view']);
        PropertyType::factory()->create();
        $appointment = Appointment::factory()->create(['status' => 'Effectué']);

        $response = $this->post(route('visit-reports.store'), [
            'appointment_id' => $appointment->id,
            'client_present' => '1',
            'interest_level' => 'Intéressé',
        ]);

        $response->assertForbidden();
    }
}
