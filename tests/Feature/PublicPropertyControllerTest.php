<?php

namespace Tests\Feature;

use App\Models\Phase;
use App\Models\Project;
use App\Models\Property;
use App\Models\PropertyAttribute;
use App\Models\PropertyStatus;
use App\Models\PropertyType;
use App\Services\PropertyAttributeValueService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublicPropertyControllerTest extends TestCase
{
    use RefreshDatabase;

    private Project $project;

    private Phase $phase;

    private PropertyType $propertyType;

    private PropertyStatus $availableStatus;

    protected function setUp(): void
    {
        parent::setUp();

        $this->availableStatus = PropertyStatus::factory()->available()->create();

        $this->project = Project::factory()->create([
            'city' => 'Casablanca',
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
    }

    private function createProperty(array $overrides = []): Property
    {
        return Property::factory()->create(array_merge([
            'phase_id' => $this->phase->id,
            'property_type_id' => $this->propertyType->id,
            'property_status_id' => $this->availableStatus->id,
            'is_published' => true,
        ], $overrides));
    }

    public function test_public_properties_page_loads(): void
    {
        $this->createProperty(['title' => 'Villa de luxe']);

        $response = $this->get(route('public.properties.index'));

        $response->assertOk()
            ->assertSee('Villa de luxe')
            ->assertSee('Tous les projets')
            ->assertSee('Tous les types');
    }

    public function test_can_filter_properties_by_project(): void
    {
        $property = $this->createProperty(['title' => 'Bien dans le projet']);

        $otherProject = Project::factory()->create([
            'status' => true,
            'is_published' => true,
        ]);
        $otherPhase = Phase::factory()->create([
            'project_id' => $otherProject->id,
            'status' => true,
            'is_published' => true,
        ]);
        $this->createProperty([
            'phase_id' => $otherPhase->id,
            'title' => 'Autre projet',
        ]);

        $response = $this->get(route('public.properties.index', ['project' => $this->project->id]));

        $response->assertOk()
            ->assertSee('Bien dans le projet')
            ->assertDontSee('Autre projet');
    }

    public function test_can_filter_properties_by_type(): void
    {
        $this->createProperty(['title' => 'Appartement T3']);

        $otherType = PropertyType::factory()->create(['name' => 'Villa', 'status' => true]);
        $this->createProperty([
            'property_type_id' => $otherType->id,
            'title' => 'Villa avec piscine',
        ]);

        $response = $this->get(route('public.properties.index', ['type' => $this->propertyType->id]));

        $response->assertOk()
            ->assertSee('Appartement T3')
            ->assertDontSee('Villa avec piscine');
    }

    public function test_can_filter_properties_by_city(): void
    {
        $this->createProperty(['title' => 'Bien Casa']);

        $otherProject = Project::factory()->create([
            'city' => 'Rabat',
            'status' => true,
            'is_published' => true,
        ]);
        $otherPhase = Phase::factory()->create([
            'project_id' => $otherProject->id,
            'status' => true,
            'is_published' => true,
        ]);
        $this->createProperty([
            'phase_id' => $otherPhase->id,
            'title' => 'Bien Rabat',
        ]);

        $response = $this->get(route('public.properties.index', ['city' => 'Casablanca']));

        $response->assertOk()
            ->assertSee('Bien Casa')
            ->assertDontSee('Bien Rabat');
    }

    public function test_can_filter_properties_by_price_range(): void
    {
        $this->createProperty(['title' => 'Bien bon marché', 'price' => 500000]);
        $this->createProperty(['title' => 'Bien cher', 'price' => 2000000]);

        $response = $this->get(route('public.properties.index', [
            'price_min' => 400000,
            'price_max' => 600000,
        ]));

        $response->assertOk()
            ->assertSee('Bien bon marché')
            ->assertDontSee('Bien cher');
    }

    public function test_can_filter_properties_by_surface_range(): void
    {
        $this->createProperty(['title' => 'Petit bien', 'surface' => 50]);
        $this->createProperty(['title' => 'Grand bien', 'surface' => 300]);

        $response = $this->get(route('public.properties.index', [
            'surface_min' => 40,
            'surface_max' => 100,
        ]));

        $response->assertOk()
            ->assertSee('Petit bien')
            ->assertDontSee('Grand bien');
    }

    public function test_can_search_properties(): void
    {
        $this->createProperty(['title' => 'Résidence Atlas', 'reference' => 'REF-1234']);
        $this->createProperty(['title' => 'Autre bien']);

        $response = $this->get(route('public.properties.index', ['search' => 'Atlas']));

        $response->assertOk()
            ->assertSee('Résidence Atlas')
            ->assertDontSee('Autre bien');
    }

    public function test_can_sort_properties_by_price(): void
    {
        $this->createProperty(['title' => 'Bien 1', 'price' => 1000000]);
        $this->createProperty(['title' => 'Bien 2', 'price' => 500000]);

        $response = $this->get(route('public.properties.index', ['sort' => 'price_asc']));

        $response->assertOk();
        $this->assertStringContainsString('Bien 2', $response->getContent());
        $this->assertTrue(
            strpos($response->getContent(), 'Bien 2') < strpos($response->getContent(), 'Bien 1'),
            'Les biens devraient être triés par prix croissant.'
        );
    }

    public function test_unpublished_properties_are_not_listed(): void
    {
        $this->createProperty(['title' => 'Bien publié', 'is_published' => true]);
        $this->createProperty(['title' => 'Bien non publié', 'is_published' => false]);

        $response = $this->get(route('public.properties.index'));

        $response->assertOk()
            ->assertSee('Bien publié')
            ->assertDontSee('Bien non publié');
    }

    public function test_reset_button_clears_filters(): void
    {
        $this->get(route('public.properties.index'))
            ->assertOk()
            ->assertSee(route('public.properties.index'));
    }

    public function test_show_displays_3d_and_2d_plans_when_available(): void
    {
        @mkdir(public_path('plans'), 0777, true);
        file_put_contents(public_path('plans/I1A02_3D.jpg'), 'fake');
        file_put_contents(public_path('plans/I1A02_2D.jpg'), 'fake');

        $property = $this->createProperty([
            'reference' => 'I1A02',
            'title' => 'Appartement I1A02 (F4 - RDC)',
        ]);

        $response = $this->get(route('public.properties.show', $property->reference));

        $response->assertOk();
        $response->assertSee('plans/I1A02_3D.jpg');
        $response->assertSee('plans/I1A02_2D.jpg');
        $response->assertSee('Visualisation 3D');
        $response->assertSee('Plan 2D');

        @unlink(public_path('plans/I1A02_3D.jpg'));
        @unlink(public_path('plans/I1A02_2D.jpg'));
    }

    public function test_show_falls_back_to_gallery_when_plans_not_available(): void
    {
        $property = $this->createProperty([
            'reference' => 'BIEN-NO-PLANS-999',
            'title' => 'Bien sans plans',
        ]);

        $response = $this->get(route('public.properties.show', $property->reference));

        $response->assertOk();
        $response->assertSee('Galerie');
        $response->assertDontSee('plans/BIEN-NO-PLANS-999_3D.jpg');
    }

    public function test_public_detail_uses_approved_eav_and_core_values_over_legacy_json(): void
    {
        $property = $this->createProperty([
            'reference' => 'PUBLIC-CANONICAL-01',
            'floor' => 4,
            'floor' => 4,
            'dynamic_fields' => ['Étage' => 99, 'Courtyard feature' => 'Old legacy value'],
        ]);
        $attribute = PropertyAttribute::create([
            'column_key' => 'courtyard_feature', 'column_name' => 'Courtyard feature', 'aliases' => ['Courtyard view'],
            'data_type' => 'text', 'is_active' => true, 'is_filterable' => false,
            'is_public' => true, 'is_semantic' => false, 'is_chatbot_visible' => false, 'status' => 'approved',
        ]);
        app(PropertyAttributeValueService::class)->save($property, [$attribute->column_key => 'New approved value']);

        $this->get(route('public.properties.show', $property->reference))->assertOk()
            ->assertSee('4')
            ->assertSee('Étage')
            ->assertDontSee('>99</div>', false)
            ->assertSee('New approved value')
            ->assertDontSee('Old legacy value');
    }

    public function test_public_details_show_only_public_eav_and_allowlisted_core_values(): void
    {
        $property = $this->createProperty([
            'reference' => 'PUBLIC-ALLOWLIST-01',
            'floor' => 2,
            't360' => 'TECH-T360-SECRET',
            'id_gesimo' => 'TECH-GESIMO-SECRET',
            'dynamic_fields' => [
                'Unreviewed legacy field' => 'RAW-LEGACY-SECRET',
                'ID GESIMO' => 'RAW-ID-SECRET',
            ],
        ]);
        $publicAttribute = PropertyAttribute::create([
            'column_key' => 'public_balcony', 'column_name' => 'Balcon privé', 'aliases' => [],
            'data_type' => 'text', 'is_active' => true, 'is_public' => true, 'status' => 'approved',
        ]);
        $privateAttribute = PropertyAttribute::create([
            'column_key' => 'private_note', 'column_name' => 'Internal note', 'aliases' => [],
            'data_type' => 'text', 'is_active' => true, 'is_public' => false, 'status' => 'approved',
        ]);
        $values = app(PropertyAttributeValueService::class);
        $values->save($property, [$publicAttribute->column_key => 'EAV-ONLY-PUBLIC-VALUE']);
        $values->save($property, [$privateAttribute->column_key => 'PRIVATE-EAV-SECRET']);

        $this->get(route('public.properties.show', $property->reference))->assertOk()
            ->assertSee('EAV-ONLY-PUBLIC-VALUE')
            ->assertSee('Balcon privé')
            ->assertSee('Étage')
            ->assertDontSee('RAW-LEGACY-SECRET')
            ->assertDontSee('RAW-ID-SECRET')
            ->assertDontSee('PRIVATE-EAV-SECRET')
            ->assertDontSee('TECH-T360-SECRET')
            ->assertDontSee('TECH-GESIMO-SECRET');
    }

    public function test_public_detail_displays_select_option_label_without_changing_stored_value(): void
    {
        $property = $this->createProperty(['reference' => 'PUBLIC-SELECT-LABEL-01']);
        $attribute = PropertyAttribute::create([
            'column_key' => 'terrace_finish_public', 'column_name' => 'Terrace finish', 'aliases' => [],
            'data_type' => 'select', 'is_active' => true, 'is_filterable' => false,
            'is_public' => true, 'is_semantic' => false, 'is_chatbot_visible' => false, 'status' => 'approved',
        ]);
        $attribute->options()->create([
            'option_value' => 'stone', 'option_label' => 'Pierre naturelle', 'is_active' => true,
        ]);
        app(PropertyAttributeValueService::class)->save($property, [$attribute->column_key => 'stone']);

        $this->get(route('public.properties.show', $property->reference))->assertOk()
            ->assertSee('Pierre naturelle')
            ->assertDontSee('>stone</div>', false);

        $this->assertDatabaseHas('property_attribute_values', [
            'property_id' => $property->id, 'attribute_key' => $attribute->column_key, 'value_text' => 'stone',
        ]);
    }
}
