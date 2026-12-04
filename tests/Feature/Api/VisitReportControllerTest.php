<?php

namespace Tests\Feature\Api;

use App\Models\Appointment;
use App\Models\User;
use App\Models\VisitReport;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class VisitReportControllerTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Crée un utilisateur authentifié avec le rôle "Super Administrateur".
     */
    private ?User $currentUser = null;

    private function apiUser(): array
    {
        $role = Role::firstOrCreate(
            ['name' => 'Super Administrateur', 'guard_name' => 'web']
        );

        $this->currentUser = User::factory()->create();
        $this->currentUser->assignRole($role);

        $token = $this->currentUser->createToken('crm-api')->plainTextToken;

        return ['Authorization' => "Bearer {$token}"];
    }

    public function test_can_list_visit_reports(): void
    {
        VisitReport::factory()->count(3)->create();

        $response = $this->withHeaders($this->apiUser())
            ->getJson('/api/visit-reports');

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

    public function test_can_store_visit_report(): void
    {
        $headers = $this->apiUser();

        $appointment = Appointment::factory()->create([
            'status' => 'Effectué',
            'user_id' => $this->currentUser->id,
        ]);

        $payload = [
            'appointment_id' => $appointment->id,
            'client_present' => true,
            'interest_level' => 'Très intéressé',
            'comments' => 'Le client a apprécié la visite.',
            'next_action' => 'Envoyer une proposition commerciale.',
            'follow_up_date' => now()->addWeek()->format('Y-m-d'),
        ];

        $response = $this->withHeaders($headers)
            ->postJson('/api/visit-reports', $payload);

        $response->assertCreated()
            ->assertJsonPath('success', true)
            ->assertJsonStructure([
                'success',
                'message',
                'data',
            ]);

        $this->assertDatabaseHas('visit_reports', [
            'appointment_id' => $appointment->id,
            'client_present' => true,
            'interest_level' => 'Très intéressé',
        ]);
    }

    public function test_can_show_visit_report(): void
    {
        $visitReport = VisitReport::factory()->create();

        $response = $this->withHeaders($this->apiUser())
            ->getJson("/api/visit-reports/{$visitReport->id}");

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.id', $visitReport->id)
            ->assertJsonStructure([
                'success',
                'data',
            ]);
    }

    public function test_can_update_visit_report(): void
    {
        $headers = $this->apiUser();

        $appointment = Appointment::factory()->create([
            'status' => 'Effectué',
            'user_id' => $this->currentUser->id,
        ]);
        $visitReport = VisitReport::factory()->create([
            'appointment_id' => $appointment->id,
        ]);
        $newAppointment = Appointment::factory()->create([
            'status' => 'Effectué',
            'user_id' => $this->currentUser->id,
        ]);

        $payload = [
            'appointment_id' => $newAppointment->id,
            'client_present' => false,
            'interest_level' => 'Pas intéressé',
            'comments' => 'Le client a changé d\'avis.',
            'next_action' => 'Relancer dans un mois.',
            'follow_up_date' => now()->addMonth()->format('Y-m-d'),
        ];

        $response = $this->withHeaders($headers)
            ->putJson("/api/visit-reports/{$visitReport->id}", $payload);

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonStructure([
                'success',
                'message',
                'data',
            ]);

        $this->assertDatabaseHas('visit_reports', [
            'id' => $visitReport->id,
            'appointment_id' => $newAppointment->id,
            'client_present' => false,
            'interest_level' => 'Pas intéressé',
        ]);
    }

    public function test_can_destroy_visit_report(): void
    {
        $visitReport = VisitReport::factory()->create();

        $response = $this->withHeaders($this->apiUser())
            ->deleteJson("/api/visit-reports/{$visitReport->id}");

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonStructure([
                'success',
                'message',
            ]);

        $this->assertDatabaseMissing('visit_reports', [
            'id' => $visitReport->id,
        ]);
    }
}
