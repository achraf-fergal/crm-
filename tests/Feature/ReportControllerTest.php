<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class ReportControllerTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $role = Role::firstOrCreate(['name' => 'Test Admin']);
        Permission::firstOrCreate(['name' => 'reporting.view']);
        Permission::firstOrCreate(['name' => 'reporting.export']);
        $role->givePermissionTo(['reporting.view', 'reporting.export']);

        $this->admin = User::factory()->create();
        $this->admin->assignRole('Test Admin');
    }

    public function test_admin_can_view_reports_index(): void
    {
        Client::factory()->create(['status' => 'client', 'assigned_to' => $this->admin->id]);

        $response = $this->actingAs($this->admin)
            ->get(route('reports.index'));

        $response->assertOk();
    }

    public function test_admin_can_export_report_pdf(): void
    {
        $response = $this->actingAs($this->admin)
            ->get(route('reports.export.pdf'));

        $response->assertOk()
            ->assertHeader('content-type', 'application/pdf');
    }

    public function test_admin_can_export_report_excel(): void
    {
        $response = $this->actingAs($this->admin)
            ->get(route('reports.export.excel'));

        $response->assertOk()
            ->assertHeader('content-type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    }

    public function test_reports_can_filter_by_period(): void
    {
        $response = $this->actingAs($this->admin)
            ->get(route('reports.index', ['period' => 'this_month']));

        $response->assertOk();
    }
}
