<?php

namespace Tests\Feature\Chatbot;

use App\Ai\Tools\SearchPublishedProjects;
use App\Models\Phase;
use App\Models\Project;
use App\Models\Property;
use App\Models\PropertyStatus;
use App\Models\PropertyType;
use App\Services\Chatbot\PublicProjectSearchService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Laravel\Ai\Tools\Request;
use Tests\TestCase;

class PublicProjectSearchServiceTest extends TestCase
{
    use RefreshDatabase;

    private PropertyStatus $available;

    private PropertyStatus $reserved;

    private PropertyStatus $sold;

    private PropertyType $type;

    protected function setUp(): void
    {
        parent::setUp();

        $this->available = PropertyStatus::factory()->available()->create();
        $this->reserved = PropertyStatus::factory()->reserved()->create();
        $this->sold = PropertyStatus::factory()->sold()->create();
        $this->type = PropertyType::factory()->create(['name' => 'Appartement']);
    }

    public function test_returns_only_projects_currently_published_on_the_public_portal(): void
    {
        $published = $this->project();
        $this->project(['status' => false]);
        $this->project(['is_published' => false]);
        $this->project(['published_at' => now()->addDay()]);

        $results = app(PublicProjectSearchService::class)->search();

        $this->assertSame([$published->reference], array_column($results, 'reference'));
    }

    public function test_filters_city_name_reference_and_address(): void
    {
        $match = $this->project([
            'reference' => 'PRJ-CASA-01',
            'label' => 'Résidence Palmier',
            'city' => 'Casablanca',
            'address' => '42 avenue des Fleurs',
            'description' => 'À deux pas du parc',
        ]);
        $other = $this->project(['label' => 'Résidence Marina', 'city' => 'Rabat']);
        $service = app(PublicProjectSearchService::class);

        $this->assertSame([$match->reference], array_column($service->search(['city' => 'Casa']), 'reference'));
        $this->assertSame([$match->reference], array_column($service->search(['search' => 'Palmier']), 'reference'));
        $this->assertSame([$match->reference], array_column($service->search(['search' => 'PRJ-CASA']), 'reference'));
        $this->assertSame([$match->reference], array_column($service->search(['search' => 'avenue des Fleurs']), 'reference'));
        $this->assertSame([$match->reference], array_column($service->search(['search' => 'pas du parc']), 'reference'));
        $this->assertSame([$match->reference], array_column($service->search(['reference' => 'CASA-01']), 'reference'));
        $this->assertNotContains($other->reference, array_column($service->search(['city' => 'Casa']), 'reference'));
    }

    public function test_exact_project_reference_and_city_use_equality_while_partial_filters_remain(): void
    {
        $exact = $this->project(['reference' => 'PRJ-CASA-01', 'city' => 'Casablanca']);
        $similarReference = $this->project(['reference' => 'PRJ-CASA-010', 'city' => 'Casablanca']);
        $similarCity = $this->project(['reference' => 'PRJ-NORTH-01', 'city' => 'Casablanca Nord']);
        $service = app(PublicProjectSearchService::class);

        $this->assertSame([$exact->reference], array_column($service->search(['exact_reference' => 'PRJ-CASA-01']), 'reference'));
        $this->assertSame([$exact->reference, $similarReference->reference], array_column($service->search(['reference' => 'PRJ-CASA-01']), 'reference'));
        $this->assertSame([$exact->reference, $similarReference->reference], array_column($service->search(['exact_city' => 'Casablanca']), 'reference'));
        $this->assertContains($similarCity->reference, array_column($service->search(['city' => 'Casablanca']), 'reference'));
        $this->assertContains($similarReference->reference, array_column($service->search(['search' => 'PRJ-CASA-01']), 'reference'));
    }

    public function test_verified_multilingual_city_aliases_return_the_same_exact_project_results(): void
    {
        $cities = [
            'Casablanca' => ['Casablanca', 'Casa', 'الدار البيضاء'],
            'Marrakech' => ['Marrakech', 'Marrakesh', 'مراكش', 'مراكشة', 'مدينة مراكش'],
            'Tanger' => ['Tanger', 'Tangier', 'طنجة'],
        ];

        foreach (array_keys($cities) as $city) {
            $this->project(['city' => $city, 'label' => 'Projet '.$city]);
        }

        $service = app(PublicProjectSearchService::class);

        foreach ($cities as $canonicalCity => $aliases) {
            $expected = array_column($service->search(['exact_city' => $canonicalCity]), 'reference');

            foreach ($aliases as $alias) {
                $this->assertSame($expected, array_column($service->search(['exact_city' => $alias]), 'reference'));
            }
        }

        $this->assertSame([], $service->search(['exact_city' => 'Unknown City']));
    }

