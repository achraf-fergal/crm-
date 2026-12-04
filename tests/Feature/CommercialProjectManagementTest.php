<?php

namespace Tests\Feature;

use App\Models\Phase;
use App\Models\Project;
use App\Models\ProjectApiConnection;
use App\Models\Property;
use App\Models\User;
use App\Services\MaquetteApartmentImportService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class CommercialProjectManagementTest extends TestCase
{
    use RefreshDatabase;

    private User $commercial;

    protected function setUp(): void
    {
        parent::setUp();
        $this->commercial = User::factory()->create([
            'status' => true,
            'mfa_enabled' => false,
            'email_verified_at' => now(),
        ]);
        $this->commercial->assignRole(Role::findOrCreate('Commercial', 'web'));

        // Pour les tests de gestion de projet par le commercial, on lui attribue les permissions explicites
        $permissions = [
            'projects.view',
            'projects.create',
            'projects.edit',
            'project-api-connections.view',
            'project-api-connections.create',
            'project-api-connections.edit',
            'project-api-connections.test',
            'project-api-connections.publish',
            'project-api-connections.pause',
            'project-api-connections.archive',
        ];
        foreach ($permissions as $name) {
            \Spatie\Permission\Models\Permission::findOrCreate($name, 'web');
        }
        $this->commercial->givePermissionTo($permissions);
    }

    private function projectPayload(array $overrides = []): array
    {
        return array_merge([
            'label' => 'Résidence Commerciale',
            'opening_date' => '2026-12-01',
            'address' => '12 avenue Hassan II',
            'city' => 'Casablanca',
            'description' => 'Projet de test commercial',
            'status' => '1',
            'is_published' => '1',
            'published_at' => '2026-12-01T10:00',
            'is_featured' => '1',
        ], $overrides);
    }

    public function test_commercial_creates_project_and_is_assigned_automatically(): void
    {
        $this->actingAs($this->commercial)->get(route('projects.create'))
            ->assertOk()
            ->assertSee('La référence sera générée automatiquement.')
            ->assertDontSee('agent_ids');

        $response = $this->actingAs($this->commercial)->post(route('projects.store'), $this->projectPayload());

        $project = Project::where('label', 'Résidence Commerciale')->firstOrFail();
        $response->assertRedirect(route('projects.show', $project));
        $this->assertStringStartsWith('PRJ-', $project->reference);
        $this->assertTrue($project->agents()->whereKey($this->commercial->id)->exists());
        $this->assertSame(1, $project->agents()->count());
        $this->actingAs($this->commercial)->get(route('projects.show', $project))
            ->assertOk()
            ->assertSee('Phases et appartements')
            ->assertSee('Documents du projet')
            ->assertSee('Maquette API Connections');
    }

    public function test_commercial_edits_business_fields_without_changing_reference_or_assignments(): void
    {
        $project = Project::factory()->create();
        $project->agents()->attach($this->commercial);
        $originalReference = $project->reference;

        $response = $this->actingAs($this->commercial)->put(route('projects.update', $project), $this->projectPayload([
            'label' => 'Projet modifié',
            'address' => 'Nouvelle adresse',
            'city' => 'Rabat',
            'description' => 'Nouvelle description',
            'status' => '0',
            'is_published' => '0',
            'is_featured' => '0',
        ]));

        $response->assertRedirect(route('projects.show', $project));
        $project->refresh();
        $this->assertSame($originalReference, $project->reference);
        $this->assertSame('Projet modifié', $project->label);
        $this->assertSame('Nouvelle adresse', $project->address);
        $this->assertSame('Rabat', $project->city);
        $this->assertFalse($project->status);
        $this->assertSame([$this->commercial->id], $project->agents()->pluck('users.id')->all());
    }

    public function test_commercial_can_open_dedicated_project_list_route(): void
    {
        $project = Project::factory()->create(['label' => 'Projet via route commerciale']);
        $project->agents()->attach($this->commercial);

        $this->actingAs($this->commercial)->get(route('commercial.projects.index'))
            ->assertOk()
            ->assertSee('Projet via route commerciale');
    }

    public function test_commercial_cannot_access_or_edit_an_unassigned_project(): void
    {
        $assigned = Project::factory()->create(['label' => 'Mon projet assigné']);
        $assigned->agents()->attach($this->commercial);
        $project = Project::factory()->create();

        $this->actingAs($this->commercial)->get(route('projects.index'))
            ->assertOk()->assertSee('Mon projet assigné')->assertDontSee($project->label);
        $this->actingAs($this->commercial)->get(route('projects.show', $project))->assertForbidden();
        $this->actingAs($this->commercial)->put(route('projects.update', $project), $this->projectPayload())->assertForbidden();
    }

    public function test_commercial_cannot_assign_other_users_or_change_project_reference(): void
    {
        $project = Project::factory()->create();
        $project->agents()->attach($this->commercial);
        $otherCommercial = User::factory()->create(['status' => true]);
        $otherCommercial->assignRole('Commercial');

        $this->actingAs($this->commercial)
            ->put(route('projects.update', $project), $this->projectPayload([
                'reference' => 'HIJACKED-REF',
                'agent_ids' => [$otherCommercial->id],
            ]))
            ->assertSessionHasErrors(['reference', 'agent_ids']);

        $this->assertSame($project->reference, $project->fresh()->reference);
        $this->assertSame([$this->commercial->id], $project->agents()->pluck('users.id')->all());
        $this->actingAs($this->commercial)->delete(route('projects.destroy', $project))->assertForbidden();
    }

    public function test_commercial_can_manage_properties_and_phases_in_assigned_projects(): void
    {
        $project = Project::factory()->create();
        $project->agents()->attach($this->commercial);
        $phase = Phase::factory()->create(['project_id' => $project->id, 'status' => true]);
        $property = Property::factory()->create(['phase_id' => $phase->id]);
        $phaseTwo = Phase::factory()->create(['project_id' => $project->id, 'status' => true]);
        $propertyTwo = Property::factory()->create(['phase_id' => $phaseTwo->id]);
        $unassignedProperty = Property::factory()->create();

        $this->actingAs($this->commercial)->get(route('properties.edit', $property))->assertOk();
        $this->actingAs($this->commercial)->get(route('phases.edit', $phase))->assertOk();
        $this->actingAs($this->commercial)->get(route('properties.index'))
            ->assertOk()
            ->assertSee($property->reference)
            ->assertSee($propertyTwo->reference)
            ->assertDontSee($unassignedProperty->reference);
        $this->assertTrue(Gate::forUser($this->commercial)->allows('update', $property));
        $this->assertTrue(Gate::forUser($this->commercial)->allows('update', $phase));
    }

    public function test_commercial_cannot_manage_properties_in_unassigned_projects(): void
    {
        $phase = Phase::factory()->create();
        $property = Property::factory()->create(['phase_id' => $phase->id]);

        $this->actingAs($this->commercial)->get(route('properties.edit', $property))->assertForbidden();
        $this->assertFalse(Gate::forUser($this->commercial)->allows('update', $property));
    }

    public function test_commercial_can_create_multiple_maquette_connections_for_assigned_project_only(): void
    {
        $project = Project::factory()->create();
        $project->agents()->attach($this->commercial);

        foreach (['Maquette principale', 'Maquette secondaire'] as $name) {
            $this->actingAs($this->commercial)->post(route('projects.api-connections.store', $project), [
                'name' => $name,
                'base_url' => 'https://example.test/'.Str::slug($name),
                'token' => 'private-token-'.$name,
            ])->assertRedirect(route('projects.show', $project));
        }

        $this->assertCount(2, $project->apiConnections);
        $this->assertDatabaseHas('project_api_connections', ['project_id' => $project->id, 'name' => 'Maquette principale']);
        $first = $project->apiConnections()->where('name', 'Maquette principale')->firstOrFail();
        $second = $project->apiConnections()->where('name', 'Maquette secondaire')->firstOrFail();

        Http::fake(fn ($request) => str_contains($request->url(), 'maquette-secondaire')
            ? Http::response([], 401)
            : Http::response([], 200));
        $this->actingAs($this->commercial)->post(route('projects.api-connections.test', [$project, $first]))
            ->assertRedirect(route('projects.show', $project));
        $this->actingAs($this->commercial)->post(route('projects.api-connections.publish', [$project, $first]))
            ->assertRedirect(route('projects.show', $project));
        $this->actingAs($this->commercial)->post(route('projects.api-connections.pause', [$project, $first]))
            ->assertRedirect(route('projects.show', $project));

        $this->actingAs($this->commercial)->post(route('projects.api-connections.test', [$project, $second]))
            ->assertRedirect(route('projects.show', $project));
        $this->assertSame('failed', $second->fresh()->health_status);

        $this->actingAs($this->commercial)->post(route('projects.api-connections.archive', [$project, $second]))
            ->assertRedirect(route('projects.show', $project));
        $this->assertSame(ProjectApiConnection::PUBLICATION_PAUSED, $first->fresh()->publication_status);
        $this->assertSame(ProjectApiConnection::PUBLICATION_ARCHIVED, $second->fresh()->publication_status);
        $this->actingAs($this->commercial)
            ->put(route('commercial.projects.maquette-connections.update', [$project, $second]), [
                'name' => 'Archived connection',
                'base_url' => 'https://example.test/archived',
            ])
            ->assertRedirect(route('commercial.projects.maquette-connections.index', $project))
            ->assertSessionHas('error');

        $unassigned = Project::factory()->create();
        $foreignConnection = ProjectApiConnection::create([
            'project_id' => $unassigned->id,
            'name' => 'Foreign connection',
            'base_url' => 'https://example.test/foreign',
            'created_by' => $this->commercial->id,
        ]);
        $this->actingAs($this->commercial)->get(route('projects.api-connections.edit', [$unassigned, $foreignConnection]))
            ->assertForbidden();
        $this->actingAs($this->commercial)->post(route('projects.api-connections.store', $unassigned), [
            'name' => 'Forbidden', 'base_url' => 'https://example.test/forbidden',
        ])->assertForbidden();
    }

    public function test_commercial_import_route_binds_project_and_connection_and_rejects_mismatched_connection(): void
    {
        $project = Project::factory()->create();
        $project->agents()->attach($this->commercial);
        $connection = ProjectApiConnection::create([
            'project_id' => $project->id,
            'name' => 'Import connection',
            'base_url' => 'https://example.test/api',
            'created_by' => $this->commercial->id,
        ]);

        $importer = $this->mock(MaquetteApartmentImportService::class);
        $importer->shouldReceive('import')
            ->once()
            ->withArgs(fn ($receivedConnection, $phaseId) => $receivedConnection->is($connection) && $phaseId === null)
            ->andReturn(['created' => 0, 'updated' => 0, 'total' => 0]);

        $this->actingAs($this->commercial)
            ->post(route('commercial.projects.maquette-connections.import-apartments', [$project, $connection]))
            ->assertRedirect()
            ->assertSessionHas('success');

        $otherProject = Project::factory()->create();
        $this->actingAs($this->commercial)
            ->post(route('commercial.projects.maquette-connections.import-apartments', [$otherProject, $connection]))
            ->assertNotFound();
    }

    public function test_maquette_import_generates_required_reference_for_automatic_phase(): void
    {
        $project = Project::factory()->create();
        $connection = ProjectApiConnection::create([
            'project_id' => $project->id,
            'name' => 'Import connection without phase',
            'base_url' => 'https://example.test',
            'created_by' => $this->commercial->id,
        ]);
        Http::fake(['https://example.test/admin/api.php' => Http::response([], 200)]);

        $summary = app(MaquetteApartmentImportService::class)->import($connection);

        $phase = $project->phases()->firstOrFail();
        $this->assertMatchesRegularExpression('/^PHS-[A-Z0-9]{12}$/', $phase->reference);
        $this->assertSame(0, $summary['total']);
        $this->assertSame(0, $summary['created']);
    }

    public function test_administrator_keeps_global_project_access(): void
    {
        $admin = $this->superAdmin(['mfa_enabled' => false, 'status' => true]);
        $project = Project::factory()->create();

        $this->actingAs($admin)->get(route('projects.show', $project))->assertOk();
        $this->actingAs($admin)->get(route('commercial.projects.maquette-connections.index', $project))->assertOk();
    }

    public function test_dedicated_commercial_project_creation_assigns_creator_and_redirects_to_api_page(): void
    {
        $this->actingAs($this->commercial)->get(route('commercial.projects.create'))
            ->assertOk()->assertSee('Nouveau projet immobilier');

        $response = $this->actingAs($this->commercial)->post(route('commercial.projects.store'), $this->projectPayload([
            'created_by' => 99999,
        ]));

        $project = Project::where('label', 'Résidence Commerciale')->firstOrFail();
        $response->assertRedirect(route('commercial.projects.maquette-connections.index', $project));
        $this->assertTrue($project->agents()->whereKey($this->commercial->id)->exists());
        $this->assertSame(1, $project->agents()->count());
        $this->assertCount(0, $project->apiConnections);
    }

    public function test_dedicated_api_page_manages_multiple_isolated_encrypted_connections(): void
    {
        $project = Project::factory()->create();
        $project->agents()->attach($this->commercial);
        $otherProject = Project::factory()->create();

        $this->actingAs($this->commercial)
            ->get(route('commercial.projects.maquette-connections.index', $project))
            ->assertOk()->assertSee('+ Ajouter une connexion Maquette');

        foreach ([['Maquette A', 'a-secret-token'], ['Maquette B', 'b-secret-token']] as [$name, $token]) {
            $this->actingAs($this->commercial)->post(route('commercial.projects.maquette-connections.store', $project), [
                'name' => $name,
                'provider' => 'maquette',
                'base_url' => 'https://example.test/'.Str::slug($name),
                'status_url' => 'https://example.test/status/'.Str::slug($name),
                'endpoint_mode' => 'v1',
                'token' => $token,
            ])->assertRedirect(route('commercial.projects.maquette-connections.index', $project));
        }

        $this->assertCount(2, $project->apiConnections);
        $storedCredentials = DB::table('project_api_connections')->where('project_id', $project->id)->pluck('credentials')->implode('|');
        $this->assertStringNotContainsString('a-secret-token', $storedCredentials);
        $this->assertStringNotContainsString('b-secret-token', $storedCredentials);
        $connectionA = $project->apiConnections()->where('name', 'Maquette A')->firstOrFail();
        $this->assertSame('a-secret-token', $connectionA->credentials['token']);

        $this->actingAs($this->commercial)->put(route('commercial.projects.maquette-connections.update', [$project, $connectionA]), [
            'name' => 'Maquette A',
            'provider' => 'maquette',
            'base_url' => $connectionA->base_url,
            'status_url' => $connectionA->status_url,
            'endpoint_mode' => 'v1',
            'token' => '',
        ])->assertRedirect(route('commercial.projects.maquette-connections.index', $project));
        $connectionA->refresh();
        $this->assertSame('a-secret-token', $connectionA->credentials['token']);
        $this->assertSame('unknown', $connectionA->health_status);

        Http::fake(fn () => Http::response([], 401));
        $this->actingAs($this->commercial)->post(route('commercial.projects.maquette-connections.publish', [$project, $connectionA]))
            ->assertRedirect(route('commercial.projects.maquette-connections.index', $project));
        $this->assertSame(ProjectApiConnection::PUBLICATION_DRAFT, $connectionA->fresh()->publication_status);

        $this->actingAs($this->commercial)->get(route('commercial.projects.maquette-connections.index', $project))
            ->assertOk()->assertDontSee('a-secret-token')->assertDontSee('b-secret-token');
        $this->actingAs($this->commercial)->get(route('commercial.projects.maquette-connections.index', $otherProject))->assertForbidden();
    }

    public function test_default_commercial_without_permissions_is_forbidden(): void
    {
        $defaultCommercial = User::factory()->create([
            'status' => true,
            'mfa_enabled' => false,
            'email_verified_at' => now(),
        ]);
        $defaultCommercial->assignRole(Role::findOrCreate('Commercial', 'web'));

        // Ne peut pas créer de projet
        $this->actingAs($defaultCommercial)->get(route('projects.create'))->assertForbidden();
        $this->actingAs($defaultCommercial)->get(route('commercial.projects.create'))->assertForbidden();
        $this->actingAs($defaultCommercial)->post(route('projects.store'), $this->projectPayload())->assertForbidden();
        $this->actingAs($defaultCommercial)->post(route('commercial.projects.store'), $this->projectPayload())->assertForbidden();

        // Même assigné à un projet, ne peut pas gérer les connexions sans permission
        $project = Project::factory()->create();
        $project->agents()->attach($defaultCommercial);

        $this->actingAs($defaultCommercial)->get(route('commercial.projects.maquette-connections.index', $project))->assertForbidden();
        $this->actingAs($defaultCommercial)->post(route('commercial.projects.maquette-connections.store', $project), [
            'name' => 'Maquette Test',
            'base_url' => 'https://example.test',
        ])->assertForbidden();

        // Si projects.edit est révoqué du rôle, il ne peut plus éditer le projet
        Role::findByName('Commercial', 'web')->revokePermissionTo('projects.edit');
        app(\Spatie\Permission\PermissionRegistrar::class)->forgetCachedPermissions();
        $this->actingAs($defaultCommercial)->get(route('projects.edit', $project))->assertForbidden();
        $this->actingAs($defaultCommercial)->put(route('projects.update', $project), $this->projectPayload())->assertForbidden();
    }

    public function test_revoking_permission_blocks_commercial_even_if_created_by(): void
    {
        $project = Project::factory()->create();
        $project->agents()->attach($this->commercial);

        $connection = ProjectApiConnection::create([
            'project_id' => $project->id,
            'name' => 'Maquette Creator Test',
            'base_url' => 'https://example.test',
            'created_by' => $this->commercial->id,
        ]);

        // Commercial a la permission -> autorisé
        $this->assertTrue(Gate::forUser($this->commercial)->allows('update', $connection));

        // Révocation de la permission project-api-connections.edit
        $this->commercial->revokePermissionTo('project-api-connections.edit');
        \Illuminate\Support\Facades\Gate::forUser($this->commercial); // reset

        // Désormais refusé malgré created_by === commercial->id !
        $this->assertFalse(Gate::forUser($this->commercial)->allows('update', $connection));
    }

    public function test_manage_all_permission_cannot_be_assigned_to_commercial_role(): void
    {
        $superAdmin = User::factory()->create(['status' => true, 'mfa_enabled' => false]);
        $superAdmin->assignRole(Role::findOrCreate('Super Administrateur', 'web'));

        $commercialRole = Role::findOrCreate('Commercial', 'web');

        // Tentative d'attribuer manage-all au rôle Commercial via RoleController
        $this->actingAs($superAdmin)->put(route('roles.update', $commercialRole->id), [
            'name' => 'Commercial',
            'permissions' => [
                'projects.view',
                'project-api-connections.manage-all', // Rejeté par validation
            ],
        ])->assertSessionHasErrors(['permissions']);

        $commercialRole->refresh();
        $this->assertFalse($commercialRole->hasPermissionTo('project-api-connections.manage-all'));
    }
}
