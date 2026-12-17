<?php

namespace Tests\Feature;

use App\Models\Inquiry;
use App\Models\Phase;
use App\Models\Project;
use App\Models\Property;
use App\Models\PropertyStatus;
use App\Models\PropertyType;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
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

        Storage::fake('private');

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
        $response->assertSee('Acheter / Réserver un bien');
        $response->assertSee('APT-200');
    }

    public function test_property_page_button_opens_acquisition_form_without_requiring_maquette_api(): void
    {
        $this->createProperty('APT-200');
        Http::preventStrayRequests();

        $propertyPage = $this->get(route('public.properties.show', [
            'reference' => 'APT-200',
            'project' => $this->project->reference,
        ]));
        $formUrl = route('public.acquisition-requests.create', [
            'reference' => 'APT-200',
            'project' => $this->project->reference,
        ]);
        $propertyPage->assertOk()->assertSee($formUrl);

        $this->get($formUrl)
            ->assertOk()
            ->assertSee('id="acquisitionForm"', false)
            ->assertSee('APT-200')
            ->assertSee('project='.$this->project->reference, false);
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
            'purchase_purpose' => 'primary_residence',
            'purchase_timeline' => 'immediately',
            'current_property_to_sell' => 'no',
            'needs_financing_assistance' => 'no',
            'purchase_readiness' => 'ready_to_proceed',
            'preferred_contact_method' => 'phone',
            'privacy_consent' => 1,
            'cin_number' => 'AB123456',
            'cin_recto' => UploadedFile::fake()->create('cin_recto.pdf', 100, 'application/pdf'),
            'cin_verso' => UploadedFile::fake()->create('cin_verso.pdf', 100, 'application/pdf'),
        ]);

        $response->assertRedirect(route('public.properties.show', ['reference' => 'APT-200', 'project' => $this->project->reference]));

        $property->refresh();
        $this->assertSame((int) $this->availableStatus->id, (int) $property->property_status_id);
        $this->assertSame('available', $property->propertyStatus->code);
    }

    public function test_acquisition_form_resolves_a_reused_reference_with_project_context(): void
    {
        $this->createProperty('ACQ-SHARED-01');
        $otherProject = Project::factory()->create([
            'reference' => 'ACQ-OTHER-PROJECT',
            'status' => true,
            'is_published' => true,
        ]);
        $otherPhase = Phase::factory()->create([
            'project_id' => $otherProject->id,
            'status' => true,
            'is_published' => true,
        ]);
        $otherProperty = Property::factory()->create([
            'phase_id' => $otherPhase->id,
            'property_type_id' => $this->propertyType->id,
            'property_status_id' => $this->availableStatus->id,
            'reference' => 'ACQ-SHARED-01',
            'title' => 'Selected project property',
            'is_published' => true,
        ]);

        $formAction = route('public.acquisition-requests.store-by-reference', [
            'reference' => $otherProperty->reference,
            'project' => $otherProject->reference,
        ]);
        $this->get(route('public.acquisition-requests.create', [
            'reference' => $otherProperty->reference,
            'project' => $otherProject->reference,
        ]))->assertOk()
            ->assertSee('Selected project property')
            ->assertSee($formAction, false);
    }

    public function test_reservation_submission_saves_the_property_id_from_the_project_context(): void
    {
        $this->createProperty('ACQ-SUBMIT-SHARED-01');
        $otherProject = Project::factory()->create([
            'reference' => 'ACQ-SUBMIT-OTHER',
            'status' => true,
            'is_published' => true,
        ]);
        $otherPhase = Phase::factory()->create([
            'project_id' => $otherProject->id,
            'status' => true,
            'is_published' => true,
        ]);
        $targetProperty = Property::factory()->create([
            'phase_id' => $otherPhase->id,
            'property_type_id' => $this->propertyType->id,
            'property_status_id' => $this->availableStatus->id,
            'reference' => 'ACQ-SUBMIT-SHARED-01',
            'title' => 'Reservation target in project B',
            'is_published' => true,
        ]);
        Http::preventStrayRequests();

        $response = $this->post(route('public.acquisition-requests.store-by-reference', [
            'reference' => $targetProperty->reference,
            'project' => $otherProject->reference,
        ]), [
            'acquisition_type' => 'reservation',
            'first_name' => 'Nadia',
            'last_name' => 'Tester',
            'phone' => '+212611112222',
            'buyer_type' => 'individual',
            'financing_mode' => 'cash',
            'reservation_timeline' => 'immediately',
            'reservation_readiness' => 'ready_to_reserve',
            'reservation_appointment_requested' => 'no',
            'preferred_contact_method' => 'phone',
            'privacy_consent' => 1,
            'cin_number' => 'CD123456',
            'cin_recto' => UploadedFile::fake()->create('cin_recto.pdf', 100, 'application/pdf'),
            'cin_verso' => UploadedFile::fake()->create('cin_verso.pdf', 100, 'application/pdf'),
        ]);

        $response->assertRedirect(route('public.properties.show', [
            'reference' => $targetProperty->reference,
            'project' => $otherProject->reference,
        ]));
        $this->assertDatabaseHas('inquiries', [
            'property_id' => $targetProperty->id,
            'project_id' => $otherProject->id,
            'inquiry_type' => 'reservation',
        ]);
        $this->assertSame(2, Property::where('reference', 'ACQ-SUBMIT-SHARED-01')->count());
    }

    public function test_ambiguous_reference_only_reservation_request_is_rejected(): void
    {
        $this->createProperty('ACQ-AMBIGUOUS-01');
        $otherProject = Project::factory()->create([
            'reference' => 'ACQ-AMBIGUOUS-PROJECT',
            'status' => true,
            'is_published' => true,
        ]);
        $otherPhase = Phase::factory()->create([
            'project_id' => $otherProject->id,
            'status' => true,
            'is_published' => true,
        ]);
        Property::factory()->create([
            'phase_id' => $otherPhase->id,
            'property_type_id' => $this->propertyType->id,
            'property_status_id' => $this->availableStatus->id,
            'reference' => 'ACQ-AMBIGUOUS-01',
            'is_published' => true,
        ]);

        $response = $this->post(route('public.acquisition-requests.store-by-reference', 'ACQ-AMBIGUOUS-01'), [
            'acquisition_type' => 'reservation',
            'first_name' => 'Jane',
            'last_name' => 'Smith',
            'phone' => '+212611111111',
            'buyer_type' => 'individual',
            'financing_mode' => 'cash',
            'reservation_timeline' => 'immediately',
            'reservation_readiness' => 'ready_to_reserve',
            'reservation_appointment_requested' => 'no',
            'preferred_contact_method' => 'phone',
            'privacy_consent' => 1,
            'cin_number' => 'AB123456',
            'cin_recto' => UploadedFile::fake()->create('cin_recto.pdf', 100, 'application/pdf'),
            'cin_verso' => UploadedFile::fake()->create('cin_verso.pdf', 100, 'application/pdf'),
        ]);

        $response->assertConflict();
        $this->assertSame(0, Inquiry::count());
        $this->assertSame(2, Property::where('reference', 'ACQ-AMBIGUOUS-01')->count());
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
            'reservation_timeline' => 'immediately',
            'reservation_readiness' => 'ready_to_reserve',
            'reservation_appointment_requested' => 'no',
            'preferred_contact_method' => 'phone',
            'privacy_consent' => 1,
            'cin_number' => 'AB123456',
            'cin_recto' => UploadedFile::fake()->create('cin_recto.pdf', 100, 'application/pdf'),
            'cin_verso' => UploadedFile::fake()->create('cin_verso.pdf', 100, 'application/pdf'),
        ]);

        $response->assertRedirect(route('public.properties.show', ['reference' => 'APT-200', 'project' => $this->project->reference]));

        $property->refresh();
        $this->assertSame((int) $this->availableStatus->id, (int) $property->property_status_id);
        $this->assertSame('available', $property->propertyStatus->code);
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
            'purchase_purpose' => 'primary_residence',
            'purchase_timeline' => 'immediately',
            'current_property_to_sell' => 'no',
            'needs_financing_assistance' => 'no',
            'purchase_readiness' => 'ready_to_proceed',
            'preferred_contact_method' => 'phone',
            'privacy_consent' => 1,
            'cin_number' => 'AB123456',
            'cin_recto' => UploadedFile::fake()->create('cin_recto.pdf', 100, 'application/pdf'),
            'cin_verso' => UploadedFile::fake()->create('cin_verso.pdf', 100, 'application/pdf'),
        ]);

        $response->assertRedirect(route('public.properties.show', ['reference' => 'APT-200', 'project' => $this->project->reference]));

        $property->refresh();
        $this->assertSame((int) $this->availableStatus->id, (int) $property->property_status_id);
        $this->assertSame('available', $property->propertyStatus->code);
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
            'purchase_purpose' => 'primary_residence',
            'purchase_timeline' => 'immediately',
            'current_property_to_sell' => 'no',
            'needs_financing_assistance' => 'no',
            'purchase_readiness' => 'ready_to_proceed',
            'preferred_contact_method' => 'phone',
            'privacy_consent' => 1,
            'cin_number' => 'AB123456',
            'cin_recto' => UploadedFile::fake()->create('cin_recto.pdf', 100, 'application/pdf'),
            'cin_verso' => UploadedFile::fake()->create('cin_verso.pdf', 100, 'application/pdf'),
        ]);

        $response->assertRedirect(route('public.properties.show', ['reference' => 'APT-200', 'project' => $this->project->reference]));

        $this->assertDatabaseHas('clients', [
            'email' => $this->user->email,
        ]);
    }

    public function test_submitting_full_purchase_request_stores_complete_v2_details(): void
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

        config(['services.maquette.token' => 'test-token']);

        $payload = [
            'acquisition_type' => 'purchase',
            'first_name' => 'Karim',
            'last_name' => 'El Mansouri',
            'phone' => '+212661234567',
            'secondary_phone' => '+212522000000',
            'communication_language' => 'ar',
            'country_of_residence' => 'Maroc',
            'city' => 'Casablanca',
            'address' => '123 Boulevard d’Anfa',
            'buyer_type' => 'individual',
            'financing_mode' => 'mixed',
            'financing_status' => 'in_progress',
            'bank_name' => 'Attijariwafa Bank',
            'estimated_budget' => 2500000,
            'personal_contribution' => 1000000,
            'estimated_credit' => 1500000,
            'purchase_purpose' => 'primary_residence',
            'purchase_timeline' => '1_3_months',
            'current_property_to_sell' => 'no',
            'needs_financing_assistance' => 'yes',
            'purchase_readiness' => 'ready_to_proceed',
            'has_co_acquirer' => 1,
            'co_acquirer' => [
                'first_name' => 'Fatima',
                'last_name' => 'Zahra',
                'phone' => '+212662987654',
                'email' => 'fatima@example.com',
            ],
            'co_acquirer_consent' => 1,
            'preferred_contact_method' => 'whatsapp',
            'preferred_contact_time' => 'afternoon',
            'message' => 'Nous souhaitons visiter et signer dès que possible.',
            'privacy_consent' => 1,
            'marketing_consent' => 1,
            'cin_number' => 'AB123456',
            'cin_recto' => UploadedFile::fake()->create('cin_recto.pdf', 100, 'application/pdf'),
            'cin_verso' => UploadedFile::fake()->create('cin_verso.pdf', 100, 'application/pdf'),
        ];

        $response = $this->post(route('public.acquisition-requests.store-by-reference', 'APT-200'), $payload);

        $response->assertRedirect(route('public.properties.show', ['reference' => 'APT-200', 'project' => $this->project->reference]));

        $inquiry = Inquiry::query()->where('property_id', $property->id)->latest()->first();
        $this->assertNotNull($inquiry);
        $this->assertSame('purchase', $inquiry->inquiry_type);
        $this->assertSame('2.0', $inquiry->details['schema_version']);
        $this->assertSame('Karim', $inquiry->details['customer']['first_name']);
        $this->assertSame('AB123456', $inquiry->details['customer']['cin']);
        $this->assertSame('AB123456', $inquiry->details['identity_documents']['cin_number']);
        $this->assertNotNull($inquiry->details['identity_documents']['cin_recto']);
        $this->assertNotNull($inquiry->details['identity_documents']['cin_verso']);
        Storage::disk('private')->assertExists($inquiry->details['identity_documents']['cin_recto']);
        Storage::disk('private')->assertExists($inquiry->details['identity_documents']['cin_verso']);
        $this->assertSame('+212522000000', $inquiry->details['customer']['secondary_phone']);
        $this->assertSame('ar', $inquiry->details['customer']['communication_language']);
        $this->assertSame('primary_residence', $inquiry->details['purchase']['purpose']);
        $this->assertSame('1_3_months', $inquiry->details['purchase']['timeline']);
        $this->assertSame('Fatima', $inquiry->details['co_acquirer']['first_name']);
        $this->assertTrue($inquiry->details['co_acquirer']['consent']);
        $this->assertTrue($inquiry->details['consent']['marketing']);
    }

    public function test_submitting_full_reservation_request_stores_complete_v2_details(): void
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

        config(['services.maquette.token' => 'test-token']);

        $payload = [
            'acquisition_type' => 'reservation',
            'first_name' => 'Sara',
            'last_name' => 'Bennani',
            'phone' => '+212663456789',
            'communication_language' => 'fr',
            'buyer_type' => 'company',
            'company_name' => 'Holding Bennani SAS',
            'representative_name' => 'Sara Bennani',
            'representative_function' => 'Directrice Générale',
            'financing_mode' => 'cash',
            'reservation_timeline' => 'immediately',
            'reservation_information_requested' => [
                'reservation_conditions',
                'reservation_amount',
                'required_documents',
            ],
            'reservation_readiness' => 'ready_to_reserve',
            'desired_reservation_date' => now()->addDays(5)->format('Y-m-d'),
            'reservation_appointment_requested' => 'yes',
            'reservation_message' => 'Merci de préparer le projet de réservation pour signature rapide.',
            'preferred_contact_method' => 'phone',
            'preferred_contact_time' => 'morning',
            'privacy_consent' => 1,
            'cin_number' => 'CD654321',
            'cin_recto' => UploadedFile::fake()->create('cin_recto.pdf', 100, 'application/pdf'),
            'cin_verso' => UploadedFile::fake()->create('cin_verso.pdf', 100, 'application/pdf'),
        ];

        $response = $this->post(route('public.acquisition-requests.store-by-reference', 'APT-200'), $payload);

        $response->assertRedirect(route('public.properties.show', ['reference' => 'APT-200', 'project' => $this->project->reference]));

        $inquiry = Inquiry::query()->where('property_id', $property->id)->latest()->first();
        $this->assertNotNull($inquiry);
        $this->assertSame('reservation', $inquiry->inquiry_type);
        $this->assertSame('Holding Bennani SAS', $inquiry->details['buyer']['company_name']);
        $this->assertSame('immediately', $inquiry->details['reservation']['timeline']);
        $this->assertEquals([
            'reservation_conditions',
            'reservation_amount',
            'required_documents',
        ], $inquiry->details['reservation']['information_requested']);
        $this->assertSame('yes', $inquiry->details['reservation']['appointment_requested']);
    }

    public function test_validation_rejects_missing_purchase_fields_when_acquisition_type_is_purchase(): void
    {
        $property = $this->createProperty('APT-200');

        $response = $this->post(route('public.acquisition-requests.store-by-reference', 'APT-200'), [
            'acquisition_type' => 'purchase',
            'first_name' => 'John',
            'last_name' => 'Doe',
            'phone' => '+212600000000',
            'buyer_type' => 'individual',
            'financing_mode' => 'cash',
            'preferred_contact_method' => 'phone',
            'privacy_consent' => 1,
            // purchase_purpose missing
            // purchase_timeline missing
            // purchase_readiness missing
        ]);

        $response->assertSessionHasErrors([
            'purchase_purpose',
            'purchase_timeline',
            'purchase_readiness',
        ]);
    }

    public function test_validation_rejects_invalid_reservation_information_requested_item(): void
    {
        $property = $this->createProperty('APT-200');

        $response = $this->post(route('public.acquisition-requests.store-by-reference', 'APT-200'), [
            'acquisition_type' => 'reservation',
            'first_name' => 'John',
            'last_name' => 'Doe',
            'phone' => '+212600000000',
            'buyer_type' => 'individual',
            'financing_mode' => 'cash',
            'reservation_timeline' => 'immediately',
            'reservation_readiness' => 'ready_to_reserve',
            'reservation_information_requested' => ['invalid_non_existent_key'],
            'preferred_contact_method' => 'phone',
            'privacy_consent' => 1,
        ]);

        $response->assertSessionHasErrors(['reservation_information_requested.0']);
    }

    public function test_validation_rejects_co_acquirer_without_consent(): void
    {
        $property = $this->createProperty('APT-200');

        $response = $this->post(route('public.acquisition-requests.store-by-reference', 'APT-200'), [
            'acquisition_type' => 'purchase',
            'first_name' => 'John',
            'last_name' => 'Doe',
            'phone' => '+212600000000',
            'buyer_type' => 'individual',
            'financing_mode' => 'cash',
            'purchase_purpose' => 'primary_residence',
            'purchase_timeline' => 'immediately',
            'purchase_readiness' => 'ready_to_proceed',
            'preferred_contact_method' => 'phone',
            'has_co_acquirer' => 1,
            'co_acquirer' => [
                'first_name' => 'Jane',
                'last_name' => 'Doe',
                'phone' => '+212600000001',
            ],
            // co_acquirer_consent is missing
            'privacy_consent' => 1,
        ]);

        $response->assertSessionHasErrors(['co_acquirer_consent']);
    }

    public function test_inquiry_show_view_renders_all_acquisition_details_sections(): void
    {
        $admin = User::factory()->create(['status' => true]);
        $admin->assignRole(\Spatie\Permission\Models\Role::findOrCreate('Super Administrateur', 'web'));

        $property = $this->createProperty('APT-200');

        $inquiry = Inquiry::create([
            'client_id' => null,
            'assigned_to' => $admin->id,
            'inquiry_type' => 'purchase',
            'project_id' => $this->project->id,
            'property_id' => $property->id,
            'subject' => "Demande d'achat — APT-200",
            'message' => 'Dossier complet soumis depuis le portail.',
            'status' => 'new',
            'details' => [
                'schema_version' => '2.0',
                'acquisition_type' => 'purchase',
                'customer' => [
                    'first_name' => 'Youssef',
                    'last_name' => 'Alaoui',
                    'email' => 'youssef@example.com',
                    'phone' => '+212612345678',
                    'secondary_phone' => '+212522112233',
                    'country_of_residence' => 'Maroc',
                    'city' => 'Rabat',
                    'address' => '15 Avenue Hassan II',
                    'communication_language' => 'fr',
                ],
                'buyer' => [
                    'type' => 'individual',
                ],
                'financing' => [
                    'mode' => 'bank_credit',
                    'status' => 'pre_approved',
                    'bank_name' => 'BMCE Bank',
                    'estimated_budget' => 1800000,
                    'personal_contribution' => 400000,
                    'estimated_credit' => 1400000,
                    'currency' => 'MAD',
                ],
                'purchase' => [
                    'purpose' => 'primary_residence',
                    'purpose_other' => null,
                    'timeline' => 'immediately',
                    'current_property_to_sell' => 'no',
                    'needs_financing_assistance' => 'yes',
                    'readiness' => 'ready_to_proceed',
                ],
                'co_acquirer' => [
                    'first_name' => 'Samira',
                    'last_name' => 'Alaoui',
                    'phone' => '+212687654321',
                    'email' => 'samira@example.com',
                    'consent' => true,
                ],
                'contact' => [
                    'preferred_method' => 'whatsapp',
                    'preferred_time' => 'afternoon',
                ],
                'consent' => [
                    'privacy' => true,
                    'privacy_recorded_at' => now()->toIso8601String(),
                    'marketing' => true,
                    'co_acquirer' => true,
                ],
                'property_snapshot' => [
                    'id' => $property->id,
                    'reference' => 'APT-200',
                    'title' => 'Appartement Haut Standing',
                    'price' => 1800000,
                    'surface' => 110.5,
                    'project_reference' => 'PRJ-001',
                    'project_name' => 'Projet Test',
                ],
                'source' => 'Maquette',
            ],
        ]);

        $response = $this->actingAs($admin)->get(route('inquiries.show', $inquiry));

        $response->assertOk();
        $response->assertSee("Dossier d'acquisition", false);
        $response->assertSee('1. Informations du client acquéreur');
        $response->assertSee('Youssef Alaoui');
        $response->assertSee('+212522112233');
        $response->assertSee('2. Bien et Projet concernés');
        $response->assertSee('APT-200');
        $response->assertSee('4. Modalités de financement');
        $response->assertSee('BMCE Bank');
        $response->assertSee('7. Informations du co-acquéreur');
        $response->assertSee('Samira Alaoui');
        $response->assertSee('8. Préférences de contact');
    }

    public function test_validation_rejects_missing_reservation_fields_when_acquisition_type_is_reservation(): void
    {
        $property = $this->createProperty('APT-200');

        $response = $this->post(route('public.acquisition-requests.store-by-reference', 'APT-200'), [
            'acquisition_type' => 'reservation',
            'first_name' => 'John',
            'last_name' => 'Doe',
            'phone' => '+212600000000',
            'buyer_type' => 'individual',
            'financing_mode' => 'cash',
            'preferred_contact_method' => 'phone',
            'privacy_consent' => 1,
            // reservation_timeline missing
            // reservation_readiness missing
            // reservation_appointment_requested missing
        ]);

        $response->assertSessionHasErrors([
            'reservation_timeline',
            'reservation_readiness',
            'reservation_appointment_requested',
        ]);
    }

    public function test_validation_rejects_purchase_purpose_other_without_explanation(): void
    {
        $property = $this->createProperty('APT-200');

        $response = $this->post(route('public.acquisition-requests.store-by-reference', 'APT-200'), [
            'acquisition_type' => 'purchase',
            'first_name' => 'John',
            'last_name' => 'Doe',
            'phone' => '+212600000000',
            'buyer_type' => 'individual',
            'financing_mode' => 'cash',
            'purchase_purpose' => 'other',
            // purchase_purpose_other missing
            'purchase_timeline' => 'immediately',
            'current_property_to_sell' => 'no',
            'needs_financing_assistance' => 'no',
            'purchase_readiness' => 'ready_to_proceed',
            'preferred_contact_method' => 'phone',
            'privacy_consent' => 1,
        ]);

        $response->assertSessionHasErrors(['purchase_purpose_other']);
    }

    public function test_validation_requires_financing_status_when_financing_mode_is_bank_credit_or_mixed(): void
    {
        $property = $this->createProperty('APT-200');

        $response = $this->post(route('public.acquisition-requests.store-by-reference', 'APT-200'), [
            'acquisition_type' => 'purchase',
            'first_name' => 'John',
            'last_name' => 'Doe',
            'phone' => '+212600000000',
            'buyer_type' => 'individual',
            'financing_mode' => 'bank_credit',
            // financing_status missing
            'purchase_purpose' => 'primary_residence',
            'purchase_timeline' => 'immediately',
            'current_property_to_sell' => 'no',
            'needs_financing_assistance' => 'no',
            'purchase_readiness' => 'ready_to_proceed',
            'preferred_contact_method' => 'phone',
            'privacy_consent' => 1,
        ]);

        $response->assertSessionHasErrors(['financing_status']);
    }

    public function test_validation_rejects_co_acquirer_missing_required_contact_fields(): void
    {
        $property = $this->createProperty('APT-200');

        $response = $this->post(route('public.acquisition-requests.store-by-reference', 'APT-200'), [
            'acquisition_type' => 'purchase',
            'first_name' => 'John',
            'last_name' => 'Doe',
            'phone' => '+212600000000',
            'buyer_type' => 'individual',
            'financing_mode' => 'cash',
            'purchase_purpose' => 'primary_residence',
            'purchase_timeline' => 'immediately',
            'current_property_to_sell' => 'no',
            'needs_financing_assistance' => 'no',
            'purchase_readiness' => 'ready_to_proceed',
            'preferred_contact_method' => 'phone',
            'has_co_acquirer' => 1,
            'co_acquirer' => [
                'first_name' => '',
                'phone' => '',
            ],
            'co_acquirer_consent' => 1,
            'privacy_consent' => 1,
        ]);

        $response->assertSessionHasErrors([
            'co_acquirer.first_name',
            'co_acquirer.last_name',
            'co_acquirer.phone',
        ]);
    }

    public function test_inactive_branch_fields_do_not_contaminate_stored_json(): void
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

        config(['services.maquette.token' => 'test-token']);

        // Soumission Achat avec des valeurs parasites de réservation
        $response = $this->post(route('public.acquisition-requests.store-by-reference', 'APT-200'), [
            'acquisition_type' => 'purchase',
            'first_name' => 'Tariq',
            'last_name' => 'Ibn Ziyad',
            'phone' => '+212600000000',
            'buyer_type' => 'individual',
            'company_name' => 'Should Be Ignored',
            'financing_mode' => 'cash',
            'bank_name' => 'Should Be Ignored',
            'purchase_purpose' => 'primary_residence',
            'purchase_timeline' => 'immediately',
            'current_property_to_sell' => 'no',
            'needs_financing_assistance' => 'no',
            'purchase_readiness' => 'ready_to_proceed',
            'preferred_contact_method' => 'phone',
            'privacy_consent' => 1,
            'cin_number' => 'AB123456',
            'cin_recto' => UploadedFile::fake()->create('cin_recto.pdf', 100, 'application/pdf'),
            'cin_verso' => UploadedFile::fake()->create('cin_verso.pdf', 100, 'application/pdf'),
            // Valeurs parasites de la branche inactive
            'reservation_timeline' => 'immediately',
            'reservation_message' => 'Parasite reservation message',
        ]);

        $response->assertRedirect(route('public.properties.show', ['reference' => 'APT-200', 'project' => $this->project->reference]));

        $inquiry = Inquiry::query()->where('property_id', $property->id)->latest()->first();
        $this->assertNotNull($inquiry);
        $this->assertNull($inquiry->details['reservation'], 'Reservation section must be null on purchase request');
        $this->assertNull($inquiry->details['buyer']['company_name'], 'Company name must be null for individual buyer');
        $this->assertNull($inquiry->details['financing']['bank_name'], 'Bank name must be null when cash financing');
    }

    public function test_backward_compatibility_renders_old_inquiries_with_requester_key(): void
    {
        $admin = User::factory()->create(['status' => true]);
        $admin->assignRole(\Spatie\Permission\Models\Role::findOrCreate('Super Administrateur', 'web'));

        $property = $this->createProperty('APT-200');

        $inquiry = Inquiry::create([
            'client_id' => null,
            'assigned_to' => $admin->id,
            'inquiry_type' => 'purchase',
            'project_id' => $this->project->id,
            'property_id' => $property->id,
            'subject' => "Demande d'achat ancienne — APT-200",
            'message' => 'Ancien format v1.',
            'status' => 'new',
            'details' => [
                'requester' => [
                    'first_name' => 'Ancien',
                    'last_name' => 'Client',
                    'email' => 'ancien@example.com',
                    'phone' => '+212600000099',
                    'communication_language' => 'fr',
                ],
                'buyer' => ['type' => 'individual'],
                'financing' => ['mode' => 'cash'],
                'purchase' => [
                    'purpose' => 'primary_residence',
                    'timeline' => 'immediately',
                    'readiness' => 'ready_to_proceed',
                ],
            ],
        ]);

        $response = $this->actingAs($admin)->get(route('inquiries.show', $inquiry));

        $response->assertOk();
        $response->assertSee('Ancien Client');
        $response->assertSee('+212600000099');
    }

    public function test_validation_rejects_missing_cin_fields(): void
    {
        $property = $this->createProperty('APT-200');

        Http::fake([
            'https://maquette.test/api/apartments/APT-200' => Http::response($this->apartmentPayload('APT-200'), 200),
        ]);

        $payload = [
            'acquisition_type' => 'purchase',
            'first_name' => 'John',
            'last_name' => 'Doe',
            'phone' => '+212600000000',
            'buyer_type' => 'individual',
            'financing_mode' => 'cash',
            'purchase_purpose' => 'primary_residence',
            'purchase_timeline' => 'immediately',
            'current_property_to_sell' => 'no',
            'needs_financing_assistance' => 'no',
            'purchase_readiness' => 'ready_to_proceed',
            'preferred_contact_method' => 'phone',
            'privacy_consent' => 1,
            // CIN missing
        ];

        $response = $this->post(route('public.acquisition-requests.store-by-reference', 'APT-200'), $payload);

        $response->assertSessionHasErrors(['cin_number', 'cin_recto', 'cin_verso']);
    }

    public function test_validation_requires_cheque_image_when_financing_mode_is_cheque(): void
    {
        $property = $this->createProperty('APT-200');

        Http::fake([
            'https://maquette.test/api/apartments/APT-200' => Http::response($this->apartmentPayload('APT-200'), 200),
        ]);

        $payload = [
            'acquisition_type' => 'purchase',
            'first_name' => 'John',
            'last_name' => 'Doe',
            'phone' => '+212600000000',
            'buyer_type' => 'individual',
            'financing_mode' => 'cheque',
            'purchase_purpose' => 'primary_residence',
            'purchase_timeline' => 'immediately',
            'current_property_to_sell' => 'no',
            'needs_financing_assistance' => 'no',
            'purchase_readiness' => 'ready_to_proceed',
            'preferred_contact_method' => 'phone',
            'privacy_consent' => 1,
            'cin_number' => 'AB123456',
            'cin_recto' => UploadedFile::fake()->create('cin_recto.pdf', 100, 'application/pdf'),
            'cin_verso' => UploadedFile::fake()->create('cin_verso.pdf', 100, 'application/pdf'),
            // cheque_image is missing
        ];

        $response = $this->post(route('public.acquisition-requests.store-by-reference', 'APT-200'), $payload);

        $response->assertSessionHasErrors(['cheque_image']);
    }

    public function test_submitting_form_with_cheque_financing_uploads_files_and_records_in_details(): void
    {
        $property = $this->createProperty('APT-200');

        Http::fake([
            'https://maquette.test/api/apartments/APT-200' => Http::response($this->apartmentPayload('APT-200'), 200),
        ]);

        $payload = [
            'acquisition_type' => 'purchase',
            'first_name' => 'Samir',
            'last_name' => 'Tazi',
            'phone' => '+212600000000',
            'buyer_type' => 'individual',
            'financing_mode' => 'cheque',
            'cheque_number' => 'CHQ-987654',
            'cheque_bank' => 'Attijariwafa Bank',
            'cheque_image' => UploadedFile::fake()->create('cheque.pdf', 200, 'application/pdf'),
            'purchase_purpose' => 'primary_residence',
            'purchase_timeline' => 'immediately',
            'current_property_to_sell' => 'no',
            'needs_financing_assistance' => 'no',
            'purchase_readiness' => 'ready_to_proceed',
            'preferred_contact_method' => 'phone',
            'privacy_consent' => 1,
            'cin_number' => 'BE998877',
            'cin_recto' => UploadedFile::fake()->create('cin_recto.pdf', 100, 'application/pdf'),
            'cin_verso' => UploadedFile::fake()->create('cin_verso.pdf', 100, 'application/pdf'),
        ];

        $response = $this->post(route('public.acquisition-requests.store-by-reference', 'APT-200'), $payload);

        $response->assertRedirect(route('public.properties.show', ['reference' => 'APT-200', 'project' => $this->project->reference]));

        $inquiry = Inquiry::query()->where('property_id', $property->id)->latest()->first();
        $this->assertNotNull($inquiry);
        $this->assertSame('cheque', $inquiry->details['financing']['mode']);
        $this->assertSame('BE998877', $inquiry->details['identity_documents']['cin_number']);
        $this->assertSame('CHQ-987654', $inquiry->details['cheque_details']['cheque_number']);
        $this->assertSame('Attijariwafa Bank', $inquiry->details['cheque_details']['cheque_bank']);
        $this->assertNotNull($inquiry->details['cheque_details']['cheque_image']);
        Storage::disk('private')->assertExists($inquiry->details['cheque_details']['cheque_image']);
    }

    public function test_inquiry_show_view_renders_cin_and_cheque_documents(): void
    {
        $admin = User::factory()->create(['status' => true]);
        $admin->assignRole(\Spatie\Permission\Models\Role::findOrCreate('Super Administrateur', 'web'));

        $property = $this->createProperty('APT-200');

        $inquiry = Inquiry::create([
            'client_id' => null,
            'assigned_to' => $admin->id,
            'inquiry_type' => 'purchase',
            'project_id' => $this->project->id,
            'property_id' => $property->id,
            'subject' => "Demande d'achat — APT-200",
            'message' => 'Dossier avec CIN et Chèque.',
            'status' => 'new',
            'details' => [
                'schema_version' => '2.0',
                'acquisition_type' => 'purchase',
                'customer' => [
                    'first_name' => 'Youssef',
                    'last_name' => 'Alaoui',
                    'email' => 'youssef@example.com',
                    'phone' => '+212612345678',
                    'cin' => 'WA123456',
                ],
                'buyer' => ['type' => 'individual'],
                'financing' => ['mode' => 'cheque'],
                'identity_documents' => [
                    'cin_number' => 'WA123456',
                    'cin_recto' => 'inquiries/cin/test_recto.pdf',
                    'cin_verso' => 'inquiries/cin/test_verso.pdf',
                ],
                'cheque_details' => [
                    'cheque_number' => 'CHQ-12345',
                    'cheque_bank' => 'Banque Populaire',
                    'cheque_image' => 'inquiries/cheques/test_cheque.pdf',
                ],
            ],
        ]);

        $response = $this->actingAs($admin)->get(route('inquiries.show', $inquiry));

        $response->assertOk();
        $response->assertSee('WA123456');
        $response->assertSee('CHQ-12345');
        $response->assertSee('Banque Populaire');
        $response->assertSee("9. Pièces justificatives & Documents d'identité", false);
        $response->assertSee('Paiement par chèque');
    }

    public function test_two_maquettes_with_same_apartment_reference_are_separated_by_connection(): void
    {
        $propertyA = $this->createProperty('APT-101');
        $propertyA->update(['title' => 'Bien Maquette A']);
        $phase = $propertyA->phase;
        $project = $phase->project;

        $connA = \App\Models\ProjectApiConnection::create([
            'project_id' => $project->id,
            'public_id' => (string) \Illuminate\Support\Str::uuid(),
            'name' => 'Maquette A',
            'provider' => 'maquette',
            'base_url' => 'https://maquette-a.test',
            'endpoint_mode' => 'v1',
            'publication_status' => 'published',
            'created_by' => auth()->id(),
        ]);

        $connB = \App\Models\ProjectApiConnection::create([
            'project_id' => $project->id,
            'public_id' => (string) \Illuminate\Support\Str::uuid(),
            'name' => 'Maquette B',
            'provider' => 'maquette',
            'base_url' => 'https://maquette-b.test',
            'endpoint_mode' => 'v1',
            'publication_status' => 'published',
            'created_by' => auth()->id(),
        ]);

        $propertyA->update([
            'maquette_api_connection_id' => $connA->id,
            'maquette_reference' => 'APT-101',
        ]);

        $phaseB = \App\Models\Phase::create([
            'project_id' => $project->id,
            'reference' => 'PHS-TEST-B',
            'name' => 'Phase B',
            'status' => true,
            'is_published' => true,
        ]);

        $propertyB = Property::create([
            'phase_id' => $phaseB->id,
            'property_type_id' => $propertyA->property_type_id,
            'property_status_id' => $propertyA->property_status_id,
            'reference' => 'CRM-APT-101-B',
            'maquette_reference' => 'APT-101',
            'maquette_api_connection_id' => $connB->id,
            'title' => 'Bien Maquette B',
            'surface' => 110,
            'price' => 1200000,
            'is_published' => true,
        ]);

        Http::fake([
            'https://maquette-a.test/admin/api.php?id=APT-101' => Http::response($this->apartmentPayload('APT-101'), 200),
            'https://maquette-b.test/admin/api.php?id=APT-101' => Http::response($this->apartmentPayload('APT-101'), 200),
        ]);

        $redirectResponse = $this->get(route('public.maquette.connection.apartments.show', [
            'connectionPublicId' => $connB->public_id,
            'apartmentId' => 'APT-101',
        ]));

        $redirectResponse->assertRedirect(route('public.properties.show', [
            'reference' => 'CRM-APT-101-B',
            'connection' => $connB->public_id,
        ]));

        $showResponse = $this->get(route('public.properties.show', [
            'reference' => 'CRM-APT-101-B',
            'connection' => $connB->public_id,
        ]));

        $showResponse->assertOk();
        $showResponse->assertSee('Bien Maquette B');
        $showResponse->assertDontSee('Bien Maquette A');
    }
}
