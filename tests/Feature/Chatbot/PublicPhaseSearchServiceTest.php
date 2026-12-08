<?php

namespace Tests\Feature\Chatbot;

use App\Ai\Tools\SearchPublishedPhases;
use App\Models\Phase;
use App\Models\Project;
use App\Services\Chatbot\PublicPhaseSearchService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Laravel\Ai\Tools\Request;
use Tests\TestCase;

class PublicPhaseSearchServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_searches_only_published_phases_with_published_parents(): void
    {
        $project = $this->project();
        $published = $this->phase($project, [
            'reference' => 'PH-RABAT-CENTRE',
            'name' => 'Tranche Centre',
            'description' => 'Appartements autour du jardin.',
        ]);
        $this->phase($project, ['reference' => 'PH-HIDDEN', 'is_published' => false]);
        $hiddenProject = $this->project(['reference' => 'PRJ-HIDDEN', 'is_published' => false]);
        $this->phase($hiddenProject, ['reference' => 'PH-HIDDEN-PARENT']);

        $results = app(PublicPhaseSearchService::class)->search(['search' => 'jardin']);

        $this->assertSame([$published->reference], array_column($results, 'reference'));
        $this->assertSame([
            'reference' => $project->reference,
            'name' => $project->label,
            'city' => $project->city,
        ], $results[0]['project']);
    }

    public function test_search_supports_phase_project_and_city_criteria(): void
    {
        $project = $this->project(['reference' => 'PRJ-CASA', 'city' => 'Casablanca']);
        $phase = $this->phase($project, ['reference' => 'PH-CASA-01', 'name' => 'Jardin Vert']);
        $this->phase($this->project(['reference' => 'PRJ-RABAT', 'city' => 'Rabat']), [
            'reference' => 'PH-RABAT-01',
            'name' => 'Jardin Bleu',
        ]);
        $service = app(PublicPhaseSearchService::class);

        $this->assertSame([$phase->reference], array_column($service->search(['search' => 'PH-CASA']), 'reference'));
        $this->assertSame([$phase->reference], array_column($service->search(['search' => 'Vert']), 'reference'));
        $this->assertSame([$phase->reference], array_column($service->search(['project_reference' => 'PRJ-CASA']), 'reference'));
        $this->assertSame([$phase->reference], array_column($service->search(['city' => 'Casa']), 'reference'));
    }

    public function test_exact_phase_reference_project_reference_and_city_use_equality(): void
    {
        $project = $this->project(['reference' => 'PRJ-CASA-01', 'city' => 'Casablanca']);
        $exact = $this->phase($project, ['reference' => 'PH-CASA-01']);
        $similarReference = $this->phase($project, ['reference' => 'PH-CASA-010']);
        $similarProject = $this->phase($this->project([
            'reference' => 'PRJ-CASA-010',
            'city' => 'Casablanca',
        ]), ['reference' => 'PH-OTHER-01']);
        $similarCity = $this->phase($this->project([
            'reference' => 'PRJ-NORTH-01',
            'city' => 'Casablanca Nord',
        ]), ['reference' => 'PH-NORTH-01']);
        $service = app(PublicPhaseSearchService::class);

        $this->assertSame([$exact->reference], array_column($service->search(['exact_reference' => 'PH-CASA-01']), 'reference'));
        $this->assertSame([$exact->reference, $similarReference->reference], array_column($service->search(['search' => 'PH-CASA-01']), 'reference'));
        $this->assertSame([$exact->reference, $similarReference->reference], array_column($service->search(['project_reference' => 'PRJ-CASA-01']), 'reference'));
        $this->assertSame(
            [$exact->reference, $similarReference->reference, $similarProject->reference],
            array_column($service->search(['exact_city' => 'Casablanca']), 'reference'),
        );
        $this->assertContains($similarCity->reference, array_column($service->search(['city' => 'Casablanca']), 'reference'));
    }

    public function test_verified_multilingual_city_aliases_return_the_same_exact_phase_results(): void
    {
        $cities = [
            'Casablanca' => ['Casablanca', 'Casa', 'الدار البيضاء'],
            'Marrakech' => ['Marrakech', 'Marrakesh', 'مراكش'],
            'Tanger' => ['Tanger', 'Tangier', 'طنجة'],
        ];

        foreach (array_keys($cities) as $city) {
            $this->phase($this->project(['city' => $city]));
        }

        $service = app(PublicPhaseSearchService::class);

        foreach ($cities as $canonicalCity => $aliases) {
            $expected = array_column($service->search(['exact_city' => $canonicalCity]), 'reference');

            foreach ($aliases as $alias) {
                $this->assertSame($expected, array_column($service->search(['exact_city' => $alias]), 'reference'));
            }
        }

        $this->assertSame([], $service->search(['exact_city' => 'Unknown City']));
    }

    public function test_results_are_bounded_and_only_contain_public_fields(): void
    {
        $project = $this->project();
        for ($index = 0; $index < 7; $index++) {
            $this->phase($project, ['reference' => 'PH-LIMIT-'.$index]);
        }

        $results = app(PublicPhaseSearchService::class)->search(['limit' => 5]);
        $serialized = json_encode($results, JSON_THROW_ON_ERROR);

        $this->assertCount(5, $results);
        $this->assertSame(['reference', 'name', 'description', 'project'], array_keys($results[0]));
        $this->assertStringNotContainsString('status', $serialized);
        $this->assertStringNotContainsString('published_at', $serialized);
        $this->assertStringNotContainsString('project_id', $serialized);
    }

    public function test_rejects_unknown_invalid_and_out_of_range_criteria(): void
    {
        $service = app(PublicPhaseSearchService::class);

        try {
            $service->search(['private' => 'value']);
            $this->fail('Unknown criteria should be rejected.');
        } catch (ValidationException) {
            $this->addToAssertionCount(1);
        }

        try {
            $service->search(['limit' => 6]);
            $this->fail('Out-of-range limit should be rejected.');
        } catch (ValidationException) {
            $this->addToAssertionCount(1);
        }

        try {
            $service->search(['search' => ['invalid']]);
            $this->fail('Non-string search criteria should be rejected.');
        } catch (ValidationException) {
            $this->addToAssertionCount(1);
        }
    }

    public function test_tool_returns_results_and_explicit_validation_error(): void
    {
        $project = $this->project();
        $phase = $this->phase($project, ['reference' => 'PH-TOOL']);
        $tool = new SearchPublishedPhases;
        $result = json_decode((string) $tool->handle(new Request(['search' => 'PH-TOOL'])), true, flags: JSON_THROW_ON_ERROR);
        $invalid = json_decode((string) $tool->handle(new Request(['limit' => 8])), true, flags: JSON_THROW_ON_ERROR);

        $this->assertSame(1, $result['result_count']);
        $this->assertSame($phase->reference, $result['phases'][0]['reference']);
        $this->assertSame('invalid_criteria', $invalid['error']);
    }

    private function project(array $overrides = []): Project
    {
        return Project::factory()->create(array_merge([
            'reference' => 'PRJ-'.fake()->unique()->numerify('####'),
            'label' => 'Résidence Exemple',
            'city' => 'Casablanca',
            'status' => true,
            'is_published' => true,
            'published_at' => null,
        ], $overrides));
    }

    private function phase(Project $project, array $overrides = []): Phase
    {
        return Phase::factory()->create(array_merge([
            'project_id' => $project->id,
            'reference' => 'PH-'.fake()->unique()->numerify('####'),
            'name' => 'Tranche Exemple',
            'description' => 'Description publique.',
            'status' => true,
            'is_published' => true,
            'published_at' => null,
        ], $overrides));
    }
}
