<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\PropertyType;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ClientReportControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_to_login(): void
    {
        $response = $this->get(route('reports.clients'));

        $response->assertRedirect(route('login'));
    }

    public function test_user_without_permission_cannot_view_report(): void
    {
        $this->actingAsRestrictedUser([]);

        $response = $this->get(route('reports.clients'));

        $response->assertForbidden();
    }

    public function test_index_displays_client_activity_report(): void
    {
        $this->actingAsSuperAdmin();
        PropertyType::factory()->create();
        Client::factory()->create(['is_active' => true, 'status' => 'prospect']);
        Client::factory()->create(['is_active' => false, 'status' => 'client']);

        $response = $this->get(route('reports.clients'));

        $response->assertOk()
            ->assertSee('Clients actifs')
            ->assertSee('Clients inactifs');
    }

    public function test_index_can_filter_by_activity(): void
    {
        $this->actingAsSuperAdmin();
        PropertyType::factory()->create();
        $active = Client::factory()->create(['is_active' => true]);
        Client::factory()->create(['is_active' => false]);

        $response = $this->get(route('reports.clients', ['is_active' => 1]));

        $response->assertOk()
            ->assertSee($active->full_name);
    }

    public function test_admin_can_export_clients_report_csv(): void
    {
        $this->actingAsSuperAdmin();
        PropertyType::factory()->create();
        Client::factory()->create();

        $response = $this->get(route('reports.clients.export.pdf'));

        $response->assertOk()
            ->assertHeader('content-type', 'application/pdf');
    }

    public function test_admin_can_export_clients_report_excel(): void
    {
        $this->actingAsSuperAdmin();
        PropertyType::factory()->create();
        Client::factory()->create();

        $response = $this->get(route('reports.clients.export.excel'));

        $response->assertOk()
            ->assertHeader('content-type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    }
}
