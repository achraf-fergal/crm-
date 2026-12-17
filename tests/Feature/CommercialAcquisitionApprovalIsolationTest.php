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

class CommercialAcquisitionApprovalIsolationTest extends TestCase
{
    use RefreshDatabase;

    protected User $commercialUser;
    protected User $clientUser;
    protected Client $client;
    protected Property $property;
    protected Property $propertyB;
    protected Project $project;
    protected PropertyStatus $availableStatus;
    protected PropertyStatus $reservedStatus;

    protected function setUp(): void
    {
        parent::setUp();

        // Créer les rôles et permissions
        $roleCommercial = Role::firstOrCreate(['name' => 'Commercial']);
        Role::firstOrCreate(['name' => 'Client']);
        Role::firstOrCreate(['name' => 'Super Administrateur']);

        Permission::firstOrCreate(['name' => 'inquiries.view']);
        Permission::firstOrCreate(['name' => 'inquiries.edit']);
        $roleCommercial->givePermissionTo(['inquiries.view', 'inquiries.edit']);

        // Utilisateur commercial
        $this->commercialUser = User::factory()->create([
            'name' => 'Commercial Testeur',
            'email' => 'commercial@example.com',
            'status' => true,
            'email_verified_at' => now(),
        ]);
        $this->commercialUser->assignRole('Commercial');

        // Utilisateur client
        $this->clientUser = User::factory()->create([
            'name' => 'Client Testeur',
            'email' => 'client@example.com',
            'status' => true,
            'email_verified_at' => now(),
        ]);
        $this->clientUser->assignRole('Client');

        $this->client = Client::create([
            'first_name' => 'Mehdi',
            'last_name' => 'Benjelloun',
            'email' => $this->clientUser->email,
            'phone' => '0661000001',
            'city' => 'Casablanca',
            'budget' => 2000000,
            'status' => 'client',
            'is_active' => true,
            'source' => 'Maquette',
        ]);
        $this->client->user()->associate($this->clientUser);
        $this->client->save();

        // Projet et phase
        $this->project = Project::create([
            'reference' => 'PRJ-MOUZ',
            'label' => 'Résidence Mouzoune Test',
            'opening_date' => '2026-01-01',
            'address' => 'Boulevard Moulay Youssef',
            'city' => 'Casablanca',
            'status' => true,
        ]);
        $this->project->agents()->attach($this->commercialUser->id);

        $phase = Phase::create([
            'project_id' => $this->project->id,
            'reference' => 'PH-01',
            'name' => 'Phase 1',
            'status' => true,
        ]);

        $type = PropertyType::firstOrCreate(['name' => 'F4'], ['slug' => 'f4', 'code' => 'F4']);
        $this->availableStatus = PropertyStatus::firstOrCreate(['code' => 'available'], ['name' => 'Disponible']);
        $this->reservedStatus = PropertyStatus::firstOrCreate(['code' => 'reserved'], ['name' => 'Réservé']);

        // Biens de test
        $this->property = Property::create([
            'phase_id' => $phase->id,
            'property_type_id' => $type->id,
            'property_status_id' => $this->availableStatus->id,
            'reference' => 'I1A02',
            'maquette_reference' => 'I1A02',
            'title' => 'Appartement I1A02',
            'surface' => 105.50,
            'price' => 1200000.00,
            'is_published' => true,
        ]);

        $this->propertyB = Property::create([
            'phase_id' => $phase->id,
            'property_type_id' => $type->id,
            'property_status_id' => $this->availableStatus->id,
            'reference' => 'I1A03',
            'maquette_reference' => 'I1A03',
            'title' => 'Appartement I1A03',
            'surface' => 110.00,
            'price' => 1400000.00,
            'is_published' => true,
        ]);
    }

