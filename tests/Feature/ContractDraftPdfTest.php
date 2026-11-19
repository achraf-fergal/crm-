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

    protected function setUp(): void
    {
        parent::setUp();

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
        // 1. Inquiry avec transaction éligible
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

    public function test_inquiry_without_transaction_can_generate_contract_draft_pdf(): void
    {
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
                'account' => ['user_id' => $this->user->id],
                'customer' => [
                    'first_name' => 'Jane',
                    'last_name' => 'Client',
                    'email' => 'client@test.com',
                    'phone' => '0612345678',
                    'city' => 'Casablanca',
                    'address' => '123 Boulevard d\'Anfa',
                ],
                'financing' => [
                    'mode' => 'cash',
                    'estimated_budget' => 950000,
                ],
            ],
        ]);

        $response = $this->actingAs($this->user)
            ->get(route('dashboard.my-properties.inquiry-contract-draft', $inquiry));

        $response->assertOk();
        $this->assertEquals('application/pdf', $response->headers->get('Content-Type'));
        $this->assertStringContainsString('Projet_Acquisition_', (string) $response->headers->get('Content-Disposition'));
    }

    public function test_inquiry_without_transaction_shows_contract_draft_button_on_dashboard(): void
    {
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
        $response->assertSee('Télécharger le projet de contrat');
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
}
