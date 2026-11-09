<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\DashboardWidget;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class DashboardWidgetControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_to_login(): void
    {
        $response = $this->get(route('dashboard-widgets.index'));

        $response->assertRedirect(route('login'));
    }

    public function test_user_without_permission_cannot_view_index(): void
    {
        $this->actingAsRestrictedUser([]);

        $response = $this->get(route('dashboard-widgets.index'));

        $response->assertForbidden();
    }

    public function test_admin_can_list_widgets(): void
    {
        $this->actingAsSuperAdmin();
        DashboardWidget::factory()->count(3)->create();

        $response = $this->get(route('dashboard-widgets.index'));

        $response->assertOk();
    }

    public function test_admin_can_create_widget(): void
    {
        $this->actingAsSuperAdmin();
        $role = Role::firstOrCreate(['name' => 'Commercial', 'guard_name' => 'web']);

        $payload = [
            'name' => 'Test Widget',
            'type' => 'kpi',
            'metric' => 'clients_total',
            'config' => ['title' => 'Clients test', 'color' => '#2563EB'],
            'sort_order' => 1,
            'is_active' => '1',
            'roles' => [$role->id],
        ];

        $response = $this->post(route('dashboard-widgets.store'), $payload);

        $response->assertRedirect(route('dashboard-widgets.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('dashboard_widgets', [
            'name' => 'Test Widget',
            'type' => 'kpi',
            'metric' => 'clients_total',
        ]);
    }

    public function test_store_requires_name_type_and_metric(): void
    {
        $this->actingAsSuperAdmin();

        $response = $this->post(route('dashboard-widgets.store'), []);

        $response->assertSessionHasErrors(['name', 'type', 'metric']);
    }

    public function test_admin_can_update_widget(): void
    {
        $this->actingAsSuperAdmin();
        $widget = DashboardWidget::factory()->create(['name' => 'Old Name']);

        $response = $this->put(route('dashboard-widgets.update', $widget), [
            'name' => 'New Name',
            'type' => 'kpi',
            'metric' => 'clients_total',
            'sort_order' => 2,
            'is_active' => '1',
        ]);

        $response->assertRedirect(route('dashboard-widgets.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('dashboard_widgets', [
            'id' => $widget->id,
            'name' => 'New Name',
        ]);
    }

    public function test_admin_can_toggle_widget(): void
    {
        $this->actingAsSuperAdmin();
        $widget = DashboardWidget::factory()->create(['is_active' => true]);

        $response = $this->patch(route('dashboard-widgets.toggle', $widget));

        $response->assertRedirect(route('dashboard-widgets.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('dashboard_widgets', [
            'id' => $widget->id,
            'is_active' => false,
        ]);
    }

    public function test_admin_can_delete_widget(): void
    {
        $this->actingAsSuperAdmin();
        $widget = DashboardWidget::factory()->create();

        $response = $this->delete(route('dashboard-widgets.destroy', $widget));

        $response->assertRedirect(route('dashboard-widgets.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('dashboard_widgets', [
            'id' => $widget->id,
        ]);
    }

    public function test_dashboard_displays_configured_widgets(): void
    {
        $this->actingAsSuperAdmin();
        DashboardWidget::factory()->create([
            'name' => 'KPI Test',
            'type' => 'kpi',
            'metric' => 'clients_total',
            'is_active' => true,
        ]);

        $response = $this->get(route('dashboard'));

        $response->assertOk()
            ->assertSee('KPI Test');
    }

    public function test_dashboard_displays_client_activity_widget(): void
    {
        $this->actingAsSuperAdmin();
        Client::factory()->create(['is_active' => true]);
        Client::factory()->create(['is_active' => false]);

        DashboardWidget::factory()->create([
            'name' => 'Activité clients',
            'type' => 'kpi',
            'metric' => 'clients_activity',
            'is_active' => true,
        ]);

        $response = $this->get(route('dashboard'));

        $response->assertOk()
            ->assertSee('Activité clients')
            ->assertSee('Actifs')
            ->assertSee('Inactifs');
    }
}