    protected function createAcquisitionInquiry(array $overrides = []): Inquiry
    {
        return Inquiry::create(array_merge([
            'client_id' => $this->client->id,
            'property_id' => $this->property->id,
            'project_id' => $this->project->id,
            'inquiry_type' => 'purchase',
            'subject' => "Demande d'achat - " . ($overrides['reference'] ?? 'I1A02'),
            'message' => 'Demande de test isolation',
            'status' => 'new',
            'details' => [
                'source' => 'Maquette',
                'customer' => [
                    'first_name' => $this->client->first_name,
                    'last_name' => $this->client->last_name,
                    'phone' => $this->client->phone,
                    'email' => $this->client->email,
                ],
                'financing' => [
                    'estimated_budget' => 1200000,
                ],
                'commercial_validation' => null,
            ],
        ], $overrides));
    }

    /**
     * Scénarios 1, 2, 3 : Un client soumet 2 demandes d'achat pour le même bien avec prix, dates et heures distincts.
     */
    public function test_scenarios_01_to_03_client_submits_two_inquiries_with_different_prices_dates_and_times(): void
    {
        $inquiry1 = $this->createAcquisitionInquiry([
            'preferred_date' => '2026-12-01',
            'preferred_time' => '10:00:00',
            'details' => [
                'financing' => ['estimated_budget' => 1150000],
            ],
        ]);

        $inquiry2 = $this->createAcquisitionInquiry([
            'preferred_date' => '2026-12-05',
            'preferred_time' => '15:30:00',
            'details' => [
                'financing' => ['estimated_budget' => 1250000],
            ],
        ]);

        $this->assertEquals($inquiry1->client_id, $inquiry2->client_id);
        $this->assertEquals($inquiry1->property_id, $inquiry2->property_id);
        $this->assertNotEquals($inquiry1->id, $inquiry2->id);

        // Différence de prix/budget
        $this->assertEquals(1150000, data_get($inquiry1->details, 'financing.estimated_budget'));
        $this->assertEquals(1250000, data_get($inquiry2->details, 'financing.estimated_budget'));

        // Différence de dates et heures
        $this->assertEquals('2026-12-01', $inquiry1->preferred_date->format('Y-m-d'));
        $this->assertEquals('2026-12-05', $inquiry2->preferred_date->format('Y-m-d'));
        $this->assertEquals('10:00:00', $inquiry1->preferred_time);
        $this->assertEquals('15:30:00', $inquiry2->preferred_time);
    }

    /**
     * Scénarios 4, 5, 6, 7 : Le commercial approuve uniquement la première.
     * Exactement 1 transaction est créée, inquiry_id pointe sur la 1ère, seule la 1ère reçoit les métadonnées.
     */
    public function test_scenarios_04_to_07_commercial_approves_first_creating_isolated_transaction_and_metadata(): void
    {
        $inquiry1 = $this->createAcquisitionInquiry();
        $inquiry2 = $this->createAcquisitionInquiry();

        $response = $this->actingAs($this->commercialUser)
            ->post(route('commercial.acquisitions.approve', $inquiry1), [
                'sale_price' => 1150000,
                'reservation_amount' => 50000,
                'notes' => 'Accord pour première offre',
            ]);

        $response->assertSessionHas('success');

        // Exactement 1 transaction créée au total
        $this->assertEquals(1, Transaction::count());

        $tx = Transaction::first();
        $this->assertEquals($inquiry1->id, $tx->inquiry_id);
        $this->assertEquals($this->client->id, $tx->client_id);
        $this->assertEquals($this->property->id, $tx->property_id);
        $this->assertEquals(1150000, (float) $tx->sale_price);
        $this->assertEquals(50000, (float) $tx->reservation_amount);
        $this->assertEquals(Transaction::STATUS_RESERVATION, $tx->status);
        $this->assertNull($tx->contract_signed_at); // Ne fabrique pas de fausse date de signature

        // La première demande reçoit ses métadonnées
        $inquiry1->refresh();
        $this->assertEquals('converted', $inquiry1->status);
        $this->assertEquals('approved', data_get($inquiry1->details, 'commercial_validation.status'));
        $this->assertEquals($tx->id, data_get($inquiry1->details, 'commercial_validation.transaction_id'));
        $this->assertEquals($tx->reference, data_get($inquiry1->details, 'commercial_validation.transaction_reference'));
        $this->assertEquals(1150000, data_get($inquiry1->details, 'commercial_validation.sale_price'));
        $this->assertEquals(50000, data_get($inquiry1->details, 'commercial_validation.reservation_amount'));

        // Le bien est marqué réservé
        $this->property->refresh();
        $this->assertEquals($this->reservedStatus->id, $this->property->property_status_id);
    }

