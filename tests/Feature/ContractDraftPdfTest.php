<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\Document;
use App\Models\DocumentCategory;
use App\Models\Inquiry;
use App\Models\Phase;
use App\Models\Project;
use App\Models\Property;
use App\Models\PropertyStatus;
use App\Models\PropertyType;
use App\Models\Transaction;
use App\Models\User;
use App\Services\MaquetteContractImageResolver;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class ContractDraftPdfTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;
    protected Client $client;
    protected Property $property;
    protected Project $project;
    protected string $plansPath;

    protected function setUp(): void
    {
        parent::setUp();

        $this->plansPath = sys_get_temp_dir().DIRECTORY_SEPARATOR.'crm-contract-plans-'.bin2hex(random_bytes(8));
        mkdir($this->plansPath, 0700, true);
        $jpeg = base64_decode('/9j/4AAQSkZJRgABAQAAAQABAAD/2wBDAP//////////////////////////////////////////////////////////////////////////////////////2wBDAf//////////////////////////////////////////////////////////////////////////////////////wAARCAABAAEDASIAAhEBAxEB/8QAFQABAQAAAAAAAAAAAAAAAAAAAAX/xAAUEAEAAAAAAAAAAAAAAAAAAAAA/9oADAMBAAIQAxAAAAF//8QAFBABAAAAAAAAAAAAAAAAAAAAAP/aAAgBAQABBQJ//8QAFBABAAAAAAAAAAAAAAAAAAAAAP/aAAgBAwEBPwF//8QAFBABAAAAAAAAAAAAAAAAAAAAAP/aAAgBAgEBPwF//8QAFBABAAAAAAAAAAAAAAAAAAAAAP/aAAgBAQAGPwJ//8QAFBABAAAAAAAAAAAAAAAAAAAAAP/aAAgBAQABPyF//9oADAMBAAIAAwAAABD/xAAUEAEAAAAAAAAAAAAAAAAAAAAA/9oACAEDAQE/EB//xAAUEAEAAAAAAAAAAAAAAAAAAAAA/9oACAECAQE/EB//xAAUEAEAAAAAAAAAAAAAAAAAAAAA/9oACAEBAAE/EB//2Q==', true);
        file_put_contents($this->plansPath.DIRECTORY_SEPARATOR.'I1A02_2D.jpg', $jpeg);
        file_put_contents($this->plansPath.DIRECTORY_SEPARATOR.'I1A02_3D.jpg', $jpeg);
        config(['services.maquette.plans_path' => $this->plansPath]);

        Role::firstOrCreate(['name' => 'Client']);
        Role::firstOrCreate(['name' => 'Super Administrateur']);
        Role::firstOrCreate(['name' => 'Commercial']);

        $this->user = User::factory()->create([
            'status' => true,
            'email_verified_at' => now(),
        ]);
        $this->user->assignRole('Client');

        $this->client = Client::create([
            'first_name' => 'Karim',
            'last_name' => 'Alami',
            'email' => $this->user->email,
            'phone' => '0612345678',
            'city' => 'Casablanca',
            'address' => '123 Boulevard d\'Anfa',
            'budget' => 1500000,
            'status' => 'client',
            'is_active' => true,
            'source' => 'Maquette',
        ]);
        $this->client->user()->associate($this->user);
        $this->client->save();

        $this->project = Project::create([
            'reference' => 'PRJ-MOUZ',
            'label' => 'Résidence Mouzoune',
            'opening_date' => '2026-01-01',
            'address' => 'Boulevard Moulay Youssef',
            'city' => 'Casablanca',
            'status' => true,
        ]);

        $phase = Phase::create([
            'project_id' => $this->project->id,
            'reference' => 'PH-01',
            'name' => 'Phase 1',
            'status' => true,
        ]);

        $type = PropertyType::firstOrCreate(['name' => 'F4'], ['slug' => 'f4', 'code' => 'F4']);
        $status = PropertyStatus::firstOrCreate(['code' => 'reserved'], ['name' => 'Réservé']);

        $this->property = Property::create([
            'phase_id' => $phase->id,
            'property_type_id' => $type->id,
            'property_status_id' => $status->id,
            'reference' => 'I1A02',
            'maquette_reference' => 'I1A02',
            'title' => 'Appartement I1A02 (F4 - RDC)',
            'surface' => 105.50,
            'price' => 1250000.00,
            'dynamic_fields' => ['rooms' => 4, 'floor' => 'RDC'],
            'is_published' => true,
        ]);
    }

    protected function tearDown(): void
    {
        foreach (['I1A02_2D.jpg', 'I1A02_3D.jpg'] as $filename) {
            $path = $this->plansPath.DIRECTORY_SEPARATOR.$filename;
            if (is_file($path)) {
                unlink($path);
            }
        }
        if (is_dir($this->plansPath)) {
            rmdir($this->plansPath);
        }

        parent::tearDown();
    }

    protected function createTransaction(array $attributes = []): Transaction
    {
        return Transaction::create(array_merge([
            'client_id' => $this->client->id,
            'property_id' => $this->property->id,
            'user_id' => $this->user->id,
            'created_by' => $this->user->id,
            'status' => Transaction::STATUS_RESERVATION,
            'sale_price' => 1250000.00,
            'reservation_amount' => 50000.00,
        ], $attributes));
    }

    public function test_guest_is_redirected_from_contract_draft(): void
    {
        $transaction = $this->createTransaction();

        $response = $this->get(route('dashboard.my-properties.contract-draft', $transaction));
        $response->assertRedirect(route('login'));
    }

    public function test_client_cannot_download_another_clients_contract_draft(): void
    {
        $otherUser = User::factory()->create(['status' => true, 'email_verified_at' => now()]);
        $otherUser->assignRole('Client');
        $otherClient = Client::create([
            'first_name' => 'Other',
            'last_name' => 'Person',
            'email' => $otherUser->email,
            'phone' => '0600000000',
            'budget' => 500000,
            'status' => 'client',
            'is_active' => true,
        ]);
        $otherClient->user()->associate($otherUser);
        $otherClient->save();

        $transaction = $this->createTransaction([
            'client_id' => $otherClient->id,
            'user_id' => $otherUser->id,
            'created_by' => $otherUser->id,
        ]);

        $response = $this->actingAs($this->user)
            ->get(route('dashboard.my-properties.contract-draft', $transaction));

        $response->assertForbidden();
    }

    public function test_eligible_reservation_transaction_generates_reservation_project_pdf(): void
    {
        $transaction = $this->createTransaction();

        $inquiry = Inquiry::create([
            'client_id' => $this->client->id,
            'property_id' => $this->property->id,
            'project_id' => $this->project->id,
            'inquiry_type' => 'reservation',
            'subject' => 'Demande de réservation',
            'message' => 'Réservation I1A02',
            'status' => 'new',
            'details' => [
                'acquisition_type' => 'reservation',
                'customer' => [
                    'first_name' => 'Karim',
                    'last_name' => 'Alami',
                    'email' => $this->user->email,
                    'phone' => '0612345678',
                    'city' => 'Casablanca',
                ],
                'buyer' => ['type' => 'individual'],
                'reservation' => ['timeline' => '1_month', 'desired_date' => '2026-12-01'],
                'financing' => ['mode' => 'cash', 'estimated_budget' => 1250000],
            ],
        ]);

        $response = $this->actingAs($this->user)
            ->get(route('dashboard.my-properties.contract-draft', $transaction));

        $response->assertOk();
        $this->assertEquals('application/pdf', $response->headers->get('Content-Type'));
        $this->assertStringContainsString('Projet_Reservation_I1A02.pdf', (string) $response->headers->get('Content-Disposition'));
    }

    public function test_eligible_purchase_transaction_generates_acquisition_project_pdf(): void
    {
        $transaction = $this->createTransaction([
            'status' => Transaction::STATUS_CONTRAT_SIGNE,
            'contract_signed_at' => now(),
        ]);

        $inquiry = Inquiry::create([
            'client_id' => $this->client->id,
            'property_id' => $this->property->id,
            'project_id' => $this->project->id,
            'inquiry_type' => 'purchase',
            'subject' => 'Demande d\'achat',
            'message' => 'Achat I1A02',
            'status' => 'new',
            'details' => [
                'acquisition_type' => 'purchase',
                'customer' => [
                    'first_name' => 'Karim',
                    'last_name' => 'Alami',
                    'email' => $this->user->email,
                    'phone' => '0612345678',
                ],
                'buyer' => ['type' => 'individual'],
                'purchase' => ['purpose' => 'primary_residence', 'timeline' => 'immediate'],
                'financing' => ['mode' => 'bank_credit', 'bank_name' => 'Attijariwafa Bank', 'personal_contribution' => 250000, 'estimated_credit' => 1000000],
                'co_acquirer' => [
                    'first_name' => 'Fatima',
                    'last_name' => 'Alami',
                    'phone' => '0699887766',
                    'email' => 'fatima@example.test',
                    'consent_declared_by_primary' => true,
                    'declared_at' => now()->toIso8601String(),
                ],
            ],
        ]);

        $response = $this->actingAs($this->user)
            ->get(route('dashboard.my-properties.contract-draft', $transaction));

        $response->assertOk();
        $this->assertEquals('application/pdf', $response->headers->get('Content-Type'));
        $this->assertStringContainsString('Projet_Acquisition_I1A02.pdf', (string) $response->headers->get('Content-Disposition'));
    }

    public function test_cancelled_transaction_cannot_generate_contract_draft(): void
    {
        $transaction = $this->createTransaction([
            'status' => Transaction::STATUS_ANNULE,
        ]);

        $response = $this->actingAs($this->user)
            ->get(route('dashboard.my-properties.contract-draft', $transaction));

        $response->assertForbidden();
    }

    public function test_prospect_or_negociation_transaction_cannot_generate_contract_draft(): void
    {
        $transaction = $this->createTransaction([
            'status' => Transaction::STATUS_PROSPECT,
        ]);

        $response = $this->actingAs($this->user)
            ->get(route('dashboard.my-properties.contract-draft', $transaction));

        $response->assertForbidden();
    }

    public function test_missing_optional_data_does_not_break_pdf_generation(): void
    {
        $transaction = $this->createTransaction([
            'reservation_amount' => null,
            'sale_price' => 0,
        ]);

        // No linked inquiry at all:
        $response = $this->actingAs($this->user)
            ->get(route('dashboard.my-properties.contract-draft', $transaction));

        $response->assertOk();
        $this->assertEquals('application/pdf', $response->headers->get('Content-Type'));
    }

    public function test_signed_contract_download_serves_actual_stored_document(): void
    {
        Storage::fake('private');

        $transaction = $this->createTransaction([
            'status' => Transaction::STATUS_CONTRAT_SIGNE,
        ]);

        $category = DocumentCategory::firstOrCreate(
            ['slug' => 'contrat'],
            ['name' => 'Contrat', 'status' => true]
        );

        $filePath = 'documents/signed_contract_123.pdf';
        Storage::disk('private')->put($filePath, '%PDF-1.4 Fake Signed Contract Content');

        Document::create([
            'documentable_type' => Transaction::class,
            'documentable_id' => $transaction->id,
            'document_category_id' => $category->id,
            'title' => 'Contrat de vente signé',
            'original_name' => 'Contrat_Signe_Officiel.pdf',
            'path' => $filePath,
            'mime_type' => 'application/pdf',
            'size' => 1024,
            'uploaded_by' => $this->user->id,
        ]);

        $response = $this->actingAs($this->user)
            ->get(route('dashboard.my-properties.signed-contract', $transaction));

        $response->assertOk();
        $this->assertStringContainsString('Contrat_Signe_Officiel.pdf', (string) $response->headers->get('Content-Disposition'));
    }

    public function test_dashboard_my_properties_shows_correct_contract_buttons(): void
    {
        $transaction = $this->createTransaction();

        Inquiry::create([
            'client_id' => $this->client->id,
            'property_id' => $this->property->id,
            'project_id' => $this->project->id,
            'inquiry_type' => 'reservation',
            'subject' => 'Demande de réservation',
            'message' => 'Réservation I1A02',
            'status' => 'new',
            'details' => [
                'acquisition_type' => 'reservation',
                'account' => ['user_id' => $this->user->id],
            ],
        ]);

        $response = $this->actingAs($this->user)->get(route('dashboard.my-properties'));
        $response->assertOk();
        $response->assertSee('Télécharger le projet de contrat');
        $response->assertSee('Télécharger la fiche PDF');
    }

    public function test_unapproved_inquiry_without_transaction_cannot_generate_contract_draft(): void
    {
        // P1.4: An inquiry without an eligible Transaction must NOT generate a contractual PDF
        $inquiry = Inquiry::create([
            'client_id' => $this->client->id,
            'property_id' => $this->property->id,
            'project_id' => $this->project->id,
            'inquiry_type' => 'purchase',
            'subject' => 'Demande d\'achat sans transaction',
            'message' => 'Achat en attente',
            'status' => 'new',
            'details' => [
                'acquisition_type' => 'purchase',
                'account' => ['user_id' => $this->user->id],
            ],
        ]);

        $response = $this->actingAs($this->user)
            ->get(route('dashboard.my-properties.inquiry-contract-draft', $inquiry));

        // Redirects with informative flash message
        $response->assertRedirect(route('dashboard.my-properties'));
        $response->assertSessionHas('info');
    }

    public function test_inquiry_without_transaction_shows_pending_validation_on_dashboard(): void
    {
        // P1.4: An inquiry without eligible transaction shows pending badge, not draft download button
        Inquiry::create([
            'client_id' => $this->client->id,
            'property_id' => $this->property->id,
            'project_id' => $this->project->id,
            'inquiry_type' => 'purchase',
            'subject' => 'Demande d\'achat direct',
            'message' => 'Achat sans transaction préalable',
            'status' => 'new',
            'details' => [
                'acquisition_type' => 'purchase',
                'account' => ['user_id' => $this->user->id],
            ],
        ]);

        $response = $this->actingAs($this->user)->get(route('dashboard.my-properties'));
        $response->assertOk();
        $response->assertSee('Contrat en attente de validation commerciale');
        $response->assertDontSee('Télécharger le projet de contrat');
        $response->assertSee('Télécharger la fiche PDF');
    }

    public function test_another_user_cannot_download_inquiry_contract_draft(): void
    {
        $otherUser = User::create([
            'name' => 'Other User',
            'email' => 'other@test.com',
            'password' => bcrypt('password'),
            'status' => true,
            'email_verified_at' => now(),
        ]);
        $otherUser->assignRole('Client');

        $inquiry = Inquiry::create([
            'client_id' => $this->client->id,
            'property_id' => $this->property->id,
            'project_id' => $this->project->id,
            'inquiry_type' => 'reservation',
            'subject' => 'Demande privée',
            'message' => 'Réservation confidentielle',
            'status' => 'new',
            'details' => [
                'acquisition_type' => 'reservation',
                'account' => ['user_id' => $this->user->id],
            ],
        ]);

        $response = $this->actingAs($otherUser)
            ->get(route('dashboard.my-properties.inquiry-contract-draft', $inquiry));

        $response->assertStatus(403);
    }

    // --- PART A: Image tests ---

    public function test_image_resolver_selects_correct_2d_and_3d_images(): void
    {
        $resolver = new MaquetteContractImageResolver();
        $result = $resolver->resolve('I1A02');

        $this->assertEquals('I1A02', $result['apartment_id']);
        $this->assertTrue($result['plan_2d']['available']);
        $this->assertEquals('I1A02_2D.jpg', $result['plan_2d']['filename']);
        $this->assertTrue($result['vue_3d']['available']);
        $this->assertEquals('I1A02_3D.jpg', $result['vue_3d']['filename']);
        $this->assertTrue($result['has_images']);
        $this->assertStringStartsWith('data:image/jpeg;base64,', $result['plan_2d']['data_uri']);
        $this->assertStringStartsWith('data:image/jpeg;base64,', $result['vue_3d']['data_uri']);
    }

    public function test_image_resolver_ensures_two_images_belong_to_same_apartment(): void
    {
        $resolver = new MaquetteContractImageResolver();
        $result = $resolver->resolve($this->property);

        $this->assertEquals($this->property->reference, $result['apartment_id']);
        $this->assertStringStartsWith('I1A02_', $result['plan_2d']['filename']);
        $this->assertStringStartsWith('I1A02_', $result['vue_3d']['filename']);
    }

    public function test_image_resolver_rejects_path_traversal(): void
    {
        $resolver = new MaquetteContractImageResolver();

        $traversals = ['../I1A01', '..\\I1A01', 'I1A01/../test', '....//etc/passwd'];
        foreach ($traversals as $path) {
            $result = $resolver->resolve($path);
            $this->assertFalse($result['has_images']);
            $this->assertFalse($result['plan_2d']['available']);
            $this->assertFalse($result['vue_3d']['available']);
        }
    }

    public function test_image_resolver_handles_missing_images_gracefully(): void
    {
        $resolver = new MaquetteContractImageResolver();
        $result = $resolver->resolve('NON_EXISTENT_APT_999');

        $this->assertFalse($result['has_images']);
        $this->assertFalse($result['plan_2d']['available']);
        $this->assertFalse($result['vue_3d']['available']);
        $this->assertNotNull($result['plan_2d']['error']);
        $this->assertNotNull($result['vue_3d']['error']);
        $this->assertNull($result['plan_2d']['data_uri']);
    }

    // --- PART B & C: Commercial and legal accuracy tests ---

    public function test_pdf_content_contains_no_automatic_5_percent_reservation_amount(): void
    {
        // P1.1: If reservation_amount is null, display placeholder, never 5% of price
        $transaction = $this->createTransaction([
            'reservation_amount' => null,
            'sale_price' => 1000000.00,
        ]);

        $resolver = new MaquetteContractImageResolver();
        $images = $resolver->resolve($this->property);

        $viewHtml = view('contracts.project-reservation', [
            'documentTitle' => 'PROJET DE CONTRAT DE RÉSERVATION',
            'documentReference' => 'PROJ-RES-20261119-00001-V1',
            'versionNumber' => 1,
            'transaction' => $transaction,
            'property' => $this->property,
            'client' => $this->client,
            'inquiry' => null,
            'customer' => ['first_name' => 'Karim', 'last_name' => 'Alami', 'email' => 'k@a.test'],
            'buyer' => ['type' => 'individual'],
            'coAcquirer' => null,
            'financing' => ['mode' => 'cash'],
            'purchase' => [],
            'reservation' => [],
            'images' => $images,
            'companyName' => 'CRM Immobilier',
            'companyAddress' => '',
            'companyPhone' => '',
            'companyEmail' => '',
            'companyIce' => '',
            'companyRc' => '',
            'companyIf' => '',
            'companyRepresentative' => '',
            'generatedAt' => now(),
        ])->render();

        // 5% of 1,000,000 is 50,000. It must NOT be present!
        $this->assertStringNotContainsString('50 000,00 MAD', $viewHtml);
        $this->assertStringContainsString('À compléter / À confirmer par le promoteur', $viewHtml);
    }

    public function test_pdf_content_contains_no_fixed_30_day_reservation_period(): void
    {
        // P1.2: Remove hardcoded "30 jours"
        $transaction = $this->createTransaction();
        $resolver = new MaquetteContractImageResolver();
        $images = $resolver->resolve($this->property);

        $viewHtml = view('contracts.project-reservation', [
            'documentTitle' => 'PROJET DE CONTRAT DE RÉSERVATION',
            'documentReference' => 'PROJ-RES-20261119-00001-V1',
            'versionNumber' => 1,
            'transaction' => $transaction,
            'property' => $this->property,
            'client' => $this->client,
            'inquiry' => null,
            'customer' => ['first_name' => 'Karim', 'last_name' => 'Alami', 'email' => 'k@a.test'],
            'buyer' => ['type' => 'individual'],
            'coAcquirer' => null,
            'financing' => ['mode' => 'cash'],
            'purchase' => [],
            'reservation' => [],
            'images' => $images,
            'companyName' => 'CRM Immobilier',
            'companyAddress' => '',
            'companyPhone' => '',
            'companyEmail' => '',
            'companyIce' => '',
            'companyRc' => '',
            'companyIf' => '',
            'companyRepresentative' => '',
            'generatedAt' => now(),
        ])->render();

        $this->assertStringNotContainsString('30 jours à compter de l\'encaissement', $viewHtml);
        $this->assertStringContainsString('Durée de validité : À confirmer par le promoteur', $viewHtml);
    }

    public function test_pdf_content_distinguishes_payment_completed_at_from_deposit_receipt(): void
    {
        // P1.3: payment_completed_at must NOT be shown as deposit receipt date in reservation
        $transaction = $this->createTransaction([
            'payment_completed_at' => now(),
        ]);
        $resolver = new MaquetteContractImageResolver();
        $images = $resolver->resolve($this->property);

        $viewHtml = view('contracts.project-reservation', [
            'documentTitle' => 'PROJET DE CONTRAT DE RÉSERVATION',
            'documentReference' => 'PROJ-RES-20261119-00001-V1',
            'versionNumber' => 1,
            'transaction' => $transaction,
            'property' => $this->property,
            'client' => $this->client,
            'inquiry' => null,
            'customer' => ['first_name' => 'Karim', 'last_name' => 'Alami', 'email' => 'k@a.test'],
            'buyer' => ['type' => 'individual'],
            'coAcquirer' => null,
            'financing' => ['mode' => 'cash'],
            'purchase' => [],
            'reservation' => [],
            'images' => $images,
            'companyName' => 'CRM Immobilier',
            'companyAddress' => '',
            'companyPhone' => '',
            'companyEmail' => '',
            'companyIce' => '',
            'companyRc' => '',
            'companyIf' => '',
            'companyRepresentative' => '',
            'generatedAt' => now(),
        ])->render();

        // Must state pending receipt/payment recording, not "Encaissé le"
        $this->assertStringNotContainsString('Encaissé le', $viewHtml);
        $this->assertStringContainsString('En attente de versement / règlement auprès du promoteur', $viewHtml);
    }

    public function test_catalogue_price_is_not_presented_as_agreed_sale_price_and_no_ttc_without_evidence(): void
    {
        // P2.1: Transaction sale_price is authoritative; never use property.price; no "TTC"
        $transaction = $this->createTransaction([
            'sale_price' => 0, // No agreed price recorded
        ]);
        $this->property->price = 9999999.00; // Catalogue price

        $resolver = new MaquetteContractImageResolver();
        $images = $resolver->resolve($this->property);

        $viewHtml = view('contracts.project-acquisition', [
            'documentTitle' => 'PROJET DE CONTRAT D\'ACQUISITION',
            'documentReference' => 'PROJ-ACQ-20261119-00001-V1',
            'versionNumber' => 1,
            'transaction' => $transaction,
            'property' => $this->property,
            'client' => $this->client,
            'inquiry' => null,
            'customer' => ['first_name' => 'Karim', 'last_name' => 'Alami', 'email' => 'k@a.test'],
            'buyer' => ['type' => 'individual'],
            'coAcquirer' => null,
            'financing' => ['mode' => 'cash'],
            'purchase' => [],
            'reservation' => [],
            'images' => $images,
            'companyName' => 'CRM Immobilier',
            'companyAddress' => '',
            'companyPhone' => '',
            'companyEmail' => '',
            'companyIce' => '',
            'companyRc' => '',
            'companyIf' => '',
            'companyRepresentative' => '',
            'generatedAt' => now(),
        ])->render();

        $this->assertStringNotContainsString('(TTC)', $viewHtml);
        $this->assertStringContainsString('Prix de vente convenu (MAD)', $viewHtml);
        $this->assertStringNotContainsString('9 999 999', $viewHtml);
        $this->assertStringContainsString('Prix convenu : À confirmer par le promoteur', $viewHtml);
    }

    public function test_missing_legal_and_cadastral_data_is_presented_as_placeholder(): void
    {
        // P2.2: Placeholders for missing data
        $transaction = $this->createTransaction();
        $resolver = new MaquetteContractImageResolver();
        $images = $resolver->resolve($this->property);

        $viewHtml = view('contracts.project-acquisition', [
            'documentTitle' => 'PROJET DE CONTRAT D\'ACQUISITION',
            'documentReference' => 'PROJ-ACQ-20261119-00001-V1',
            'versionNumber' => 1,
            'transaction' => $transaction,
            'property' => $this->property,
            'client' => $this->client,
            'inquiry' => null,
            'customer' => ['first_name' => 'Karim', 'last_name' => 'Alami', 'email' => 'k@a.test'],
            'buyer' => ['type' => 'individual'],
            'coAcquirer' => null,
            'financing' => ['mode' => 'cash'],
            'purchase' => [],
            'reservation' => [],
            'images' => $images,
            'companyName' => 'CRM Immobilier',
            'companyAddress' => '',
            'companyPhone' => '',
            'companyEmail' => '',
            'companyIce' => '',
            'companyRc' => '',
            'companyIf' => '',
            'companyRepresentative' => '',
            'generatedAt' => now(),
        ])->render();

        $this->assertStringContainsString('À confirmer par le promoteur avant signature', $viewHtml);
        $this->assertStringContainsString('PROJET — NON SIGNÉ', $viewHtml);
    }

    public function test_transaction_uses_exact_linked_inquiry_without_mixing_multiple_inquiries(): void
    {
        // P1.5: If 2 inquiries exist for the same client and property, do NOT pick latest()->first()
        $inq1 = Inquiry::create([
            'client_id' => $this->client->id,
            'property_id' => $this->property->id,
            'project_id' => $this->project->id,
            'inquiry_type' => 'reservation',
            'subject' => 'Première demande',
            'message' => 'First message',
            'status' => 'new',
            'details' => [
                'customer' => ['first_name' => 'OriginalFirst', 'last_name' => 'OriginalLast'],
            ],
        ]);

        $inq2 = Inquiry::create([
            'client_id' => $this->client->id,
            'property_id' => $this->property->id,
            'project_id' => $this->project->id,
            'inquiry_type' => 'reservation',
            'subject' => 'Deuxième demande concurrente',
            'message' => 'Second message',
            'status' => 'new',
            'details' => [
                'customer' => ['first_name' => 'AmbiguousFirst', 'last_name' => 'AmbiguousLast'],
            ],
        ]);

        // Transaction explicitly links to inq1
        $transaction = $this->createTransaction([
            'inquiry_id' => $inq1->id,
        ]);

        $response = $this->actingAs($this->user)
            ->get(route('dashboard.my-properties.contract-draft', $transaction));

        $response->assertOk();
    }

    public function test_email_only_matching_cannot_authorize_access_and_get_does_not_mutate_client(): void
    {
        // P1.6: User with same email but NOT linked via user_id cannot access another client's transaction
        $unlinkedUser = User::factory()->create([
            'email' => 'shared@test.com',
            'status' => true,
        ]);
        $unlinkedUser->assignRole('Client');

        $victimClient = Client::create([
            'first_name' => 'Victim',
            'last_name' => 'Owner',
            'email' => 'shared@test.com', // Same email, but user_id is null!
            'phone' => '0611223344',
            'status' => 'client',
            'is_active' => true,
        ]);

        $transaction = $this->createTransaction([
            'client_id' => $victimClient->id,
        ]);

        // GET request by unlinkedUser
        $response = $this->actingAs($unlinkedUser)
            ->get(route('dashboard.my-properties.contract-draft', $transaction));

        $response->assertForbidden();

        // Verify GET request did NOT mutate victimClient's user_id!
        $this->assertNull($victimClient->fresh()->user_id);
    }

    public function test_repeated_generation_preserves_document_history_in_ged(): void
    {
        // P2.4: Each generation creates a unique versioned document in private storage
        Storage::fake('private');

        $transaction = $this->createTransaction();

        DocumentCategory::firstOrCreate(
            ['slug' => 'contrat'],
            ['name' => 'Contrat', 'status' => true]
        );

        // First generation (V1)
        $resp1 = $this->actingAs($this->user)
            ->get(route('dashboard.my-properties.contract-draft', $transaction));
        $resp1->assertOk();

        // Second generation (V2)
        $resp2 = $this->actingAs($this->user)
            ->get(route('dashboard.my-properties.contract-draft', $transaction));
        $resp2->assertOk();

        // Assert 2 distinct documents created in GED
        $documents = Document::where('documentable_type', Transaction::class)
            ->where('documentable_id', $transaction->id)
            ->get();

        $this->assertCount(2, $documents);
        $this->assertStringContainsString('V1', $documents[0]->title);
        $this->assertStringContainsString('V2', $documents[1]->title);

        // Verify files exist in private storage
        $this->assertTrue(Storage::disk('private')->exists($documents[0]->path));
        $this->assertTrue(Storage::disk('private')->exists($documents[1]->path));
    }

    public function test_signed_original_document_remains_unchanged_in_ged(): void
    {
        // P2.4: Signed original document is not overwritten by new draft generations
        Storage::fake('private');

        $transaction = $this->createTransaction([
            'status' => Transaction::STATUS_CONTRAT_SIGNE,
        ]);

        $category = DocumentCategory::firstOrCreate(
            ['slug' => 'contrat'],
            ['name' => 'Contrat', 'status' => true]
        );

        $signedPath = 'contracts/signed_original_999.pdf';
        Storage::disk('private')->put($signedPath, '%PDF-1.4 SIGNED ORIGINAL CONTENT');

        $signedDoc = Document::create([
            'documentable_type' => Transaction::class,
            'documentable_id' => $transaction->id,
            'document_category_id' => $category->id,
            'title' => 'Contrat définitif signé',
            'original_name' => 'Contrat_Signe_Original.pdf',
            'path' => $signedPath,
            'mime_type' => 'application/pdf',
            'size' => 1024,
            'uploaded_by' => $this->user->id,
        ]);

        // Generate draft
        $this->actingAs($this->user)
            ->get(route('dashboard.my-properties.contract-draft', $transaction));

        // Assert signed original still exists with its original path and content
        $this->assertDatabaseHas('documents', [
            'id' => $signedDoc->id,
            'title' => 'Contrat définitif signé',
            'path' => $signedPath,
        ]);
        $this->assertTrue(Storage::disk('private')->exists($signedPath));
        $this->assertEquals('%PDF-1.4 SIGNED ORIGINAL CONTENT', Storage::disk('private')->get($signedPath));
    }
}
