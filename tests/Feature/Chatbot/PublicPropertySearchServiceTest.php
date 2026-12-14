<?php

namespace Tests\Feature\Chatbot;

use App\Ai\Tools\SearchAvailableProperties;
use App\Models\Phase;
use App\Models\Project;
use App\Models\Property;
use App\Models\PropertyAttribute;
use App\Models\PropertyStatus;
use App\Models\PropertyType;
use App\Services\Chatbot\PublicCityResolver;
use App\Services\Chatbot\PublicPropertySearchService;
use App\Services\PropertyAttributeValueService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\JsonSchema\JsonSchemaTypeFactory;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Laravel\Ai\Tools\Request;
use Tests\TestCase;

class PublicPropertySearchServiceTest extends TestCase
{
    use RefreshDatabase;

    private PropertyStatus $available;

    private PropertyStatus $reserved;

    private PropertyStatus $sold;

    private PropertyType $apartmentType;

    protected function setUp(): void
    {
        parent::setUp();

        $this->available = PropertyStatus::factory()->available()->create();
        $this->reserved = PropertyStatus::factory()->reserved()->create();
        $this->sold = PropertyStatus::factory()->sold()->create();
        $this->apartmentType = PropertyType::factory()->create(['name' => 'Appartement']);
    }

    public function test_search_returns_only_published_and_available_properties(): void
    {
        $available = $this->property();
        $this->property(['is_published' => false]);
        $this->property(['property_status_id' => $this->reserved->id]);
        $this->property(['property_status_id' => $this->sold->id]);

        $results = app(PublicPropertySearchService::class)->search();

        $this->assertSame([$available->reference], array_column($results, 'reference'));
        $this->assertSame('available', $results[0]['availability']);
    }

    public function test_search_filters_city_type_price_and_surface(): void
    {
        $match = $this->property(['price' => 250000, 'surface' => 80]);
        $lyon = $this->property(['city' => 'Lyon', 'price' => 250000, 'surface' => 80]);
        $expensive = $this->property(['city' => 'Nice', 'price' => 500000, 'surface' => 80]);
        $house = $this->property(['city' => 'Nice', 'type' => 'Maison', 'price' => 250000, 'surface' => 80]);

        $service = app(PublicPropertySearchService::class);
        $cityResults = array_column($service->search(['city' => 'Nice']), 'reference');
        $this->assertContains($match->reference, $cityResults);
        $this->assertNotContains($lyon->reference, $cityResults);
        $this->assertNotContains($house->reference, array_column($service->search([
            'city' => 'Nice', 'property_type' => 'Appartement',
        ]), 'reference'));
        $this->assertContains($expensive->reference, $cityResults);
        $this->assertContains($match->reference, array_column($service->search([
            'min_price' => 200000, 'max_price' => 300000,
        ]), 'reference'));
        $this->assertContains($match->reference, array_column($service->search(['min_surface' => 70]), 'reference'));
        $this->assertContains($match->reference, array_column($service->search(['max_surface' => 90]), 'reference'));

        $results = app(PublicPropertySearchService::class)->search([
            'city' => 'Nice', 'property_type' => 'Appartement',
            'min_price' => 200000, 'max_price' => 300000,
            'min_surface' => 70, 'max_surface' => 90,
        ]);

        $this->assertSame([$match->reference], array_column($results, 'reference'));
    }

    public function test_marrakech_searches_distinguish_city_aliases_and_property_types(): void
    {
        $apartment = $this->property(['city' => 'Marrakech']);
        $house = $this->property(['city' => 'Marrakech', 'type' => 'Maison']);
        $otherCity = $this->property(['city' => 'Casablanca']);
        $service = app(PublicPropertySearchService::class);

        $allReferences = array_column($service->search(['exact_city' => 'Marrakech']), 'reference');

        foreach ([
            'Marrakech', 'Marrakesh', 'مراكش', 'مراكشة',
            'مدينة مراكش', 'مدينة مراكشة',
        ] as $city) {
            $this->assertSame(
                $allReferences,
                array_column($service->search(['exact_city' => $city]), 'reference'),
                "City alias [{$city}] should resolve to the same Marrakech records.",
            );
        }

        foreach (['Maison', 'house', 'منازل'] as $type) {
            $this->assertSame(
                [$house->reference],
                array_column($service->search(['exact_city' => 'Marrakech', 'property_type' => $type]), 'reference'),
            );
        }

        foreach (['Appartement', 'apartment', 'شقق'] as $type) {
            $this->assertSame(
                [$apartment->reference],
                array_column($service->search(['exact_city' => 'Marrakech', 'property_type' => $type]), 'reference'),
            );
        }

        $this->assertNotContains($otherCity->reference, $allReferences);
    }