    /**
     * Scénarios 8, 9, 10 : La deuxième demande reste en attente (pending),
     * n'affiche pas la transaction de la première et n'hérite pas de son prix ou décision.
     */
    public function test_scenarios_08_to_10_second_inquiry_remains_pending_without_tx_or_inherited_decision(): void
    {
        $inquiry1 = $this->createAcquisitionInquiry();
        $inquiry2 = $this->createAcquisitionInquiry();

        // Approuver la 1ère
        $this->actingAs($this->commercialUser)
            ->post(route('commercial.acquisitions.approve', $inquiry1), [
                'sale_price' => 1150000,
                'reservation_amount' => 50000,
            ]);

        $inquiry2->refresh();

        // La 2ème reste intacte
        $this->assertEquals('new', $inquiry2->status);
        $this->assertNull(data_get($inquiry2->details, 'commercial_validation'));

        // Vérification dans l'affichage du tableau commercial
        $response = $this->actingAs($this->commercialUser)
            ->get(route('commercial.acquisitions.index', ['tab' => 'pending']));

        $response->assertOk();
        $responseInquiries = $response->viewData('inquiries');
        $item2 = $responseInquiries->getCollection()->firstWhere('id', $inquiry2->id);

        $this->assertNotNull($item2);
        $this->assertNull($item2->eligible_transaction, 'La deuxième demande ne doit pas hériter de la transaction de la première.');

        // Vérifier que la vue ne classe pas la 2ème comme approuvée
        $response->assertSee($inquiry2->reference);
        $response->assertSee("modalApprove{$inquiry2->id}"); // Bouton d'approbation toujours disponible pour la 2ème
    }

    /**
     * Scénarios 11, 12 : Le commercial ne peut pas approuver la 2ème tant que la 1ère détient
     * une transaction active pour le même bien, et la 2ème reste inchangée après le rejet du conflit.
     */
    public function test_scenarios_11_and_12_conflict_prevents_approving_second_while_first_is_active(): void
    {
        $inquiry1 = $this->createAcquisitionInquiry();
        $inquiry2 = $this->createAcquisitionInquiry();

        // Approuver la 1ère
        $this->actingAs($this->commercialUser)
            ->post(route('commercial.acquisitions.approve', $inquiry1), ['sale_price' => 1150000]);

        $txCountBefore = Transaction::count();

        // Tenter d'approuver la 2ème
        $response = $this->actingAs($this->commercialUser)
            ->post(route('commercial.acquisitions.approve', $inquiry2), ['sale_price' => 1250000]);

        $response->assertSessionHas('error');
        $this->assertStringContainsString('fait déjà l\'objet d\'une opération commerciale active', session('error'));

        // Aucune transaction supplémentaire créée
        $this->assertEquals($txCountBefore, Transaction::count());

        // La 2ème demande reste strictement inchangée
        $inquiry2->refresh();
        $this->assertEquals('new', $inquiry2->status);
        $this->assertNull(data_get($inquiry2->details, 'commercial_validation'));
    }

