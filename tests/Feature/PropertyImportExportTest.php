<?php

namespace Tests\Feature;

use App\Models\Phase;
use App\Models\Project;
use App\Models\Property;
use App\Models\PropertyStatus;
use App\Models\PropertyType;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class PropertyImportExportTest extends TestCase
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

        $role = Role::firstOrCreate(['name' => 'Test Admin']);
        Permission::firstOrCreate(['name' => 'properties.view']);
        Permission::firstOrCreate(['name' => 'properties.create']);
        $role->givePermissionTo(['properties.view', 'properties.create']);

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
        $this->admin->assignRole('Test Admin');
        $this->project->agents()->attach($this->admin);
    }

    public function test_admin_can_export_properties_csv(): void
    {
        Property::factory()->create([
            'phase_id' => $this->phase->id,
            'property_type_id' => $this->propertyType->id,
            'property_status_id' => $this->availableStatus->id,
            'title' => 'Bien exporté',
        ]);

        $response = $this->actingAs($this->admin)
            ->get(route('properties.export', 'csv'));

        $response->assertOk()
            ->assertHeader('content-type', 'text/csv; charset=UTF-8');

        $file = $response->baseResponse->getFile();
        $content = file_get_contents($file->getPathname());
        $this->assertStringContainsString('Bien exporté', $content);
    }

    public function test_admin_can_export_properties_excel(): void
    {
        Property::factory()->create([
            'phase_id' => $this->phase->id,
            'property_type_id' => $this->propertyType->id,
            'property_status_id' => $this->availableStatus->id,
        ]);

        $response = $this->actingAs($this->admin)
            ->get(route('properties.export', 'xlsx'));

        $response->assertOk()
            ->assertHeader('content-type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    }

    public function test_admin_can_download_import_template(): void
    {
        $response = $this->actingAs($this->admin)
            ->get(route('properties.import.template'));

        $response->assertOk()
            ->assertHeader('content-type', 'text/csv; charset=UTF-8');

        $file = $response->baseResponse->getFile();
        $content = file_get_contents($file->getPathname());
        $this->assertStringContainsString('Référence', $content);
    }

    public function test_admin_can_import_properties_from_csv(): void
    {
        $csv = "Référence;Titre;Description;Projet;Tranche;Type;Statut;Surface;Prix\n";
        $csv .= "PROP-IMP-001;Appartement importé;Description;Résidence Atlas;Phase 1;Appartement;Disponible;85;750000\n";

        $file = UploadedFile::fake()->createWithContent('properties.csv', $csv);

        $response = $this->actingAs($this->admin)
            ->post(route('properties.import'), ['file' => $file]);

        $response->assertRedirect(route('properties.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('properties', ['reference' => 'PROP-IMP-001']);
    }

    public function test_import_properties_reports_validation_errors(): void
    {
        $csv = "Référence;Titre;Description;Projet;Tranche;Type;Statut;Surface;Prix\n";
        $csv .= ";Appartement;Description;Résidence Atlas;Phase 1;Appartement;Disponible;85;750000\n";

        $file = UploadedFile::fake()->createWithContent('properties.csv', $csv);

        $response = $this->actingAs($this->admin)
            ->post(route('properties.import'), ['file' => $file]);

        $response->assertRedirect()
            ->assertSessionHas('error')
            ->assertSessionHas('import_errors');
    }
}