    public function test_city_qualifiers_resolve_against_any_published_crm_city(): void
    {
        $rabatProperty = $this->property(['city' => 'Rabat']);
        $service = app(PublicPropertySearchService::class);
        $expected = [$rabatProperty->reference];

        foreach ([
            'Rabat',
            'مدينة Rabat',
            'في مدينة Rabat',
            'ville de Rabat',
            'dans la ville de Rabat',
            'city of Rabat',
            'in the city of Rabat',
        ] as $city) {
            $this->assertSame(
                $expected,
                array_column($service->search(['exact_city' => $city]), 'reference'),
                "City phrase [{$city}] should resolve to the published CRM city.",
            );
        }

        $this->assertSame('Unknown City', app(PublicCityResolver::class)
            ->resolve('the city of Unknown City'));
    }

    public function test_type_fallback_returns_other_types_separately_and_preserves_city_filter(): void
    {
        $house = $this->property(['city' => 'Marrakech', 'type' => 'Maison']);
        $this->property(['city' => 'Marrakech']);
        $this->property(['city' => 'Casablanca']);
        $service = app(PublicPropertySearchService::class);

        $result = $service->searchWithTypeFallback([
            'exact_city' => 'Marrakech',
            'property_type' => 'Villa',
        ]);

        $this->assertSame(0, $result['result_count']);
        $this->assertSame([], $result['properties']);
        $this->assertSame('Villa', $result['criteria']['property_type']);
        $this->assertSame(['exact_city' => 'Marrakech'], $result['alternative_types_search']['criteria']);
        $this->assertSame(2, $result['alternative_types_search']['result_count']);
        $this->assertEqualsCanonicalizing(
            ['Appartement', 'Maison'],
            array_column($result['alternative_types_search']['properties'], 'property_type'),
        );
        $this->assertContains(
            $house->reference,
            array_column($result['alternative_types_search']['properties'], 'reference'),
        );

        $emptyCity = $service->searchWithTypeFallback([
            'exact_city' => 'Marrakech Nord',
            'property_type' => 'Maison',
        ]);
        $this->assertSame(0, $emptyCity['result_count']);
        $this->assertSame(0, $emptyCity['alternative_types_search']['result_count']);
        $this->assertSame([], $emptyCity['alternative_types_search']['properties']);
    }

    public function test_verified_multilingual_property_type_aliases_return_the_same_results(): void
    {
        $house = $this->property(['city' => 'Marrakech', 'type' => 'Maison']);
        $apartment = $this->property(['city' => 'Marrakech']);
        $service = app(PublicPropertySearchService::class);

        foreach ([
            'Maison', 'house', 'houses', 'home', 'homes',
            "\u{0645}\u{0646}\u{0632}\u{0644}", "\u{0645}\u{0646}\u{0627}\u{0632}\u{0644}",
        ] as $alias) {
            $this->assertSame(
                [$house->reference],
                array_column($service->search(['exact_city' => 'Marrakech', 'property_type' => $alias]), 'reference'),
                "House alias [{$alias}] should resolve to Maison.",
            );
        }

        foreach ([
            'Appartement', 'apartment', 'apartments', 'flat', 'appartment', 'appartemnt',
            "\u{0634}\u{0642}\u{0629}", "\u{0634}\u{0642}\u{0642}",
        ] as $alias) {
            $this->assertSame(
                [$apartment->reference],
                array_column($service->search(['exact_city' => 'Marrakech', 'property_type' => $alias]), 'reference'),
                "Apartment alias [{$alias}] should resolve to Appartement.",
            );
        }

        $this->assertSame([], $service->search([
            'exact_city' => 'Marrakech',
            'property_type' => 'townhouse',
        ]));
    }

    public function test_exact_reference_project_and_city_filters_do_not_match_similar_values(): void
    {
        $exact = $this->property([
            'reference' => 'PROP-EXACT-01',
            'project_reference' => 'PRJ-SEA-01',
            'city' => 'Casablanca',
        ]);
        $similarReference = $this->property([
            'reference' => 'PROP-EXACT-010',
            'project_reference' => 'PRJ-SEA-02',
            'city' => 'Casablanca',
        ]);
        $similarProjectReference = $this->property([
            'reference' => 'PROP-OTHER-01',
            'project_reference' => 'PRJ-SEA-010',
            'city' => 'Casablanca',
        ]);
        $similarCity = $this->property([
            'reference' => 'PROP-NORTH-01',
            'project_reference' => 'PRJ-NORTH-01',
            'city' => 'Casablanca Nord',
        ]);
        $service = app(PublicPropertySearchService::class);

        $this->assertSame([$exact->reference], array_column($service->search(['reference' => 'PROP-EXACT-01']), 'reference'));
        $this->assertSame(
            [$exact->reference],
            array_column($service->search(['project_reference' => 'PRJ-SEA-01']), 'reference'),
        );
        $this->assertSame(
            [$exact->reference, $similarReference->reference, $similarProjectReference->reference],
            array_column($service->search(['exact_city' => 'Casablanca']), 'reference'),
        );
        $this->assertContains($similarCity->reference, array_column($service->search(['city' => 'Casablanca']), 'reference'));
        $this->assertContains($similarReference->reference, array_column($service->search(['search' => 'PROP-EXACT-01']), 'reference'));
    }