    /**
     * Scénario 13 : L'annulation de la première transaction permet ensuite d'approuver la 2ème indépendamment.
     */
    public function test_scenario_13_cancelling_first_transaction_allows_second_to_be_approved(): void
    {
        $inquiry1 = $this->createAcquisitionInquiry();
        $inquiry2 = $this->createAcquisitionInquiry();

        $this->actingAs($this->commercialUser)
            ->post(route('commercial.acquisitions.approve', $inquiry1), ['sale_price' => 1150000]);

        $tx1 = Transaction::where('inquiry_id', $inquiry1->id)->first();
        $this->assertNotNull($tx1);

        // Annuler la première transaction
        $tx1->update(['status' => Transaction::STATUS_ANNULE]);
        app(\App\Services\TransactionPropertyStatusSynchronizer::class)->synchronize(
            $tx1,
            $this->property->id,
            Transaction::STATUS_RESERVATION,
            $this->commercialUser->id,
            '127.0.0.1'
        );

        // Maintenant, la 2ème peut être approuvée avec ses propres termes
        $response = $this->actingAs($this->commercialUser)
            ->post(route('commercial.acquisitions.approve', $inquiry2), [
                'sale_price' => 1250000,
                'reservation_amount' => 60000,
                'notes' => 'Validation de la seconde offre après annulation',
            ]);

        $response->assertSessionHas('success');

        $inquiry2->refresh();
        $this->assertEquals('converted', $inquiry2->status);
        $this->assertEquals('approved', data_get($inquiry2->details, 'commercial_validation.status'));

        $tx2 = Transaction::where('inquiry_id', $inquiry2->id)->first();
        $this->assertNotNull($tx2);
        $this->assertNotEquals($tx1->id, $tx2->id);
        $this->assertEquals(1250000, (float) $tx2->sale_price);
        $this->assertEquals(60000, (float) $tx2->reservation_amount);
    }

    /**
     * Scénario 14 : Le même client peut faire approuver indépendamment des demandes sur des biens différents.
     */
    public function test_scenario_14_same_client_can_approve_inquiries_on_different_properties(): void
    {
        $inquiryPropA = $this->createAcquisitionInquiry(['property_id' => $this->property->id]);
        $inquiryPropB = $this->createAcquisitionInquiry(['property_id' => $this->propertyB->id]);

        // Approuver la première sur Bien A
        $resA = $this->actingAs($this->commercialUser)
            ->post(route('commercial.acquisitions.approve', $inquiryPropA), ['sale_price' => 1200000]);
        $resA->assertSessionHas('success');

        // Approuver la deuxième sur Bien B
        $resB = $this->actingAs($this->commercialUser)
            ->post(route('commercial.acquisitions.approve', $inquiryPropB), ['sale_price' => 1400000]);
        $resB->assertSessionHas('success');

        $inquiryPropA->refresh();
        $inquiryPropB->refresh();

        $this->assertEquals('converted', $inquiryPropA->status);
        $this->assertEquals('converted', $inquiryPropB->status);

        $txA = Transaction::where('inquiry_id', $inquiryPropA->id)->first();
        $txB = Transaction::where('inquiry_id', $inquiryPropB->id)->first();

        $this->assertNotNull($txA);
        $this->assertNotNull($txB);
        $this->assertNotEquals($txA->id, $txB->id);
        $this->assertEquals($this->property->id, $txA->property_id);
        $this->assertEquals($this->propertyB->id, $txB->property_id);
    }

