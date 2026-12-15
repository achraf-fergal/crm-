<?php

namespace Tests\Feature\Chatbot;

use App\Models\Phase;
use App\Models\Project;
use App\Models\Property;
use App\Models\PropertyAttribute;
use App\Models\PropertyAttributeValue;
use App\Models\PropertyStatus;
use App\Models\PropertyType;
use App\Services\Chatbot\PublicKnowledgeDocumentBuilder;
use App\Services\Chatbot\PublicPropertySearchService;
use App\Services\PropertyAttributeValueService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublicKnowledgeDocumentBuilderTest extends TestCase
{
    use RefreshDatabase;

    private PropertyStatus $available;

    private PropertyStatus $reserved;

    protected function setUp(): void
    {
        parent::setUp();

        $this->available = PropertyStatus::factory()->available()->create();
        $this->reserved = PropertyStatus::factory()->reserved()->create();
    }

    public function test_builds_only_published_project_documents_and_embeds_only_published_phases(): void
    {
        $project = $this->project(['reference' => 'PRJ-PUBLIC']);
        $this->phase($project, ['reference' => 'PH-PUBLIC', 'name' => 'Tranche publique']);
        $this->phase($project, [
            'reference' => 'PH-PRIVATE',
            'name' => 'Tranche privée',
            'is_published' => false,
        ]);
        $this->project(['reference' => 'PRJ-UNPUBLISHED', 'is_published' => false]);

        $documents = app(PublicKnowledgeDocumentBuilder::class)->build();
        $projectDocuments = array_values(array_filter($documents, fn (array $document): bool => $document['document_type'] === 'project'));

        $this->assertCount(1, $projectDocuments);
        $this->assertSame('project:'.$project->id, $projectDocuments[0]['document_key']);
        $this->assertStringContainsString('Tranche publique', $projectDocuments[0]['content']);
        $this->assertStringNotContainsString('Tranche privée', $projectDocuments[0]['content']);
        $this->assertStringNotContainsString('PRJ-UNPUBLISHED', $projectDocuments[0]['content']);
    }

    public function test_a_published_project_without_published_phases_remains_eligible(): void
    {
        $project = $this->project();
        $this->phase($project, ['is_published' => false]);

        $documents = app(PublicKnowledgeDocumentBuilder::class)->build();
        $projectDocument = collect($documents)->firstWhere('document_key', 'project:'.$project->id);

        $this->assertNotNull($projectDocument);
        $this->assertStringNotContainsString('Phases publiées:', $projectDocument['content']);
        $this->assertSame([], $projectDocument['metadata']['phase_references'] ?? []);
    }

    public function test_builds_independent_phase_documents_and_keeps_project_phase_summary_compact(): void
    {
        $project = $this->project([
            'reference' => 'PRJ-PHASE-CONTEXT',
            'label' => 'Résidence Centrale',
            'city' => 'Rabat',
        ]);
        $phase = $this->phase($project, [
            'reference' => 'PH-CENTRE',
            'name' => 'Tranche Centre',
            'description' => 'Description réservée au document de phase.',
        ]);
        $this->phase($project, [
            'reference' => 'PH-NON-PUBLISHED',
            'name' => 'Phase non publiée',
            'is_published' => false,
        ]);
        $privateProject = $this->project(['is_published' => false]);
        $privatePhase = $this->phase($privateProject);

        $documents = app(PublicKnowledgeDocumentBuilder::class)->build();
        $projectDocument = collect($documents)->firstWhere('document_key', 'project:'.$project->id);
        $phaseDocument = collect($documents)->firstWhere('document_key', 'phase:'.$phase->id);

        $this->assertNotNull($phaseDocument);
        $this->assertSame(3, $phaseDocument['document_version']);
        $this->assertStringContainsString('Tranche Centre', $phaseDocument['content']);
        $this->assertStringContainsString('PH-CENTRE', $phaseDocument['content']);
        $this->assertStringContainsString('Résidence Centrale', $phaseDocument['content']);
        $this->assertStringContainsString('PRJ-PHASE-CONTEXT', $phaseDocument['content']);
        $this->assertStringContainsString('Rabat', $phaseDocument['content']);
        $this->assertStringContainsString('Description réservée au document de phase.', $phaseDocument['content']);
        $this->assertSame([
            'city' => 'Rabat',
            'project_reference' => 'PRJ-PHASE-CONTEXT',
        ], $phaseDocument['metadata']);
        $this->assertStringContainsString('Tranche Centre', $projectDocument['content']);
        $this->assertStringContainsString('PH-CENTRE', $projectDocument['content']);
        $this->assertStringNotContainsString('Description réservée au document de phase.', $projectDocument['content']);
        $this->assertStringNotContainsString('Phase non publiée', $projectDocument['content']);
        $this->assertNull(collect($documents)->firstWhere('document_key', 'phase:'.$privatePhase->id));
        $this->assertSame(['project', 'phase'], array_values(array_unique(array_column($documents, 'document_type'))));
    }

    public function test_candidate_reconstruction_matches_build_documents_exactly_for_all_types(): void
    {
        $project = $this->project();
        $phase = $this->phase($project);
        $property = $this->property([], ['Balcon' => 'boolean'], ['Balcon' => true]);
        $builder = app(PublicKnowledgeDocumentBuilder::class);
        $documents = collect($builder->build())->keyBy('document_key');

        foreach (["project:{$project->id}", "phase:{$phase->id}", "property:{$property->id}"] as $key) {
            $this->assertSame($documents[$key], $builder->buildForCandidate($key));
            $this->assertSame($documents[$key]['content_hash'], $builder->buildForCandidate($key)['content_hash']);
        }
    }

    public function test_candidate_reconstruction_rejects_invalid_missing_and_ineligible_sources(): void
    {
        $project = $this->project();
        $phase = $this->phase($project);
        $property = Property::factory()->create([
            'phase_id' => $phase->id,
            'property_status_id' => $this->available->id,
            'is_published' => true,
            'published_at' => null,
        ]);
        $builder = app(PublicKnowledgeDocumentBuilder::class);

        foreach (['', 'property:0', 'project:01', 'phase:-1', 'unknown:1', 'phase:1x', 'project:999999999999999999999999'] as $key) {
            $this->assertNull($builder->buildForCandidate($key));
        }

        $this->assertNull($builder->buildForCandidate('project:999999'));
        $this->assertNull($builder->buildForCandidate('phase:999999'));
        $this->assertNull($builder->buildForCandidate('property:999999'));

        $project->update(['is_published' => false]);
        $this->assertNull($builder->buildForCandidate('project:'.$project->id));
        $this->assertNull($builder->buildForCandidate('phase:'.$phase->id));
        $this->assertNull($builder->buildForCandidate('property:'.$property->id));
    }

    public function test_candidate_reconstruction_rejects_unpublished_phase_and_unavailable_property(): void
    {
        $project = $this->project();
        $phase = $this->phase($project);
        $property = $this->property();
        $builder = app(PublicKnowledgeDocumentBuilder::class);

        $phase->update(['is_published' => false]);
        $this->assertNull($builder->buildForCandidate('phase:'.$phase->id));

        $property->update(['property_status_id' => $this->reserved->id]);
        $this->assertNull($builder->buildForCandidate('property:'.$property->id));
    }

    public function test_property_document_uses_core_fields_and_excludes_legacy_core_duplicates(): void
    {
        $property = $this->property(
            ['floor' => 2, 'surface_habitable' => 75, 'surface_terrasse' => 8, 'surface_cadastrale' => 90, 'has_2d' => false, 'has_3d' => true],
            ['Étage' => 'integer', 'SUR_TER' => 'decimal'],
            ['Étage' => 99, 'SUR_TER' => 999],
        );
        $property->update(['reference' => 'PROP-CORE-1']);
        $property->phase->project->update(['reference' => 'PROJECT-CORE-1']);
        $property->phase->update(['reference' => 'PHASE-CORE-1']);
        $property->propertyType->update(['name' => 'Appartement']);
        $legacyCore = PropertyAttribute::create([
            'column_key' => 'legacy_floor_duplicate', 'column_name' => 'Étage', 'aliases' => ['floor'],
            'description' => 'Legacy duplicate.', 'data_type' => 'integer', 'is_active' => true,
            'is_semantic' => true, 'is_chatbot_visible' => true, 'status' => 'approved',
        ]);
        PropertyAttributeValue::create([
            'property_id' => $property->id, 'attribute_key' => $legacyCore->column_key,
            'value_integer' => 99, 'source_header' => 'Étage',
        ]);

        $document = $this->propertyDocument($property);

        $this->assertStringContainsString('Étage: 2', $document['content']);
        $this->assertStringContainsString('Surface terrasse: 8.00', $document['content']);
        $this->assertStringContainsString('Surface habitable: 75.00', $document['content']);
        $this->assertStringNotContainsString('999', $document['content']);
        $this->assertStringNotContainsString('99', $document['content']);
        $this->assertFalse(collect($document['metadata']['semantic_attributes'] ?? [])->contains('column_key', 'legacy_floor_duplicate'));
    }

    public function test_dataset_v2_documents_are_upgraded_with_canonical_core_fields(): void
    {
        $project = $this->project([
            'reference' => 'PRJ-CONTEXT',
            'label' => 'Résidence des Jardins',
            'city' => 'Rabat',
            'address' => '10 avenue publique',
            'description' => 'Description publique du projet.',
        ]);
        $phase = $this->phase($project, [
            'reference' => 'PH-CONTEXT',
            'name' => 'Tranche Nord',
            'description' => 'Description publique de la tranche.',
        ]);
        $propertyType = PropertyType::factory()->create([
            'name' => 'Appartement',
            'fields' => ['Balcon' => 'boolean'],
            'status' => true,
        ]);
        Property::factory()->create([
            'phase_id' => $phase->id,
            'property_type_id' => $propertyType->id,
            'property_status_id' => $this->available->id,
            'reference' => 'PROP-CONTEXT',
            'title' => 'Appartement témoin',
            'description' => 'Appartement proche des jardins.',
            'dynamic_fields' => ['Balcon' => true],
            'is_published' => true,
            'published_at' => null,
        ]);

        $dataset = json_decode(file_get_contents(base_path('docs/chatbot/rag-evaluation/dataset-v2.json')), true, flags: JSON_THROW_ON_ERROR);
        $datasetDocuments = collect($dataset['documents'])->keyBy('document_id');
        $actualDocuments = app(PublicKnowledgeDocumentBuilder::class)->build();

        $this->assertSame(['project:1', 'phase:1', 'property:1'], array_column($actualDocuments, 'document_key'));
        foreach ($actualDocuments as $actualDocument) {
            $fixtureDocument = $datasetDocuments[$actualDocument['document_key']];
            unset($fixtureDocument['document_id']);
            $this->assertSame(3, $actualDocument['document_version']);
            if ($actualDocument['document_type'] !== 'property') {
                unset($fixtureDocument['document_version'], $actualDocument['document_version'], $fixtureDocument['content_hash'], $actualDocument['content_hash']);
                $this->assertSame($actualDocument, $fixtureDocument, $actualDocument['document_key']);
            } else {
                $this->assertStringContainsString('Plan 2D disponible: non', $actualDocument['content']);
                $this->assertStringContainsString('Plan 3D disponible: non', $actualDocument['content']);
                $this->assertSame('public-rag-golden-v2', $dataset['dataset_version']);
            }
        }
    }

    public function test_builds_property_documents_only_for_published_available_properties(): void
    {
        $available = $this->property();
        $this->property(['property_status_id' => $this->reserved->id]);
        $this->property(['is_published' => false]);
        $this->property(['published_at' => now()->addDay()]);
        $this->property([], [], [], [], ['is_published' => false]);
        $this->property([], [], [], ['status' => false]);

        $documents = app(PublicKnowledgeDocumentBuilder::class)->build();
        $propertyDocuments = array_values(array_filter($documents, fn (array $document): bool => $document['document_type'] === 'property'));

        $this->assertCount(1, $propertyDocuments);
        $this->assertSame('property:'.$available->id, $propertyDocuments[0]['document_key']);
    }

    public function test_property_document_includes_public_project_and_phase_context(): void
    {
        $property = $this->property(
            ['description' => 'Appartement proche des jardins.'],
            ['Balcon' => 'boolean'],
            ['Balcon' => true],
            ['reference' => 'PRJ-CONTEXT', 'label' => 'Résidence des Jardins', 'city' => 'Rabat'],
            ['reference' => 'PH-CONTEXT', 'name' => 'Tranche Nord'],
        );
        $balcony = $this->attribute('balcony_context', 'Balcon', 'boolean');
        app(PropertyAttributeValueService::class)->save($property, [$balcony->column_key => true]);

        $document = $this->propertyDocument($property);

        $this->assertStringContainsString('Appartement proche des jardins.', $document['content']);
        $this->assertStringContainsString('Résidence des Jardins', $document['content']);
        $this->assertStringContainsString('Rabat', $document['content']);
        $this->assertStringContainsString('Tranche Nord', $document['content']);
        $this->assertStringContainsString('Balcon', $document['content']);
    }

    public function test_only_public_chatbot_semantic_boolean_attributes_are_semantic_content(): void
    {
        $property = $this->property(
            [],
            [
                'Balcon' => 'boolean',
                'Jardin' => 'boolean',
                'Garage' => 'boolean',
                'Type villa' => 'text',
                'Piscine' => 'boolean',
                'Unknown feature' => 'boolean',
            ],
            [
                'Balcon' => true,
                'Jardin' => false,
                'Garage' => '0',
                'Piscine' => '1',
                'Type villa' => 'Isolée',
                'Unknown feature' => true,
            ],
        );
        foreach ([
            ['balcony_public', 'Balcon', true],
            ['garden_public', 'Jardin', false],
            ['garage_public', 'Garage', '0'],
            ['pool_public', 'Piscine', '1'],
        ] as [$key, $label, $value]) {
            $this->attribute($key, $label, 'boolean');
            app(PropertyAttributeValueService::class)->save($property, [$key => $value]);
        }

        $document = $this->propertyDocument($property);

        $this->assertStringContainsString('- Balcon', $document['content']);
        $this->assertStringContainsString('- Piscine', $document['content']);
        $this->assertStringContainsString('- Jardin : non', $document['content']);
        $this->assertStringContainsString('- Garage : non', $document['content']);
        $this->assertStringNotContainsString("\n- Jardin\n", $document['content']);
        $this->assertStringNotContainsString("\n- Garage\n", $document['content']);
        $this->assertStringNotContainsString('Type villa', $document['content']);
        $this->assertStringNotContainsString('Unknown feature', $document['content']);
        $this->assertSame(false, $document['metadata']['boolean_characteristics']['Jardin']);
        $this->assertSame(false, $document['metadata']['boolean_characteristics']['Garage']);
    }

    public function test_type_villa_and_deferred_numeric_or_conflicting_keys_are_excluded(): void
    {
        $property = $this->property(
            [],
            [
                'Type villa' => 'text',
                'Surface terrasse' => 'decimal',
                'Étage' => 'integer',
                "Nombre d'étages" => 'integer',
            ],
            [
                'Type villa' => 'Jumelée',
                'Surface terrasse' => 24,
                'Étage' => 4,
                "Nombre d'étages" => 2,
            ],
        );
        $document = $this->propertyDocument($property);

        $this->assertStringNotContainsString('Jumelée', $document['content']);
        $this->assertStringContainsString('Surface terrasse: 24', $document['content']);
        $this->assertStringContainsString('Étage: 4', $document['content']);
        $this->assertStringNotContainsString("Nombre d'étages", $document['content']);
        $this->assertArrayNotHasKey('Surface terrasse', $document['metadata']['numeric_characteristics'] ?? []);
        $this->assertArrayNotHasKey('Étage', $document['metadata']['numeric_characteristics'] ?? []);
        $this->assertArrayNotHasKey("Nombre d'étages", $document['metadata']['numeric_characteristics'] ?? []);
    }

    public function test_approved_numeric_fields_are_typed_metadata_only_when_the_definition_matches(): void
    {
        $property = $this->property(
            [],
            [
                'Nombre de chambres' => 'integer',
                'Nombre de bureaux' => 'integer',
                'Surface stockage' => 'decimal',
                'Nombre de salles de bain' => 'text',
            ],
            [
                'Nombre de chambres' => '2',
                'Nombre de bureaux' => 3,
                'Surface stockage' => 45.5,
                'Nombre de salles de bain' => 1,
            ],
        );
        foreach ([
            ['bedroom_count_public', 'Nombre de chambres', 'integer', '2'],
            ['office_count_public', 'Nombre de bureaux', 'integer', 3],
            ['storage_area_public', 'Surface stockage', 'decimal', 45.5],
        ] as [$key, $label, $type, $value]) {
            $this->attribute($key, $label, $type);
            app(PropertyAttributeValueService::class)->save($property, [$key => $value]);
        }

        $document = $this->propertyDocument($property);
        $numeric = $document['metadata']['numeric_characteristics'];

        $this->assertSame(2, $numeric['Nombre de chambres']);
        $this->assertSame(3, $numeric['Nombre de bureaux']);
        $this->assertSame(45.5, $numeric['Surface stockage']);
        $this->assertArrayNotHasKey('Nombre de salles de bain', $numeric);
        $this->assertStringContainsString('Surface stockage : 45.5', $document['content']);
        $this->assertStringContainsString('Nombre de chambres : 2', $document['content']);
    }

    public function test_private_and_unapproved_fields_never_leak_into_document_content_or_metadata(): void
    {
        $property = $this->property(
            ['price' => 987654, 'id_gesimo' => 'PRIVATE-GESIMO-ID'],
            ['Internal note' => 'text', 'Balcon' => 'boolean'],
            ['Internal note' => 'PRIVATE-DYNAMIC-VALUE', 'Balcon' => true],
        );
        $privateBalcony = PropertyAttribute::create([
            'column_key' => 'private_balcony', 'column_name' => 'Balcon', 'aliases' => [],
            'data_type' => 'boolean', 'is_active' => true, 'is_public' => false,
            'is_chatbot_visible' => true, 'is_semantic' => true, 'status' => 'approved',
        ]);
        app(PropertyAttributeValueService::class)->save($property, ['private_balcony' => true]);

        $document = $this->propertyDocument($property);
        $serialized = json_encode($document, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);

        $this->assertStringNotContainsString('987654', $serialized);
        $this->assertStringNotContainsString('PRIVATE-GESIMO-ID', $serialized);
        $this->assertStringNotContainsString('Internal note', $serialized);
        $this->assertStringNotContainsString('PRIVATE-DYNAMIC-VALUE', $serialized);
        $this->assertStringNotContainsString('Balcon', $serialized);
        $this->assertArrayNotHasKey('price', $document['metadata']);
        $this->assertArrayNotHasKey('status', $document['metadata']);
    }

    public function test_document_contract_uses_stable_public_identifiers_and_deterministic_order(): void
    {
        $firstProject = $this->project(['reference' => 'PRJ-ONE']);
        $this->project(['reference' => 'PRJ-TWO']);
        $this->property([], [], [], ['reference' => 'PRJ-THREE']);

        $builder = app(PublicKnowledgeDocumentBuilder::class);
        $first = $builder->build();
        $second = $builder->build();

        $this->assertSame(
            ['document_key', 'document_type', 'source_type', 'source_id', 'source_reference', 'title', 'content', 'metadata', 'content_hash', 'document_version'],
            array_keys($first[0]),
        );
        $this->assertSame('project:'.$firstProject->id, $first[0]['document_key']);
        $this->assertSame('project', $first[0]['source_type']);
        $this->assertSame($firstProject->id, $first[0]['source_id']);
        $this->assertSame(array_column($first, 'document_key'), array_column($second, 'document_key'));
        $this->assertSame(array_column($first, 'content_hash'), array_column($second, 'content_hash'));
    }

    public function test_hash_changes_for_approved_content_and_normalized_metadata_changes(): void
    {
        $property = $this->property(
            ['description' => 'Initial description'],
            ['Nombre de chambres' => 'integer'],
            ['Nombre de chambres' => 2],
        );
        $attribute = $this->attribute('bedroom_count_hash', 'Nombre de chambres', 'integer');
        $values = app(PropertyAttributeValueService::class);
        $values->save($property, [$attribute->column_key => 2]);
        $builder = app(PublicKnowledgeDocumentBuilder::class);
        $initialHash = $this->propertyDocument($property)['content_hash'];

        $property->update(['description' => 'Updated public description']);
        $descriptionHash = $this->propertyDocument($property)['content_hash'];
        $this->assertNotSame($initialHash, $descriptionHash);

        $values->save($property, [$attribute->column_key => 3]);
        $metadataHash = $this->propertyDocument($property)['content_hash'];
        $this->assertNotSame($descriptionHash, $metadataHash);
        $this->assertSame('sqlite', config('database.default'));
    }

    public function test_unapproved_or_administrative_changes_do_not_change_semantic_hash(): void
    {
        $property = $this->property(
            ['price' => 200000, 'dynamic_fields' => ['Internal note' => 'one']],
            ['Internal note' => 'text'],
        );
        $builder = app(PublicKnowledgeDocumentBuilder::class);
        $initialHash = $this->propertyDocument($property)['content_hash'];

        $property->update([
            'price' => 990000,
            'dynamic_fields' => ['Internal note' => 'two'],
            'is_featured' => true,
            'published_at' => now()->subDay(),
            'id_gesimo' => 'CHANGED-PRIVATE-ID',
        ]);

        $this->assertSame($initialHash, $this->propertyDocument($property)['content_hash']);
    }

    public function test_approved_public_semantic_attribute_changes_the_sqlite_built_rag_document(): void
    {
        $property = $this->property();
        $attribute = PropertyAttribute::create([
            'column_key' => 'near_sea', 'column_name' => 'Near the sea',
            'description' => 'Walking distance to the shoreline.', 'aliases' => ['near coast'],
            'data_type' => 'boolean', 'is_active' => true, 'is_filterable' => false,
            'is_public' => true,
            'is_semantic' => true, 'is_chatbot_visible' => true, 'status' => 'approved',
        ]);
        $privateAttribute = PropertyAttribute::create([
            'column_key' => 'private_note', 'column_name' => 'Private note',
            'description' => 'Internal CRM note.', 'data_type' => 'text', 'is_active' => true,
            'is_public' => false, 'is_semantic' => true, 'is_chatbot_visible' => true, 'status' => 'approved',
        ]);
        $values = app(PropertyAttributeValueService::class);
        $before = $this->propertyDocument($property);
        $values->save($property, [$attribute->column_key => true]);
        $values->save($property, [$privateAttribute->column_key => 'HIDDEN-SEMANTIC-SECRET']);
        $after = $this->propertyDocument($property);

        $this->assertNotSame($before['content_hash'], $after['content_hash']);
        $this->assertStringContainsString('Near the sea', $after['content']);
        $this->assertStringContainsString('Walking distance to the shoreline.', $after['content']);
        $this->assertStringNotContainsString('HIDDEN-SEMANTIC-SECRET', $after['content']);
        $this->assertSame('sqlite', config('database.default'));
    }

    public function test_select_option_label_is_used_in_rag_document_while_stable_value_is_stored(): void
    {
        $property = $this->property();
        $attribute = $this->attribute('terrace_finish_rag', 'Terrace finish', 'select');
        $attribute->options()->create([
            'option_value' => 'stone', 'option_label' => 'Pierre naturelle', 'is_active' => true,
        ]);
        app(PropertyAttributeValueService::class)->save($property, [$attribute->column_key => 'stone']);

        $document = $this->propertyDocument($property);

        $this->assertStringContainsString('Terrace finish', $document['content']);
        $this->assertStringContainsString('Pierre naturelle', $document['content']);
        $this->assertStringNotContainsString(' : stone', $document['content']);
        $this->assertSame('stone', PropertyAttributeValue::where('property_id', $property->id)
            ->where('attribute_key', $attribute->column_key)->value('value_text'));
        $searchResult = collect(app(PublicPropertySearchService::class)->search([
            'reference' => $property->reference,
        ]))->firstWhere('reference', $property->reference);
        $this->assertSame('Pierre naturelle', collect($searchResult['attributes'])->firstWhere('code', $attribute->column_key)['value']);
    }

    public function test_empty_metadata_and_nullable_display_fields_match_the_document_contract(): void
    {
        $project = $this->project([
            'reference' => '',
            'label' => '',
            'city' => '',
        ]);
        $phase = $this->phase($project, [
            'reference' => '',
            'name' => '',
        ]);

        $document = collect(app(PublicKnowledgeDocumentBuilder::class)->build())
            ->firstWhere('document_key', 'phase:'.$phase->id);

        $this->assertSame([], $document['metadata']);
        $this->assertNull($document['source_reference']);
        $this->assertNull($document['title']);
        $this->assertSame($phase->id, $document['source_id']);
        $this->assertSame('phase', $document['document_type']);
        $this->assertSame('phase:'.$phase->id, $document['document_key']);
        $this->assertSame(3, $document['document_version']);
        $this->assertMatchesRegularExpression('/^[a-f0-9]{64}$/', $document['content_hash']);
    }

    public function test_test_database_uses_isolated_sqlite_connection(): void
    {
        $this->assertSame('sqlite', config('database.default'));
        $this->assertSame('sqlite', \DB::connection()->getDriverName());
        $this->assertSame(':memory:', config('database.connections.sqlite.database'));
    }

    public function test_boolean_spellings_are_consistent_in_builder_metadata_and_sql_search(): void
    {
        $cases = [
            [true, true], [false, false], [1, true], [0, false],
            ['1', true], ['0', false], ['true', true], ['false', false],
            ['TRUE', true], ['False', false], ['oui', true], ['non', false],
            ['OUI', true], ['NON', false], ['yes', true], ['no', false],
            ['YES', true], ['No', false],
        ];

        foreach ($cases as $index => [$storedValue, $expected]) {
            $property = $this->property([], ['Balcon' => 'boolean'], ['Balcon' => $storedValue]);
            $attribute = $this->attribute('balcony_case_'.$index, 'Balcon', 'boolean');
            $attribute->update(['is_filterable' => true]);
            app(PropertyAttributeValueService::class)->save($property, [$attribute->column_key => $storedValue]);
            $document = $this->propertyDocument($property);

            $this->assertSame($expected, $document['metadata']['boolean_characteristics']['Balcon']);

            $result = collect(app(PublicPropertySearchService::class)->search(['search' => $property->reference, 'balcony' => $expected]))
                ->firstWhere('reference', $property->reference);

            $this->assertNotNull($result, 'Stored boolean '.var_export($storedValue, true).' was not returned by SQL search.');
            $this->assertSame($expected, $result['balcony']);
        }
    }

    /** @return array<string, mixed> */
    private function propertyDocument(Property $property): array
    {
        return collect(app(PublicKnowledgeDocumentBuilder::class)->build())
            ->first(fn (array $document): bool => $document['document_key'] === 'property:'.$property->id);
    }

    /**
     * @param  array<string, mixed>  $propertyOverrides
     * @param  array<string, string>  $fieldDefinitions
     * @param  array<string, mixed>  $dynamicFields
     * @param  array<string, mixed>  $projectOverrides
     * @param  array<string, mixed>  $phaseOverrides
     */
    private function property(
        array $propertyOverrides = [],
        array $fieldDefinitions = [],
        array $dynamicFields = [],
        array $projectOverrides = [],
        array $phaseOverrides = [],
    ): Property {
        $project = $this->project($projectOverrides);
        $phase = $this->phase($project, $phaseOverrides);
        $propertyType = PropertyType::factory()->create([
            'name' => 'Type-'.fake()->unique()->numerify('####'),
            'fields' => $fieldDefinitions,
            'status' => true,
        ]);

        return Property::factory()->create(array_merge([
            'phase_id' => $phase->id,
            'property_type_id' => $propertyType->id,
            'property_status_id' => $this->available->id,
            'reference' => 'PROP-'.fake()->unique()->numerify('####'),
            'title' => 'Appartement témoin',
            'description' => 'Description publique témoin.',
            'surface' => 80,
            'price' => 300000,
            'dynamic_fields' => $dynamicFields,
            'is_published' => true,
            'published_at' => null,
        ], $propertyOverrides));
    }

    private function attribute(string $key, string $label, string $type): PropertyAttribute
    {
        return PropertyAttribute::create([
            'column_key' => $key,
            'column_name' => $label,
            'aliases' => [],
            'data_type' => $type,
            'is_active' => true,
            'is_public' => true,
            'is_filterable' => false,
            'is_chatbot_visible' => true,
            'is_semantic' => true,
            'status' => 'approved',
        ]);
    }

    /** @param array<string, mixed> $overrides */
    private function project(array $overrides = []): Project
    {
        return Project::factory()->create(array_merge([
            'reference' => 'PRJ-'.fake()->unique()->numerify('####'),
            'label' => 'Résidence témoin',
            'city' => 'Rabat',
            'address' => '10 avenue publique',
            'description' => 'Description publique du projet.',
            'status' => true,
            'is_published' => true,
            'published_at' => null,
            'is_featured' => false,
        ], $overrides));
    }

    /** @param array<string, mixed> $overrides */
    private function phase(Project $project, array $overrides = []): Phase
    {
        return Phase::factory()->create(array_merge([
            'project_id' => $project->id,
            'reference' => 'PH-'.fake()->unique()->numerify('####'),
            'name' => 'Tranche témoin',
            'description' => 'Description publique de la tranche.',
            'status' => true,
            'is_published' => true,
            'published_at' => null,
        ], $overrides));
    }
}