    public function test_verified_multilingual_city_aliases_return_the_same_exact_property_results(): void
    {
        $cities = [
            'Casablanca' => ['Casablanca', 'Casa', 'الدار البيضاء'],
            'Marrakech' => ['Marrakech', 'Marrakesh', 'مراكش', 'مراكشة', 'مدينة مراكش'],
            'Tanger' => ['Tanger', 'Tangier', 'طنجة'],
        ];

        foreach (array_keys($cities) as $city) {
            $this->property(['city' => $city]);
        }

        $service = app(PublicPropertySearchService::class);

        foreach ($cities as $canonicalCity => $aliases) {
            $expected = array_column($service->search(['exact_city' => $canonicalCity]), 'reference');

            foreach ($aliases as $alias) {
                $this->assertSame($expected, array_column($service->search(['exact_city' => $alias]), 'reference'));
            }
        }

        $this->assertSame([], $service->search(['exact_city' => 'Unknown City']));
    }

    public function test_search_filters_confirmed_dynamic_fields_and_handles_typed_values(): void
    {
        $match = $this->property(['dynamic_fields' => [
            'Nombre de chambres' => '2',
            'Nombre de salles de bain' => 1,
            'Balcon' => true,
            'Surface terrasse' => '18',
            "\u{00C9}tage" => '3',
        ]]);
        $this->property(['dynamic_fields' => [
            'Nombre de chambres' => 2,
            'Nombre de salles de bain' => 1,
            'Balcon' => false,
            'Surface terrasse' => 24,
        ]]);
        $this->property(['dynamic_fields' => ['Surface terrasse' => null]]);

        $this->attribute('bedroom_count', 'Nombre de chambres', 'integer');
        $this->attribute('bathroom_count', 'Nombre de salles de bain', 'integer');
        $this->attribute('balcony_flag', 'Balcon', 'boolean');
        app(PropertyAttributeValueService::class)->save($match, [
            'bedroom_count' => '2', 'bathroom_count' => 1, 'balcony_flag' => true,
        ]);

        $results = app(PublicPropertySearchService::class)->search([
            'bedrooms' => 2, 'bathrooms' => 1, 'balcony' => true,
            'min_terrace_surface' => 15,
        ]);

        $this->assertSame([$match->reference], array_column($results, 'reference'));
        $this->assertSame(2.0, $results[0]['bedrooms']);
        $this->assertSame(1.0, $results[0]['bathrooms']);
        $this->assertTrue($results[0]['balcony']);
        $this->assertSame(18.0, $results[0]['terrace_m2']);
        $this->assertSame(3.0, $results[0]['floor']);
    }

    public function test_approved_eav_value_overrides_legacy_json_fallback(): void
    {
        $property = $this->property(['dynamic_fields' => ['Balcon' => true]]);
        $attribute = PropertyAttribute::create([
            'column_key' => 'balcony_feature', 'column_name' => 'Balcon', 'aliases' => ['Balcony'],
            'data_type' => 'boolean', 'is_active' => true, 'is_filterable' => true,
            'is_public' => true,
            'is_semantic' => true, 'is_chatbot_visible' => true, 'status' => 'approved',
        ]);
        app(PropertyAttributeValueService::class)->save($property, [$attribute->column_key => false]);

        $service = app(PublicPropertySearchService::class);
        $this->assertSame([], $service->search(['balcony' => true]));
        $results = $service->search(['balcony' => false]);
        $this->assertSame([$property->reference], array_column($results, 'reference'));
        $this->assertFalse($results[0]['balcony']);

        app(PropertyAttributeValueService::class)->save($property, [$attribute->column_key => null]);
        $this->assertSame([], $service->search(['balcony' => true]), 'An explicit null must not resurrect the legacy JSON value.');
    }

    public function test_missing_dynamic_fields_are_null_and_do_not_match_dynamic_filters(): void
    {
        $property = $this->property(['dynamic_fields' => null]);

        $all = app(PublicPropertySearchService::class)->search();
        $filtered = app(PublicPropertySearchService::class)->search(['bedrooms' => 2]);

        $this->assertSame($property->reference, $all[0]['reference']);
        $this->assertNull($all[0]['bedrooms']);
        $this->assertSame([], $filtered);
    }

    public function test_approved_dynamic_attributes_support_exact_and_numeric_range_sql_filters(): void
    {
        $match = $this->property();
        $outside = $this->property();
        $attribute = PropertyAttribute::create([
            'column_key' => 'garden_area', 'column_name' => 'Garden area',
            'description' => 'Surface du jardin en mètres carrés.', 'aliases' => ['Surface jardin'],
            'data_type' => 'decimal', 'unit' => 'm²', 'is_active' => true,
            'is_public' => true,
            'is_filterable' => true, 'is_semantic' => false, 'is_chatbot_visible' => true,
            'status' => 'approved',
        ]);
        app(PropertyAttributeValueService::class)->save($match, ['Surface jardin' => '38.5']);
        app(PropertyAttributeValueService::class)->save($outside, ['garden_area' => '12']);

        $results = app(PublicPropertySearchService::class)->search([
            'attribute_filters' => [[
                'code' => $attribute->column_key,
                'operator' => 'greater_than_or_equal',
                'value' => 30,
            ]],
        ]);

        $this->assertSame([$match->reference], array_column($results, 'reference'));
    }