    public function test_approval_uses_property_id_when_two_projects_share_the_same_reference(): void
    {
        $otherProject = Project::factory()->create([
            'reference' => 'PRJ-MOUZ-DUPLICATE',
            'label' => 'Second project with reused CRM reference',
            'status' => true,
        ]);
        $otherProject->agents()->attach($this->commercialUser->id);
        $otherPhase = Phase::factory()->create(['project_id' => $otherProject->id, 'status' => true]);
        $propertyInOtherProject = Property::create([
            'phase_id' => $otherPhase->id,
            'property_type_id' => $this->property->property_type_id,
            'property_status_id' => $this->availableStatus->id,
            'reference' => $this->property->reference,
            'maquette_reference' => 'EXT-OTHER-PROJECT-01',
            'title' => 'Same reference, different project',
            'surface' => 105.50,
            'price' => 1200000.00,
            'is_published' => true,
        ]);

        $inquiryA = $this->createAcquisitionInquiry();
        $inquiryB = $this->createAcquisitionInquiry([
            'property_id' => $propertyInOtherProject->id,
            'project_id' => $otherProject->id,
            'reference' => $propertyInOtherProject->reference,
        ]);

        $this->actingAs($this->commercialUser)
            ->post(route('commercial.acquisitions.approve', $inquiryA), ['sale_price' => 1200000])
            ->assertSessionHas('success');
        $this->actingAs($this->commercialUser)
            ->post(route('commercial.acquisitions.approve', $inquiryB), ['sale_price' => 1200000])
            ->assertSessionHas('success');

        $transactionA = Transaction::where('inquiry_id', $inquiryA->id)->firstOrFail();
        $transactionB = Transaction::where('inquiry_id', $inquiryB->id)->firstOrFail();
        $this->assertSame($this->property->id, (int) $transactionA->property_id);
        $this->assertSame($propertyInOtherProject->id, (int) $transactionB->property_id);
        $this->assertSame($this->project->id, (int) $inquiryA->fresh()->project_id);
        $this->assertSame($otherProject->id, (int) $inquiryB->fresh()->project_id);
    }

    /**
     * Scénario 15 : Deux réservations pour le même bien par des clients différents ne fusionnent pas.
     */
    public function test_scenario_15_two_clients_for_same_property_do_not_merge(): void
    {
        $otherClientUser = User::factory()->create(['status' => true, 'email_verified_at' => now()]);
        $otherClientUser->assignRole('Client');
        $otherClient = Client::create([
            'first_name' => 'Fatima',
            'last_name' => 'Zahra',
            'email' => $otherClientUser->email,
            'phone' => '0662000002',
            'status' => 'client',
        ]);
        $otherClient->user()->associate($otherClientUser);
        $otherClient->save();

        $inquiry1 = $this->createAcquisitionInquiry([
            'client_id' => $this->client->id,
            'inquiry_type' => 'reservation',
        ]);

        $inquiry2 = $this->createAcquisitionInquiry([
            'client_id' => $otherClient->id,
            'inquiry_type' => 'reservation',
        ]);

        // Valider la première
        $this->actingAs($this->commercialUser)
            ->post(route('commercial.acquisitions.approve', $inquiry1), [
                'sale_price' => 1200000,
                'reservation_amount' => 50000,
            ]);

        // La validation de la 2ème doit être rejetée pour conflit de bien
        $res2 = $this->actingAs($this->commercialUser)
            ->post(route('commercial.acquisitions.approve', $inquiry2), [
                'sale_price' => 1220000,
                'reservation_amount' => 60000,
            ]);

        $res2->assertSessionHas('error');

        $inquiry2->refresh();
        $this->assertEquals('new', $inquiry2->status);
        $this->assertEquals($otherClient->id, $inquiry2->client_id);
        $this->assertNull(data_get($inquiry2->details, 'commercial_validation'));
    }

    /**
     * Scénario 16 : Approbation répétée (POST idempotent) pour la même demande.
     * Ne recrée pas de transaction et n'écrase pas les termes initiaux.
     */
    public function test_scenario_16_repeated_approval_post_is_idempotent_and_does_not_duplicate_or_overwrite(): void
    {
        $inquiry = $this->createAcquisitionInquiry();

        // 1ère approbation
        $this->actingAs($this->commercialUser)
            ->post(route('commercial.acquisitions.approve', $inquiry), [
                'sale_price' => 1100000,
                'reservation_amount' => 40000,
                'notes' => 'Termes initiaux originaux',
            ]);

        $tx = Transaction::where('inquiry_id', $inquiry->id)->first();
        $this->assertNotNull($tx);
        $txRef = $tx->reference;

        // 2ème approbation avec valeurs modifiées
        $repeatResponse = $this->actingAs($this->commercialUser)
            ->post(route('commercial.acquisitions.approve', $inquiry), [
                'sale_price' => 9999999,
                'reservation_amount' => 88888,
                'notes' => 'Tentative écrasement non autorisée',
            ]);

        $repeatResponse->assertSessionHas('success');
        $this->assertEquals(1, Transaction::count());

        $tx->refresh();
        $this->assertEquals($txRef, $tx->reference);
        $this->assertEquals(1100000, (float) $tx->sale_price, 'Le prix initial doit rester inchangé');
        $this->assertEquals(40000, (float) $tx->reservation_amount, 'Le montant de réservation initial doit rester inchangé');
        $this->assertStringNotContainsString('Tentative écrasement', (string) $tx->notes);
    }

