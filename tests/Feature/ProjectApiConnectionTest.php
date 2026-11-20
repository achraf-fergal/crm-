<?php

namespace Tests\Feature;

use App\Models\MaquetteStatusSync;
use App\Models\Project;
use App\Models\ProjectApiConnection;
use App\Models\Phase;
use App\Models\Property;
use App\Models\PropertyStatus;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class ProjectApiConnectionTest extends TestCase
{
    use RefreshDatabase;

    private function addRoleWithPermissions(User $user, string $roleName): void
    {
        $permissions = [
            'project-api-connections.view', 'project-api-connections.create',
            'project-api-connections.edit', 'project-api-connections.test',
            'project-api-connections.publish', 'project-api-connections.pause',
            'project-api-connections.archive',
        ];
        foreach ($permissions as $permission) {
            Permission::firstOrCreate(['name' => $permission, 'guard_name' => 'web']);
        }
        $role = Role::firstOrCreate(['name' => $roleName, 'guard_name' => 'web']);
        $role->givePermissionTo($permissions);
        $user->assignRole($role);
    }

    private function connection(Project $project, User $creator, array $attributes = []): ProjectApiConnection
    {
        return ProjectApiConnection::create(array_merge([
            'project_id' => $project->id,
            'name' => 'Maquette principale',
            'base_url' => 'https://example.test/api',
            'credentials' => ['token' => 'secret-token-value'],
            'created_by' => $creator->id,
        ], $attributes));
    }

    public function test_project_can_have_multiple_connections_and_credentials_are_hidden_and_encrypted(): void
    {
        $project = Project::factory()->create();
        $creator = User::factory()->create(['status' => true]);
        $first = $this->connection($project, $creator);
        $second = $this->connection($project, $creator, ['name' => 'Maquette secondaire']);

        $this->assertCount(2, $project->apiConnections);
        $this->assertSame($project->id, $first->project->id);
        $this->assertStringNotContainsString('secret-token-value', $first->getRawOriginal('credentials'));
        $this->assertArrayNotHasKey('credentials', $first->toArray());
        $this->assertSame('secret-token-value', $first->credentials['token']);
    }

    public function test_commercial_can_manage_connections_only_on_assigned_projects(): void
    {
        $commercial = User::factory()->create(['status' => true]);
        $this->addRoleWithPermissions($commercial, 'Commercial');
        $assigned = Project::factory()->create();
        $unassigned = Project::factory()->create();
        $assigned->agents()->attach($commercial);
        $connection = $this->connection($assigned, $commercial);
        $otherConnection = $this->connection($unassigned, $commercial, ['name' => 'Autre']);

        $this->assertTrue(Gate::forUser($commercial)->allows('viewAny', [ProjectApiConnection::class, $assigned]));
        $this->assertTrue(Gate::forUser($commercial)->allows('create', [ProjectApiConnection::class, $assigned]));
        $this->assertTrue(Gate::forUser($commercial)->allows('update', $connection));
        $this->assertFalse(Gate::forUser($commercial)->allows('viewAny', [ProjectApiConnection::class, $unassigned]));
        $this->assertFalse(Gate::forUser($commercial)->allows('publish', $otherConnection));
    }

    public function test_comptable_is_denied_and_administrator_has_global_access(): void
    {
        $project = Project::factory()->create();
        $creator = User::factory()->create(['status' => true]);
        $connection = $this->connection($project, $creator);

        $accountant = User::factory()->create(['status' => true]);
        $this->addRoleWithPermissions($accountant, 'Comptable');
        $this->assertFalse(Gate::forUser($accountant)->allows('view', $connection));

        $admin = User::factory()->create(['status' => true]);
        $admin->assignRole(Role::firstOrCreate(['name' => 'Administrateur', 'guard_name' => 'web']));
        $this->assertTrue(Gate::forUser($admin)->allows('archive', $connection));
    }

    public function test_sync_history_can_keep_legacy_null_connection_context(): void
    {
        $property = Property::factory()->create();
        $status = PropertyStatus::firstOrCreate(
            ['code' => 'available'],
            ['name' => 'Disponible', 'color' => '#059669', 'icon' => 'ri-check-line', 'sort_order' => 1, 'is_default' => true, 'active' => true]
        );
        $sync = MaquetteStatusSync::create([
            'property_id' => $property->id,
            'api_connection_id' => null,
            'crm_reference' => $property->reference,
            'maquette_reference' => null,
            'new_status_id' => $status->id,
            'new_status_code' => $status->code,
            'new_status_name' => $status->name,
            'status' => 'pending',
        ]);
        $this->assertNull($sync->apiConnection);
    }

    public function test_property_connection_must_belong_to_the_selected_phase_project(): void
    {
        $user = User::factory()->create(['status' => true]);
        $role = Role::firstOrCreate(['name' => 'Property Creator', 'guard_name' => 'web']);
        Permission::firstOrCreate(['name' => 'properties.create', 'guard_name' => 'web']);
        $role->givePermissionTo('properties.create');
        $user->assignRole($role);

        $project = Project::factory()->create();
        $otherProject = Project::factory()->create();
        $phase = Phase::factory()->create(['project_id' => $project->id, 'status' => true]);
        $type = \App\Models\PropertyType::factory()->create(['status' => true]);
        $status = PropertyStatus::firstOrCreate(
            ['code' => 'available'],
            ['name' => 'Disponible', 'color' => '#059669', 'icon' => 'ri-check-line', 'sort_order' => 1, 'is_default' => true, 'active' => true]
        );
        $connection = $this->connection($project, $user);
        $foreignConnection = $this->connection($otherProject, $user, ['name' => 'Connexion autre projet']);

        $payload = [
            'phase_id' => $phase->id,
            'property_type_id' => $type->id,
            'property_status_id' => $status->id,
            'reference' => 'TEST-PROP-001',
            'title' => 'Appartement de test',
            'surface' => 80,
            'price' => 500000,
        ];

        $this->actingAs($user)->post(route('properties.store'), $payload + [
            'maquette_api_connection_id' => $foreignConnection->id,
        ])->assertSessionHasErrors('maquette_api_connection_id');

        $this->actingAs($user)->post(route('properties.store'), $payload + [
            'maquette_api_connection_id' => $connection->id,
        ])->assertRedirect(route('properties.index'));

        $this->assertDatabaseHas('properties', [
            'reference' => 'TEST-PROP-001',
            'maquette_api_connection_id' => $connection->id,
        ]);
    }
}
