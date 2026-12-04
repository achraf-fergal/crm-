<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\Phase;
use App\Models\Project;
use App\Models\Property;
use App\Models\PropertyStatus;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class CommercialTransactionWorkflowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        PropertyStatus::firstOrCreate(
            ['code' => 'available'],
            ['name' => 'Disponible', 'color' => '#10b981', 'icon' => 'ri-checkbox-circle-line', 'sort_order' => 1, 'is_default' => true, 'active' => true]
        );
        PropertyStatus::firstOrCreate(
            ['code' => 'reserved'],
            ['name' => 'Réservé', 'color' => '#f59e0b', 'icon' => 'ri-time-line', 'sort_order' => 2, 'is_default' => false, 'active' => true]
        );
        PropertyStatus::firstOrCreate(
            ['code' => 'sold'],
            ['name' => 'Vendu', 'color' => '#dc2626', 'icon' => 'ri-close-circle-line', 'sort_order' => 3, 'is_default' => false, 'active' => true]
        );
    }

    private function createCommercialUser(): User
    {
        $role = Role::findOrCreate('Commercial', 'web');
        $role->givePermissionTo(['transactions.view', 'transactions.create', 'transactions.edit']);

        $user = User::factory()->create([
            'status' => true,
            'mfa_enabled' => false,
        ]);
        $user->assignRole($role);

        return $user;
    }

    public function test_commercial_sees_only_assigned_projects_in_create_form(): void
    {
        $commercial = $this->createCommercialUser();

        $projectAssigned = Project::factory()->create([
            'reference' => 'PRJ-ASSIGNED',
            'label' => 'Projet Assigne',
        ]);
        $projectAssigned->agents()->attach($commercial->id);

        $projectOther = Project::factory()->create([
            'reference' => 'PRJ-OTHER',
            'label' => 'Projet Non Assigne',
        ]);

        $this->actingAs($commercial);

        $response = $this->get(route('transactions.create'));

        $response->assertOk();
        $response->assertSee('Projet Assigne');
        $response->assertDontSee('Projet Non Assigne');
    }

    public function test_admin_sees_all_projects_in_create_form(): void
    {
        $this->actingAsSuperAdmin();

        $projectA = Project::factory()->create([
            'reference' => 'PRJ-ALPHA',
            'label' => 'Projet Alpha Admin',
        ]);
        $projectB = Project::factory()->create([
            'reference' => 'PRJ-BETA',
            'label' => 'Projet Beta Admin',
        ]);

        $response = $this->get(route('transactions.create'));

        $response->assertOk();
        $response->assertSee('Projet Alpha Admin');
        $response->assertSee('Projet Beta Admin');
    }

    public function test_store_validates_phase_belongs_to_project(): void
    {
        $this->actingAsSuperAdmin();

        $client = Client::factory()->create();
        $user = User::factory()->create();

        $projectA = Project::factory()->create(['reference' => 'PRJ-A']);
        $phaseA = Phase::factory()->create(['project_id' => $projectA->id]);

        $projectB = Project::factory()->create(['reference' => 'PRJ-B']);
        $phaseB = Phase::factory()->create(['project_id' => $projectB->id]);

        $propertyB = Property::factory()->create(['phase_id' => $phaseB->id]);

        $payload = [
            'client_id' => $client->id,
            'project_id' => $projectA->id, // Project A
            'phase_id' => $phaseB->id,   // Phase belongs to Project B!
            'property_id' => $propertyB->id,
            'user_id' => $user->id,
            'status' => Transaction::STATUS_NEGOCIATION,
            'sale_price' => 120000,
        ];

        $response = $this->post(route('transactions.store'), $payload);

        $response->assertSessionHasErrors('phase_id');
    }

    public function test_store_validates_property_belongs_to_phase(): void
    {
        $this->actingAsSuperAdmin();

        $client = Client::factory()->create();
        $user = User::factory()->create();

        $project = Project::factory()->create(['reference' => 'PRJ-MAIN']);
        $phaseA = Phase::factory()->create(['project_id' => $project->id]);
        $phaseB = Phase::factory()->create(['project_id' => $project->id]);

        $propertyB = Property::factory()->create(['phase_id' => $phaseB->id]);

        $payload = [
            'client_id' => $client->id,
            'project_id' => $project->id,
            'phase_id' => $phaseA->id,   // Phase A
            'property_id' => $propertyB->id, // Belongs to Phase B!
            'user_id' => $user->id,
            'status' => Transaction::STATUS_NEGOCIATION,
            'sale_price' => 120000,
        ];

        $response = $this->post(route('transactions.store'), $payload);

        $response->assertSessionHasErrors('property_id');
    }

    public function test_commercial_cannot_create_transaction_for_unassigned_project(): void
    {
        $commercial = $this->createCommercialUser();

        $projectAssigned = Project::factory()->create();
        $projectAssigned->agents()->attach($commercial->id);

        $projectUnassigned = Project::factory()->create();
        $phase = Phase::factory()->create(['project_id' => $projectUnassigned->id]);
        $property = Property::factory()->create(['phase_id' => $phase->id]);

        $client = Client::factory()->create(['assigned_to' => $commercial->id]);

        $this->actingAs($commercial);

        $payload = [
            'client_id' => $client->id,
            'project_id' => $projectUnassigned->id,
            'phase_id' => $phase->id,
            'property_id' => $property->id,
            'user_id' => $commercial->id,
            'status' => Transaction::STATUS_NEGOCIATION,
            'sale_price' => 150000,
        ];

        $response = $this->post(route('transactions.store'), $payload);

        $response->assertSessionHasErrors('project_id');
    }

    public function test_store_with_project_phase_property_creates_transaction_successfully(): void
    {
        $commercial = $this->createCommercialUser();

        $project = Project::factory()->create(['label' => 'Résidence Oasis']);
        $project->agents()->attach($commercial->id);

        $phase = Phase::factory()->create(['project_id' => $project->id, 'name' => 'Tranche 1']);
        $property = Property::factory()->create([
            'phase_id' => $phase->id,
            'reference' => 'APP-101',
            'price' => 200000,
        ]);

        $client = Client::factory()->create(['assigned_to' => $commercial->id]);

        $this->actingAs($commercial);

        $payload = [
            'client_id' => $client->id,
            'project_id' => $project->id,
            'phase_id' => $phase->id,
            'property_id' => $property->id,
            'user_id' => $commercial->id,
            'status' => Transaction::STATUS_RESERVATION,
            'sale_price' => 195000,
            'reservation_amount' => 10000,
            'notes' => 'Transaction avec sélection en cascade',
        ];

        $response = $this->post(route('transactions.store'), $payload);

        $response->assertRedirect(route('transactions.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('transactions', [
            'client_id' => $client->id,
            'property_id' => $property->id,
            'user_id' => $commercial->id,
            'status' => Transaction::STATUS_RESERVATION,
            'sale_price' => 195000,
            'reservation_amount' => 10000,
        ]);

        // Vérification de la mise à jour du statut du bien en 'reserved'
        $this->assertEquals('reserved', $property->fresh()->propertyStatus?->code);

        // Vérification que la demande (Inquiry) a été créée et liée à la transaction
        $createdTx = Transaction::where('property_id', $property->id)->first();
        $this->assertNotNull($createdTx->inquiry_id);
        $this->assertDatabaseHas('inquiries', [
            'id' => $createdTx->inquiry_id,
            'property_id' => $property->id,
            'inquiry_type' => 'reservation',
            'status' => 'converted',
        ]);

        // Vérification de la visibilité sur /commercial/validations (onglet Validées)
        $validationsResponse = $this->get('/commercial/validations?tab=approved');
        $validationsResponse->assertOk();
        $validationsResponse->assertSee($property->reference);
    }

    public function test_store_blocks_property_with_conflicting_active_reservation(): void
    {
        $this->actingAsSuperAdmin();

        $project = Project::factory()->create();
        $phase = Phase::factory()->create(['project_id' => $project->id]);
        $property = Property::factory()->create(['phase_id' => $phase->id]);

        $client1 = Client::factory()->create();
        $client2 = Client::factory()->create();
        $user = User::factory()->create();

        // Transaction 1 réserves the property
        Transaction::factory()->create([
            'property_id' => $property->id,
            'status' => Transaction::STATUS_RESERVATION,
        ]);

        // Transaction 2 tries to reserve or buy the same property
        $payload = [
            'client_id' => $client2->id,
            'project_id' => $project->id,
            'phase_id' => $phase->id,
            'property_id' => $property->id,
            'user_id' => $user->id,
            'status' => Transaction::STATUS_NEGOCIATION,
            'sale_price' => 150000,
        ];

        $response = $this->post(route('transactions.store'), $payload);

        $response->assertSessionHasErrors('property_id');
    }
}