    /**
     * Scénario 17 : Rejeter une demande ne modifie aucune autre demande.
     */
    public function test_scenario_17_rejecting_one_inquiry_does_not_modify_another_inquiry(): void
    {
        $inquiry1 = $this->createAcquisitionInquiry();
        $inquiry2 = $this->createAcquisitionInquiry();

        $response = $this->actingAs($this->commercialUser)
            ->post(route('commercial.acquisitions.reject', $inquiry1), [
                'rejection_reason' => 'Capacité financière insuffisante',
            ]);

        $response->assertSessionHas('success');

        $inquiry1->refresh();
        $inquiry2->refresh();

        $this->assertEquals('cancelled', $inquiry1->status);
        $this->assertEquals('rejected', data_get($inquiry1->details, 'commercial_validation.status'));
        $this->assertEquals('Capacité financière insuffisante', data_get($inquiry1->details, 'commercial_validation.reason'));

        // La deuxième demande reste absolument intouchée
        $this->assertEquals('new', $inquiry2->status);
        $this->assertNull(data_get($inquiry2->details, 'commercial_validation'));
    }

    /**
     * Scénario 18 : Rejeter une demande ne libère pas un bien protégé par une autre transaction active.
     */
    public function test_scenario_18_rejecting_one_inquiry_does_not_release_property_with_active_transaction(): void
    {
        $inquiry1 = $this->createAcquisitionInquiry();
        $inquiry2 = $this->createAcquisitionInquiry();

        // Approuver la 1ère (ce qui réserve le bien et crée la transaction)
        $this->actingAs($this->commercialUser)
            ->post(route('commercial.acquisitions.approve', $inquiry1), ['sale_price' => 1200000]);

        $this->property->refresh();
        $this->assertEquals($this->reservedStatus->id, $this->property->property_status_id);

        // Rejeter la 2ème avec demande de libération release_property = 1
        $this->actingAs($this->commercialUser)
            ->post(route('commercial.acquisitions.reject', $inquiry2), [
                'rejection_reason' => 'Offre refusée',
                'release_property' => 1,
            ]);

        // Le bien DOIT rester réservé car inquiry1 détient une transaction active !
        $this->property->refresh();
        $this->assertEquals($this->reservedStatus->id, $this->property->property_status_id, 'Le bien ne doit pas être libéré car une transaction active existe.');
    }

    /**
     * Scénario 19 : Les références de transactions et prix restent strictement indépendants dans le tableau.
     */
    public function test_scenario_19_exact_transaction_references_and_prices_remain_independent_in_table(): void
    {
        $inquiryA = $this->createAcquisitionInquiry([
            'property_id' => $this->property->id,
            'details' => ['financing' => ['estimated_budget' => 1100000]],
        ]);
        $inquiryB = $this->createAcquisitionInquiry([
            'property_id' => $this->propertyB->id,
            'details' => ['financing' => ['estimated_budget' => 1400000]],
        ]);

        $this->actingAs($this->commercialUser)
            ->post(route('commercial.acquisitions.approve', $inquiryA), ['sale_price' => 1100000]);
        $this->actingAs($this->commercialUser)
            ->post(route('commercial.acquisitions.approve', $inquiryB), ['sale_price' => 1400000]);

        $inquiryA->refresh();
        $inquiryB->refresh();

        $txA = Transaction::where('inquiry_id', $inquiryA->id)->first();
        $txB = Transaction::where('inquiry_id', $inquiryB->id)->first();

        $this->assertNotEquals($txA->reference, $txB->reference);

        $response = $this->actingAs($this->commercialUser)
            ->get(route('commercial.acquisitions.index', ['tab' => 'approved']));

        $response->assertOk();
        $response->assertSee($txA->reference);
        $response->assertSee($txB->reference);
    }