    public function test_explicit_false_dynamic_filter_does_not_match_missing_values(): void
    {
        $falseValue = $this->property();
        $this->property();
        $attribute = PropertyAttribute::create([
            'column_key' => 'has_lift', 'column_name' => 'Has lift', 'aliases' => ['Ascenseur'],
            'data_type' => 'boolean', 'is_active' => true, 'is_filterable' => true,
            'is_public' => true,
            'is_semantic' => false, 'is_chatbot_visible' => true, 'status' => 'approved',
        ]);
        app(PropertyAttributeValueService::class)->save($falseValue, ['Ascenseur' => false]);

        $results = app(PublicPropertySearchService::class)->search([
            'attribute_filters' => [[
                'code' => $attribute->column_key,
                'operator' => 'equals',
                'value' => false,
            ]],
        ]);

        $this->assertSame([$falseValue->reference], array_column($results, 'reference'));
    }

    public function test_dynamic_attribute_filters_support_not_equals_and_all_numeric_ranges(): void
    {
        $properties = collect([1, 2, 3])->map(fn (int $value) => $this->property(['reference' => 'RANGE-'.$value]));
        $attribute = $this->attribute('room_count_filter', 'Room count', 'integer');
        foreach ($properties->values() as $index => $property) {
            app(PropertyAttributeValueService::class)->save($property, [$attribute->column_key => $index + 1]);
        }

        $service = app(PublicPropertySearchService::class);
        foreach ([
            ['greater_than', 1, ['RANGE-2', 'RANGE-3']],
            ['greater_than_or_equal', 2, ['RANGE-2', 'RANGE-3']],
            ['less_than', 3, ['RANGE-1', 'RANGE-2']],
            ['less_than_or_equal', 2, ['RANGE-1', 'RANGE-2']],
            ['not_equals', 2, ['RANGE-1', 'RANGE-3']],
        ] as [$operator, $value, $expected]) {
            $results = $service->search(['attribute_filters' => [[
                'code' => $attribute->column_key, 'operator' => $operator, 'value' => $value,
            ]]]);
            $this->assertSame($expected, array_column($results, 'reference'), $operator);
        }
    }

