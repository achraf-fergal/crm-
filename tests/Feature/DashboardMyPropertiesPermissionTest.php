<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\Inquiry;
use App\Models\Phase;
use App\Models\Project;
use App\Models\Property;
use App\Models\PropertyStatus;
use App\Models\PropertyType;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class DashboardMyPropertiesPermissionTest extends TestCase
{
    use RefreshDatabase;

    private const PERMISSION = 'dashboard.my-properties.view';

    protected function setUp(): void
    {
        parent::setUp();

        Permission::firstOrCreate(['name' => self::PERMISSION, 'guard_name' => 'web']);
        Permission::firstOrCreate(['name' => 'roles.view', 'guard_name' => 'web']);
        Permission::firstOrCreate(['name' => 'roles.edit', 'guard_name' => 'web']);
    }

    private function createActiveUser(array $attributes = []): User
    {
        return User::factory()->create(array_merge([
            'status' => true,
            'email_verified_at' => now(),
        ], $attributes));
    }

    public function test_user_without_permission_is_forbidden_from_my_properties_page(): void
    {
        $role = Role::create(['name' => 'CustomRole']);
        $user = $this->createActiveUser();
        $user->assignRole($role);

        $response = $this->actingAs($user)->get(route('dashboard.my-properties'));
        $response->assertForbidden();
    }

    public function test_user_with_permission_can_access_my_properties_page(): void
    {
        $role = Role::create(['name' => 'CustomRole']);
        $role->givePermissionTo(self::PERMISSION);

        $user = $this->createActiveUser();
        $user->assignRole($role);

        $response = $this->actingAs($user)->get(route('dashboard.my-properties'));
        $response->assertOk();
        $response->assertViewIs('dashboard.my-properties');
    }

    public function test_sidebar_displays_mes_biens_only_with_permission_not_hardcoded_client_role(): void
    {
        // 1. Client role WITHOUT permission -> hidden
        $clientRole = Role::firstOrCreate(['name' => 'Client']);
        if ($clientRole->hasPermissionTo(self::PERMISSION)) {
            $clientRole->revokePermissionTo(self::PERMISSION);
        }

        $clientUser = $this->createActiveUser();
        $clientUser->assignRole('Client');

        $response = $this->actingAs($clientUser)->get(route('dashboard'));
        $response->assertDontSee(route('dashboard.my-properties'));

        // 2. Non-Client role (e.g. Commercial) WITH permission -> visible
        $commercialRole = Role::firstOrCreate(['name' => 'Commercial']);
        $commercialRole->givePermissionTo(self::PERMISSION);

        $commercialUser = $this->createActiveUser();
        $commercialUser->assignRole('Commercial');

        $response = $this->actingAs($commercialUser)->get(route('dashboard'));
        $response->assertSee(route('dashboard.my-properties'));
        $response->assertSee('Mes biens');
    }

    public function test_ownership_isolation_preserved_on_mes_biens_page(): void
    {
        $role = Role::create(['name' => 'Investor']);
        $role->givePermissionTo(self::PERMISSION);

        $userA = $this->createActiveUser();
        $userA->assignRole($role);

        $userB = $this->createActiveUser();
        $userB->assignRole($role);

        $clientA = Client::create([
            'first_name' => 'Alice',
            'last_name' => 'Client',
            'email' => $userA->email,
            'phone' => '0611223344',
            'user_id' => $userA->id,
            'is_active' => true,
        ]);

        $clientB = Client::create([
            'first_name' => 'Bob',
            'last_name' => 'Client',
            'email' => $userB->email,
            'phone' => '0655667788',
            'user_id' => $userB->id,
            'is_active' => true,
        ]);

        $project = Project::create([
            'reference' => 'PRJ-TEST',
            'label' => 'Projet Test',
            'opening_date' => '2026-01-01',
            'address' => '123 Rue Test',
            'city' => 'Casablanca',
            'status' => true,
        ]);
        $phase = Phase::create([
            'project_id' => $project->id,
            'reference' => 'PH-1',
            'name' => 'Phase 1',
        ]);
        $type = PropertyType::firstOrCreate(['name' => 'F3'], ['slug' => 'f3', 'code' => 'F3']);
        $status = PropertyStatus::firstOrCreate(['code' => 'available'], ['name' => 'Disponible']);

        $propertyA = Property::create([
            'phase_id' => $phase->id,
            'property_type_id' => $type->id,
            'property_status_id' => $status->id,
            'reference' => 'APP-ALICE',
            'title' => 'Appartement Alice',
            'surface' => 80,
            'price' => 900000,
        ]);

        $propertyB = Property::create([
            'phase_id' => $phase->id,
            'property_type_id' => $type->id,
            'property_status_id' => $status->id,
            'reference' => 'APP-BOB',
            'title' => 'Appartement Bob',
            'surface' => 90,
            'price' => 1100000,
        ]);

        Inquiry::create([
            'client_id' => $clientA->id,
            'property_id' => $propertyA->id,
            'inquiry_type' => 'purchase',
            'status' => 'new',
            'details' => ['account' => ['user_id' => $userA->id]],
        ]);

        Inquiry::create([
            'client_id' => $clientB->id,
            'property_id' => $propertyB->id,
            'inquiry_type' => 'purchase',
            'status' => 'new',
            'details' => ['account' => ['user_id' => $userB->id]],
        ]);

        // User A visits Mes biens: sees only property A, never property B
        $responseA = $this->actingAs($userA)->get(route('dashboard.my-properties'));
        $responseA->assertOk();
        $responseA->assertSee('APP-ALICE');
        $responseA->assertDontSee('APP-BOB');

        // User B visits Mes biens: sees only property B, never property A
        $responseB = $this->actingAs($userB)->get(route('dashboard.my-properties'));
        $responseB->assertOk();
        $responseB->assertSee('APP-BOB');
        $responseB->assertDontSee('APP-ALICE');
    }

    public function test_commercial_with_permission_cannot_download_unassigned_clients_contract(): void
    {
        $commercialRole = Role::firstOrCreate(['name' => 'Commercial']);
        $commercialRole->givePermissionTo(self::PERMISSION);

        $commercialA = $this->createActiveUser();
        $commercialA->assignRole('Commercial');

        $commercialB = $this->createActiveUser();
        $commercialB->assignRole('Commercial');

        $project = Project::create([
            'reference' => 'PRJ-COMM',
            'label' => 'Projet Commercial',
            'opening_date' => '2026-01-01',
            'address' => '456 Avenue Commerciale',
            'city' => 'Rabat',
            'status' => true,
        ]);
        // Only assign commercial B to this project
        $project->agents()->attach($commercialB->id);

        $phase = Phase::create(['project_id' => $project->id, 'reference' => 'PH-C', 'name' => 'Phase C']);
        $type = PropertyType::firstOrCreate(['name' => 'F2'], ['slug' => 'f2', 'code' => 'F2']);
        $status = PropertyStatus::firstOrCreate(['code' => 'reserved'], ['name' => 'Réservé']);

        $property = Property::create([
            'phase_id' => $phase->id,
            'property_type_id' => $type->id,
            'property_status_id' => $status->id,
            'reference' => 'APP-C',
            'title' => 'Appartement C',
            'surface' => 60,
            'price' => 700000,
        ]);

        $client = Client::create([
            'first_name' => 'Customer',
            'last_name' => 'B',
            'email' => 'customer.b@test.local',
            'phone' => '0699887766',
            'is_active' => true,
        ]);

        $tx = Transaction::create([
            'client_id' => $client->id,
            'property_id' => $property->id,
            'user_id' => $commercialB->id,
            'created_by' => $commercialB->id,
            'status' => Transaction::STATUS_RESERVATION,
            'sale_price' => 700000,
            'reference' => 'TRX-COMM-B',
        ]);

        // Commercial A is NOT assigned to this project or transaction.
        // Even with dashboard.my-properties.view, accessing Commercial B's client transaction is 403 Forbidden!
        $response = $this->actingAs($commercialA)
            ->get(route('dashboard.my-properties.contract-draft', $tx));

        $response->assertForbidden();
    }

    public function test_revoking_permission_immediately_blocks_page_and_download_routes(): void
    {
        $role = Role::create(['name' => 'TemporaryMember']);
        $role->givePermissionTo(self::PERMISSION);

        $user = $this->createActiveUser();
        $user->assignRole($role);

        $project = Project::create([
            'reference' => 'PRJ-REV',
            'label' => 'Projet Revoke',
            'opening_date' => '2026-01-01',
            'address' => '789 Boulevard Revoke',
            'city' => 'Tanger',
            'status' => true,
        ]);
        $phase = Phase::create(['project_id' => $project->id, 'reference' => 'PH-R', 'name' => 'Phase R']);
        $type = PropertyType::firstOrCreate(['name' => 'F1'], ['slug' => 'f1', 'code' => 'F1']);
        $status = PropertyStatus::firstOrCreate(['code' => 'available'], ['name' => 'Disponible']);
        $property = Property::create([
            'phase_id' => $phase->id,
            'property_type_id' => $type->id,
            'property_status_id' => $status->id,
            'reference' => 'APP-REV',
            'title' => 'Appartement Rev',
            'surface' => 45,
            'price' => 500000,
        ]);
        $client = Client::create([
            'first_name' => 'Temp',
            'last_name' => 'Client',
            'email' => $user->email,
            'phone' => '0612345678',
            'user_id' => $user->id,
            'is_active' => true,
        ]);
        $inquiry = Inquiry::create([
            'client_id' => $client->id,
            'property_id' => $property->id,
            'inquiry_type' => 'reservation',
            'status' => 'new',
            'details' => ['account' => ['user_id' => $user->id]],
        ]);
        $tx = Transaction::create([
            'client_id' => $client->id,
            'property_id' => $property->id,
            'user_id' => $user->id,
            'created_by' => $user->id,
            'status' => Transaction::STATUS_RESERVATION,
            'sale_price' => 500000,
            'reference' => 'TRX-REV',
        ]);

        // Accessible while permitted
        $this->actingAs($user)->get(route('dashboard.my-properties'))->assertOk();

        // Revoke permission
        $role->revokePermissionTo(self::PERMISSION);
        app(\Spatie\Permission\PermissionRegistrar::class)->forgetCachedPermissions();

        // Immediately forbidden
        $this->actingAs($user)->get(route('dashboard.my-properties'))->assertForbidden();
        $this->actingAs($user)->get(route('dashboard.my-properties.download-pdf', $property))->assertForbidden();
        $this->actingAs($user)->get(route('dashboard.my-properties.contract-draft', $tx))->assertForbidden();
        $this->actingAs($user)->get(route('dashboard.my-properties.inquiry-contract-draft', $inquiry))->assertForbidden();
        $this->actingAs($user)->get(route('dashboard.my-properties.signed-contract', $tx))->assertForbidden();
    }

    public function test_permission_can_be_managed_via_roles_controller(): void
    {
        $admin = $this->createActiveUser();
        $adminRole = Role::firstOrCreate(['name' => 'Administrateur']);
        $adminRole->givePermissionTo(['roles.view', 'roles.edit']);
        $admin->assignRole($adminRole);

        $targetRole = Role::create(['name' => 'TestCustomRole']);

        // 1. Assign permission via role update
        $response = $this->actingAs($admin)->put(route('roles.update', $targetRole->id), [
            'name' => 'TestCustomRole',
            'permissions' => [self::PERMISSION],
        ]);
        $response->assertRedirect(route('roles.index'));
        $this->assertTrue($targetRole->fresh()->hasPermissionTo(self::PERMISSION));

        // 2. Revoke permission via role update
        $response = $this->actingAs($admin)->put(route('roles.update', $targetRole->id), [
            'name' => 'TestCustomRole',
            'permissions' => [],
        ]);
        $response->assertRedirect(route('roles.index'));
        $this->assertFalse($targetRole->fresh()->hasPermissionTo(self::PERMISSION));
    }
}
