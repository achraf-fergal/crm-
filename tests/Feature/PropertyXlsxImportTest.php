<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Phase;
use App\Models\Project;
use App\Models\Property;
use App\Models\PropertyAttribute;
use App\Models\PropertyAttributeValue;
use App\Models\PropertyStatus;
use App\Models\PropertyType;
use App\Models\User;
use App\Services\PropertyImportService;
use App\Support\AttributeColumnKey;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\View\View;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Reader\Csv;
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

        $response = $this->importThroughPreview($this->admin, ['file' => $file]);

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
            'is_published' => true,
        ]);
    }

    public function test_xlsx_import_supports_reordered_columns_and_formatted_extra_columns(): void
    {
        $headers = ['Prix', 'Colonne libre', 'Type', 'Projet', 'Référence', 'Surface', 'Tranche', 'Titre', 'Statut', 'Description'];
        $rows = [[750000, 'extra sample', 'Appartement', 'ATLAS-001', 'REORDER-01', 72, 'PHASE-001', 'Bien réordonné', 'Disponible', 'Texte']];
        $file = $this->workbookUpload($headers, $rows, formats: ['N1:N20' => '0.00']);

        $this->importThroughPreview($this->admin, ['file' => $file])
            ->assertRedirect(route('properties.index'))
            ->assertSessionHas('import_summary', ['imported' => 0, 'failed' => 0])
            ->assertSessionHas('pending_attribute_summary');
        $this->assertDatabaseMissing('properties', ['reference' => 'REORDER-01']);
        $this->assertDatabaseHas('property_attributes', ['column_name' => 'Colonne libre', 'status' => 'pending_review', 'is_active' => 0]);
    }

    public function test_unknown_excel_heading_is_reviewed_before_import_and_reupload_uses_the_stable_eav_key(): void
    {
        $this->admin->assignRole(Role::firstOrCreate(['name' => 'Administrateur', 'guard_name' => 'web']));
        $file = $this->workbookUpload(
            [...$this->headers(), 'Legacy view'],
            [['EXCEL-EAV-01', 'Property with an unknown feature', '', 'ATLAS-001', 'PHASE-001', 'Appartement', '', 72, 750000, 'courtyard']],
        );

        $this->importThroughPreview($this->admin, ['file' => $file])
            ->assertRedirect(route('properties.index'))
            ->assertSessionHas('import_summary', ['imported' => 0, 'failed' => 0])
            ->assertSessionHas('pending_attribute_summary')
            ->assertSessionMissing('property_attribute_review_context');
        $this->assertDatabaseMissing('properties', ['reference' => 'EXCEL-EAV-01']);

        $columnKey = AttributeColumnKey::fromHeading('Legacy view');
        $attribute = PropertyAttribute::where('column_key', $columnKey)->firstOrFail();
        $this->assertSame('Legacy view', $attribute->column_name);
        $this->assertSame('pending_review', $attribute->status);
        $this->actingAs($this->admin)->get(route('property-attributes.index'))
            ->assertOk()->assertSee('Legacy view')->assertSee('courtyard');

        $this->actingAs($this->admin)->patch(route('property-attributes.approve', $attribute), [
            'column_name' => 'Legacy view',
            'description' => 'Description of the outdoor view.',
            'data_type' => 'text',
            'aliases_text' => 'Legacy view',
            'is_public' => '0',
            'is_filterable' => '0',
            'is_semantic' => '0',
            'is_chatbot_visible' => '0',
        ])->assertRedirect(route('property-attributes.show', $attribute));
        $this->assertFalse($attribute->fresh()->is_active);

        $this->actingAs($this->admin)->patch(route('property-attributes.active', $attribute), ['is_active' => '1']);
        $reupload = $this->workbookUpload(
            [...$this->headers(), 'Legacy view'],
            [['EXCEL-EAV-01', 'Property with an unknown feature', '', 'ATLAS-001', 'PHASE-001', 'Appartement', '', 72, 750000, 'courtyard']],
        );
        $this->importThroughPreview($this->admin, ['file' => $reupload])
            ->assertRedirect(route('properties.index'))
            ->assertSessionHas('import_summary', ['imported' => 1, 'failed' => 0]);

        $property = Property::where('reference', 'EXCEL-EAV-01')->firstOrFail();
        $this->assertDatabaseHas('property_attribute_values', [
            'property_id' => $property->id,
            'attribute_key' => $columnKey,
            'value_text' => 'courtyard',
            'source_header' => 'Legacy view',
        ]);
    }

    public function test_admin_can_review_commercial_unknown_column_upload_without_importing_rows_or_exposing_samples_to_commercial(): void
    {
        $administrator = User::factory()->create(['status' => true]);
        $administrator->assignRole(Role::firstOrCreate(['name' => 'Administrateur', 'guard_name' => 'web']));
        $commercial = User::factory()->create(['status' => true]);
        $commercial->assignRole($this->admin->roles()->firstOrFail());
        $commercial->assignRole(Role::firstOrCreate(['name' => 'Commercial', 'guard_name' => 'web']));
        $this->project->agents()->attach($commercial);
        $sensitiveExample = 'commercial-review-example-unique';

        $file = $this->workbookUpload(
            [...$this->headers(), 'Balcony material'],
            [['COMMERCIAL-UNKNOWN-01', 'Bien commercial', '', 'ATLAS-001', 'PHASE-001', 'Appartement', '', 75, 900000, $sensitiveExample]],
        );

        $this->importThroughPreview($commercial, ['file' => $file])
            ->assertRedirect(route('properties.index'))
            ->assertSessionHas('import_summary', ['imported' => 0, 'failed' => 0])
            ->assertSessionHas('pending_attribute_summary');
        $this->assertDatabaseMissing('properties', ['reference' => 'COMMERCIAL-UNKNOWN-01']);
        $attribute = PropertyAttribute::where('column_name', 'Balcony material')->firstOrFail();
        $this->assertSame('pending_review', $attribute->status);

        // Simulate the administrator's separate browser session.
        $this->flushSession();
        $this->actingAs($administrator)->get(route('property-attributes.index'))
            ->assertOk()->assertSee('Balcony material')->assertSee($sensitiveExample);

        $this->flushSession();
        $otherCommercial = User::factory()->create(['status' => true]);
        $otherCommercial->assignRole($this->admin->roles()->firstOrFail());
        $otherCommercial->assignRole(Role::firstOrCreate(['name' => 'Commercial', 'guard_name' => 'web']));
        $this->actingAs($otherCommercial)->get(route('property-attributes.index'))->assertForbidden();
        $this->actingAs($otherCommercial)->get(route('properties.index'))
            ->assertOk()->assertDontSee($sensitiveExample);

        $serializedAudit = json_encode(AuditLog::all()->pluck('details')->all(), JSON_THROW_ON_ERROR);
        $this->assertStringNotContainsString($sensitiveExample, $serializedAudit);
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

        $this->importThroughPreview($this->admin, ['file' => $file])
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
        $this->importThroughPreview($this->admin, ['file' => $updateFile, 'mode' => 'update'])
            ->assertSessionHas('import_summary', ['imported' => 1, 'failed' => 0]);
        $this->assertDatabaseHas('properties', [
            'id' => $property->id, 'title' => 'Bien mis à jour', 'property_status_id' => $this->availableStatus->id,
        ]);
        $this->assertSame(1, PropertyAttributeValue::where('property_id', $property->id)->count());
    }

    public function test_stable_feature_header_maps_to_approved_eav_key(): void
    {
        PropertyAttribute::create([
            'column_key' => 'garden_view', 'column_name' => 'Garden view', 'aliases' => ['Vue jardin'],
            'data_type' => 'text', 'is_active' => true, 'is_public' => true, 'status' => 'approved',
        ]);
        $file = $this->workbookUpload(
            [...$this->headers(), 'feature.garden_view'],
            [['FEATURE-01', 'Feature property', '', 'ATLAS-001', 'PHASE-001', 'Appartement', '', 72, 750000, 'quiet garden']],
        );

        $this->importThroughPreview($this->admin, ['file' => $file])
            ->assertSessionHas('import_summary', ['imported' => 1, 'failed' => 0]);

        $property = Property::where('reference', 'FEATURE-01')->firstOrFail();
        $this->assertDatabaseHas('property_attribute_values', [
            'property_id' => $property->id,
            'attribute_key' => 'garden_view',
            'value_text' => 'quiet garden',
        ]);
    }

    public function test_preview_reports_unknown_headers_without_creating_properties_or_definitions(): void
    {
        $file = $this->workbookUpload(
            [...$this->headers(), 'Legacy view'],
            [['PREVIEW-ONLY', 'Preview row', '', 'ATLAS-001', 'PHASE-001', 'Appartement', '', 72, 750000, 'courtyard']],
        );

        $response = $this->actingAs($this->admin)->post(route('properties.import.preview'), [
            'file' => $file,
            'mode' => 'create',
        ]);

        $response->assertOk()
            ->assertViewIs('properties.import-preview')
            ->assertSee('Legacy view')
            ->assertSee('courtyard')
            ->assertSee('PREVIEW-ONLY')
            ->assertSee('Submit columns for Admin review')
            ->assertSee('will not be imported');
        $this->assertDatabaseMissing('properties', ['reference' => 'PREVIEW-ONLY']);
        $this->assertDatabaseMissing('property_attributes', ['column_name' => 'Legacy view']);
    }

    public function test_commercial_preview_and_final_import_both_reject_an_unassigned_project(): void
    {
        $commercialRole = Role::firstOrCreate(['name' => 'Commercial', 'guard_name' => 'web']);
        $commercial = User::factory()->create(['status' => true]);
        $commercial->assignRole($commercialRole);
        $commercial->givePermissionTo(['properties.view', 'properties.create', 'properties.edit']);
        $this->project->agents()->attach($commercial);
        $accessibleFile = $this->workbookUpload($this->headers(), [[
            'ACCESSIBLE-PROP', 'Accessible property', '', 'ATLAS-001', 'PHASE-001', 'Appartement', '', 60, 600000,
        ]]);
        $accessiblePreview = $this->actingAs($commercial)->post(route('properties.import.preview'), ['file' => $accessibleFile, 'mode' => 'create']);
        $accessiblePreview->assertOk()->assertSee('1 valid row(s)');
        $this->actingAs($commercial)->post(route('properties.import'), ['preview_token' => $accessiblePreview->viewData('token')])
            ->assertRedirect(route('properties.index'))
            ->assertSessionHas('import_summary', ['imported' => 1, 'failed' => 0]);

        $foreignProject = Project::factory()->create(['label' => 'Foreign project', 'reference' => 'FOREIGN-001']);
        $foreignPhase = Phase::factory()->create(['project_id' => $foreignProject->id, 'name' => 'Foreign phase', 'reference' => 'FOREIGN-PHASE']);
        $file = $this->workbookUpload($this->headers(), [[
            'FOREIGN-PROP', 'Forbidden property', '', 'FOREIGN-001', 'FOREIGN-PHASE', 'Appartement', '', 60, 600000,
        ]]);

        $preview = $this->actingAs($commercial)->post(route('properties.import.preview'), ['file' => $file, 'mode' => 'create']);
        $preview->assertOk()->assertSee('Projet introuvable ou inaccessible.');
        $token = $preview->viewData('token');
        $this->actingAs($commercial)->post(route('properties.import'), ['preview_token' => $token])
            ->assertRedirect(route('properties.index'))
            ->assertSessionHas('import_summary', ['imported' => 0, 'failed' => 1]);
        $this->assertDatabaseMissing('properties', ['reference' => 'FOREIGN-PROP']);

        $foreignProperty = Property::factory()->create([
            'phase_id' => $foreignPhase->id,
            'reference' => 'FOREIGN-EXISTING',
            'title' => 'Original title',
        ]);
        $updateFile = $this->workbookUpload($this->headers(), [[
            'FOREIGN-EXISTING', 'Changed title', '', 'FOREIGN-001', 'FOREIGN-PHASE', 'Appartement', '', 60, 600000,
        ]]);
        $updatePreview = $this->actingAs($commercial)->post(route('properties.import.preview'), ['file' => $updateFile, 'mode' => 'update']);
        $updatePreview->assertOk()->assertSee('Vous ne pouvez pas modifier ce bien.');
        $this->actingAs($commercial)->post(route('properties.import'), ['preview_token' => $updatePreview->viewData('token')])
            ->assertRedirect(route('properties.index'))
            ->assertSessionHas('import_summary', ['imported' => 0, 'failed' => 1]);
        $this->assertSame('Original title', $foreignProperty->fresh()->title);

        $unknownFile = $this->workbookUpload([...$this->headers(), 'Secret feature'], [[
            'FOREIGN-UNKNOWN', 'Private data', '', 'FOREIGN-001', 'FOREIGN-PHASE', 'Appartement', '', 60, 600000, 'restricted value',
        ]]);
        $unknownPreview = $this->actingAs($commercial)->post(route('properties.import.preview'), ['file' => $unknownFile, 'mode' => 'create']);
        $unknownPreview->assertOk()->assertSee('Projet introuvable ou inaccessible.');
        $this->actingAs($commercial)->post(route('properties.import'), ['preview_token' => $unknownPreview->viewData('token')])
            ->assertRedirect(route('properties.index'))
            ->assertSessionHas('import_errors');
        $this->assertDatabaseMissing('property_attributes', ['column_name' => 'Secret feature']);
    }

    public function test_preview_displays_approved_dynamic_values_with_their_stable_keys(): void
    {
        PropertyAttribute::create([
            'column_key' => 'garden_view', 'column_name' => 'Garden view', 'aliases' => ['Garden'],
            'data_type' => 'text', 'is_active' => true, 'is_public' => true, 'status' => 'approved',
        ]);
        $file = $this->workbookUpload([...$this->headers(), 'Garden'], [[
            'DYNAMIC-PREVIEW', 'Garden home', '', 'ATLAS-001', 'PHASE-001', 'Appartement', '', 70, 700000, 'quiet courtyard',
        ]]);

        $this->actingAs($this->admin)->post(route('properties.import.preview'), ['file' => $file, 'mode' => 'create'])
            ->assertOk()
            ->assertSee('garden_view')
            ->assertSee('Garden view')
            ->assertSee('quiet courtyard')
            ->assertSee('Dynamic attributes');
    }

    public function test_preview_shows_source_row_and_header_for_row_validation_errors(): void
    {
        $file = $this->workbookUpload(
            $this->headers(),
            [['PREVIEW-INVALID', 'Invalid surface', '', 'ATLAS-001', 'PHASE-001', 'Appartement', '', 'not a number', 750000]],
            headerRow: 4,
        );

        $this->actingAs($this->admin)->post(route('properties.import.preview'), [
            'file' => $file,
            'mode' => 'create',
        ])->assertOk()
            ->assertSee('Ligne d\'en-tête : 4', false)
            ->assertSee('5')
            ->assertSee('Surface')
            ->assertSee('nombre positif ou nul');

        $this->assertDatabaseMissing('properties', ['reference' => 'PREVIEW-INVALID']);
    }

    public function test_export_includes_authorized_public_eav_and_excludes_private_disabled_and_unassigned_properties(): void
    {
        $public = PropertyAttribute::create([
            'column_key' => 'garden_view', 'column_name' => 'Garden view', 'aliases' => [], 'data_type' => 'text',
            'is_active' => true, 'is_public' => true, 'status' => 'approved',
        ]);
        $private = PropertyAttribute::create([
            'column_key' => 'internal_cost', 'column_name' => 'Internal cost', 'aliases' => [], 'data_type' => 'decimal',
            'is_active' => true, 'is_public' => false, 'status' => 'approved',
        ]);
        $disabled = PropertyAttribute::create([
            'column_key' => 'disabled_detail', 'column_name' => 'Disabled detail', 'aliases' => [], 'data_type' => 'text',
            'is_active' => false, 'is_public' => true, 'status' => 'disabled',
        ]);
        $property = Property::factory()->create([
            'phase_id' => $this->phase->id,
            'property_type_id' => $this->propertyType->id,
            'property_status_id' => $this->availableStatus->id,
            'reference' => 'EXPORT-01',
        ]);
        foreach ([[$public, 'quiet garden'], [$private, 'SECRET-123'], [$disabled, 'disabled']] as [$attribute, $value]) {
            PropertyAttributeValue::create([
                'property_id' => $property->id,
                'attribute_key' => $attribute->column_key,
                'value_text' => $value,
                'source_header' => $attribute->column_name,
            ]);
        }
        $foreignProject = Project::factory()->create(['reference' => 'OTHER-001']);
        $foreignPhase = Phase::factory()->create(['project_id' => $foreignProject->id]);
        Property::factory()->create([
            'phase_id' => $foreignPhase->id,
            'reference' => 'OUTSIDE-ACCESS',
        ]);

        $csv = $this->actingAs($this->admin)->get(route('properties.export', 'csv'))->assertDownload();
        $csvReader = new Csv;
        $csvReader->setDelimiter(';');
        $csvBook = $csvReader->load($csv->baseResponse->getFile()->getPathname());
        $csvRows = $csvBook->getActiveSheet()->toArray();
        $csvBook->disconnectWorksheets();

        $xlsx = $this->actingAs($this->admin)->get(route('properties.export', 'xlsx'))->assertDownload();
        $xlsxBook = IOFactory::load($xlsx->baseResponse->getFile()->getPathname());
        $xlsxRows = $xlsxBook->getActiveSheet()->toArray();
        $xlsxBook->disconnectWorksheets();

        foreach ([$csvRows, $xlsxRows] as $rows) {
            $this->assertContains('feature.garden_view', $rows[0]);
            $this->assertNotContains('feature.internal_cost', $rows[0]);
            $this->assertNotContains('feature.disabled_detail', $rows[0]);
            $this->assertNotContains('SECRET-123', $rows[1]);
            $this->assertNotContains('OUTSIDE-ACCESS', array_merge(...$rows));
            $featureIndex = array_search('feature.garden_view', $rows[0], true);
            $this->assertSame('quiet garden', $rows[1][$featureIndex]);
        }

        $xlsxPath = $xlsx->baseResponse->getFile()->getPathname();
        $roundTripFile = UploadedFile::fake()->createWithContent('round-trip.xlsx', file_get_contents($xlsxPath));
        $this->importThroughPreview($this->admin, ['file' => $roundTripFile, 'mode' => 'update'])
            ->assertSessionHas('import_summary', ['imported' => 1, 'failed' => 0]);
        $this->assertSame(1, PropertyAttributeValue::where('property_id', $property->id)->where('attribute_key', 'garden_view')->count());
        $this->assertSame('quiet garden', PropertyAttributeValue::where('property_id', $property->id)->where('attribute_key', 'garden_view')->value('value_text'));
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

        $this->importThroughPreview($this->admin, ['file' => $file])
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

        $this->importThroughPreview($this->admin, ['file' => $file])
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

        $this->importThroughPreview($this->admin, ['file' => $file])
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

        $response = $this->importThroughPreview($this->admin, ['file' => $file]);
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

        $this->importThroughPreview($this->admin, ['file' => $file])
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

        $response = $this->importThroughPreview($this->admin, [
            'file' => $this->workbookUpload($this->headers(), [['DUP-01', 'Duplicate', '', 'Résidence Atlas', 'Phase 1', 'Appartement', '', 50, 500000]]),
        ]);
        $response->assertRedirect(route('properties.index'))
            ->assertSessionHas('error')
            ->assertSessionHas('import_summary', ['imported' => 0, 'failed' => 1]);
        $this->assertSame(1, Property::where('reference', 'DUP-01')->count());
    }

    public function test_excel_import_allows_same_reference_in_a_different_project(): void
    {
        $existing = Property::factory()->create([
            'phase_id' => $this->phase->id,
            'reference' => 'SHARED-EXCEL-01',
        ]);
        $otherProject = Project::factory()->create([
            'label' => 'Other import project',
            'reference' => 'OTHER-IMPORT-01',
        ]);
        $otherPhase = Phase::factory()->create([
            'project_id' => $otherProject->id,
            'name' => 'Other phase',
            'reference' => 'OTHER-IMPORT-PHASE',
        ]);
        $otherProject->agents()->attach($this->admin);

        $response = $this->importThroughPreview($this->admin, [
            'file' => $this->workbookUpload($this->headers(), [[
                'SHARED-EXCEL-01', 'Other project property', '', 'OTHER-IMPORT-01', 'OTHER-IMPORT-PHASE', 'Appartement', '', 60, 700000,
            ]]),
        ]);

        $response->assertSessionHas('import_summary', ['imported' => 1, 'failed' => 0]);
        $this->assertSame(2, Property::where('reference', $existing->reference)->count());
        $this->assertDatabaseHas('properties', [
            'reference' => 'SHARED-EXCEL-01',
            'phase_id' => $otherPhase->id,
        ]);
    }

    public function test_excel_import_detects_duplicate_reference_across_phases_in_one_project(): void
    {
        $secondPhase = Phase::factory()->create([
            'project_id' => $this->project->id,
            'name' => 'Phase 2',
            'reference' => 'PHASE-002',
        ]);

        $response = $this->importThroughPreview($this->admin, [
            'file' => $this->workbookUpload($this->headers(), [
                ['FILE-DUP-01', 'First row', '', 'ATLAS-001', 'Phase 1', 'Appartement', '', 60, 700000],
                ['file-dup-01', 'Second row', '', 'ATLAS-001', 'Phase 2', 'Appartement', '', 61, 710000],
            ]),
        ]);

        $response->assertSessionHas('import_summary', ['imported' => 1, 'failed' => 1])
            ->assertSessionHas('import_errors');
        $this->assertSame(1, Property::whereRaw('LOWER(TRIM(reference)) = ?', ['file-dup-01'])->count());
        $this->assertDatabaseHas('properties', ['reference' => 'FILE-DUP-01', 'phase_id' => $this->phase->id]);
        $this->assertDatabaseMissing('properties', ['reference' => 'file-dup-01', 'phase_id' => $secondPhase->id]);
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
        $response = $this->importThroughPreview($this->admin, ['file' => $file]);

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

        $this->importThroughPreview($this->admin, ['file' => $file])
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

        $this->importThroughPreview($unauthorized, ['file' => $file])->assertForbidden();
        $this->assertDatabaseMissing('properties', ['reference' => 'FORBIDDEN-01']);
    }

    public function test_partial_import_reports_counts_and_actual_excel_rows(): void
    {
        $file = $this->workbookUpload($this->headers(), [
            ['PARTIAL-OK-1', 'Good 1', '', 'Résidence Atlas', 'Phase 1', 'Appartement', '', 50, 500000],
            ['PARTIAL-BAD', 'Bad', '', 'Projet absent', 'Phase 1', 'Appartement', '', 51, 500001],
            ['PARTIAL-OK-2', 'Good 2', '', 'Résidence Atlas', 'PHASE-001', 'Appartement', '', 52, 500002],
        ], headerRow: 4);

        $response = $this->importThroughPreview($this->admin, ['file' => $file]);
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
        $this->importThroughPreview($this->admin, ['file' => $file])
            ->assertSessionHas('error')->assertSessionHas('import_errors');

        $missingHeaders = ['Référence', 'Projet', 'Tranche', 'Type', 'Surface', 'Prix'];
        $missingFile = $this->workbookUpload($missingHeaders, [['MISS-H', 'Résidence Atlas', 'Phase 1', 'Appartement', 50, 500000]]);
        $this->importThroughPreview($this->admin, ['file' => $missingFile])
            ->assertSessionHas('error')->assertSessionHas('import_errors');
    }

    public function test_invalid_boolean_excel_value_is_a_row_error_instead_of_silent_false(): void
    {
        $file = $this->workbookUpload([...$this->headers(), 'D2'], [[
            'BAD-BOOLEAN', 'Bien avec valeur invalide', '', 'Résidence Atlas', 'Phase 1', 'Appartement', '', 50, 500000, 'peut-être',
        ]]);

        $this->importThroughPreview($this->admin, ['file' => $file])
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

        $this->importThroughPreview($this->admin, [
            'file' => $file, 'mode' => 'update', 'phase_id' => $this->phase->id,
        ])->assertRedirect(route('properties.index'))
            ->assertSessionHas('import_summary', ['imported' => 1, 'failed' => 0]);

        $property->refresh();
        $this->assertEquals(875000, $property->price);
        $this->assertSame('Description entered in the CRM', $property->description);
        $this->assertFalse($property->is_published, 'Updating an existing property must preserve its portal publication state.');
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

        $this->importThroughPreview($this->admin, [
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
        $this->assertTrue($missing->is_published);
        $this->assertTrue($explicitFalse->is_published);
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
            $this->importThroughPreview($this->admin, ['file' => $standard, 'mode' => $mode])
                ->assertSessionHas('import_errors');
        }

        $maquette = $this->workbookUpload(['ID', 'IMMEUBLE', 'APP', 'TYPE', 'SUR_APP'], [[
            'GLOBAL-REF-01', 'Bâtiment B', 'B-01', 'Appartement', 80,
        ]]);
        foreach (['create', 'update'] as $mode) {
            $this->importThroughPreview($this->admin, [
                'file' => $maquette, 'mode' => $mode, 'phase_id' => $this->phase->id,
            ])->assertSessionHas('import_errors');
        }

        $this->assertSame('Original property', $existing->fresh()->title);
        $this->assertSame($otherPhase->id, $existing->fresh()->phase_id);
    }

    public function test_pending_attribute_review_preserves_import_mode_and_phase(): void
    {
        $file = $this->workbookUpload(['reference', 'title', 'project', 'phase', 'type', 'surface', 'price', 'New approved later'], [[
            'MODE-KEEP-01', 'Appartement Mode Keep', $this->project->label, $this->phase->name, 'Appartement', 60, 450000, 'sample',
        ]]);

        $this->importThroughPreview($this->admin, [
            'file' => $file, 'mode' => 'update', 'phase_id' => $this->phase->id,
        ])->assertRedirect(route('properties.index'))
            ->assertSessionHas('import_mode', 'update');
        $this->assertSame((string) $this->phase->id, (string) session('import_phase_id'));

        $this->get(route('properties.index'))
            ->assertSee('value="update" selected', false)
            ->assertSee('mise a jour', false);
    }

    public function test_maquette_unknown_header_cannot_bypass_accessible_phase_check(): void
    {
        $commercial = User::factory()->create(['status' => true]);
        $commercial->assignRole(Role::firstOrCreate(['name' => 'Commercial', 'guard_name' => 'web']));
        $commercial->givePermissionTo(['properties.view', 'properties.create', 'properties.edit']);
        $this->project->agents()->attach($commercial);
        $foreignProject = Project::factory()->create(['label' => 'Private project', 'reference' => 'PRIVATE-001']);
        $foreignPhase = Phase::factory()->create(['project_id' => $foreignProject->id]);
        $file = $this->workbookUpload(['ID', 'IMMEUBLE', 'APP', 'TYPE', 'SUR_APP', 'Internal note'], [[
            'PRIVATE-REF-01', 'Building C', 'C-1', 'Appartement', 64, 'private sample',
        ]]);

        $preview = $this->actingAs($commercial)->post(route('properties.import.preview'), [
            'file' => $file, 'mode' => 'create', 'phase_id' => $foreignPhase->id,
        ]);
        $preview->assertRedirect(route('properties.index'))
            ->assertSessionHas('import_errors');

        $this->assertDatabaseMissing('property_attributes', ['column_name' => 'Internal note']);
        $this->assertDatabaseMissing('properties', ['reference' => 'PRIVATE-REF-01']);
    }

    public function test_feature_prefix_handles_all_five_attribute_states_and_rejects_unknown_feature_key(): void
    {
        $active = PropertyAttribute::create([
            'column_key' => 'garden_view', 'column_name' => 'Garden view', 'aliases' => [],
            'data_type' => 'boolean', 'status' => 'approved', 'is_active' => true,
        ]);
        PropertyAttribute::create([
            'column_key' => 'inactive_feat', 'column_name' => 'Inactive feat', 'aliases' => [],
            'data_type' => 'text', 'status' => 'approved', 'is_active' => false,
        ]);
        PropertyAttribute::create([
            'column_key' => 'pending_feat', 'column_name' => 'Pending feat', 'aliases' => [],
            'data_type' => 'text', 'status' => 'pending_review', 'is_active' => false,
        ]);
        PropertyAttribute::create([
            'column_key' => 'disabled_feat', 'column_name' => 'Disabled feat', 'aliases' => [],
            'data_type' => 'text', 'status' => 'disabled', 'is_active' => false,
        ]);
        PropertyAttribute::create([
            'column_key' => 'rejected_feat', 'column_name' => 'Rejected feat', 'aliases' => [],
            'data_type' => 'text', 'status' => 'rejected', 'is_active' => false,
        ]);

        // 1. Approved + active resolves and imports cleanly
        $okFile = $this->workbookUpload(['reference', 'title', 'project', 'phase', 'type', 'surface', 'price', 'feature.garden_view'], [[
            'FEAT-OK-01', 'Appartement Garden', $this->project->label, $this->phase->name, 'Appartement', 75, 500000, 'Oui',
        ]]);
        $this->importThroughPreview($this->admin, ['file' => $okFile])
            ->assertRedirect(route('properties.index'))
            ->assertSessionHas('import_summary', ['imported' => 1, 'failed' => 0]);
        $this->assertDatabaseHas('properties', ['reference' => 'FEAT-OK-01']);
        $this->assertSame(1, PropertyAttribute::where('column_key', $active->column_key)->count());

        // 2. Approved-inactive, pending, disabled, and rejected all return blocked PropertyAttribute models and write no rows
        $importService = app(PropertyImportService::class);
        foreach (['feature.inactive_feat', 'feature.pending_feat', 'feature.disabled_feat', 'feature.rejected_feat'] as $heading) {
            $blockedFile = $this->workbookUpload(['reference', 'title', 'project', 'phase', 'type', 'surface', 'price', $heading], [[
                'FEAT-BLK-01', 'Blocked Row', $this->project->label, $this->phase->name, 'Appartement', 75, 500000, 'val',
            ]]);
            $parsed = $importService->read($blockedFile);
            $this->assertSame([], $parsed['errors']);
            $this->assertArrayHasKey($heading, $parsed['blocked_headers']);
            $this->assertInstanceOf(PropertyAttribute::class, $parsed['blocked_headers'][$heading]);
            $this->importThroughPreview($this->admin, ['file' => $blockedFile])
                ->assertRedirect(route('properties.index'))
                ->assertSessionHas('import_errors');
            $this->assertDatabaseMissing('properties', ['reference' => 'FEAT-BLK-01']);
        }

        // 3. Unknown feature.missing_key fails explicitly without creating a Pending definition or importing rows
        $unknownFeatFile = $this->workbookUpload(['reference', 'title', 'project', 'phase', 'type', 'surface', 'price', 'feature.missing_key'], [[
            'FEAT-UNK-01', 'Unknown Feat Row', $this->project->label, $this->phase->name, 'Appartement', 75, 500000, 'val',
        ]]);
        $this->actingAs($this->admin)->post(route('properties.import.preview'), ['file' => $unknownFeatFile])
            ->assertRedirect(route('properties.index'))
            ->assertSessionHas('import_errors');
        $this->assertDatabaseMissing('property_attributes', ['column_key' => 'missing_key']);
        $this->assertDatabaseMissing('property_attributes', ['column_key' => 'feature_missing_key']);
        $this->assertDatabaseMissing('properties', ['reference' => 'FEAT-UNK-01']);
    }

    public function test_ambiguous_and_mixed_status_headings_fail_closed_without_creating_definitions_or_rows(): void
    {
        PropertyAttribute::create([
            'column_key' => 'amb_active', 'column_name' => 'Ambiguous Active', 'aliases' => ['Shared Heading'],
            'data_type' => 'text', 'status' => 'approved', 'is_active' => true,
        ]);
        PropertyAttribute::create([
            'column_key' => 'amb_disabled', 'column_name' => 'Ambiguous Disabled', 'aliases' => ['Shared Heading'],
            'data_type' => 'text', 'status' => 'disabled', 'is_active' => false,
        ]);

        $file = $this->workbookUpload(['reference', 'title', 'project', 'phase', 'type', 'surface', 'price', 'Shared Heading'], [[
            'AMB-01', 'Ambiguous Property', $this->project->label, $this->phase->name, 'Appartement', 80, 600000, 'val',
        ]]);

        $this->actingAs($this->admin)->post(route('properties.import.preview'), ['file' => $file])
            ->assertRedirect(route('properties.index'))
            ->assertSessionHas('import_errors');

        $this->assertSame(2, PropertyAttribute::count());
        $this->assertDatabaseMissing('properties', ['reference' => 'AMB-01']);
        $featureProperty = Property::where(
            'reference',
            'FEAT-OK-01'
        )->firstOrFail();

        $this->assertDatabaseHas('property_attribute_values', [
            'property_id' => $featureProperty->id,
            'attribute_key' => 'garden_view',
            'value_boolean' => 1,
        ]);
    }

    public function test_maquette_rejects_both_blocked_and_unknown_headers_without_modifying_properties(): void
    {
        PropertyAttribute::create([
            'column_key' => 'pending_maquette_col', 'column_name' => 'Pending Maquette Col', 'aliases' => [],
            'data_type' => 'text', 'status' => 'pending_review', 'is_active' => false,
        ]);

        $blockedMaquette = $this->workbookUpload(['ID', 'IMMEUBLE', 'APP', 'TYPE', 'SUR_APP', 'Pending Maquette Col'], [[
            'MAQ-FAIL-01', 'Bâtiment A', 'A-1', 'Appartement', 60, 'val',
        ]]);
        $this->actingAs($this->admin)->post(route('properties.import.preview'), [
            'file' => $blockedMaquette, 'mode' => 'create', 'phase_id' => $this->phase->id,
        ])->assertRedirect(route('properties.index'))
            ->assertSessionHas('import_errors');
        $this->assertDatabaseMissing('properties', ['reference' => 'MAQ-FAIL-01']);

        $unknownMaquette = $this->workbookUpload(['ID', 'IMMEUBLE', 'APP', 'TYPE', 'SUR_APP', 'Unsupported Maquette Col'], [[
            'MAQ-FAIL-02', 'Bâtiment A', 'A-2', 'Appartement', 60, 'val',
        ]]);
        $this->actingAs($this->admin)->post(route('properties.import.preview'), [
            'file' => $unknownMaquette, 'mode' => 'create', 'phase_id' => $this->phase->id,
        ])->assertRedirect(route('properties.index'))
            ->assertSessionHas('import_errors');
        $this->assertDatabaseMissing('properties', ['reference' => 'MAQ-FAIL-02']);
        $this->assertDatabaseMissing('property_attributes', ['column_name' => 'Unsupported Maquette Col']);
    }

    /** @param array<string, mixed> $data */
    private function importThroughPreview(User $user, array $data)
    {
        $data['mode'] ??= 'create';
        $preview = $this->actingAs($user)->post(route('properties.import.preview'), $data);
        if (! $preview->original instanceof View || $preview->viewData('canConfirm') !== true) {
            return $preview;
        }

        return $this->actingAs($user)->post(route('properties.import'), [
            'preview_token' => $preview->viewData('token'),
        ]);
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
        $response = $this->importThroughPreview($this->admin, [
            'file' => $this->workbookUpload($this->headers(), [$row]),
        ]);
        $response->assertRedirect(route('properties.index'))
            ->assertSessionHas('error')
            ->assertSessionHas('import_summary', ['imported' => 0, 'failed' => 1]);
        $this->assertStringContainsString(mb_strtolower($messagePart), mb_strtolower(implode(' ', session('import_errors', []))));
    }
}