    public function test_every_declared_operator_uses_normalized_typed_values_and_excludes_missing_rows(): void
    {
        $service = app(PublicPropertySearchService::class);
        $booleanAttribute = $this->attribute('operator_bool', 'Operator boolean', 'boolean');
        $booleanTrue = $this->property(['reference' => 'OP-BOOL-TRUE']);
        $booleanFalse = $this->property(['reference' => 'OP-BOOL-FALSE']);
        $this->property(['reference' => 'OP-BOOL-MISSING']);
        app(PropertyAttributeValueService::class)->save($booleanTrue, [$booleanAttribute->column_key => 'true']);
        app(PropertyAttributeValueService::class)->save($booleanFalse, [$booleanAttribute->column_key => 'false']);

        $this->assertSame(['OP-BOOL-TRUE'], $this->searchReferences($service, $booleanAttribute, 'equals', true));
        $this->assertSame(['OP-BOOL-FALSE'], $this->searchReferences($service, $booleanAttribute, 'not_equals', true));

        foreach ([
            'integer' => [
                'values' => [1, 2, 3],
                'cases' => [
                    ['equals', '2', ['OP-INTEGER-2']],
                    ['not_equals', 2, ['OP-INTEGER-1', 'OP-INTEGER-3']],
                    ['greater_than', 1, ['OP-INTEGER-2', 'OP-INTEGER-3']],
                    ['greater_than_or_equal', '2', ['OP-INTEGER-2', 'OP-INTEGER-3']],
                    ['less_than', 3, ['OP-INTEGER-1', 'OP-INTEGER-2']],
                    ['less_than_or_equal', '2', ['OP-INTEGER-1', 'OP-INTEGER-2']],
                ],
            ],
            'decimal' => [
                'values' => [1.25, 2.5, 3.75],
                'cases' => [
                    ['equals', '2.500000', ['OP-DECIMAL-2']],
                    ['not_equals', 2.5, ['OP-DECIMAL-1', 'OP-DECIMAL-3']],
                    ['greater_than', 1.25, ['OP-DECIMAL-2', 'OP-DECIMAL-3']],
                    ['greater_than_or_equal', '2.5', ['OP-DECIMAL-2', 'OP-DECIMAL-3']],
                    ['less_than', 3.75, ['OP-DECIMAL-1', 'OP-DECIMAL-2']],
                    ['less_than_or_equal', '2.5', ['OP-DECIMAL-1', 'OP-DECIMAL-2']],
                ],
            ],
        ] as $type => $typeCases) {
            $attribute = $this->attribute('operator_'.$type, 'Operator '.$type, $type);
            foreach ($typeCases['values'] as $index => $value) {
                $reference = 'OP-'.strtoupper($type).'-'.($index + 1);
                app(PropertyAttributeValueService::class)->save(
                    $this->property(['reference' => $reference]),
                    [$attribute->column_key => $value],
                );
            }
            $this->property(['reference' => 'OP-'.strtoupper($type).'-MISSING']);

            foreach ($typeCases['cases'] as [$operator, $filterValue, $expected]) {
                $this->assertSame($expected, $this->searchReferences($service, $attribute, $operator, $filterValue), $type.' '.$operator);
            }
        }

        $textAttribute = $this->attribute('operator_text', 'Operator text', 'text');
        app(PropertyAttributeValueService::class)->save($this->property(['reference' => 'OP-TEXT-1']), [$textAttribute->column_key => 'Villa Atlas']);
        app(PropertyAttributeValueService::class)->save($this->property(['reference' => 'OP-TEXT-2']), [$textAttribute->column_key => 'Appartement']);
        $this->property(['reference' => 'OP-TEXT-MISSING']);
        $this->assertSame(['OP-TEXT-1'], $this->searchReferences($service, $textAttribute, 'equals', 'Villa Atlas'));
        $this->assertSame(['OP-TEXT-2'], $this->searchReferences($service, $textAttribute, 'not_equals', 'Villa Atlas'));
        $this->assertSame(['OP-TEXT-1'], $this->searchReferences($service, $textAttribute, 'contains', 'Atlas'));

        $selectAttribute = $this->attribute('operator_select', 'Operator select', 'select');
        $selectAttribute->options()->createMany([
            ['option_value' => 'solar', 'option_label' => 'Solar', 'is_active' => true],
            ['option_value' => 'wood', 'option_label' => 'Wood', 'is_active' => true],
        ]);
        app(PropertyAttributeValueService::class)->save($this->property(['reference' => 'OP-SELECT-1']), [$selectAttribute->column_key => 'solar']);
        app(PropertyAttributeValueService::class)->save($this->property(['reference' => 'OP-SELECT-2']), [$selectAttribute->column_key => 'wood']);
        $this->property(['reference' => 'OP-SELECT-MISSING']);
        $this->assertSame(['OP-SELECT-1'], $this->searchReferences($service, $selectAttribute, 'equals', 'solar'));
        $this->assertSame(['OP-SELECT-2'], $this->searchReferences($service, $selectAttribute, 'not_equals', 'solar'));
        $this->assertSame(['OP-SELECT-1', 'OP-SELECT-2'], $this->searchReferences($service, $selectAttribute, 'in', ['solar', 'wood']));
    }

    public function test_filter_rejects_each_disallowed_visibility_flag_and_sql_looking_identifiers(): void
    {
        foreach ([
            ['not_public_filter', true, false, true],
            ['not_filterable_filter', false, true, true],
            ['not_chatbot_filter', true, true, false],
        ] as [$key, $isPublic, $isFilterable, $isChatbotVisible]) {
            PropertyAttribute::create([
                'column_key' => $key, 'column_name' => $key, 'aliases' => [], 'data_type' => 'text',
                'is_active' => true, 'is_public' => $isPublic, 'is_filterable' => $isFilterable,
                'is_chatbot_visible' => $isChatbotVisible, 'is_semantic' => false, 'status' => 'approved',
            ]);
            $this->assertInvalidAttributeFilter($key, 'equals', 'value');
        }

        $this->assertInvalidAttributeFilter('value_text) OR 1=1 --', 'equals', 'value');
        $attribute = $this->attribute('parameterized_text', 'Parameterized text', 'text');
        $property = $this->property(['reference' => 'SQL-SAFE-ONE']);
        app(PropertyAttributeValueService::class)->save($property, [$attribute->column_key => 'safe']);
        $this->property(['reference' => 'SQL-SAFE-TWO']);

        $results = app(PublicPropertySearchService::class)->search(['attribute_filters' => [[
            'code' => $attribute->column_key,
            'operator' => 'equals',
            'value' => "safe' OR 1=1 --",
        ]]]);
        $this->assertSame([], $results);
        $this->assertInvalidAttributeFilter($attribute->column_key, 'equals OR 1=1', 'safe');
    }

    /** @return list<string> */
    private function searchReferences(PublicPropertySearchService $service, PropertyAttribute $attribute, string $operator, mixed $value): array
    {
        return array_column($service->search(['attribute_filters' => [[
            'code' => $attribute->column_key,
            'operator' => $operator,
            'value' => $value,
        ]]]), 'reference');
    }