    public function test_counts_only_published_and_available_properties_and_keeps_zero_count_projects(): void
    {
        $project = $this->project();
        $firstPhase = $this->phase($project);
        $secondPhase = $this->phase($project);

        foreach (range(1, 4) as $_) {
            $this->property($firstPhase);
        }
        foreach (range(1, 3) as $_) {
            $this->property($secondPhase);
        }

        $this->property($firstPhase, ['property_status_id' => $this->reserved->id]);
        $this->property($firstPhase, ['property_status_id' => $this->sold->id]);
        $this->property($firstPhase, ['is_published' => false]);
        $this->property($firstPhase, ['published_at' => now()->addDay()]);
        $this->property($firstPhase, [], ['is_published' => false]);

        $zeroProject = $this->project(['reference' => 'PRJ-ZERO']);
        $results = app(PublicProjectSearchService::class)->search();
        $projectResult = collect($results)->firstWhere('reference', $project->reference);
        $zeroResult = collect($results)->firstWhere('reference', $zeroProject->reference);

        $this->assertSame(7, $projectResult['available_properties_count']);
        $this->assertSame(0, $zeroResult['available_properties_count']);
    }

    public function test_returns_the_named_public_project_url_and_public_fields_only(): void
    {
        $project = $this->project(['description' => 'Public description']);
        $before = $project->fresh()->getAttributes();

        $result = app(PublicProjectSearchService::class)->search()[0];

        $this->assertSame(route('public.projects.show', ['reference' => $project->reference]), $result['url']);
        $this->assertSame([
            'reference', 'name', 'city', 'address', 'description', 'opening_date',
            'available_properties_count', 'url', 'url_unavailable_reason',
        ], array_keys($result));
        $this->assertSame($before, $project->fresh()->getAttributes());
        $this->assertSame('Public description', $result['description']);
    }

    public function test_handles_missing_public_description_and_empty_address(): void
    {
        $project = $this->project(['description' => null, 'address' => '']);
        $result = app(PublicProjectSearchService::class)->search()[0];

        $this->assertSame($project->reference, $result['reference']);
        $this->assertNull($result['description']);
        $this->assertSame('', $result['address']);
    }

    public function test_returns_empty_results_caps_limit_and_validates_criteria(): void
    {
        $this->assertSame([], app(PublicProjectSearchService::class)->search(['city' => 'Absentia']));

        for ($index = 0; $index < 7; $index++) {
            $this->project(['reference' => 'PRJ-CAP-'.$index]);
        }

        config(['chatbot.project_search.max_results' => 9]);
        $this->assertCount(5, app(PublicProjectSearchService::class)->search(['limit' => 5]));
        $this->expectException(ValidationException::class);
        app(PublicProjectSearchService::class)->search(['unknown' => 'value']);
    }

    public function test_tool_returns_explicit_empty_result_and_rejects_invalid_input(): void
    {
        $tool = new SearchPublishedProjects;
        $empty = json_decode((string) $tool->handle(new Request(['city' => 'Absentia'])), true, flags: JSON_THROW_ON_ERROR);
        $invalid = json_decode((string) $tool->handle(new Request(['limit' => 6])), true, flags: JSON_THROW_ON_ERROR);

        $this->assertSame(0, $empty['result_count']);
        $this->assertSame([], $empty['projects']);
        $this->assertSame('invalid_criteria', $invalid['error']);
    }

    private function project(array $overrides = []): Project
    {
        return Project::factory()->create(array_merge([
            'reference' => 'PRJ-'.fake()->unique()->numerify('####'),
            'label' => 'Projet Exemple',
            'city' => 'Casablanca',
            'address' => '1 rue du CRM',
            'status' => true,
            'is_published' => true,
            'published_at' => null,
        ], $overrides));
    }

    private function phase(Project $project, array $overrides = []): Phase
    {
        return Phase::factory()->create(array_merge([
            'project_id' => $project->id,
            'status' => true,
            'is_published' => true,
            'published_at' => null,
        ], $overrides));
    }

    private function property(Phase $phase, array $overrides = [], array $phaseOverrides = []): Property
    {
        if ($phaseOverrides !== []) {
            $phase = $this->phase($phase->project, $phaseOverrides);
        }

        return Property::factory()->create(array_merge([
            'phase_id' => $phase->id,
            'property_type_id' => $this->type->id,
            'property_status_id' => $this->available->id,
            'is_published' => true,
            'published_at' => null,
        ], $overrides));
    }
}
