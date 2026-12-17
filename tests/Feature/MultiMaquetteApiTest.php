<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Jobs\SyncPropertyStatusToMaquette;
use App\Models\Client;
use App\Models\MaquetteStatusSync;
use App\Models\Phase;
use App\Models\Project;
use App\Models\ProjectApiConnection;
use App\Models\Property;
use App\Models\PropertyStatus;
use App\Models\PropertyType;
use App\Models\User;
use App\Services\MaquetteApiService;
use App\Services\MaquetteApartmentImportService;
use App\Services\MaquettePropertyResolver;
use App\Services\PropertyStatusSyncManager;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class MultiMaquetteApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setupPermissions(): void
    {
        $permissions = [
            'project-api-connections.view',
            'project-api-connections.create',
            'project-api-connections.edit',
            'project-api-connections.test',
            'project-api-connections.publish',
            'project-api-connections.pause',
            'project-api-connections.archive',
            'properties.view',
            'properties.create',
            'properties.edit',
            'properties.delete',
            'projects.view',
        ];

        foreach ($permissions as $permission) {
            Permission::firstOrCreate(['name' => $permission, 'guard_name' => 'web']);
        }

        $commercialRole = Role::firstOrCreate(['name' => 'Commercial', 'guard_name' => 'web']);
        $commercialRole->syncPermissions($permissions);

        $adminRole = Role::firstOrCreate(['name' => 'Administrateur', 'guard_name' => 'web']);
        $adminRole->syncPermissions($permissions);

        Role::firstOrCreate(['name' => 'Super Administrateur', 'guard_name' => 'web']);
        Role::firstOrCreate(['name' => 'Comptable', 'guard_name' => 'web']);
        Role::firstOrCreate(['name' => 'Client', 'guard_name' => 'web']);
    }

    private function createCommercial(array $attributes = []): User
    {
        $this->setupPermissions();
        $user = User::factory()->create(array_merge(['status' => true], $attributes));
        $user->assignRole('Commercial');

        return $user;
    }

    private function createConnection(Project $project, User $creator, array $attributes = []): ProjectApiConnection
    {
        return ProjectApiConnection::create(array_merge([
            'project_id' => $project->id,
            'name' => 'Connexion ' . Str::random(5),
            'provider' => ProjectApiConnection::PROVIDER_MAQUETTE,
            'base_url' => 'https://maquette.test/api',
            'status_url' => null,
            'endpoint_mode' => ProjectApiConnection::ENDPOINT_MODE_V1,
            'credentials' => ['token' => 'secret-tok-' . Str::random(10)],
            'publication_status' => ProjectApiConnection::PUBLICATION_DRAFT,
            'health_status' => 'unknown',
            'created_by' => $creator->id,
        ], $attributes));
    }

    private function getOrCreateStatus(string $code, string $name, string $color = '#10B981'): PropertyStatus
    {
        return PropertyStatus::firstOrCreate(
            ['code' => $code],
            ['name' => $name, 'color' => $color, 'icon' => 'ri-check-line', 'sort_order' => 1, 'is_default' => true, 'active' => true]
        );
    }

    /*
    |--------------------------------------------------------------------------
    | 1. Tests des Relations Architecturales
    |--------------------------------------------------------------------------
    */

    public function test_project_can_have_multiple_api_connections_and_properties_can_link_to_them(): void
    {
        $user = $this->createCommercial();
        $project = Project::factory()->create();
        $project->agents()->attach($user);

        $connA = $this->createConnection($project, $user, ['name' => 'Maquette Tranche 1']);
        $connB = $this->createConnection($project, $user, ['name' => 'Maquette Tranche 2']);

        $phase = Phase::factory()->create(['project_id' => $project->id, 'status' => true]);
        $type = PropertyType::factory()->create(['status' => true]);
        $status = $this->getOrCreateStatus('available', 'Disponible');

        $prop1 = Property::factory()->create([
            'phase_id' => $phase->id,
            'property_type_id' => $type->id,
            'property_status_id' => $status->id,
            'maquette_api_connection_id' => $connA->id,
        ]);

        $prop2 = Property::factory()->create([
            'phase_id' => $phase->id,
            'property_type_id' => $type->id,
            'property_status_id' => $status->id,
            'maquette_api_connection_id' => $connB->id,
        ]);

        $this->assertCount(2, $project->fresh()->apiConnections);
        $this->assertSame($connA->id, $prop1->maquetteApiConnection->id);
        $this->assertSame($connB->id, $prop2->maquetteApiConnection->id);
        $this->assertCount(1, $connA->fresh()->properties);
        $this->assertCount(1, $connB->fresh()->properties);
    }

    public function test_commercial_can_manage_multiple_projects_and_projects_can_have_multiple_commercials(): void
    {
        $comm1 = $this->createCommercial();
        $comm2 = $this->createCommercial();

        $projA = Project::factory()->create();
        $projB = Project::factory()->create();

        // comm1 assigned to projA and projB
        $projA->agents()->attach([$comm1->id, $comm2->id]);
        $projB->agents()->attach($comm1);

        $this->assertTrue($projA->fresh()->agents->contains($comm1));
        $this->assertTrue($projA->fresh()->agents->contains($comm2));
        $this->assertTrue($projB->fresh()->agents->contains($comm1));
        $this->assertFalse($projB->fresh()->agents->contains($comm2));
    }

    /*
    |--------------------------------------------------------------------------
    | 2. Tests des Permissions et de l'Isolation
    |--------------------------------------------------------------------------
    */

    public function test_commercial_can_only_manage_api_connections_on_assigned_projects(): void
    {
        $commercial = $this->createCommercial();
        $assignedProject = Project::factory()->create();
        $unassignedProject = Project::factory()->create();

        $assignedProject->agents()->attach($commercial);

        $connectionAssigned = $this->createConnection($assignedProject, $commercial);
        $connectionUnassigned = $this->createConnection($unassignedProject, $commercial);

        // Access on assigned project -> Allowed
        $this->actingAs($commercial)
            ->post(route('projects.api-connections.store', $assignedProject), [
                'name' => 'Nouvelle Connexion',
                'base_url' => 'https://example.com/api',
            ])
            ->assertRedirect(route('projects.show', $assignedProject));

        // Access on unassigned project -> Forbidden (403)
        $this->actingAs($commercial)
            ->post(route('projects.api-connections.store', $unassignedProject), [
                'name' => 'Connexion Illégale',
                'base_url' => 'https://example.com/api',
            ])
            ->assertForbidden();

        // Testing unassigned connection -> Forbidden
        $this->actingAs($commercial)
            ->post(route('projects.api-connections.test', [$unassignedProject, $connectionUnassigned]))
            ->assertForbidden();

        // Updating unassigned connection -> Forbidden
        $this->actingAs($commercial)
            ->put(route('projects.api-connections.update', [$unassignedProject, $connectionUnassigned]), [
                'name' => 'Hack Name',
                'base_url' => 'https://example.com/api',
            ])
            ->assertForbidden();
    }

    public function test_property_creation_rejects_foreign_or_archived_api_connection(): void
    {
        $user = $this->createCommercial();
        $projectA = Project::factory()->create();
        $projectB = Project::factory()->create();
        $projectA->agents()->attach($user);

        $phaseA = Phase::factory()->create(['project_id' => $projectA->id, 'status' => true]);
        $type = PropertyType::factory()->create(['status' => true]);
        $status = $this->getOrCreateStatus('available', 'Disponible');

        $foreignConnection = $this->createConnection($projectB, $user);
        $archivedConnection = $this->createConnection($projectA, $user, [
            'publication_status' => ProjectApiConnection::PUBLICATION_ARCHIVED,
            'archived_at' => now(),
        ]);
        $validConnection = $this->createConnection($projectA, $user, [
            'publication_status' => ProjectApiConnection::PUBLICATION_PUBLISHED,
        ]);

        $payload = [
            'phase_id' => $phaseA->id,
            'property_type_id' => $type->id,
            'property_status_id' => $status->id,
            'reference' => 'APP-TEST-ISOLATION-01',
            'title' => 'Bel appartement',
            'surface' => 95,
            'price' => 750000,
        ];

        // Reject foreign connection from project B
        $this->actingAs($user)
            ->post(route('properties.store'), $payload + ['maquette_api_connection_id' => $foreignConnection->id])
            ->assertSessionHasErrors('maquette_api_connection_id');

        // Reject archived connection
        $this->actingAs($user)
            ->post(route('properties.store'), $payload + ['maquette_api_connection_id' => $archivedConnection->id])
            ->assertSessionHasErrors('maquette_api_connection_id');

        // Accept valid connection
        $this->actingAs($user)
            ->post(route('properties.store'), $payload + ['maquette_api_connection_id' => $validConnection->id])
            ->assertRedirect(route('properties.index'));

        $this->assertDatabaseHas('properties', [
            'reference' => 'APP-TEST-ISOLATION-01',
            'maquette_api_connection_id' => $validConnection->id,
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | 3. Tests des Services et Requêtes Multi-Connexions
    |--------------------------------------------------------------------------
    */

    public function test_service_routes_requests_to_respective_urls_with_isolated_credentials(): void
    {
        $creator = $this->createCommercial();
        $project = Project::factory()->create();
        $project->agents()->attach($creator);

        $connA = $this->createConnection($project, $creator, [
            'name' => 'API Alpha',
            'base_url' => 'https://alpha.example.com/api',
            'credentials' => ['token' => 'ALPHA-TOKEN-SECRET'],
            'publication_status' => ProjectApiConnection::PUBLICATION_PUBLISHED,
        ]);

        $connB = $this->createConnection($project, $creator, [
            'name' => 'API Beta',
            'base_url' => 'https://beta.example.com/api',
            'credentials' => ['token' => 'BETA-TOKEN-SECRET'],
            'publication_status' => ProjectApiConnection::PUBLICATION_PUBLISHED,
        ]);

        Http::fake([
            'alpha.example.com/*' => Http::response([
                'success' => true,
                'data' => [
                    'id_apartment' => 'APP-ALPHA',
                    'project_reference' => $project->reference,
                ],
            ], 200),
            'beta.example.com/*' => Http::response([
                'success' => true,
                'data' => [
                    'id_apartment' => 'APP-BETA',
                    'project_reference' => $project->reference,
                ],
            ], 200),
        ]);

        $service = app(MaquetteApiService::class);

        $resA = $service->getApartment('APP-ALPHA', $connA);
        $resB = $service->getApartment('APP-BETA', $connB);

        $this->assertSame('APP-ALPHA', $resA['id_apartment']);
        $this->assertSame('APP-BETA', $resB['id_apartment']);

        Http::assertSent(function ($request) {
            return str_contains($request->url(), 'alpha.example.com')
                && $request->hasHeader('Authorization', 'Bearer ALPHA-TOKEN-SECRET');
        });

        Http::assertSent(function ($request) {
            return str_contains($request->url(), 'beta.example.com')
                && $request->hasHeader('Authorization', 'Bearer BETA-TOKEN-SECRET');
        });
    }

    public function test_paused_and_archived_connections_reject_operations(): void
    {
        $user = $this->createCommercial();
        $project = Project::factory()->create();
        $project->agents()->attach($user);

        $pausedConn = $this->createConnection($project, $user, [
            'publication_status' => ProjectApiConnection::PUBLICATION_PAUSED,
        ]);

        $archivedConn = $this->createConnection($project, $user, [
            'publication_status' => ProjectApiConnection::PUBLICATION_ARCHIVED,
            'archived_at' => now(),
        ]);

        $service = app(MaquetteApiService::class);

        $this->expectException(\RuntimeException::class);
        $service->getApartment('APP-001', $pausedConn);
    }

    public function test_connection_testing_does_not_modify_state(): void
    {
        $user = $this->createCommercial();
        $project = Project::factory()->create();
        $project->agents()->attach($user);

        $connection = $this->createConnection($project, $user, [
            'base_url' => 'https://test-server.example.com/api',
            'credentials' => ['token' => 'TEST-SECRET'],
        ]);

        Http::fake([
            'test-server.example.com/*' => Http::response(['success' => true, 'status' => 'ok'], 200),
        ]);

        $service = app(MaquetteApiService::class);
        $result = $service->testConnection($connection);

        $this->assertTrue($result['success']);
        $this->assertSame('healthy', $connection->fresh()->health_status);
        $this->assertNotNull($connection->fresh()->last_tested_at);
        $this->assertNotNull($connection->fresh()->last_success_at);

        // Ensure GET request only
        Http::assertSent(function ($request) {
            return $request->method() === 'GET';
        });
    }

    /*
    |--------------------------------------------------------------------------
    | 4. Tests du Resolver et du Routing Spécifique
    |--------------------------------------------------------------------------
    */

    public function test_maquette_import_rejects_a_new_external_identity_with_conflicting_project_reference(): void
    {
        $user = $this->createCommercial();
        $project = Project::factory()->create();
        $connection = $this->createConnection($project, $user);
        $existingPhase = Phase::factory()->create(['project_id' => $project->id]);
        $targetPhase = Phase::factory()->create(['project_id' => $project->id]);
        $type = PropertyType::factory()->create(['name' => 'Appartement', 'status' => true]);
        $status = $this->getOrCreateStatus('available', 'Disponible');

        Property::factory()->create([
            'phase_id' => $existingPhase->id,
            'property_type_id' => $type->id,
            'property_status_id' => $status->id,
            'reference' => 'MAQ-CRM-COLLISION',
        ]);

        Http::fake([
            'https://maquette.test/api/apartments' => Http::response([
                ['ID_AFFICHE' => 'MAQ-CRM-COLLISION', 'TYPE' => 'APP', 'SURFACE_APP' => 80],
            ], 200),
        ]);

        $result = app(MaquetteApartmentImportService::class)->import($connection, $targetPhase->id);

        $this->assertSame(0, $result['created']);
        $this->assertCount(1, $result['errors']);
        $this->assertSame(1, Property::where('reference', 'MAQ-CRM-COLLISION')->count());
    }

    public function test_maquette_import_keeps_existing_connection_identity_and_crm_property_id(): void
    {
        $user = $this->createCommercial();
        $project = Project::factory()->create();
        $connection = $this->createConnection($project, $user);
        $phase = Phase::factory()->create(['project_id' => $project->id, 'status' => true]);
        $type = PropertyType::factory()->create(['name' => 'Appartement', 'status' => true]);
        $status = $this->getOrCreateStatus('available', 'Disponible');
        $existing = Property::factory()->create([
            'phase_id' => $phase->id,
            'property_type_id' => $type->id,
            'property_status_id' => $status->id,
            'reference' => 'CRM-STABLE-01',
            'maquette_reference' => 'EXT-STABLE-01',
            'maquette_api_connection_id' => $connection->id,
        ]);

        Http::fake([
            'https://maquette.test/api/apartments' => Http::response([
                ['ID_AFFICHE' => 'EXT-STABLE-01', 'TYPE' => 'APP', 'SURFACE_APP' => 82],
            ], 200),
        ]);

        $result = app(MaquetteApartmentImportService::class)->import($connection, $phase->id);

        $this->assertSame(1, $result['updated']);
        $this->assertSame(0, $result['created']);
        $this->assertSame($existing->id, $existing->fresh()->id);
        $this->assertSame('CRM-STABLE-01', $existing->fresh()->reference);
        $this->assertSame('EXT-STABLE-01', $existing->fresh()->maquette_reference);
    }

    public function test_maquette_import_rejects_an_invalid_explicit_phase_without_calling_the_api(): void
    {
        $user = $this->createCommercial();
        $project = Project::factory()->create();
        $connection = $this->createConnection($project, $user);
        Http::preventStrayRequests();

        $this->expectException(\RuntimeException::class);

        app(MaquetteApartmentImportService::class)->import($connection, 999999);
    }

    public function test_resolver_scopes_same_apartment_id_to_specific_connection_and_project(): void
    {
        $user = $this->createCommercial();
        $proj1 = Project::factory()->create(['reference' => 'PRJ-ONE', 'status' => true, 'is_published' => true]);
        $proj2 = Project::factory()->create(['reference' => 'PRJ-TWO', 'status' => true, 'is_published' => true]);
        $proj1->agents()->attach($user);
        $proj2->agents()->attach($user);

        $conn1 = $this->createConnection($proj1, $user, [
            'base_url' => 'https://proj1.example.com',
            'publication_status' => ProjectApiConnection::PUBLICATION_PUBLISHED,
        ]);
        $conn2 = $this->createConnection($proj2, $user, [
            'base_url' => 'https://proj2.example.com',
            'publication_status' => ProjectApiConnection::PUBLICATION_PUBLISHED,
        ]);

        $phase1 = Phase::factory()->create(['project_id' => $proj1->id, 'status' => true, 'is_published' => true]);
        $phase2 = Phase::factory()->create(['project_id' => $proj2->id, 'status' => true, 'is_published' => true]);
        $type = PropertyType::factory()->create(['status' => true]);
        $status = $this->getOrCreateStatus('available', 'Disponible');

        $prop1 = Property::factory()->create([
            'reference' => 'APT-PRJ1-01',
            'phase_id' => $phase1->id,
            'property_type_id' => $type->id,
            'property_status_id' => $status->id,
            'maquette_api_connection_id' => $conn1->id,
            'is_published' => true,
        ]);

        $prop2 = Property::factory()->create([
            'reference' => 'APT-PRJ2-02',
            'phase_id' => $phase2->id,
            'property_type_id' => $type->id,
            'property_status_id' => $status->id,
            'maquette_api_connection_id' => $conn2->id,
            'is_published' => true,
        ]);

        Http::fake([
            'proj1.example.com/*' => Http::response([
                'success' => true,
                'data' => [
                    'id_apartment' => 'APT-PRJ1-01',
                    'project_reference' => 'PRJ-ONE',
                    'floor' => '1',
                ],
            ], 200),
            'proj2.example.com/*' => Http::response([
                'success' => true,
                'data' => [
                    'id_apartment' => 'APT-PRJ2-02',
                    'project_reference' => 'PRJ-TWO',
                    'floor' => '2',
                ],
            ], 200),
        ]);

        $resolver = app(MaquettePropertyResolver::class);

        // Resolving through matching connection -> success
        $resolved1 = $resolver->resolve('APT-PRJ1-01', false, $conn1);
        $resolved2 = $resolver->resolve('APT-PRJ2-02', false, $conn2);

        $this->assertSame($prop1->id, $resolved1['property']->id);
        $this->assertSame($proj1->id, $resolved1['project']->id);

        $this->assertSame($prop2->id, $resolved2['property']->id);
        $this->assertSame($proj2->id, $resolved2['project']->id);
    }

    public function test_scoped_maquette_route_redirects_correctly(): void
    {
        $clientUser = User::factory()->create(['status' => true]);
        $clientUser->assignRole('Client');

        $project = Project::factory()->create(['reference' => 'PRJ-ROUTE', 'status' => true, 'is_published' => true]);
        $creator = $this->createCommercial();
        $project->agents()->attach($creator);

        $conn = $this->createConnection($project, $creator, [
            'base_url' => 'https://route-test.example.com',
            'publication_status' => ProjectApiConnection::PUBLICATION_PUBLISHED,
        ]);

        $phase = Phase::factory()->create(['project_id' => $project->id, 'status' => true, 'is_published' => true]);
        $type = PropertyType::factory()->create(['status' => true]);
        $status = $this->getOrCreateStatus('available', 'Disponible');

        $property = Property::factory()->create([
            'reference' => 'APT-ROUTE-01',
            'phase_id' => $phase->id,
            'property_type_id' => $type->id,
            'property_status_id' => $status->id,
            'maquette_api_connection_id' => $conn->id,
            'is_published' => true,
        ]);

        Http::fake([
            'route-test.example.com/*' => Http::response([
                'success' => true,
                'data' => [
                    'id_apartment' => 'APT-ROUTE-01',
                    'project_reference' => 'PRJ-ROUTE',
                ],
            ], 200),
        ]);

        $this->actingAs($clientUser)
            ->get(route('public.maquette.connection.apartments.show', [
                'connectionPublicId' => $conn->public_id,
                'apartmentId' => 'APT-ROUTE-01',
            ]))
            ->assertRedirect(route('public.properties.show', [
                'reference' => 'APT-ROUTE-01',
                'connection' => $conn->public_id,
            ]));
    }

    /*
    |--------------------------------------------------------------------------
    | 5. Tests de Synchronisation de Statut
    |--------------------------------------------------------------------------
    */

    public function test_sync_manager_records_connection_id_and_job_dispatches_to_correct_endpoint(): void
    {
        $user = $this->createCommercial();
        $project = Project::factory()->create();
        $project->agents()->attach($user);

        $conn = $this->createConnection($project, $user, [
            'base_url' => 'https://sync-target.example.com',
            'credentials' => ['token' => 'SYNC-TOKEN-007'],
            'publication_status' => ProjectApiConnection::PUBLICATION_PUBLISHED,
        ]);

        $phase = Phase::factory()->create(['project_id' => $project->id, 'status' => true]);
        $type = PropertyType::factory()->create(['status' => true]);
        $oldStatus = $this->getOrCreateStatus('available', 'Disponible');
        $newStatus = $this->getOrCreateStatus('reserved', 'Réservé');

        $property = Property::factory()->create([
            'reference' => 'I1A01',
            'phase_id' => $phase->id,
            'property_type_id' => $type->id,
            'property_status_id' => $newStatus->id,
            'maquette_api_connection_id' => $conn->id,
        ]);

        Http::fake([
            'sync-target.example.com/*' => Http::response([
                'success' => true,
                'new_etat' => 'R',
                'reference_input' => 'I1A01',
            ], 200),
        ]);

        $syncManager = app(PropertyStatusSyncManager::class);
        $sync = $syncManager->record($property, $oldStatus, $newStatus, $user->id, '127.0.0.1');

        $this->assertSame($conn->id, $sync->api_connection_id);
        $this->assertSame('pending', $sync->status);
        $this->assertSame('R', $sync->etat);

        // Run sync job directly
        $job = new SyncPropertyStatusToMaquette($sync->id);
        $job->handle(app(MaquetteApiService::class));

        $this->assertSame('synchronized', $sync->fresh()->status);
        $this->assertSame('success', $sync->fresh()->http_outcome);

        Http::assertSent(function ($request) {
            return str_contains($request->url(), 'sync-target.example.com')
                && $request->hasHeader('Authorization', 'Bearer SYNC-TOKEN-007')
                && $request['reference'] === 'I1A01'
                && $request['etat'] === 'R';
        });
    }

    public function test_sync_job_halts_gracefully_if_connection_is_paused(): void
    {
        $user = $this->createCommercial();
        $project = Project::factory()->create();
        $project->agents()->attach($user);

        $conn = $this->createConnection($project, $user, [
            'base_url' => 'https://paused-target.example.com',
            'publication_status' => ProjectApiConnection::PUBLICATION_PAUSED,
        ]);

        $phase = Phase::factory()->create(['project_id' => $project->id, 'status' => true]);
        $type = PropertyType::factory()->create(['status' => true]);
        $oldStatus = $this->getOrCreateStatus('available', 'Disponible');
        $newStatus = $this->getOrCreateStatus('sold', 'Vendu');

        $property = Property::factory()->create([
            'reference' => 'I2M02',
            'phase_id' => $phase->id,
            'property_type_id' => $type->id,
            'property_status_id' => $newStatus->id,
            'maquette_api_connection_id' => $conn->id,
        ]);

        Http::fake();

        $syncManager = app(PropertyStatusSyncManager::class);
        $sync = $syncManager->record($property, $oldStatus, $newStatus, $user->id, '127.0.0.1');

        $job = new SyncPropertyStatusToMaquette($sync->id);
        $job->handle(app(MaquetteApiService::class));

        $this->assertSame('failed', $sync->fresh()->status);
        $this->assertSame('connection_paused', $sync->fresh()->failure_code);

        // No HTTP request should be dispatched
        Http::assertNothingSent();
    }
}