    private function assertInvalidAttributeFilter(string $code, string $operator, mixed $value): void
    {
        try {
            app(PublicPropertySearchService::class)->search(['attribute_filters' => [[
                'code' => $code,
                'operator' => $operator,
                'value' => $value,
            ]]]);
            $this->fail('Invalid attribute keys and operators must be rejected.');
        } catch (ValidationException) {
            $this->assertTrue(true);
        }
    }

    public function test_select_in_filter_accepts_only_active_approved_options(): void
    {
        $solar = $this->property(['reference' => 'HEAT-SOLAR']);
        $wood = $this->property(['reference' => 'HEAT-WOOD']);
        $gas = $this->property(['reference' => 'HEAT-GAS']);
        $attribute = $this->attribute('heating_system_filter', 'Heating system', 'select');
        $attribute->options()->createMany([
            ['option_value' => 'solar', 'option_label' => 'Solar', 'is_active' => true],
            ['option_value' => 'wood', 'option_label' => 'Wood', 'is_active' => true],
            ['option_value' => 'gas', 'option_label' => 'Gas', 'is_active' => true],
            ['option_value' => 'inactive', 'option_label' => 'Inactive', 'is_active' => false],
        ]);
        $values = app(PropertyAttributeValueService::class);
        $values->save($solar, [$attribute->column_key => 'solar']);
        $values->save($wood, [$attribute->column_key => 'wood']);
        $values->save($gas, [$attribute->column_key => 'gas']);

        $results = app(PublicPropertySearchService::class)->search(['attribute_filters' => [[
            'code' => $attribute->column_key, 'operator' => 'in', 'value' => ['solar', 'wood'],
        ]]]);
        $this->assertSame(['HEAT-SOLAR', 'HEAT-WOOD'], array_column($results, 'reference'));

        foreach ([[], 'solar', ['solar', ['nested']], ['inactive'], ['unknown']] as $invalid) {
            try {
                app(PublicPropertySearchService::class)->search(['attribute_filters' => [[
                    'code' => $attribute->column_key, 'operator' => 'in', 'value' => $invalid,
                ]]]);
                $this->fail('Malformed lists and unapproved select values must be rejected.');
            } catch (ValidationException) {
                $this->assertTrue(true);
            }
        }
    }

    public function test_filter_only_flags_do_not_hide_public_result_values(): void
    {
        $property = $this->property();
        $attribute = PropertyAttribute::create([
            'column_key' => 'bedroom_display_only', 'column_name' => 'Nombre de chambres',
            'aliases' => ['Bedrooms'], 'data_type' => 'integer', 'status' => 'approved',
            'is_active' => true, 'is_public' => true, 'is_filterable' => false,
            'is_chatbot_visible' => true, 'is_semantic' => true,
        ]);
        app(PropertyAttributeValueService::class)->save($property, [$attribute->column_key => 2]);

        $service = app(PublicPropertySearchService::class);
        $publicResult = $service->search()[0];
        $this->assertSame(2.0, $publicResult['bedrooms']);
        $this->assertSame(2, collect($publicResult['attributes'])->firstWhere('code', $attribute->column_key)['value']);
        $this->assertSame([], $service->search(['bedrooms' => 2]));
    }

