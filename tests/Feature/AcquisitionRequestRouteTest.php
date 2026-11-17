<?php

namespace Tests\Feature;

use App\Models\Phase;
use App\Models\Project;
use App\Models\Property;
use App\Models\PropertyStatus;
use App\Models\PropertyType;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class AcquisitionRequestRouteTest extends TestCase
{
    use RefreshDatabase;

    private Project $project;
    private Phase $phase;
    private PropertyType $propertyType;
    private PropertyStatus $availableStatus;
    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'services.maquette.base_url' => 'https://maquette.test/api',
        ]);

        $this->availableStatus = PropertyStatus::factory()->available()->create();

        $this->project = Project::factory()->create([
            'reference' => 'PRJ-001',
            'status' => true,
            'is_published' => true,
        ]);

        $this->phase = Phase::factory()->create([
            'project_id' => $this->project->id,
            'status' => true,
            'is_published' => true,
        ]);

        $this->propertyType = PropertyType::factory()->create([
            'name' => 'Appartement',
            'status' => true,
        ]);

        $this->user = User::factory()->create(['status' => true]);
        $this->actingAs($this->user);
    }

    private function createProperty(string $reference): Property
    {
        return Property::factory()->create([
            'phase_id' => $this->phase->id,
            'property_type_id' => $this->propertyType->id,
            'property_status_id' => $this->availableStatus->id,
            'reference' => $reference,
            'is_published' => true,
        ]);
    }

    private function apartmentPayload(string $id): array
    {
        return [
            'success' => true,
            'data' => [
                'id_apartment' => $id,
                'project_reference' => 'PRJ-001',
                'reference' => $id,
                'element_id' => 'BIM-' . $id,
                'floor' => 'R+1',
                'surface' => 120,
                'rooms' => 4,
                'bedrooms' => 3,
                'bathrooms' => 2,
            ],
        ];
    }

    public function test_maquette_redirects_to_biens_page_and_sets_session(): void
    {
        $property = $this->createProperty('APT-200');

        Http::fake([
            'https://maquette.test/api/apartments/APT-200' => Http::response($this->apartmentPayload('APT-200'), 200),
        ]);

        $response = $this->get(route('public.maquette.apartments.show', 'APT-200'));

        $response->assertRedirect(route('public.properties.show', 'APT-200'));
        $response->assertSessionHas('maquetteData');
    }

    public function test_biens_page_displays_maquette_data_and_order_button(): void
    {
        $property = $this->createProperty('APT-200');

        $response = $this->withSession([
            'maquetteData' => [
                'id_apartment' => 'APT-200',
                'project_reference' => 'PRJ-001',
                'floor' => 'R+1',
                'rooms' => 4,
                'bedrooms' => 3,
                'bathrooms' => 2,
                'element_id' => 'BIM-APT-200',
            ],
        ])->get(route('public.properties.show', 'APT-200'));

        $response->assertOk();
        $response->assertSee('Informations techniques de la maquette');
        $response->assertSee('BIM-APT-200');
        $response->assertSee(route('public.acquisition-requests.create', 'APT-200'));
    }

    public function test_dedicated_acquisition_form_route_loads(): void
    {
        $property = $this->createProperty('APT-200');

        Http::fake([
            'https://maquette.test/api/apartments/APT-200' => Http::response($this->apartmentPayload('APT-200'), 200),
        ]);

        $response = $this->get(route('public.acquisition-requests.create', 'APT-200'));

        $response->assertOk();
        $response->assertSee("Demande d'achat ou de réservation", false);
        $response->assertSee('APT-200');
    }

    public function test_maquette_reserver_redirects_to_biens_page(): void
    {
        $property = $this->createProperty('APT-200');

        Http::fake([
            'https://maquette.test/api/apartments/APT-200' => Http::response($this->apartmentPayload('APT-200'), 200),
        ]);

        $response = $this->get('/maquette/APT-200/reserver');
        $response->assertRedirect(route('public.properties.show', 'APT-200'));
        $response->assertSessionHas('maquetteData');
    }

    public function test_maquette_show_works_even_when_property_is_reserved(): void
    {
        $reservedStatus = PropertyStatus::factory()->reserved()->create();
        $property = $this->createProperty('APT-200');
        $property->update(['property_status_id' => $reservedStatus->id]);

        Http::fake([
            'https://maquette.test/api/apartments/APT-200' => Http::response($this->apartmentPayload('APT-200'), 200),
        ]);

        $response = $this->get(route('public.maquette.apartments.show', 'APT-200'));

        $response->assertRedirect(route('public.properties.show', 'APT-200'));
        $response->assertSessionHas('maquetteData');
    }

    public function test_submitting_purchase_form_updates_property_status_to_reserved_and_syncs_to_maquette(): void
    {
        $reservedStatus = PropertyStatus::factory()->reserved()->create();
        $property = $this->createProperty('APT-200');
        $this->user->assignRole(\Spatie\Permission\Models\Role::findOrCreate('Client', 'web'));

        Http::fake([
            'https://maquette.test/api/apartments/APT-200' => Http::response($this->apartmentPayload('APT-200'), 200),
            'https://maquette.test/admin/api_status.php' => Http::response([
                'success' => true,
                'new_etat' => 'R',
                'reference_input' => 'APT-200',
            ], 200),
        ]);

        config([
            'services.maquette.token' => 'test-token',
        ]);

        $response = $this->post(route('public.acquisition-requests.store', 'APT-200'), [
            'acquisition_type' => 'purchase',
            'first_name' => 'John',
            'last_name' => 'Doe',
            'phone' => '+212600000000',
            'buyer_type' => 'individual',
            'financing_mode' => 'cash',
            'acquisition_timeline' => 'asap',
            'preferred_contact_method' => 'phone',
            'privacy_consent' => 1,
        ]);

        $response->assertRedirect(route('public.properties.show', 'APT-200'));

        $property->refresh();
        $this->assertSame((int) $reservedStatus->id, (int) $property->property_status_id);
        $this->assertSame('reserved', $property->propertyStatus->code);
    }

    public function test_getting_maquette_acquisition_request_redirects_to_create_form(): void
    {
        $property = $this->createProperty('APT-200');

        Http::fake([
            'https://maquette.test/api/apartments/APT-200' => Http::response($this->apartmentPayload('APT-200'), 200),
        ]);

        $response = $this->get('/maquette/APT-200/acquisition-request');
        $response->assertRedirect(route('public.acquisition-requests.create', 'APT-200'));
    }

    public function test_submitting_form_by_reference_route_updates_status_and_syncs(): void
    {
        $reservedStatus = PropertyStatus::factory()->reserved()->create();
        $property = $this->createProperty('APT-200');

        Http::fake([
            'https://maquette.test/api/apartments/APT-200' => Http::response($this->apartmentPayload('APT-200'), 200),
            'https://maquette.test/admin/api_status.php' => Http::response([
                'success' => true,
                'new_etat' => 'R',
                'reference_input' => 'APT-200',
            ], 200),
        ]);

        config([
            'services.maquette.token' => 'test-token',
        ]);

        $response = $this->post(route('public.acquisition-requests.store-by-reference', 'APT-200'), [
            'acquisition_type' => 'reservation',
            'first_name' => 'Jane',
            'last_name' => 'Smith',
            'phone' => '+212611111111',
            'buyer_type' => 'individual',
            'financing_mode' => 'cash',
            'acquisition_timeline' => 'asap',
            'preferred_contact_method' => 'phone',
            'privacy_consent' => 1,
        ]);

        $response->assertRedirect(route('public.properties.show', 'APT-200'));

        $property->refresh();
        $this->assertSame((int) $reservedStatus->id, (int) $property->property_status_id);
        $this->assertSame('reserved', $property->propertyStatus->code);
    }

    public function test_submitting_form_as_super_admin_works_and_syncs(): void
    {
        $reservedStatus = PropertyStatus::factory()->reserved()->create();
        $property = $this->createProperty('APT-200');
        $this->user->assignRole(\Spatie\Permission\Models\Role::findOrCreate('Super Administrateur', 'web'));

        Http::fake([
            'https://maquette.test/api/apartments/APT-200' => Http::response($this->apartmentPayload('APT-200'), 200),
            'https://maquette.test/admin/api_status.php' => Http::response([
                'success' => true,
                'new_etat' => 'R',
                'reference_input' => 'APT-200',
            ], 200),
        ]);

        config([
            'services.maquette.token' => 'test-token',
        ]);

        $response = $this->post(route('public.acquisition-requests.store-by-reference', 'APT-200'), [
            'acquisition_type' => 'purchase',
            'first_name' => 'Admin',
            'last_name' => 'Tester',
            'phone' => '+212622222222',
            'buyer_type' => 'individual',
            'financing_mode' => 'cash',
            'acquisition_timeline' => 'asap',
            'preferred_contact_method' => 'phone',
            'privacy_consent' => 1,
        ]);

        $response->assertRedirect(route('public.properties.show', 'APT-200'));

        $property->refresh();
        $this->assertSame((int) $reservedStatus->id, (int) $property->property_status_id);
    }

    public function test_submitting_form_with_large_budget_does_not_overflow_database(): void
    {
        $reservedStatus = PropertyStatus::factory()->reserved()->create();
        $property = $this->createProperty('APT-200');

        Http::fake([
            'https://maquette.test/api/apartments/APT-200' => Http::response($this->apartmentPayload('APT-200'), 200),
            'https://maquette.test/admin/api_status.php' => Http::response([
                'success' => true,
                'new_etat' => 'R',
                'reference_input' => 'APT-200',
            ], 200),
        ]);

        config([
            'services.maquette.token' => 'test-token',
        ]);

        $response = $this->post(route('public.acquisition-requests.store-by-reference', 'APT-200'), [
            'acquisition_type' => 'purchase',
            'first_name' => 'Super',
            'last_name' => 'Admin',
            'phone' => '+212600000001',
            'buyer_type' => 'company',
            'company_name' => 'Entreprise Test',
            'representative_name' => 'Super Admin',
            'financing_mode' => 'cash',
            'estimated_budget' => '44444444444',
            'acquisition_timeline' => 'asap',
            'preferred_contact_method' => 'phone',
            'privacy_consent' => 1,
        ]);

        $response->assertRedirect(route('public.properties.show', 'APT-200'));

        $this->assertDatabaseHas('clients', [
            'email' => $this->user->email,
        ]);
    }
}
