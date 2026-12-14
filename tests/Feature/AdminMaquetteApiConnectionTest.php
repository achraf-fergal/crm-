<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Phase;
use App\Models\Project;
use App\Models\ProjectApiConnection;
use App\Models\Property;
use App\Models\PropertyStatus;
use App\Models\PropertyType;
use App\Models\User;
use App\Services\MaquetteApartmentImportService;
use App\Services\MaquettePropertyResolver;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class AdminMaquetteApiConnectionTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->setupRolesAndPermissions();
    }

    private function setupRolesAndPermissions(): void
    {
        $permissions = [
            'project-api-connections.manage-all',
            'project-api-connections.view',
            'project-api-connections.create',
            'project-api-connections.edit',
            'project-api-connections.test',
            'project-api-connections.publish',
            'project-api-connections.pause',
            'project-api-connections.archive',
            'projects.view',
            'projects.create',
            'properties.view',
            'properties.create',
        ];

        foreach ($permissions as $perm) {
            Permission::firstOrCreate(['name' => $perm, 'guard_name' => 'web']);
        }

        $superAdminRole = Role::firstOrCreate(['name' => 'Super Administrateur', 'guard_name' => 'web']);
        $adminRole = Role::firstOrCreate(['name' => 'Administrateur', 'guard_name' => 'web']);
        $commercialRole = Role::firstOrCreate(['name' => 'Commercial', 'guard_name' => 'web']);
        Role::firstOrCreate(['name' => 'Comptable', 'guard_name' => 'web']);
        Role::firstOrCreate(['name' => 'Client', 'guard_name' => 'web']);

        $adminRole->givePermissionTo($permissions);
        $superAdminRole->givePermissionTo($permissions);

        $commercialPerms = [
            'project-api-connections.view',
            'project-api-connections.create',
            'project-api-connections.edit',
            'project-api-connections.test',
            'project-api-connections.publish',
            'project-api-connections.pause',
            'project-api-connections.archive',
            'projects.view',
            'projects.create',
            'properties.view',
        ];
        $commercialRole->givePermissionTo($commercialPerms);
    }

    private function createAdmin(): User
    {
        $user = User::factory()->create(['status' => true]);
        $user->assignRole('Administrateur');

        return $user;
    }

    private function createSuperAdmin(): User
    {
        $user = User::factory()->create(['status' => true]);
        $user->assignRole('Super Administrateur');

        return $user;
    }

    private function createCommercial(): User
    {
        $user = User::factory()->create(['status' => true]);
        $user->assignRole('Commercial');

        return $user;
    }

    private function getOrCreateStatus(string $code = 'available', string $name = 'Disponible'): PropertyStatus
    {
        return PropertyStatus::firstOrCreate(
            ['code' => $code],
            ['name' => $name, 'color' => '#10B981', 'icon' => 'ri-check-line', 'sort_order' => 1, 'is_default' => true, 'active' => true]
        );
    }

    public function test_admin_and_super_admin_can_access_central_maquette_connections_index(): void
    {
        $admin = $this->createAdmin();
        $superAdmin = $this->createSuperAdmin();

        $response = $this->actingAs($admin)->get(route('admin.maquette-api-connections.index'));
        $response->assertOk();
        $response->assertViewIs('admin.maquette-api-connections.index');

        $responseSuper = $this->actingAs($superAdmin)->get(route('admin.maquette-api-connections.index'));
        $responseSuper->assertOk();
    }

    public function test_commercial_and_other_roles_are_denied_from_central_maquette_index(): void
    {
        $commercial = $this->createCommercial();
        $comptable = User::factory()->create(['status' => true]);
        $comptable->assignRole('Comptable');

        $this->actingAs($commercial)->get(route('admin.maquette-api-connections.index'))->assertForbidden();
        $this->actingAs($comptable)->get(route('admin.maquette-api-connections.index'))->assertForbidden();
    }

    public function test_admin_can_view_create_page_with_commercials_and_assigned_projects(): void
    {
        $admin = $this->createAdmin();
        $commercial = $this->createCommercial();
        $project = Project::factory()->create(['label' => 'Résidence Panoramique']);
        $project->agents()->attach($commercial);

        $response = $this->actingAs($admin)->get(route('admin.maquette-api-connections.create'));
        $response->assertOk();
        $response->assertViewIs('admin.maquette-api-connections.create');
        $response->assertSee('Résidence Panoramique');
        $response->assertSee($commercial->name);
    }

    public function test_commercial_cannot_access_create_page(): void
    {
        $commercial = $this->createCommercial();
        $this->actingAs($commercial)->get(route('admin.maquette-api-connections.create'))->assertForbidden();
    }

    public function test_admin_can_store_connection_for_commercial_assigned_to_project(): void
    {
        $admin = $this->createAdmin();
        $commercial = $this->createCommercial();
        $project = Project::factory()->create();
        $project->agents()->attach($commercial);

        $payload = [
            'commercial_id' => $commercial->id,
            'project_id' => $project->id,
            'name' => 'Passerelle Centrale 1',
            'base_url' => 'https://maquette.central.test/api',
            'status_url' => 'https://maquette.central.test/admin/api_status.php',
            'external_project_reference' => 'EXT-PRJ-01',
            'sample_apartment_reference' => 'APT-001',
            'token' => 'secret-central-token',
        ];

        $response = $this->actingAs($admin)->post(route('admin.maquette-api-connections.store'), $payload);
        $response->assertRedirect(route('admin.maquette-api-connections.index'));
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('project_api_connections', [
            'project_id' => $project->id,
            'name' => 'Passerelle Centrale 1',
            'base_url' => 'https://maquette.central.test/api',
            'external_project_reference' => 'EXT-PRJ-01',
            'sample_apartment_reference' => 'APT-001',
            'publication_status' => ProjectApiConnection::PUBLICATION_DRAFT,
            'health_status' => 'unknown',
            'created_by' => $admin->id,
        ]);

        $connection = ProjectApiConnection::where('name', 'Passerelle Centrale 1')->first();
        $this->assertNotNull($connection);
        $this->assertSame('secret-central-token', $connection->credentials['token'] ?? null);
    }

    public function test_admin_can_store_connection_with_zero_or_multiple_commercials(): void
    {
        $admin = $this->createAdmin();
        $commercial1 = $this->createCommercial();
        $commercial2 = $this->createCommercial();
        $projectWithoutCommercial = Project::factory()->create();

        // 1. Store connection with zero commercials
        $responseZero = $this->actingAs($admin)->post(route('admin.maquette-api-connections.store'), [
            'project_id' => $projectWithoutCommercial->id,
            'sync_commercials' => '1',
            'name' => 'Passerelle Sans Commercial',
            'base_url' => 'https://maquette.zero.test/api',
        ]);
        $responseZero->assertRedirect(route('admin.maquette-api-connections.index'));
        $this->assertDatabaseHas('project_api_connections', [
            'project_id' => $projectWithoutCommercial->id,
            'name' => 'Passerelle Sans Commercial',
        ]);
        $this->assertCount(0, $projectWithoutCommercial->fresh()->agents);

        // 2. Store connection with multiple commercials
        $responseMulti = $this->actingAs($admin)->post(route('admin.maquette-api-connections.store'), [
            'project_id' => $projectWithoutCommercial->id,
            'sync_commercials' => '1',
            'commercial_ids' => [$commercial1->id, $commercial2->id],
            'name' => 'Passerelle Multi Commerciaux',
            'base_url' => 'https://maquette.multi.test/api',
        ]);
        $responseMulti->assertRedirect(route('admin.maquette-api-connections.index'));
        $this->assertDatabaseHas('project_api_connections', [
            'project_id' => $projectWithoutCommercial->id,
            'name' => 'Passerelle Multi Commerciaux',
        ]);
        $this->assertEqualsCanonicalizing(
            [$commercial1->id, $commercial2->id],
            $projectWithoutCommercial->fresh()->agents->pluck('id')->all()
        );
    }

    public function test_admin_can_filter_connections(): void
    {
        $admin = $this->createAdmin();
        $commercialA = $this->createCommercial();
        $commercialB = $this->createCommercial();

        $projA = Project::factory()->create(['label' => 'Projet Alpha']);
        $projB = Project::factory()->create(['label' => 'Projet Beta']);

        $projA->agents()->attach($commercialA);
        $projB->agents()->attach($commercialB);

        $connA = ProjectApiConnection::create([
            'project_id' => $projA->id,
            'name' => 'Connexion Alpha',
            'base_url' => 'https://alpha.test',
            'publication_status' => ProjectApiConnection::PUBLICATION_PUBLISHED,
            'health_status' => 'healthy',
            'created_by' => $admin->id,
        ]);

        $connB = ProjectApiConnection::create([
            'project_id' => $projB->id,
            'name' => 'Connexion Beta',
            'base_url' => 'https://beta.test',
            'publication_status' => ProjectApiConnection::PUBLICATION_DRAFT,
            'health_status' => 'failed',
            'created_by' => $admin->id,
        ]);

        // Filter by commercial A
        $resA = $this->actingAs($admin)->get(route('admin.maquette-api-connections.index', ['commercial_id' => $commercialA->id]));
        $resA->assertSee('Connexion Alpha');
        $resA->assertDontSee('Connexion Beta');

        // Filter by publication status
        $resDraft = $this->actingAs($admin)->get(route('admin.maquette-api-connections.index', ['publication_status' => 'draft']));
        $resDraft->assertSee('Connexion Beta');
        $resDraft->assertDontSee('Connexion Alpha');
    }

    public function test_admin_update_blocks_reassigning_project_if_connection_has_linked_properties(): void
    {
        $admin = $this->createAdmin();
        $commercial = $this->createCommercial();
        $proj1 = Project::factory()->create();
        $proj2 = Project::factory()->create();
        $proj1->agents()->attach($commercial);
        $proj2->agents()->attach($commercial);

        $phase = Phase::factory()->create(['project_id' => $proj1->id]);
        $type = PropertyType::factory()->create();
        $status = $this->getOrCreateStatus();

        $conn = ProjectApiConnection::create([
            'project_id' => $proj1->id,
            'name' => 'Connexion Active',
            'base_url' => 'https://active.test',
            'created_by' => $admin->id,
        ]);

        Property::factory()->create([
            'phase_id' => $phase->id,
            'property_type_id' => $type->id,
            'property_status_id' => $status->id,
            'maquette_api_connection_id' => $conn->id,
            'reference' => 'LOT-01',
        ]);

        // Attempt to change project to proj2
        $response = $this->actingAs($admin)->put(route('admin.maquette-api-connections.update', $conn), [
            'project_id' => $proj2->id,
            'name' => 'Connexion Active Modifiée',
            'base_url' => 'https://active.test',
        ]);

        $response->assertSessionHasErrors('project_id');
        $this->assertSame($proj1->id, $conn->fresh()->project_id);
    }

    public function test_admin_lifecycle_publish_pause_archive(): void
    {
        $admin = $this->createAdmin();
        $commercial = $this->createCommercial();
        $proj = Project::factory()->create();
        $proj->agents()->attach($commercial);

        $conn = ProjectApiConnection::create([
            'project_id' => $proj->id,
            'name' => 'Connexion Cycle',
            'base_url' => 'https://cycle.test',
            'publication_status' => ProjectApiConnection::PUBLICATION_DRAFT,
            'health_status' => 'healthy',
            'created_by' => $admin->id,
        ]);

        // Publish
        $this->actingAs($admin)->post(route('admin.maquette-api-connections.publish', $conn));
        $this->assertSame(ProjectApiConnection::PUBLICATION_PUBLISHED, $conn->fresh()->publication_status);

        // Pause
        $this->actingAs($admin)->post(route('admin.maquette-api-connections.pause', $conn));
        $this->assertSame(ProjectApiConnection::PUBLICATION_PAUSED, $conn->fresh()->publication_status);

        // Archive
        $this->actingAs($admin)->post(route('admin.maquette-api-connections.archive', $conn));
        $this->assertSame(ProjectApiConnection::PUBLICATION_ARCHIVED, $conn->fresh()->publication_status);
    }

    public function test_commercial_retains_access_to_project_scoped_interface(): void
    {
        $commercial = $this->createCommercial();
        $proj = Project::factory()->create();
        $proj->agents()->attach($commercial);

        $conn = ProjectApiConnection::create([
            'project_id' => $proj->id,
            'name' => 'Connexion Projet',
            'base_url' => 'https://proj.test',
            'created_by' => $commercial->id,
        ]);

        $response = $this->actingAs($commercial)->get(route('commercial.projects.maquette-connections.index', $proj));
        $response->assertOk();
        $response->assertSee('Connexion Projet');
    }

    public function test_commercial_cannot_access_unassigned_project_connections(): void
    {
        $commercial = $this->createCommercial();
        $unassignedProj = Project::factory()->create();

        $this->actingAs($commercial)
            ->get(route('commercial.projects.maquette-connections.index', $unassignedProj))
            ->assertForbidden();
    }

    public function test_compound_unique_index_on_properties_maquette_reference(): void
    {
        $proj1 = Project::factory()->create();
        $proj2 = Project::factory()->create();
        $phase1 = Phase::factory()->create(['project_id' => $proj1->id]);
        $phase2 = Phase::factory()->create(['project_id' => $proj2->id]);
        $type = PropertyType::factory()->create();
        $status = $this->getOrCreateStatus();

        $admin = $this->createAdmin();
        $conn1 = ProjectApiConnection::create([
            'project_id' => $proj1->id,
            'name' => 'Conn 1',
            'base_url' => 'https://conn1.test',
            'created_by' => $admin->id,
        ]);
        $conn2 = ProjectApiConnection::create([
            'project_id' => $proj2->id,
            'name' => 'Conn 2',
            'base_url' => 'https://conn2.test',
            'created_by' => $admin->id,
        ]);

        // Property on Conn 1 with external reference 'APT-100'
        $prop1 = Property::factory()->create([
            'phase_id' => $phase1->id,
            'property_type_id' => $type->id,
            'property_status_id' => $status->id,
            'reference' => 'CRM-001',
            'maquette_reference' => 'APT-100',
            'maquette_api_connection_id' => $conn1->id,
            'title' => 'Appartement 1',
        ]);
        $this->assertNotNull($prop1);

        // Different connection CAN have the exact same maquette_reference 'APT-100'
        $prop2 = Property::factory()->create([
            'phase_id' => $phase2->id,
            'property_type_id' => $type->id,
            'property_status_id' => $status->id,
            'reference' => 'CRM-002',
            'maquette_reference' => 'APT-100',
            'maquette_api_connection_id' => $conn2->id,
            'title' => 'Appartement 2',
        ]);
        $this->assertNotNull($prop2);

        // Same connection MUST NOT have duplicate maquette_reference
        $this->expectException(QueryException::class);
        Property::factory()->create([
            'phase_id' => $phase1->id,
            'property_type_id' => $type->id,
            'property_status_id' => $status->id,
            'reference' => 'CRM-003',
            'maquette_reference' => 'APT-100',
            'maquette_api_connection_id' => $conn1->id,
            'title' => 'Appartement Doublon',
        ]);
    }

    public function test_external_project_reference_validation_in_resolver(): void
    {
        $admin = $this->createAdmin();
        $proj = Project::factory()->create([
            'reference' => 'CRM-PRJ-01',
            'status' => true,
            'is_published' => true,
        ]);
        $phase = Phase::factory()->create(['project_id' => $proj->id, 'status' => true, 'is_published' => true]);
        $type = PropertyType::factory()->create(['status' => true]);
        $status = $this->getOrCreateStatus();

        $conn = ProjectApiConnection::create([
            'project_id' => $proj->id,
            'name' => 'Conn External Ref',
            'base_url' => 'https://external-test.example.com',
            'external_project_reference' => 'MAQUETTE-PRJ-SPECIAL',
            'publication_status' => ProjectApiConnection::PUBLICATION_PUBLISHED,
            'created_by' => $admin->id,
        ]);

        $prop = Property::factory()->create([
            'phase_id' => $phase->id,
            'property_type_id' => $type->id,
            'property_status_id' => $status->id,
            'reference' => 'APT-EXT-01',
            'maquette_reference' => 'APT-EXT-01',
            'maquette_api_connection_id' => $conn->id,
            'is_published' => true,
        ]);

        // When external API returns the external reference 'MAQUETTE-PRJ-SPECIAL'
        Http::fake([
            'external-test.example.com/*' => Http::response([
                'success' => true,
                'data' => [
                    'id_apartment' => 'APT-EXT-01',
                    'project_reference' => 'MAQUETTE-PRJ-SPECIAL',
                ],
            ], 200),
        ]);

        $resolver = app(MaquettePropertyResolver::class);
        $resolved = $resolver->resolve('APT-EXT-01', false, $conn);

        $this->assertSame($prop->id, $resolved['property']->id);
        $this->assertSame($proj->id, $resolved['project']->id);
    }

    public function test_admin_migration_page_and_migrate_property_action(): void
    {
        $admin = $this->createAdmin();
        $proj = Project::factory()->create();
        $phase = Phase::factory()->create(['project_id' => $proj->id]);
        $type = PropertyType::factory()->create();
        $status = $this->getOrCreateStatus();

        $conn = ProjectApiConnection::create([
            'project_id' => $proj->id,
            'name' => 'Conn Target',
            'base_url' => 'https://target.test',
            'publication_status' => ProjectApiConnection::PUBLICATION_PUBLISHED,
            'created_by' => $admin->id,
        ]);

        // Unlinked legacy property
        $prop = Property::factory()->create([
            'phase_id' => $phase->id,
            'property_type_id' => $type->id,
            'property_status_id' => $status->id,
            'reference' => 'LEGACY-01',
            'maquette_reference' => 'MAQ-LEGACY-01',
            'maquette_api_connection_id' => null,
            'title' => 'Bien Legacy Non Lié',
        ]);

        $resIndex = $this->actingAs($admin)->get(route('admin.maquette-api-connections.migration'));
        $resIndex->assertOk();
        $resIndex->assertSee('LEGACY-01');

        // Migrate property to target connection
        $resMigrate = $this->actingAs($admin)->post(route('admin.maquette-api-connections.migrate-property', $prop), [
            'connection_id' => $conn->id,
        ]);

        $resMigrate->assertSessionHas('success');
        $this->assertSame($conn->id, $prop->fresh()->maquette_api_connection_id);
    }

    public function test_apartment_import_ignores_remote_etat_and_keeps_missing_floor_null(): void
    {
        $admin = $this->createAdmin();
        $project = Project::factory()->create();
        $phase = Phase::factory()->create(['project_id' => $project->id]);
        $type = PropertyType::factory()->create(['name' => 'Appartement', 'status' => true]);
        $crmDefault = PropertyStatus::factory()->create(['code' => 'crm_default', 'is_default' => true, 'active' => true]);
        $statuses = [
            'D' => PropertyStatus::factory()->create(['code' => 'kept_d', 'is_default' => false]),
            'R' => PropertyStatus::factory()->create(['code' => 'kept_r', 'is_default' => false]),
            'V' => PropertyStatus::factory()->create(['code' => 'kept_v', 'is_default' => false]),
        ];
        $connection = ProjectApiConnection::create([
            'project_id' => $project->id,
            'name' => 'Maquette status ownership',
            'base_url' => 'https://ownership.test/api',
            'created_by' => $admin->id,
        ]);

        $items = [];
        foreach ($statuses as $etat => $status) {
            Property::factory()->create([
                'phase_id' => $phase->id,
                'property_type_id' => $type->id,
                'property_status_id' => $status->id,
                'reference' => 'KEEP-'.$etat,
                'maquette_reference' => 'KEEP-'.$etat,
                'maquette_api_connection_id' => $connection->id,
                'floor' => 4,
            ]);
            $items[] = ['ID_AFFICHE' => 'KEEP-'.$etat, 'TYPE' => 'APP', 'SURFACE_APP' => 75, 'ETAT' => $etat];
        }
        $items[] = ['ID_AFFICHE' => 'NEW-MISSING-FLOOR', 'TYPE' => 'APP', 'SURFACE_APP' => 70, 'ETAT' => 'V'];
        $items[] = ['ID_AFFICHE' => 'NEW-GROUND-FLOOR', 'TYPE' => 'APP', 'SURFACE_APP' => 70, 'ETAT' => 'D', 'ETAGE' => 0];
        Http::fake(['ownership.test/api/apartments' => Http::response($items, 200)]);

        $summary = app(MaquetteApartmentImportService::class)->import($connection, $phase->id);

        $this->assertSame(5, $summary['total']);
        foreach ($statuses as $etat => $status) {
            $this->assertSame($status->id, Property::where('reference', 'KEEP-'.$etat)->value('property_status_id'));
        }
        $new = Property::where('reference', 'NEW-MISSING-FLOOR')->firstOrFail();
        $groundFloor = Property::where('reference', 'NEW-GROUND-FLOOR')->firstOrFail();
        $this->assertSame($crmDefault->id, $new->property_status_id);
        $this->assertNull($new->floor);
        $this->assertSame(0, $groundFloor->floor);
    }

    public function test_admin_updating_property_status_syncs_to_maquette(): void
    {
        $admin = $this->createAdmin();
        $proj = Project::factory()->create();
        $phase = Phase::factory()->create(['project_id' => $proj->id]);
        $type = PropertyType::factory()->create();
        $availableStatus = $this->getOrCreateStatus('available', 'Disponible');
        $reservedStatus = $this->getOrCreateStatus('reserved', 'Réservé', '#F59E0B');

        $conn = ProjectApiConnection::create([
            'project_id' => $proj->id,
            'name' => 'Conn Sync',
            'base_url' => 'https://sync-api.test',
            'status_url' => 'https://sync-api.test/admin/api_status.php',
            'publication_status' => ProjectApiConnection::PUBLICATION_PUBLISHED,
            'health_status' => 'healthy',
            'created_by' => $admin->id,
        ]);

        $prop = Property::factory()->create([
            'phase_id' => $phase->id,
            'property_type_id' => $type->id,
            'property_status_id' => $availableStatus->id,
            'reference' => 'APP-101',
            'maquette_reference' => 'MAQ-APP-101',
            'maquette_api_connection_id' => $conn->id,
        ]);

        Http::fake([
            'sync-api.test/*' => Http::response([
                'success' => true,
                'new_etat' => 'R',
                'reference_input' => 'MAQ-APP-101',
            ], 200),
        ]);

        // 1. Direct status update on table row
        $response = $this->actingAs($admin)->patch(route('properties.status.update', $prop), [
            'property_status_id' => $reservedStatus->id,
        ]);

        $response->assertRedirect(route('properties.index'));
        $this->assertSame($reservedStatus->id, $prop->fresh()->property_status_id);

        Http::assertSent(function ($request) {
            return $request->url() === 'https://sync-api.test/admin/api_status.php'
                && $request['reference'] === 'MAQ-APP-101'
                && $request['etat'] === 'R';
        });

        $this->assertDatabaseHas('maquette_status_syncs', [
            'property_id' => $prop->id,
            'api_connection_id' => $conn->id,
            'maquette_reference' => 'MAQ-APP-101',
            'etat' => 'R',
            'status' => 'synchronized',
        ]);
    }

    public function test_admin_updating_property_auto_links_connection_and_syncs(): void
    {
        $admin = $this->createAdmin();
        $proj = Project::factory()->create();
        $phase = Phase::factory()->create(['project_id' => $proj->id]);
        $type = PropertyType::factory()->create();
        $availableStatus = $this->getOrCreateStatus('available', 'Disponible');
        $soldStatus = $this->getOrCreateStatus('sold', 'Vendu', '#EF4444');

        $conn = ProjectApiConnection::create([
            'project_id' => $proj->id,
            'name' => 'Conn Published',
            'base_url' => 'https://sold-sync.test',
            'publication_status' => ProjectApiConnection::PUBLICATION_PUBLISHED,
            'health_status' => 'healthy',
            'created_by' => $admin->id,
        ]);

        // Property initially has NO connection explicitly set
        $prop = Property::factory()->create([
            'phase_id' => $phase->id,
            'property_type_id' => $type->id,
            'property_status_id' => $availableStatus->id,
            'reference' => 'LOT-55',
            'maquette_reference' => null,
            'maquette_api_connection_id' => null,
            'surface' => 85,
            'price' => 1200000,
            'title' => 'Lot 55',
        ]);

        Http::fake([
            'sold-sync.test/*' => Http::response([
                'success' => true,
                'new_etat' => 'V',
                'reference_input' => 'LOT-55',
            ], 200),
        ]);

        // Full property update via edit form changing status to sold
        $response = $this->actingAs($admin)->put(route('properties.update', $prop), [
            'phase_id' => $phase->id,
            'property_type_id' => $type->id,
            'property_status_id' => $soldStatus->id,
            'reference' => 'LOT-55',
            'title' => 'Lot 55 Modifié',
            'surface' => 85,
            'price' => 1200000,
        ]);

        $response->assertRedirect(route('properties.index'));
        $this->assertSame($conn->id, $prop->fresh()->maquette_api_connection_id);
        $this->assertSame($soldStatus->id, $prop->fresh()->property_status_id);

        Http::assertSent(function ($request) {
            return $request['reference'] === 'LOT-55' && $request['etat'] === 'V';
        });
    }
}