    /**
     * Scénario 20 : Deux approbations concurrentes ne peuvent pas créer 2 transactions actives pour le même bien.
     */
    public function test_scenario_20_concurrent_approvals_cannot_create_two_active_transactions_for_same_property(): void
    {
        $inquiry1 = $this->createAcquisitionInquiry();
        $inquiry2 = $this->createAcquisitionInquiry();

        // 1ère approbation réussit
        $res1 = $this->actingAs($this->commercialUser)
            ->post(route('commercial.acquisitions.approve', $inquiry1), ['sale_price' => 1200000]);
        $res1->assertSessionHas('success');

        // 2ème tentative immédiate échoue
        $res2 = $this->actingAs($this->commercialUser)
            ->post(route('commercial.acquisitions.approve', $inquiry2), ['sale_price' => 1200000]);
        $res2->assertSessionHas('error');

        // Une seule transaction active sur ce bien
        $activeCount = Transaction::where('property_id', $this->property->id)
            ->whereIn('status', [
                Transaction::STATUS_RESERVATION,
                Transaction::STATUS_CONTRAT_SIGNE,
                Transaction::STATUS_PAIEMENT,
                Transaction::STATUS_VENDU,
            ])
            ->count();

        $this->assertEquals(1, $activeCount);
    }

    /**
     * Scénario 21 : Si un client a soumis plusieurs demandes (achat ou réservation) sur le même bien,
     * et que le commercial en valide une, le bouton 'Télécharger le projet de contrat' s'affiche bien
     * pour le client sur son tableau de bord, même si l'autre demande est refusée ou restée sans réponse.
     */
    public function test_scenario_21_client_sees_contract_draft_button_when_one_inquiry_approved_even_if_other_rejected_or_pending(): void
    {
        // 1. Demande d'achat (qui sera refusée ou restée en attente)
        $inquiryPurchase = $this->createAcquisitionInquiry([
            'inquiry_type' => 'purchase',
            'subject' => 'Offre achat comptant',
            'details' => [
                'account' => ['user_id' => $this->clientUser->id],
                'financing' => ['estimated_budget' => 1100000],
            ],
        ]);

        // 2. Demande de réservation (qui sera acceptée par le commercial)
        $inquiryReservation = $this->createAcquisitionInquiry([
            'inquiry_type' => 'reservation',
            'subject' => 'Offre réservation officielle',
            'details' => [
                'account' => ['user_id' => $this->clientUser->id],
                'reservation' => ['amount' => 50000],
            ],
        ]);

        // Le commercial valide la réservation
        $this->actingAs($this->commercialUser)
            ->post(route('commercial.acquisitions.approve', $inquiryReservation), [
                'sale_price' => 1200000,
                'reservation_amount' => 50000,
            ]);

        // Le commercial refuse la demande d'achat
        $this->actingAs($this->commercialUser)
            ->post(route('commercial.acquisitions.reject', $inquiryPurchase), [
                'rejection_reason' => 'Offre inférieure acceptée sur la réservation',
            ]);

        // Le client consulte son tableau de bord "Mes biens"
        $response = $this->actingAs($this->clientUser)
            ->get(route('dashboard.my-properties'));

        $response->assertOk();
        // Le bouton de téléchargement du projet de contrat doit impérativement être affiché pour le client
        $response->assertSee('Télécharger le projet de contrat');

        // Même si le client filtre par l'onglet "Achats" (où se trouve la demande refusée) :
        $responsePurchaseTab = $this->actingAs($this->clientUser)
            ->get(route('dashboard.my-properties', ['type' => 'purchase']));

        $responsePurchaseTab->assertOk();
        $responsePurchaseTab->assertSee('Télécharger le projet de contrat');
    }
}
