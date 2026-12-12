<?php

namespace Tests\Feature;

use App\Models\Phase;
use App\Models\Project;
use App\Models\Property;
use App\Models\PropertyAttribute;
use App\Models\PropertyAttributeValue;
use App\Models\PropertyStatus;
use App\Models\PropertyType;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class PropertyXlsxImportTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private Project $project;

    private Phase $phase;

    private PropertyType $propertyType;

    private PropertyStatus $availableStatus;

    protected function setUp(): void
    {
        parent::setUp();

        $role = Role::firstOrCreate(['name' => 'Property Import Test Admin']);
        Permission::firstOrCreate(['name' => 'properties.view']);
        Permission::firstOrCreate(['name' => 'properties.create']);
        Permission::firstOrCreate(['name' => 'properties.edit']);
        $role->givePermissionTo(['properties.view', 'properties.create', 'properties.edit']);

        $this->availableStatus = PropertyStatus::factory()->available()->create();
        $this->propertyType = PropertyType::factory()->create(['name' => 'Appartement', 'status' => true]);
        $this->project = Project::factory()->create([
            'label' => 'Résidence Atlas',
            'reference' => 'ATLAS-001',
            'status' => true,
            'is_published' => true,
        ]);
        $this->phase = Phase::factory()->create([
            'project_id' => $this->project->id,
            'name' => 'Phase 1',
            'reference' => 'PHASE-001',
            'status' => true,
            'is_published' => true,
        ]);

        $this->admin = User::factory()->create(['status' => true]);
        $this->admin->assignRole($role);
        $this->project->agents()->attach($this->admin);
    }

    public function test_admin_can_import_a_genuine_xlsx_workbook(): void
    {
        $file = $this->workbookUpload($this->headers(), [[
            123, 'Appartement Excel', 'Description Excel', 'Résidence Atlas', 'Phase 1', 'Appartement', 'available', 85.5, 1500000.75,
        ]], formats: ['A2' => '00000']);

        $response = $this->actingAs($this->admin)->post(route('properties.import'), ['file' => $file]);

        $response->assertRedirect(route('properties.index'))
            ->assertSessionHas('success')
            ->assertSessionHas('import_summary', ['imported' => 1, 'failed' => 0]);
        $this->assertDatabaseHas('properties', [
            'reference' => '00123',
            'title' => 'Appartement Excel',
            'phase_id' => $this->phase->id,
            'property_type_id' => $this->propertyType->id,
            'property_status_id' => $this->availableStatus->id,
            'surface' => '85.50',
            'price' => '1500000.75',
        ]);
    }

    public function test_xlsx_import_supports_reordered_columns_and_formatted_extra_columns(): void
    {
        $headers = ['Prix', 'Colonne libre', 'Type', 'Projet', 'Référence', 'Surface', 'Tranche', 'Titre', 'Statut', 'Description'];
        $rows = [[750000, 'extra sample', 'Appartement', 'ATLAS-001', 'REORDER-01', 72, 'PHASE-001', 'Bien réordonné', 'Disponible', 'Texte']];
        $file = $this->workbookUpload($headers, $rows, formats: ['N1:N20' => '0.00']);

        $this->actingAs($this->admin)->post(route('properties.import'), ['file' => $file])
            ->assertRedirect(route('properties.index'))
            ->assertSessionHas('import_summary', ['imported' => 0, 'failed' => 0])
            ->assertSessionHas('pending_attribute_summary');
        $this->assertDatabaseMissing('properties', ['reference' => 'REORDER-01']);
        $this->assertDatabaseHas('property_attributes', ['column_name' => 'Colonne libre', 'status' => 'pending_review', 'is_active' => 0]);
    }

    public function test_approved_attribute_alias_is_imported_through_the_shared_typed_value_service(): void
    {
        PropertyAttribute::create([
            'column_key' => 'bedroom_count', 'column_name' => 'Bedroom count',
            'description' => 'Nombre de chambres.', 'aliases' => ['Chambres'], 'data_type' => 'integer',
            'is_active' => true, 'is_filterable' => true, 'is_semantic' => false,
            'is_chatbot_visible' => true, 'status' => 'approved',
        ]);
        $headers = [...$this->headers(), 'Chambres'];
        $values = ['EXTRA-01', 'Bien avec chambres', '', 'ATLAS-001', 'PHASE-001', 'Appartement', '', 72, 750000, 3];
        $file = $this->workbookUpload($headers, [$values]);

        $this->actingAs($this->admin)->post(route('properties.import'), ['file' => $file])
            ->assertRedirect(route('properties.index'))
            ->assertSessionHas('import_summary', ['imported' => 1, 'failed' => 0]);

        $property = Property::where('reference', 'EXTRA-01')->firstOrFail();
        $this->assertDatabaseHas('property_attribute_values', [
            'property_id' => $property->id,
            'attribute_key' => 'bedroom_count',
            'value_integer' => 3,
            'source_header' => 'Chambres',
        ]);
        $this->assertSame(1, PropertyAttributeValue::where('property_id', $property->id)->count());

        $updateFile = $this->workbookUpload(
            [...$this->headers(), 'Chambres'],
            [['EXTRA-01', 'Bien mis à jour', '', 'ATLAS-001', 'PHASE-001', 'Appartement', 'unknown protected status', 74, 760000, 4]],
        );
        $this->actingAs($this->admin)->post(route('properties.import'), ['file' => $updateFile, 'mode' => 'update'])
            ->assertSessionHas('import_summary', ['imported' => 1, 'failed' => 0]);
        $this->assertDatabaseHas('properties', [
            'id' => $property->id, 'title' => 'Bien mis à jour', 'property_status_id' => $this->availableStatus->id,
        ]);
        $this->assertSame(1, PropertyAttributeValue::where('property_id', $property->id)->count());
    }

    public function test_invalid_dynamic_import_values_report_the_excel_row_and_source_column(): void
    {
        PropertyAttribute::create([
            'column_key' => 'bedroom_count', 'column_name' => 'Bedroom count',
            'aliases' => ['Chambres'], 'data_type' => 'integer', 'is_active' => true,
            'is_filterable' => true, 'is_semantic' => false, 'is_chatbot_visible' => true, 'status' => 'approved',
        ]);
        $file = $this->workbookUpload(
            [...$this->headers(), 'Chambres'],
            [['INVALID-ATTR', 'Bien', '', 'ATLAS-001', 'PHASE-001', 'Appartement', '', 72, 750000, 'trois']],
            headerRow: 5,
        );

        $this->actingAs($this->admin)->post(route('properties.import'), ['file' => $file])
            ->assertSessionHas('import_summary', ['imported' => 0, 'failed' => 1]);
        $this->assertStringContainsString('Ligne Excel 6, colonne « Chambres »', implode(' ', session('import_errors', [])));
        $this->assertDatabaseMissing('properties', ['reference' => 'INVALID-ATTR']);
    }

    public function test_excel_boolean_false_is_preserved_as_false_instead_of_becoming_missing(): void
    {
        PropertyAttribute::create([
            'column_key' => 'near_sea', 'column_name' => 'Near sea',
            'aliases' => ['Près de la mer'], 'data_type' => 'boolean', 'is_active' => true,
            'is_filterable' => true, 'is_semantic' => false, 'is_chatbot_visible' => true, 'status' => 'approved',
        ]);
        $file = $this->workbookUpload(
            [...$this->headers(), 'Près de la mer'],
            [['BOOLEAN-FALSE', 'Bien', '', 'ATLAS-001', 'PHASE-001', 'Appartement', '', 72, 750000, false]],
        );

        $this->actingAs($this->admin)->post(route('properties.import'), ['file' => $file])
            ->assertSessionHas('import_summary', ['imported' => 1, 'failed' => 0]);
        $property = Property::where('reference', 'BOOLEAN-FALSE')->firstOrFail();
        $this->assertDatabaseHas('property_attribute_values', [
            'property_id' => $property->id, 'attribute_key' => 'near_sea', 'value_boolean' => 0,
        ]);
    }

    public function test_duplicate_normalized_headings_are_rejected(): void
    {
        $headers = [...$this->headers(), 'Libre', 'libre'];
        $row = ['DUP-COL-01', 'Bien', '', 'ATLAS-001', 'PHASE-001', 'Appartement', '', 72, 750000, 'a', 'b'];
        $file = $this->workbookUpload($headers, [$row]);

        $this->actingAs($this->admin)->post(route('properties.import'), ['file' => $file])
            ->assertSessionHas('error')
            ->assertSessionHas('import_errors');
        $this->assertDatabaseMissing('properties', ['reference' => 'DUP-COL-01']);
    }

    public function test_header_detection_skips_leading_blank_rows_and_keeps_excel_row_numbers(): void
    {
        $file = $this->workbookUpload($this->headers(), [
            ['ROW-OK', 'Valid row', '', 'Résidence Atlas', 'Phase 1', 'Appartement', '', 60, 800000],
            ['', 'Missing reference', '', 'Résidence Atlas', 'Phase 1', 'Appartement', '', 61, 810000],
        ], headerRow: 7);

        $response = $this->actingAs($this->admin)->post(route('properties.import'), ['file' => $file]);
        $response->assertRedirect(route('properties.index'))
            ->assertSessionHas('import_summary', ['imported' => 1, 'failed' => 1]);
        $this->assertStringContainsString('Ligne Excel 9', implode(' ', session('import_errors', [])));
        $this->assertDatabaseHas('properties', ['reference' => 'ROW-OK']);
        $this->assertDatabaseMissing('properties', ['title' => 'Missing reference']);
    }

    public function test_headers_and_values_are_normalized_for_accents_case_and_whitespace(): void
    {
        $headers = ['  rEf  ', 'TITRE', ' description ', 'PROJECT', ' TRANCHE ', 'TYPE DE BIEN', 'STATUS', 'SUPERFICIE', 'PRIX'];
        $file = $this->workbookUpload($headers, [[
            'SPACE-01 ', '  Bien avec espaces  ', ' description ', '  RÉSIDENCE ATLAS ', ' phase 1 ', ' APPARTEMENT ', ' AVAILABLE ', ' 64 ', ' 1 500 000,00 ',
        ]]);

        $this->actingAs($this->admin)->post(route('properties.import'), ['file' => $file])
            ->assertRedirect(route('properties.index'))
            ->assertSessionHas('import_summary', ['imported' => 1, 'failed' => 0]);
        $this->assertDatabaseHas('properties', ['reference' => 'SPACE-01', 'title' => 'Bien avec espaces', 'price' => '1500000.00']);
    }

    public function test_duplicate_property_reference_is_reported_without_success(): void
    {
        Property::factory()->create([
            'reference' => 'DUP-01', 'phase_id' => $this->phase->id,
            'property_type_id' => $this->propertyType->id, 'property_status_id' => $this->availableStatus->id,
        ]);

        $response = $this->actingAs($this->admin)->post(route('properties.import'), [
            'file' => $this->workbookUpload($this->headers(), [['DUP-01', 'Duplicate', '', 'Résidence Atlas', 'Phase 1', 'Appartement', '', 50, 500000]]),
        ]);
        $response->assertRedirect(route('properties.index'))
            ->assertSessionHas('error')
            ->assertSessionHas('import_summary', ['imported' => 0, 'failed' => 1]);
        $this->assertSame(1, Property::where('reference', 'DUP-01')->count());
    }

    public function test_unknown_project_is_reported(): void
    {
        $this->assertRowImportFails(['UNKNOWN-01', 'Bien', '', 'Projet absent', 'Phase 1', 'Appartement', '', 50, 500000], 'projet');
    }

    public function test_phase_from_another_project_is_reported(): void
    {
        $otherProject = Project::factory()->create(['label' => 'Résidence Autre', 'reference' => 'OTHER-001']);
        Phase::factory()->create(['project_id' => $otherProject->id, 'name' => 'Phase étrangère', 'reference' => 'OTHER-P1']);

        $this->assertRowImportFails(['OTHER-PHASE', 'Bien', '', 'Résidence Atlas', 'Phase étrangère', 'Appartement', '', 50, 500000], 'tranche');
    }

    public function test_unknown_property_type_is_reported(): void
    {
        $this->assertRowImportFails(['UNKNOWN-TYPE', 'Bien', '', 'Résidence Atlas', 'Phase 1', 'Penthouse', '', 50, 500000], 'type');
    }

    public function test_invalid_property_status_is_reported(): void
    {
        $this->assertRowImportFails(['UNKNOWN-STATUS', 'Bien', '', 'Résidence Atlas', 'Phase 1', 'Appartement', 'indisponible-x', 50, 500000], 'statut');
    }

    public function test_missing_available_default_status_is_reported(): void
    {
        $this->availableStatus->delete();

        $this->assertRowImportFails(['NO-DEFAULT', 'Bien', '', 'Résidence Atlas', 'Phase 1', 'Appartement', '', 50, 500000], 'available');
        $this->assertDatabaseMissing('properties', ['reference' => 'NO-DEFAULT']);
    }

    public function test_corrupt_xlsx_returns_a_controlled_error(): void
    {
        $file = UploadedFile::fake()->createWithContent('broken.xlsx', 'not an Excel workbook');
        $response = $this->actingAs($this->admin)->post(route('properties.import'), ['file' => $file]);

        $response->assertRedirect(route('properties.index'))
            ->assertSessionHas('error')
            ->assertSessionHas('import_summary', ['imported' => 0, 'failed' => 1])
            ->assertSessionHas('import_errors');
    }

    public function test_numeric_price_and_surface_are_stored_correctly(): void
    {
        $file = $this->workbookUpload($this->headers(), [[
            'NUMERIC-01', 'Numeric values', '', 'Résidence Atlas', 'Phase 1', 'Appartement', '', 87.25, 2150000.5,
        ]]);

        $this->actingAs($this->admin)->post(route('properties.import'), ['file' => $file])
            ->assertSessionHas('import_summary', ['imported' => 1, 'failed' => 0]);
        $this->assertDatabaseHas('properties', ['reference' => 'NUMERIC-01', 'surface' => '87.25', 'price' => '2150000.50']);
    }

    public function test_import_template_supports_xlsx_and_csv(): void
    {
        $csv = $this->actingAs($this->admin)->get(route('properties.import.template'));
        $csv->assertOk()->assertHeader('content-type', 'text/csv; charset=UTF-8');

        $xlsx = $this->actingAs($this->admin)->get(route('properties.import.template', ['format' => 'xlsx']));
        $xlsx->assertOk()->assertHeader('content-type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        $workbook = IOFactory::load($xlsx->baseResponse->getFile()->getPathname());
        $this->assertSame('Référence', $workbook->getActiveSheet()->getCell('A1')->getValue());
        $this->assertSame('PROP-0001', $workbook->getActiveSheet()->getCell('A2')->getValue());
        $workbook->disconnectWorksheets();
    }

    public function test_client_and_user_import_routes_still_use_the_shared_import_workflow(): void
    {
        $role = Role::where('name', 'Property Import Test Admin')->firstOrFail();
        Permission::firstOrCreate(['name' => 'users.create']);
        Permission::firstOrCreate(['name' => 'clients.create']);
        $role->givePermissionTo(['users.create', 'clients.create']);
        Role::firstOrCreate(['name' => 'Commercial Import Test']);

        $userCsv = "Nom;Email;Téléphone;Adresse;Genre;Statut;Rôle;Mot de passe\n";
        $userCsv .= "Imported Person;imported.person@test.test;0600000000;Casablanca;Homme;Actif;Commercial Import Test;Password123!\n";
        $this->actingAs($this->admin)->post(route('users.import'), [
            'file' => UploadedFile::fake()->createWithContent('users.csv', $userCsv),
        ])->assertRedirect(route('users.index'))->assertSessionHas('success');
        $this->assertDatabaseHas('users', ['email' => 'imported.person@test.test']);

        $clientCsv = "Nom;Prénom;Téléphone;Email;Ville;Budget;Statut commercial;Activité\n";
        $clientCsv .= "Client;Importé;0600000001;import.client@test.test;Casablanca;125000;Prospect;Actif\n";
        $this->actingAs($this->admin)->post(route('clients.import'), [
            'file' => UploadedFile::fake()->createWithContent('clients.csv', $clientCsv),
        ])->assertRedirect(route('clients.index'))->assertSessionHas('success');
        $this->assertDatabaseHas('clients', ['first_name' => 'Importé', 'last_name' => 'Client', 'email' => 'import.client@test.test']);
    }

    public function test_user_without_property_create_permission_cannot_import(): void
    {
        $unauthorized = User::factory()->create(['status' => true]);
        $file = $this->workbookUpload($this->headers(), [['FORBIDDEN-01', 'Bien', '', 'Résidence Atlas', 'Phase 1', 'Appartement', '', 50, 500000]]);

        $this->actingAs($unauthorized)->post(route('properties.import'), ['file' => $file])->assertForbidden();
        $this->assertDatabaseMissing('properties', ['reference' => 'FORBIDDEN-01']);
    }

    public function test_partial_import_reports_counts_and_actual_excel_rows(): void
    {
        $file = $this->workbookUpload($this->headers(), [
            ['PARTIAL-OK-1', 'Good 1', '', 'Résidence Atlas', 'Phase 1', 'Appartement', '', 50, 500000],
            ['PARTIAL-BAD', 'Bad', '', 'Projet absent', 'Phase 1', 'Appartement', '', 51, 500001],
            ['PARTIAL-OK-2', 'Good 2', '', 'Résidence Atlas', 'PHASE-001', 'Appartement', '', 52, 500002],
        ], headerRow: 4);

        $response = $this->actingAs($this->admin)->post(route('properties.import'), ['file' => $file]);
        $response->assertRedirect(route('properties.index'))
            ->assertSessionHas('success')
            ->assertSessionHas('import_summary', ['imported' => 2, 'failed' => 1]);
        $this->assertStringContainsString('Ligne Excel 6', implode(' ', session('import_errors', [])));
        $this->assertDatabaseHas('properties', ['reference' => 'PARTIAL-OK-1']);
        $this->assertDatabaseHas('properties', ['reference' => 'PARTIAL-OK-2']);
        $this->assertDatabaseMissing('properties', ['reference' => 'PARTIAL-BAD']);
    }

    public function test_duplicate_and_missing_required_headers_are_reported(): void
    {
        $duplicateHeaders = ['Référence', 'Ref', 'Titre', 'Projet', 'Tranche', 'Type', 'Surface', 'Prix'];
        $file = $this->workbookUpload($duplicateHeaders, [['DUP-H', 'DUP-H', 'Bien', 'Résidence Atlas', 'Phase 1', 'Appartement', 50, 500000]]);
        $this->actingAs($this->admin)->post(route('properties.import'), ['file' => $file])
            ->assertSessionHas('error')->assertSessionHas('import_errors');

        $missingHeaders = ['Référence', 'Projet', 'Tranche', 'Type', 'Surface', 'Prix'];
        $missingFile = $this->workbookUpload($missingHeaders, [['MISS-H', 'Résidence Atlas', 'Phase 1', 'Appartement', 50, 500000]]);
        $this->actingAs($this->admin)->post(route('properties.import'), ['file' => $missingFile])
            ->assertSessionHas('error')->assertSessionHas('import_errors');
    }

    public function test_invalid_boolean_excel_value_is_a_row_error_instead_of_silent_false(): void
    {
        $file = $this->workbookUpload([...$this->headers(), 'D2'], [[
            'BAD-BOOLEAN', 'Bien avec valeur invalide', '', 'Résidence Atlas', 'Phase 1', 'Appartement', '', 50, 500000, 'peut-être',
        ]]);

        $this->actingAs($this->admin)->post(route('properties.import'), ['file' => $file])
            ->assertRedirect(route('properties.index'))
            ->assertSessionHas('import_summary', ['imported' => 0, 'failed' => 1])
            ->assertSessionHas('import_errors');

        $this->assertDatabaseMissing('properties', ['reference' => 'BAD-BOOLEAN']);
    }

    public function test_maquette_update_preserves_crm_price_and_description(): void
    {
        $property = Property::factory()->create([
            'phase_id' => $this->phase->id,
            'property_type_id' => $this->propertyType->id,
            'property_status_id' => $this->availableStatus->id,
            'reference' => 'MAQ-PRESERVE-01',
            'price' => 875000,
            'description' => 'Description entered in the CRM',
        ]);
        $file = $this->workbookUpload(['ID', 'IMMEUBLE', 'APP', 'TYPE', 'SUR_APP'], [[
            'MAQ-PRESERVE-01', 'Bâtiment A', 'A-12', 'Appartement', 78,
        ]]);

        $this->actingAs($this->admin)->post(route('properties.import'), [
            'file' => $file, 'mode' => 'update', 'phase_id' => $this->phase->id,
        ])->assertRedirect(route('properties.index'))
            ->assertSessionHas('import_summary', ['imported' => 1, 'failed' => 0]);

        $property->refresh();
        $this->assertEquals(875000, $property->price);
        $this->assertSame('Description entered in the CRM', $property->description);
    }

    public function test_maquette_id_maps_to_crm_reference_and_missing_plan_values_stay_null(): void
    {
        $file = $this->workbookUpload(
            ['ID', 'IMMEUBLE', 'APP', 'TYPE', 'SUR_APP', 'T360', 'D2', 'D3'],
            [
                ['MAQ-ID-REF-NULL', 'Bâtiment A', 'A-01', 'Appartement', 58, '360-01', '', ''],
                ['MAQ-ID-REF-FALSE', 'Bâtiment B', 'B-02', 'Appartement', 61, '360-02', 'Non', 'false'],
            ],
        );

        $this->actingAs($this->admin)->post(route('properties.import'), [
            'file' => $file, 'mode' => 'create', 'phase_id' => $this->phase->id,
        ])->assertRedirect(route('properties.index'))
            ->assertSessionHas('import_summary', ['imported' => 2, 'failed' => 0]);

        $missing = Property::where('reference', 'MAQ-ID-REF-NULL')->firstOrFail();
        $explicitFalse = Property::where('reference', 'MAQ-ID-REF-FALSE')->firstOrFail();

        // In this workbook path, ID is the CRM reference used for exact lookup/create; the direct Maquette API integration separately stores maquette_reference.
        $this->assertSame('MAQ-ID-REF-NULL', $missing->reference);
        $this->assertNull($missing->maquette_reference);
        $this->assertSame('Bâtiment A', $missing->building);
        $this->assertSame('A-01', $missing->apartment_number);
        $this->assertSame('360-01', $missing->t360);
        $this->assertNull($missing->has_2d);
        $this->assertNull($missing->has_3d);
        $this->assertFalse($explicitFalse->has_2d);
        $this->assertFalse($explicitFalse->has_3d);
    }

    public function test_standard_and_maquette_imports_reject_reference_from_another_phase(): void
    {
        $otherPhase = Phase::factory()->create([
            'project_id' => $this->project->id, 'name' => 'Phase 2', 'reference' => 'PHASE-002',
        ]);
        $existing = Property::factory()->create([
            'phase_id' => $otherPhase->id,
            'property_type_id' => $this->propertyType->id,
            'property_status_id' => $this->availableStatus->id,
            'reference' => 'GLOBAL-REF-01',
            'title' => 'Original property',
        ]);
        $standard = $this->workbookUpload($this->headers(), [[
            'GLOBAL-REF-01', 'Should not move', '', 'Résidence Atlas', 'Phase 1', 'Appartement', '', 50, 500000,
        ]]);
        foreach (['create', 'update'] as $mode) {
            $this->actingAs($this->admin)->post(route('properties.import'), ['file' => $standard, 'mode' => $mode])
                ->assertSessionHas('import_errors');
        }

        $maquette = $this->workbookUpload(['ID', 'IMMEUBLE', 'APP', 'TYPE', 'SUR_APP'], [[
            'GLOBAL-REF-01', 'Bâtiment B', 'B-01', 'Appartement', 80,
        ]]);
        foreach (['create', 'update'] as $mode) {
            $this->actingAs($this->admin)->post(route('properties.import'), [
                'file' => $maquette, 'mode' => $mode, 'phase_id' => $this->phase->id,
            ])->assertSessionHas('import_errors');
        }

        $this->assertSame('Original property', $existing->fresh()->title);
        $this->assertSame($otherPhase->id, $existing->fresh()->phase_id);
    }

    public function test_pending_attribute_review_preserves_import_mode_and_phase(): void
    {
        $file = $this->workbookUpload(['ID', 'IMMEUBLE', 'APP', 'TYPE', 'SUR_APP', 'New approved later'], [[
            'MODE-KEEP-01', 'Bâtiment A', 'A-1', 'Appartement', 60, 'sample',
        ]]);

        $this->actingAs($this->admin)->post(route('properties.import'), [
            'file' => $file, 'mode' => 'update', 'phase_id' => $this->phase->id,
        ])->assertRedirect(route('properties.index'))
            ->assertSessionHas('import_mode', 'update');
        $this->assertSame((string) $this->phase->id, (string) session('import_phase_id'));

        $this->get(route('properties.index'))
            ->assertSee('value="update" selected', false)
            ->assertSee('mise a jour', false);
    }

    /** @return array<int, string> */
    private function headers(): array
    {
        return ['Référence', 'Titre', 'Description', 'Projet', 'Tranche', 'Type', 'Statut', 'Surface', 'Prix'];
    }

    /** @param array<int, array<int, mixed>> $rows @param array<string, string> $formats */
    private function workbookUpload(array $headers, array $rows, int $headerRow = 1, array $formats = []): UploadedFile
    {
        $spreadsheet = new Spreadsheet;
        $sheet = $spreadsheet->getActiveSheet();
        foreach ($headers as $column => $header) {
            $sheet->setCellValue([$column + 1, $headerRow], $header);
        }
        foreach ($rows as $rowOffset => $row) {
            foreach ($row as $column => $value) {
                if ($value !== null) {
                    $sheet->setCellValue([$column + 1, $headerRow + $rowOffset + 1], $value);
                }
            }
        }
        foreach ($formats as $range => $format) {
            $sheet->getStyle($range)->getNumberFormat()->setFormatCode($format);
        }

        $temporaryPath = tempnam(sys_get_temp_dir(), 'property-import-test-');
        try {
            (new Xlsx($spreadsheet))->save($temporaryPath);
            $contents = file_get_contents($temporaryPath);
        } finally {
            $spreadsheet->disconnectWorksheets();
            if (is_file($temporaryPath)) {
                unlink($temporaryPath);
            }
        }

        return UploadedFile::fake()->createWithContent('properties.xlsx', $contents);
    }

    /** @param array<int, mixed> $row */
    private function assertRowImportFails(array $row, string $messagePart): void
    {
        $response = $this->actingAs($this->admin)->post(route('properties.import'), [
            'file' => $this->workbookUpload($this->headers(), [$row]),
        ]);
        $response->assertRedirect(route('properties.index'))
            ->assertSessionHas('error')
            ->assertSessionHas('import_summary', ['imported' => 0, 'failed' => 1]);
        $this->assertStringContainsString(mb_strtolower($messagePart), mb_strtolower(implode(' ', session('import_errors', []))));
    }
}