    public function test_dynamic_filter_operators_are_restricted_by_type_and_definition_flags(): void
    {
        $pending = PropertyAttribute::create([
            'column_key' => 'pending_filter', 'column_name' => 'Pending filter', 'aliases' => [],
            'data_type' => 'text', 'status' => 'pending_review', 'is_active' => false,
            'is_public' => true, 'is_filterable' => true, 'is_chatbot_visible' => true,
        ]);

        foreach ([
            [$pending->column_key, 'equals', 'x'],
            ['missing_key', 'equals', 'x'],
        ] as [$code, $operator, $value]) {
            try {
                app(PublicPropertySearchService::class)->search(['attribute_filters' => [[
                    'code' => $code, 'operator' => $operator, 'value' => $value,
                ]]]);
                $this->fail('Pending and unknown definitions must not be searchable.');
            } catch (ValidationException) {
                $this->assertTrue(true);
            }
        }

        $boolean = $this->attribute('boolean_only_filter', 'Boolean only', 'boolean');
        foreach (['greater_than', 'contains', 'in'] as $operator) {
            try {
                app(PublicPropertySearchService::class)->search(['attribute_filters' => [[
                    'code' => $boolean->column_key,
                    'operator' => $operator,
                    'value' => $operator === 'in' ? [true] : true,
                ]]]);
                $this->fail('An operator must be supported by the registered data type.');
            } catch (ValidationException) {
                $this->assertTrue(true);
            }
        }

        $typeScoped = $this->attribute('type_scoped_filter', 'Type scoped', 'integer');
        $house = $this->property(['type' => 'Maison', 'reference' => 'SCOPED-HOUSE']);
        $apartment = $this->property(['reference' => 'SCOPED-APARTMENT']);
        $typeScoped->propertyTypes()->sync([$house->property_type_id]);
        app(PropertyAttributeValueService::class)->save($house, [$typeScoped->column_key => 4]);
        DB::table('property_attribute_values')->insert([
            'property_id' => $apartment->id,
            'attribute_key' => $typeScoped->column_key,
            'value_integer' => 4,
            'value_boolean' => null,
            'value_number' => null,
            'value_text' => null,
            'source_header' => 'Type scoped',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $this->assertSame(['SCOPED-HOUSE'], array_column(app(PublicPropertySearchService::class)->search(['attribute_filters' => [[
            'code' => $typeScoped->column_key, 'operator' => 'equals', 'value' => 4,
        ]]]), 'reference'));
    }

    public function test_search_returns_empty_results_and_caps_limit(): void
    {
        $this->assertSame([], app(PublicPropertySearchService::class)->search(['city' => 'Absentia']));

        $expected = [];
        for ($index = 0; $index < 7; $index++) {
            $expected[] = $this->property(['reference' => 'NICE-'.$index])->reference;
        }

        $results = app(PublicPropertySearchService::class)->search(['limit' => 5]);
        $this->assertCount(5, $results);
        $this->assertSame(array_slice($expected, 0, 5), array_column($results, 'reference'));
    }

    public function test_non_public_eav_is_neither_filterable_nor_returned_in_chatbot_attributes(): void
    {
        $property = $this->property(['dynamic_fields' => ['Balcon' => true]]);
        $attribute = PropertyAttribute::create([
            'column_key' => 'private_balcony', 'column_name' => 'Balcon',
            'data_type' => 'text', 'is_active' => true, 'is_public' => false,
            'is_filterable' => true, 'is_chatbot_visible' => true, 'is_semantic' => true,
            'status' => 'approved',
        ]);
        app(PropertyAttributeValueService::class)->save($property, ['private_balcony' => 'PRIVATE-CHATBOT-SECRET']);

        try {
            app(PublicPropertySearchService::class)->search([
                'attribute_filters' => [['code' => $attribute->column_key, 'operator' => 'equals', 'value' => 'PRIVATE-CHATBOT-SECRET']],
            ]);
            $this->fail('Non-public attributes must not be available as chatbot filters.');
        } catch (ValidationException) {
            $this->assertTrue(true);
        }

        $result = app(PublicPropertySearchService::class)->search()[0];
        $this->assertNotContains('private_balcony', array_column($result['attributes'], 'code'));
        $this->assertNull($result['balcony'], 'A non-public EAV definition must suppress matching legacy fallback.');
    }

    public function test_public_page_links_use_project_context_when_references_repeat(): void
    {
        $first = $this->property(['reference' => 'SAME-REF']);
        $second = $this->property(['reference' => 'SAME-REF']);

        $results = app(PublicPropertySearchService::class)->search();

        $firstResult = collect($results)->firstWhere('reference', $first->reference);
        $secondResult = collect($results)->last();
        $this->assertStringContainsString('project=PROJECT-', $firstResult['url']);
        $this->assertStringContainsString('project=PROJECT-', $secondResult['url']);
        $this->assertNotSame($firstResult['url'], $secondResult['url']);
    }

    public function test_dynamic_search_continues_until_a_matching_property_is_found(): void
    {
        config([
            'chatbot.property_search.batch_size' => 25,
        ]);

        for ($index = 0; $index < 26; $index++) {
            $this->property([
                'price' => 100000 + $index,
                'dynamic_fields' => [
                    'Nombre de chambres' => 1,
                ],
            ]);
        }

        $expected = $this->property([
            'price' => 200000,
            'dynamic_fields' => [
                'Nombre de chambres' => 3,
            ],
        ]);
        $this->attribute('bedroom_count', 'Nombre de chambres', 'integer');
        app(PropertyAttributeValueService::class)->save($expected, ['bedroom_count' => 3]);

        $results = app(PublicPropertySearchService::class)->search([
            'bedrooms' => 3,
        ]);

        $this->assertCount(1, $results);

        $this->assertSame(
            $expected->reference,
            $results[0]['reference']
        );

        $this->assertSame(3.0, $results[0]['bedrooms']);
    }

    public function test_zero_habitable_surface_falls_back_to_main_surface(): void
    {
        $property = $this->property([
            'surface' => 92,
            'surface_habitable' => 0,
        ]);

        $results = app(PublicPropertySearchService::class)->search([
            'min_surface' => 90,
            'max_surface' => 95,
        ]);

        $this->assertCount(1, $results);

        $this->assertSame(
            $property->reference,
            $results[0]['reference']
        );

        $this->assertSame(92.0, $results[0]['surface_m2']);
    }

    public function test_search_rejects_invalid_ranges(): void
    {
        $this->expectException(ValidationException::class);

        app(PublicPropertySearchService::class)->search(['min_price' => 300000, 'max_price' => 200000]);
    }

    public function test_ai_tool_returns_only_public_fields_and_does_not_write(): void
    {
        $property = $this->property([
            'dynamic_fields' => ['Nombre de chambres' => 2, 'Nombre de salles de bain' => 1, 'Unknown legacy key' => 'RAW-CHATBOT-SECRET'],
            'description' => 'Public description',
        ]);
        $this->attribute('bedroom_count', 'Nombre de chambres', 'integer');
        $this->attribute('bathroom_count', 'Nombre de salles de bain', 'integer');
        app(PropertyAttributeValueService::class)->save($property, ['bedroom_count' => 2, 'bathroom_count' => 1]);
        $before = Property::count();

        $json = (new SearchAvailableProperties)->handle(new Request(['city' => 'Nice', 'bedrooms' => 2]));
        $payload = json_decode((string) $json, true, flags: JSON_THROW_ON_ERROR);

        $this->assertSame(1, $payload['result_count']);
        $this->assertSame($property->reference, $payload['properties'][0]['reference']);
        $this->assertSame([
            'reference', 'title', 'property_type', 'project', 'price', 'surface_m2',
            'bedrooms', 'bathrooms', 'balcony', 'terrace_m2', 'building',
            'apartment_number', 'floor', 'attributes', 'description', 'availability', 'url',
        ], array_keys($payload['properties'][0]));
        $this->assertSame($before, Property::count());
        $this->assertStringNotContainsString('RAW-CHATBOT-SECRET', json_encode($payload, JSON_THROW_ON_ERROR));
    }

    public function test_ai_tool_rejects_invalid_ranges_and_returns_explicit_empty_result(): void
    {
        $tool = new SearchAvailableProperties;
        $invalid = json_decode((string) $tool->handle(new Request([
            'min_surface' => 100, 'max_surface' => 50,
        ])), true, flags: JSON_THROW_ON_ERROR);
        $empty = json_decode((string) $tool->handle(new Request(['city' => 'Absentia'])), true, flags: JSON_THROW_ON_ERROR);

        $this->assertSame('invalid_criteria', $invalid['error']);
        $this->assertSame(0, $invalid['result_count']);
        $this->assertSame(0, $empty['result_count']);
        $this->assertSame([], $empty['properties']);
    }

    public function test_ai_tool_schema_accepts_array_values_for_select_in_filters(): void
    {
        $schema = (new SearchAvailableProperties)->schema(new JsonSchemaTypeFactory);
        $filterSchema = $schema['attribute_filters']->toArray();
        $valueTypes = $filterSchema['items']['properties']['value']['type'];

        $this->assertContains('array', $valueTypes);
        $this->assertContains('string', $valueTypes);
        $this->assertContains('number', $valueTypes);
        $this->assertContains('boolean', $valueTypes);
    }

    public function test_ai_tool_keeps_empty_requested_type_and_available_alternatives_separate(): void
    {
        $this->property(['city' => 'Marrakech', 'type' => 'Maison']);

        $payload = json_decode((string) (new SearchAvailableProperties)->handle(new Request([
            'exact_city' => 'مدينة مراكش',
            'property_type' => 'Appartement',
        ])), true, flags: JSON_THROW_ON_ERROR);

        $this->assertSame(0, $payload['result_count']);
        $this->assertSame([], $payload['properties']);
        $this->assertSame('Appartement', $payload['criteria']['property_type']);
        $this->assertSame(1, $payload['alternative_types_search']['result_count']);
        $this->assertSame(
            ['Maison'],
            array_column($payload['alternative_types_search']['properties'], 'property_type'),
        );
    }

    private function property(array $overrides = []): Property
    {
        $city = $overrides['city'] ?? 'Nice';
        $projectReference = $overrides['project_reference'] ?? 'PROJECT-'.fake()->unique()->numerify('####');
        unset($overrides['city']);
        unset($overrides['project_reference']);

        $project = Project::factory()->create([
            'reference' => $projectReference,
            'label' => 'Programme Nice',
            'city' => $city,
            'address' => '1 rue du CRM',
            'status' => true,
            'is_published' => true,
        ]);
        $phase = Phase::factory()->create([
            'project_id' => $project->id,
            'status' => true,
            'is_published' => true,
        ]);

        $type = ($overrides['type'] ?? null) === 'Maison'
            ? PropertyType::factory()->create(['name' => 'Maison'])
            : $this->apartmentType;
        unset($overrides['type']);

        return Property::factory()->create(array_merge([
            'phase_id' => $phase->id,
            'property_type_id' => $type->id,
            'property_status_id' => $this->available->id,
            'reference' => 'PROP-'.fake()->unique()->numerify('####'),
            'price' => 250000,
            'surface' => 80,
            'surface_habitable' => 80,
            'dynamic_fields' => [],
            'is_published' => true,
            'published_at' => null,
        ], $overrides));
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
            'is_filterable' => true,
            'is_chatbot_visible' => true,
            'is_semantic' => true,
            'status' => 'approved',
        ]);
    }
}
