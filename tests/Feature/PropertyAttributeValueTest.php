<?php

namespace Tests\Feature;

use App\Jobs\RefreshPropertyAttributeRagDocuments;
use App\Jobs\RefreshPropertyRagDocument;
use App\Models\Property;
use App\Models\PropertyAttribute;
use App\Models\PropertyAttributeValue;
use App\Models\PropertyType;
use App\Models\User;
use App\Services\Chatbot\PublicPropertySearchService;
use App\Services\PropertyAttributeLegacyBackfillService;
use App\Services\PropertyAttributeRagRefreshDispatcher;
use App\Services\PropertyAttributeValueService;
use App\Support\PropertyCoreAttributeMap;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Illuminate\Validation\ValidationException;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class PropertyAttributeValueTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Queue::fake();
    }

    public function test_boolean_false_is_stored_separately_from_a_missing_value(): void
    {
        $property = Property::factory()->create(['dynamic_fields' => ['Legacy field' => 'kept']]);
        $attribute = $this->attribute('balcony', 'boolean', ['aliases' => ['Balcon', 'terrasse couverte']]);

        app(PropertyAttributeValueService::class)->save($property, [$attribute->column_key => false], [$attribute->column_key => 'Balcon']);

        $value = PropertyAttributeValue::where('property_id', $property->id)->firstOrFail();
        $this->assertFalse($value->value_boolean);
        $this->assertNull($value->value_integer);
        $this->assertNull($value->value_number);
        $this->assertNull($value->value_text);
        $this->assertSame('Balcon', $value->source_header);
        $this->assertSame(['Legacy field' => 'kept'], $property->fresh()->dynamic_fields);
        $this->assertSame(1, PropertyAttributeValue::where('attribute_key', 'balcony')->where('value_boolean', false)->count());
        $this->assertNull(PropertyAttributeValue::where('property_id', $property->id + 999)->first());
    }

    public function test_core_property_headings_never_resolve_to_eav_attributes(): void
    {
        foreach ([
            'BUILDING' => 'building', 'Immeuble' => 'building', 'APP' => 'apartment_number',
            'Appartement' => 'apartment_number', 'T360' => 't360',
            'ETAGE' => 'floor', 'Étage' => 'floor', 'SUR_TER' => 'surface_terrasse',
            'Surface terrasse' => 'surface_terrasse', 'SUR_APP' => 'surface_habitable',
            'SUR_CAD' => 'surface_cadastrale', 'D2' => 'has_2d', 'D3' => 'has_3d',
            'ID GESIMO' => 'id_gesimo',
        ] as $heading => $field) {
            $this->assertSame($field, PropertyCoreAttributeMap::field($heading));
            $this->assertNull(app(PropertyAttributeValueService::class)->resolve($heading));
        }

        PropertyAttribute::create([
            'column_key' => 'legacy_floor_filter', 'column_name' => 'floor', 'aliases' => ['Étage'],
            'data_type' => 'integer', 'is_active' => true, 'is_filterable' => true,
            'is_semantic' => true, 'is_chatbot_visible' => true, 'status' => 'approved',
        ]);
        try {
            app(PublicPropertySearchService::class)->search([
                'attribute_filters' => [['code' => 'legacy_floor_filter', 'operator' => 'equals', 'value' => 3]],
            ]);
            $this->fail('A legacy EAV alias for a core field must not be exposed as a second filter.');
        } catch (ValidationException) {
            $this->assertTrue(true);
        }
    }

    public function test_integer_attribute_does_not_round_large_digit_strings_through_float(): void
    {
        $attribute = $this->attribute('exact_count', 'integer');
        $service = app(PropertyAttributeValueService::class);
        $this->assertSame(9007199254740991, $service->normalizeValue($attribute, '9007199254740991'));
    }

    public function test_legacy_select_values_are_suggested_and_reconciled_only_after_option_approval(): void
    {
        $property = Property::factory()->create([
            'dynamic_fields' => ['Sea view' => '  Vue mer  '],
        ]);
        $attribute = $this->attribute('sea_view', 'select', [
            'column_name' => 'Sea view',
            'aliases' => ['Sea view'],
        ]);
        $backfill = app(PropertyAttributeLegacyBackfillService::class);

        $this->assertSame(['Vue mer'], $backfill->suggestedSelectOptions($attribute));
        $this->assertSame(0, PropertyAttributeValue::where('property_id', $property->id)->count());

        $attribute->options()->create([
            'option_value' => 'Vue mer', 'option_label' => 'Vue mer', 'is_active' => true,
        ]);
        $result = $backfill->reconcileSelect($attribute->fresh());

        $this->assertSame(1, $result['migrated']);
        $this->assertSame(0, $result['unresolved']);
        $this->assertDatabaseHas('property_attribute_values', [
            'property_id' => $property->id,
            'attribute_key' => 'sea_view',
            'value_text' => 'Vue mer',
        ]);
        $this->assertSame(['Sea view' => '  Vue mer  '], $property->fresh()->dynamic_fields);
    }

    public function test_invalid_and_conflicting_legacy_select_values_remain_in_json(): void
    {
        $conflicting = Property::factory()->create([
            'dynamic_fields' => ['Sea view' => 'Vue mer', 'Vue mer' => 'Montagne'],
        ]);
        $invalid = Property::factory()->create(['dynamic_fields' => ['Sea view' => 'Unlisted']]);
        $attribute = $this->attribute('sea_view_conflict', 'select', [
            'column_name' => 'Sea view',
            'aliases' => ['Sea view', 'Vue mer'],
        ]);
        $attribute->options()->createMany([
            ['option_value' => 'Vue mer', 'option_label' => 'Vue mer', 'is_active' => true],
            ['option_value' => 'Montagne', 'option_label' => 'Montagne', 'is_active' => true],
        ]);

        $result = app(PropertyAttributeLegacyBackfillService::class)->reconcileSelect($attribute->fresh());

        $this->assertSame(2, $result['unresolved']);
        $this->assertDatabaseMissing('property_attribute_values', ['attribute_key' => 'sea_view_conflict']);
        $this->assertSame(['Sea view' => 'Vue mer', 'Vue mer' => 'Montagne'], $conflicting->fresh()->dynamic_fields);
        $this->assertSame(['Sea view' => 'Unlisted'], $invalid->fresh()->dynamic_fields);
    }

    public function test_approval_preserves_visibility_choices_and_unreconciled_values_stay_out_of_eav(): void
    {
        $administrator = User::factory()->create(['status' => true]);
        $administrator->assignRole(Role::firstOrCreate(['name' => 'Administrateur', 'guard_name' => 'web']));
        $property = Property::factory()->create(['dynamic_fields' => ['Sea view' => 'Unreviewed']]);
        $attribute = PropertyAttribute::create([
            'column_key' => 'sea_view_gate', 'column_name' => 'Sea view', 'aliases' => ['Sea view'],
            'data_type' => 'select', 'status' => 'pending_review', 'is_active' => false,
            'is_public' => false, 'is_filterable' => false, 'is_semantic' => false, 'is_chatbot_visible' => false,
        ]);
        $attribute->options()->create(['option_value' => 'sea', 'option_label' => 'Vue mer', 'is_active' => true]);

        $this->actingAs($administrator)->patch(route('property-attributes.approve', $attribute), [
            'column_name' => 'Sea view',
            'description' => 'View category.',
            'data_type' => 'select',
            'aliases_text' => 'Sea view',
            'options_text' => 'Vue mer',
            'is_public' => '1',
            'is_filterable' => '1',
            'is_semantic' => '1',
            'is_chatbot_visible' => '1',
        ])->assertRedirect(route('property-attributes.show', $attribute))
            ->assertSessionHas('warning');

        $attribute->refresh();
        $this->assertTrue($attribute->is_public);
        $this->assertTrue($attribute->is_filterable);
        $this->assertTrue($attribute->is_semantic);
        $this->assertTrue($attribute->is_chatbot_visible);
        $this->assertFalse($attribute->is_active);
        $this->assertSame(['Sea view' => 'Unreviewed'], $property->fresh()->dynamic_fields);
        $this->assertDatabaseMissing('property_attribute_values', ['attribute_key' => $attribute->column_key]);
    }

    public function test_generic_legacy_backfill_uses_strict_types_is_idempotent_and_preserves_invalid_json(): void
    {
        $values = [
            ['legacy_boolean', 'boolean', 'Has balcony', 'Oui', 'value_boolean', true],
            ['legacy_integer', 'integer', 'Bedroom count', '3', 'value_integer', 3],
            ['legacy_decimal', 'decimal', 'Lot size', '1 234,5', 'value_number', '1234.500000'],
            ['legacy_text', 'text', 'View note', ' sea view ', 'value_text', 'sea view'],
        ];
        $service = app(PropertyAttributeLegacyBackfillService::class);
        foreach ($values as [$key, $type, $heading, $legacyValue, $column, $expected]) {
            $property = Property::factory()->create(['dynamic_fields' => [$heading => $legacyValue]]);
            $attribute = $this->attribute($key, $type, ['column_name' => $heading, 'aliases' => [$heading]]);
            $first = $service->reconcile($attribute);
            $this->assertSame(1, $first['migrated']);
            $this->assertSame(0, $first['unresolved']);
            $this->assertEquals($expected, PropertyAttributeValue::where('property_id', $property->id)->value($column));
            $this->assertSame([$heading => $legacyValue], $property->fresh()->dynamic_fields);
            $this->assertSame(0, $service->reconcile($attribute->fresh())['migrated']);
        }

        $selectProperty = Property::factory()->create(['dynamic_fields' => ['Heating' => 'electric']]);
        $select = $this->attribute('legacy_select', 'select', ['column_name' => 'Heating', 'aliases' => ['Heating']]);
        $select->options()->create(['option_value' => 'electric', 'option_label' => 'Electric', 'is_active' => true]);
        $this->assertSame(1, $service->reconcile($select)['migrated']);
        $this->assertSame('electric', PropertyAttributeValue::where('property_id', $selectProperty->id)->value('value_text'));

        $invalidProperty = Property::factory()->create(['dynamic_fields' => ['Floor count' => '3.5']]);
        $conflictProperty = Property::factory()->create(['dynamic_fields' => ['Floor count' => '3', 'Storeys' => '4']]);
        $integer = $this->attribute('legacy_floor', 'integer', ['column_name' => 'Floor count', 'aliases' => ['Storeys']]);
        $result = $service->reconcile($integer);
        $this->assertSame(2, $result['unresolved']);
        $this->assertDatabaseMissing('property_attribute_values', ['property_id' => $invalidProperty->id, 'attribute_key' => $integer->column_key]);
        $this->assertDatabaseMissing('property_attribute_values', ['property_id' => $conflictProperty->id, 'attribute_key' => $integer->column_key]);
        $this->assertSame(['Floor count' => '3.5'], $invalidProperty->fresh()->dynamic_fields);
        $this->assertSame(['Floor count' => '3', 'Storeys' => '4'], $conflictProperty->fresh()->dynamic_fields);
    }

    public function test_backfill_preserves_explicit_all_null_eav_rows_and_legacy_json(): void
    {
        $property = Property::factory()->create(['dynamic_fields' => ['Nombre de chambres' => 2]]);
        $attribute = $this->attribute('bedroom_count_explicit_null', 'integer', [
            'column_name' => 'Nombre de chambres', 'aliases' => ['Nombre de chambres'],
        ]);
        $value = PropertyAttributeValue::create([
            'property_id' => $property->id, 'attribute_key' => $attribute->column_key,
            'value_boolean' => null, 'value_integer' => null, 'value_number' => null,
            'value_text' => null, 'source_header' => 'Nombre de chambres',
        ]);

        $result = app(PropertyAttributeLegacyBackfillService::class)->reconcile($attribute);

        $this->assertSame(0, $result['migrated']);
        $value->refresh();
        $this->assertNull($value->value_boolean);
        $this->assertNull($value->value_integer);
        $this->assertNull($value->value_number);
        $this->assertNull($value->value_text);
        $this->assertSame(['Nombre de chambres' => 2], $property->fresh()->dynamic_fields);
    }

    public function test_legacy_backfill_preserves_boolean_false_and_integer_zero(): void
    {
        $property = Property::factory()->create(['dynamic_fields' => [
            'Legacy balcony' => 'Non', 'Legacy room count' => '0',
        ]]);
        $boolean = $this->attribute('legacy_false_boolean', 'boolean', [
            'column_name' => 'Legacy balcony', 'aliases' => ['Legacy balcony'],
        ]);
        $integer = $this->attribute('legacy_zero_integer', 'integer', [
            'column_name' => 'Legacy room count', 'aliases' => ['Legacy room count'],
        ]);
        $backfill = app(PropertyAttributeLegacyBackfillService::class);

        $this->assertSame(1, $backfill->reconcile($boolean)['migrated']);
        $this->assertSame(1, $backfill->reconcile($integer)['migrated']);
        $this->assertFalse(PropertyAttributeValue::query()->where('property_id', $property->id)->where('attribute_key', $boolean->column_key)->firstOrFail()->value_boolean);
        $this->assertSame(0, PropertyAttributeValue::query()->where('property_id', $property->id)->where('attribute_key', $integer->column_key)->firstOrFail()->value_integer);
        $this->assertSame(['Legacy balcony' => 'Non', 'Legacy room count' => '0'], $property->fresh()->dynamic_fields);
    }

    public function test_shared_typed_normalization_preserves_boolean_null_integer_decimal_select_and_text_values(): void
    {
        $service = app(PropertyAttributeValueService::class);
        $boolean = $this->attribute('contract_boolean', 'boolean');
        foreach ([['Oui', true], ['Non', false], [true, true], [false, false], [1, true], [0, false], [null, null]] as [$input, $expected]) {
            $this->assertSame($expected, $service->normalizeValue($boolean, $input));
        }

        $integer = $this->attribute('contract_integer', 'integer');
        $this->assertSame(24, $service->normalizeValue($integer, '24'));
        foreach (['24.5', '24,5', 'invalid'] as $invalid) {
            try {
                $service->normalizeValue($integer, $invalid);
                $this->fail('Fractional and non-numeric values must not be stored as integers.');
            } catch (ValidationException) {
                $this->assertTrue(true);
            }
        }

        $decimal = $this->attribute('contract_decimal', 'decimal');
        $this->assertSame('24.5', $service->normalizeValue($decimal, '24,5'));
        $this->assertSame('1234.56', $service->normalizeValue($decimal, '1,234.56'));
        $this->assertSame('1234.5', $service->normalizeValue($decimal, '1 234,5'));

        $select = $this->attribute('contract_select', 'select');
        $select->options()->create(['option_value' => 'approved-option', 'option_label' => 'Approved', 'is_active' => true]);
        $this->assertSame('approved-option', $service->normalizeValue($select, 'approved-option'));
        $this->assertSame('approved-option', $service->normalizeValue($select, '  approved-option  '));
        $text = $this->attribute('contract_text', 'text');
        $this->assertSame('vue mer', $service->normalizeValue($text, '  vue mer  '));
        $this->expectException(ValidationException::class);
        $service->normalizeValue($select, 'unapproved-option');
    }

    public function test_null_boolean_is_saved_as_null_and_scalar_text_is_preserved(): void
    {
        $property = Property::factory()->create();
        $boolean = $this->attribute('nullable_boolean', 'boolean');
        $text = $this->attribute('scalar_text', 'text');
        $service = app(PropertyAttributeValueService::class);

        $service->save($property, ['nullable_boolean' => null]);
        $service->save($property, ['scalar_text' => false]);

        $this->assertDatabaseHas('property_attribute_values', [
            'property_id' => $property->id, 'attribute_key' => $boolean->column_key,
            'value_boolean' => null, 'value_text' => null,
        ]);
        $this->assertSame('false', PropertyAttributeValue::where('attribute_key', $text->column_key)->value('value_text'));
    }

    public function test_decimal_precision_matches_decimal_18_6_storage(): void
    {
        $attribute = $this->attribute('precision_amount', 'decimal');
        $service = app(PropertyAttributeValueService::class);

        $this->assertSame('999999999999.999999', $service->normalizeValue($attribute, '999999999999.999999'));
        foreach (['1000000000000', '1.1234567'] as $invalid) {
            try {
                $service->normalizeValue($attribute, $invalid);
                $this->fail('Values outside DECIMAL(18,6) precision must be rejected.');
            } catch (ValidationException) {
                $this->assertTrue(true);
            }
        }
    }

    public function test_attribute_type_change_and_removing_used_select_option_are_rejected(): void
    {
        $role = Role::firstOrCreate(['name' => 'Administrateur', 'guard_name' => 'web']);
        $administrator = User::factory()->create(['status' => true]);
        $administrator->assignRole($role);
        $property = Property::factory()->create();
        $text = $this->attribute('protected_text', 'text');
        app(PropertyAttributeValueService::class)->save($property, ['protected_text' => 'kept']);

        $this->actingAs($administrator)->put(route('property-attributes.update', $text), [
            'column_name' => 'Protected text', 'description' => 'A stable field.', 'data_type' => 'decimal',
            'aliases_text' => 'Protected text', 'is_public' => '0', 'is_filterable' => '1', 'is_semantic' => '0', 'is_chatbot_visible' => '1',
        ])->assertSessionHasErrors('data_type');
        $this->assertSame('text', $text->fresh()->data_type);

        $select = $this->attribute('protected_select', 'select');
        $select->options()->create(['option_value' => 'used', 'option_label' => 'Used', 'is_active' => true]);
        $select->options()->create(['option_value' => 'unused', 'option_label' => 'Unused', 'is_active' => true]);
        app(PropertyAttributeValueService::class)->save($property, ['protected_select' => 'used']);

        $usedOption = $select->options()->where('option_value', 'used')->firstOrFail();
        $this->actingAs($administrator)->delete(route('property-attributes.options.destroy', [$select, $usedOption]))
            ->assertRedirect(route('property-attributes.show', $select))
            ->assertSessionHasErrors('option');
        $this->assertDatabaseHas('property_attribute_options', [
            'property_attribute_id' => $select->id, 'option_value' => 'used', 'is_active' => 1,
        ]);
    }

    public function test_semantic_attribute_refresh_dispatches_a_bounded_batch_job(): void
    {
        $property = Property::factory()->create();
        $attribute = $this->attribute('public_feature', 'text', ['is_semantic' => true]);
        app(PropertyAttributeValueService::class)->save($property, ['public_feature' => 'quiet courtyard']);

        app(PropertyAttributeRagRefreshDispatcher::class)->dispatchAttribute($attribute);

        Queue::assertPushed(RefreshPropertyAttributeRagDocuments::class, fn ($job) => $job->attributeKey === $attribute->column_key && $job->afterCommit === true);
    }

    public function test_public_semantic_eav_value_update_schedules_property_refresh(): void
    {
        $property = Property::factory()->create();
        $attribute = $this->attribute('public_semantic_update', 'text', [
            'is_public' => true, 'is_semantic' => true, 'is_chatbot_visible' => true,
        ]);
        Queue::fake();

        app(PropertyAttributeValueService::class)->save($property, [
            $attribute->column_key => 'updated semantic content',
        ]);

        Queue::assertPushed(RefreshPropertyRagDocument::class, fn ($job) => $job->propertyId === $property->id && $job->afterCommit === true);
    }

    public function test_semantic_definition_edit_schedules_property_refresh_after_commit(): void
    {
        $role = Role::firstOrCreate(['name' => 'Administrateur', 'guard_name' => 'web']);
        $administrator = User::factory()->create(['status' => true]);
        $administrator->assignRole($role);
        $property = Property::factory()->create();
        $attribute = $this->attribute('courtyard_view', 'text', ['is_semantic' => true]);
        app(PropertyAttributeValueService::class)->save($property, ['courtyard_view' => 'quiet courtyard']);
        Queue::fake();

        $this->actingAs($administrator)->put(route('property-attributes.update', $attribute), [
            'column_name' => 'Courtyard view', 'description' => 'A protected courtyard.', 'data_type' => 'text',
            'aliases_text' => 'Courtyard view', 'is_semantic' => '1', 'is_public' => '1', 'is_chatbot_visible' => '1',
        ])->assertRedirect(route('property-attributes.show', $attribute));

        Queue::assertPushed(RefreshPropertyAttributeRagDocuments::class, fn ($job) => $job->attributeKey === $attribute->column_key && $job->afterCommit === true);
    }

    public function test_more_than_one_hundred_properties_are_walked_in_bounded_batches(): void
    {
        $attribute = $this->attribute('widely_used', 'text');
        $properties = Property::factory()->count(205)->create();
        foreach ($properties->chunk(100) as $chunk) {
            DB::table('property_attribute_values')->insert($chunk->map(fn (Property $property) => [
                'property_id' => $property->id, 'attribute_key' => $attribute->column_key,
                'value_boolean' => null, 'value_integer' => null, 'value_number' => null,
                'value_text' => 'value', 'source_header' => 'Widely used', 'created_at' => now(), 'updated_at' => now(),
            ])->all());
        }
        Queue::fake();

        (new RefreshPropertyAttributeRagDocuments($attribute->column_key))->handle();
        Queue::assertPushed(RefreshPropertyRagDocument::class, 100);
        Queue::assertPushed(RefreshPropertyAttributeRagDocuments::class, 1);

        (new RefreshPropertyAttributeRagDocuments($attribute->column_key, (int) $properties[99]->id))->handle();
        Queue::assertPushed(RefreshPropertyRagDocument::class, 200);
        Queue::assertPushed(RefreshPropertyAttributeRagDocuments::class, 2);

        (new RefreshPropertyAttributeRagDocuments($attribute->column_key, (int) $properties[199]->id))->handle();
        Queue::assertPushed(RefreshPropertyRagDocument::class, 205);
        Queue::assertPushed(RefreshPropertyAttributeRagDocuments::class, 2);
        $scheduledIds = Queue::pushed(RefreshPropertyRagDocument::class)->pluck('propertyId')->sort()->values()->all();
        $expectedIds = $properties->pluck('id')->sort()->values()->all();
        $this->assertSame($expectedIds, $scheduledIds);
    }

    public function test_removing_public_semantic_applicable_eav_value_schedules_property_refresh(): void
    {
        $oldType = PropertyType::factory()->create();
        $newType = PropertyType::factory()->create();
        $property = Property::factory()->create(['property_type_id' => $oldType->id]);
        $attribute = $this->attribute('semantic_for_type', 'text', [
            'is_public' => true, 'is_semantic' => true, 'is_chatbot_visible' => true,
        ]);
        $attribute->propertyTypes()->sync([$oldType->id]);
        $service = app(PropertyAttributeValueService::class);
        $service->save($property, ['semantic_for_type' => 'courtyard']);
        Queue::fake();

        $property->update(['property_type_id' => $newType->id]);
        $service->save($property, []);

        Queue::assertPushed(RefreshPropertyRagDocument::class, fn ($job) => $job->propertyId === $property->id && $job->afterCommit === true);
        $this->assertDatabaseMissing('property_attribute_values', [
            'property_id' => $property->id, 'attribute_key' => $attribute->column_key,
        ]);
    }

    public function test_private_or_nonsemantic_eav_value_changes_do_not_queue_rag_refreshes(): void
    {
        $property = Property::factory()->create();
        $privateSemantic = $this->attribute('private_semantic', 'text', [
            'is_public' => false, 'is_semantic' => true, 'is_chatbot_visible' => true,
        ]);
        $publicNonsemantic = $this->attribute('public_nonsemantic', 'text', [
            'is_public' => true, 'is_semantic' => false, 'is_chatbot_visible' => true,
        ]);
        Queue::fake();

        app(PropertyAttributeValueService::class)->save($property, [
            $privateSemantic->column_key => 'internal note',
            $publicNonsemantic->column_key => 'filter-only value',
        ]);

        Queue::assertNothingPushed();
    }

    public function test_unapproved_attributes_cannot_be_saved_or_resolved(): void
    {
        $property = Property::factory()->create();
        $attribute = PropertyAttribute::create([
            'column_key' => 'unknown_test', 'column_name' => 'Unknown', 'aliases' => ['Unknown'],
            'data_type' => 'text', 'status' => 'pending_review', 'is_active' => false,
        ]);
        $service = app(PropertyAttributeValueService::class);

        $this->assertNull($service->resolve('Unknown'));
        $this->assertSame($attribute->column_key, $service->resolve('Unknown', false)?->column_key);
        $resolution = $service->resolveStatusAware('Unknown');
        $this->assertSame($service::BLOCKED, $resolution['status']);
        $this->assertSame($attribute->column_key, $resolution['attribute']?->column_key);
        try {
            $service->save($property, [$attribute->column_key => 'value']);
            $this->fail('A pending definition must not accept property values.');
        } catch (ValidationException) {
            $this->assertDatabaseMissing('property_attribute_values', ['attribute_key' => 'unknown_test']);
        }
    }

    public function test_resolve_returns_status_aware_results(): void
    {
        $service = app(PropertyAttributeValueService::class);

        // Test not_found for unknown heading
        $resolution = $service->resolveStatusAware('totally_unknown_heading');
        $this->assertSame($service::NOT_FOUND, $resolution['status']);
        $this->assertNull($resolution['attribute']);

        // Test resolved for approved active attribute (even when column_name and aliases both match)
        $attribute = PropertyAttribute::create([
            'column_key' => 'test_key', 'column_name' => 'Test Key', 'aliases' => ['Test Key'],
            'data_type' => 'text', 'is_active' => true, 'is_public' => true,
            'is_filterable' => true, 'is_semantic' => true, 'is_chatbot_visible' => true,
            'status' => 'approved',
        ]);
        $resolution = $service->resolveStatusAware('Test Key');
        $this->assertSame($service::RESOLVED, $resolution['status']);
        $this->assertSame($attribute->column_key, $resolution['attribute']?->column_key);
        $this->assertSame($attribute->column_key, $service->resolve('Test Key')?->column_key);

        // Test blocked for inactive approved, pending_review, disabled, and rejected attributes
        foreach ([
            ['inactive_key', 'Inactive Key', 'approved', false],
            ['pending_key', 'Pending Key', 'pending_review', false],
            ['disabled_key', 'Disabled Key', 'disabled', false],
            ['rejected_key', 'Rejected Key', 'rejected', false],
        ] as [$key, $name, $status, $active]) {
            $blockedAttr = PropertyAttribute::create([
                'column_key' => $key, 'column_name' => $name, 'aliases' => [],
                'data_type' => 'text', 'is_active' => $active, 'is_public' => true,
                'is_filterable' => true, 'is_semantic' => true, 'is_chatbot_visible' => true,
                'status' => $status,
            ]);
            $resolution = $service->resolveStatusAware($name);
            $this->assertSame($service::BLOCKED, $resolution['status']);
            $this->assertSame($blockedAttr->column_key, $resolution['attribute']?->column_key);
            $this->assertNull($service->resolve($name));
        }

        // Test ambiguous for two distinct attributes matching the same heading
        PropertyAttribute::create([
            'column_key' => 'dup_key_one', 'column_name' => 'Dup Key One', 'aliases' => ['Shared Dup Heading'],
            'data_type' => 'text', 'is_active' => true, 'is_public' => true,
            'is_filterable' => true, 'is_semantic' => true, 'is_chatbot_visible' => true,
            'status' => 'approved',
        ]);
        PropertyAttribute::create([
            'column_key' => 'dup_key_two', 'column_name' => 'Dup Key Two', 'aliases' => ['Shared Dup Heading'],
            'data_type' => 'text', 'is_active' => true, 'is_public' => true,
            'is_filterable' => true, 'is_semantic' => true, 'is_chatbot_visible' => true,
            'status' => 'approved',
        ]);
        $resolution = $service->resolveStatusAware('Shared Dup Heading');
        $this->assertSame($service::AMBIGUOUS, $resolution['status']);
        $this->assertNull($resolution['attribute']);

        // Test mixed-status ambiguity (one active approved + one disabled sharing an alias)
        PropertyAttribute::create([
            'column_key' => 'mixed_active', 'column_name' => 'Mixed Active', 'aliases' => ['Mixed Alias'],
            'data_type' => 'text', 'is_active' => true, 'is_public' => true,
            'is_filterable' => true, 'is_semantic' => true, 'is_chatbot_visible' => true,
            'status' => 'approved',
        ]);
        PropertyAttribute::create([
            'column_key' => 'mixed_disabled', 'column_name' => 'Mixed Disabled', 'aliases' => ['Mixed Alias'],
            'data_type' => 'text', 'is_active' => false, 'is_public' => true,
            'is_filterable' => true, 'is_semantic' => true, 'is_chatbot_visible' => true,
            'status' => 'disabled',
        ]);
        $mixedResolution = $service->resolveStatusAware('Mixed Alias');
        $this->assertSame($service::AMBIGUOUS, $mixedResolution['status']);
        $this->assertNull($mixedResolution['attribute']);
    }

    public function test_aliases_resolve_to_one_stable_key_and_duplicate_alias_values_are_rejected(): void
    {
        $property = Property::factory()->create();
        $attribute = $this->attribute('room_count', 'integer', ['aliases' => ['Chambres', 'Bedrooms', 'بالقرب من البحر']]);
        $service = app(PropertyAttributeValueService::class);

        $this->assertSame($attribute->column_key, $service->resolve('Bedrooms')?->column_key);
        $this->assertSame($attribute->column_key, $service->resolve('بالقرب-من-البحر')?->column_key);
        $this->expectException(ValidationException::class);
        $service->save($property, [$attribute->column_key => 2, 'Chambres' => 2]);
    }

    public function test_typed_numeric_values_are_validated_and_saved_once_on_repeat_import(): void
    {
        $property = Property::factory()->create();
        $attribute = $this->attribute('lot_area', 'decimal');
        $service = app(PropertyAttributeValueService::class);

        $service->save($property, [$attribute->column_key => '1 287,25'], [$attribute->column_key => 'Lot area']);
        $firstId = PropertyAttributeValue::where('property_id', $property->id)->value('id');
        $service->save($property, [$attribute->column_key => '1 292,5'], [$attribute->column_key => 'Lot area']);

        $this->assertSame(1, PropertyAttributeValue::where('property_id', $property->id)->count());
        $this->assertSame($firstId, PropertyAttributeValue::where('property_id', $property->id)->value('id'));
        $this->assertSame('1292.500000', PropertyAttributeValue::where('property_id', $property->id)->value('value_number'));
        $this->assertDatabaseHas('property_attribute_values', ['source_header' => 'Lot area']);
    }

    public function test_database_unique_constraint_rejects_duplicate_property_attribute_values(): void
    {
        $property = Property::factory()->create();
        $attribute = $this->attribute('garage_count', 'integer');
        app(PropertyAttributeValueService::class)->save($property, [$attribute->column_key => 1]);

        $this->expectException(QueryException::class);
        PropertyAttributeValue::create([
            'property_id' => $property->id, 'attribute_key' => $attribute->column_key,
            'value_integer' => 2, 'source_header' => 'Garage count',
        ]);
    }

    public function test_invalid_values_are_rejected_and_sql_attribute_filter_requires_approval(): void
    {
        $property = Property::factory()->create();
        $pending = PropertyAttribute::create([
            'column_key' => 'private_code', 'column_name' => 'Private code', 'data_type' => 'text',
            'is_active' => false, 'is_filterable' => true, 'is_chatbot_visible' => true, 'status' => 'pending_review',
        ]);
        $this->expectException(ValidationException::class);
        app(PublicPropertySearchService::class)->search([
            'attribute_filters' => [['code' => $pending->column_key, 'operator' => 'equals', 'value' => 'secret']],
        ]);
    }

    public function test_internal_attributes_are_not_available_to_chatbot_sql_filters(): void
    {
        PropertyAttribute::create([
            'column_key' => 'internal_cost_code', 'column_name' => 'Internal cost code',
            'data_type' => 'text', 'is_active' => true, 'is_filterable' => true,
            'is_semantic' => false, 'is_chatbot_visible' => false, 'status' => 'approved',
        ]);

        $this->expectException(ValidationException::class);
        app(PublicPropertySearchService::class)->search([
            'attribute_filters' => [['code' => 'internal_cost_code', 'operator' => 'equals', 'value' => 'secret']],
        ]);
    }

    public function test_select_values_require_a_registered_active_option(): void
    {
        $property = Property::factory()->create();
        $attribute = $this->attribute('heating_type', 'select');
        $attribute->options()->create(['option_value' => 'electric', 'option_label' => 'Electric', 'is_active' => true]);

        app(PropertyAttributeValueService::class)->save($property, [$attribute->column_key => 'electric']);
        $this->assertSame('electric', PropertyAttributeValue::firstOrFail()->value_text);

        $this->expectException(ValidationException::class);
        app(PropertyAttributeValueService::class)->save($property, [$attribute->column_key => 'gas']);
    }

    public function test_select_display_value_uses_active_label_and_falls_back_to_stable_value(): void
    {
        $property = Property::factory()->create();
        $attribute = $this->attribute('terrace_finish_display', 'select', [
            'status' => 'approved', 'is_active' => true,
        ]);
        $attribute->options()->createMany([
            ['option_value' => 'stone', 'option_label' => 'Pierre naturelle', 'is_active' => true],
            ['option_value' => 'wood', 'option_label' => 'Bois', 'is_active' => false],
        ]);
        PropertyAttributeValue::create([
            'property_id' => $property->id, 'attribute_key' => $attribute->column_key,
            'value_text' => 'stone', 'source_header' => 'Terrace finish',
        ]);
        $inactiveProperty = Property::factory()->create();
        PropertyAttributeValue::create([
            'property_id' => $inactiveProperty->id, 'attribute_key' => $attribute->column_key,
            'value_text' => 'wood', 'source_header' => 'Terrace finish',
        ]);
        $legacyProperty = Property::factory()->create();
        PropertyAttributeValue::create([
            'property_id' => $legacyProperty->id, 'attribute_key' => $attribute->column_key,
            'value_text' => 'legacy', 'source_header' => 'Terrace finish',
        ]);

        $values = PropertyAttributeValue::query()->with('attribute.options')
            ->orderBy('id')->get();

        $this->assertSame('stone', $values[0]->typedValue());
        $this->assertSame('Pierre naturelle', $values[0]->displayValue());
        $this->assertSame('wood', $values[1]->displayValue());
        $this->assertSame('legacy', $values[2]->displayValue());
    }

    public function test_property_type_applicability_is_checked_before_saving(): void
    {
        $property = Property::factory()->create();
        $attribute = $this->attribute('pool_type', 'text');
        $otherType = PropertyType::factory()->create();
        $attribute->propertyTypes()->attach($otherType->id);

        $this->expectException(ValidationException::class);
        app(PropertyAttributeValueService::class)->save($property, [$attribute->column_key => 'private']);
    }

    public function test_administrator_approval_and_active_state_are_independent(): void
    {
        $administratorRole = Role::firstOrCreate(['name' => 'Administrateur', 'guard_name' => 'web']);
        $administrator = User::factory()->create(['status' => true]);
        $administrator->assignRole($administratorRole);
        $attribute = PropertyAttribute::create([
            'column_key' => 'near_sea', 'column_name' => 'Near sea', 'aliases' => ['Near sea'],
            'data_type' => 'text', 'is_active' => false, 'is_filterable' => false,
            'is_semantic' => false, 'is_chatbot_visible' => false, 'status' => 'pending_review',
        ]);

        $this->actingAs($administrator)->patch(route('property-attributes.approve', $attribute), [
            'column_name' => 'Near the sea',
            'description' => 'Walking distance to the coastline.',
            'data_type' => 'boolean',
            'aliases_text' => "Near sea\nNear coastline",
            'is_filterable' => '1',
            'is_public' => '1',
            'is_semantic' => '1',
            'is_chatbot_visible' => '1',
        ])->assertRedirect(route('property-attributes.show', $attribute));

        $attribute->refresh();
        $this->assertSame('approved', $attribute->status);
        $this->assertFalse($attribute->is_active);
        $this->assertTrue($attribute->is_filterable);
        $this->assertTrue($attribute->is_public);
        $this->assertTrue($attribute->is_semantic);
        $this->assertTrue($attribute->is_chatbot_visible);
        $this->assertSame('boolean', $attribute->data_type);

        $this->actingAs($administrator)->patch(route('property-attributes.active', $attribute), ['is_active' => '1'])
            ->assertRedirect(route('property-attributes.show', $attribute));
        $this->assertTrue($attribute->fresh()->is_active);

        $this->actingAs($administrator)->patch(route('property-attributes.active', $attribute), ['is_active' => '0'])
            ->assertRedirect(route('property-attributes.show', $attribute));
        $this->assertSame('approved', $attribute->fresh()->status);
        $this->assertFalse($attribute->fresh()->is_active);
        $this->assertTrue($attribute->fresh()->is_public);
        $this->assertTrue($attribute->fresh()->is_semantic);
    }

    public function test_administrator_can_create_a_private_dynamic_attribute_definition(): void
    {
        $administrator = User::factory()->create(['status' => true]);
        $administrator->assignRole(Role::firstOrCreate(['name' => 'Administrateur', 'guard_name' => 'web']));

        $this->actingAs($administrator)->post(route('property-attributes.store'), [
            'column_key' => 'garden_view',
            'column_name' => 'Garden view',
            'description' => 'Whether the property overlooks a garden.',
            'data_type' => 'text',
            'aliases_text' => 'Vue jardin',
            'unit' => null,
        ])->assertRedirect(route('property-attributes.show', PropertyAttribute::where('column_key', 'garden_view')->first()));

        $attribute = PropertyAttribute::where('column_key', 'garden_view')->firstOrFail();
        $this->assertSame('pending_review', $attribute->status);
        $this->assertFalse($attribute->is_active);
        $this->assertFalse($attribute->is_public);
        $this->assertFalse($attribute->is_filterable);
        $this->assertFalse($attribute->is_semantic);
        $this->assertFalse($attribute->is_chatbot_visible);
    }

    public function test_administrator_cannot_create_an_attribute_with_a_duplicate_alias(): void
    {
        $administrator = User::factory()->create(['status' => true]);
        $administrator->assignRole(Role::firstOrCreate(['name' => 'Administrateur', 'guard_name' => 'web']));
        $this->attribute('existing_garden', 'text', [
            'column_name' => 'Garden outlook',
            'aliases' => ['Vue jardin'],
        ]);

        $this->actingAs($administrator)->from(route('property-attributes.index'))
            ->post(route('property-attributes.store'), [
                'column_key' => 'garden_view',
                'column_name' => 'Garden view',
                'description' => 'A different field.',
                'data_type' => 'text',
                'aliases_text' => 'Vue jardin',
            ])->assertRedirect(route('property-attributes.index'))
            ->assertSessionHasErrors('aliases_text');

        $this->assertDatabaseMissing('property_attributes', ['column_key' => 'garden_view']);
    }

    public function test_stable_attribute_key_cannot_collide_with_another_definition_alias(): void
    {
        $administrator = User::factory()->create(['status' => true]);
        $administrator->assignRole(Role::firstOrCreate(['name' => 'Administrateur', 'guard_name' => 'web']));
        $this->attribute('existing_feature', 'text', ['column_name' => 'Outdoor feature', 'aliases' => ['garden_gate']]);

        $this->actingAs($administrator)->from(route('property-attributes.index'))
            ->post(route('property-attributes.store'), [
                'column_key' => 'garden_gate',
                'column_name' => 'Garden gate',
                'description' => 'Gate details.',
                'data_type' => 'text',
            ])->assertRedirect(route('property-attributes.index'))
            ->assertSessionHasErrors('aliases_text');

        $this->assertDatabaseMissing('property_attributes', ['column_key' => 'garden_gate']);
    }

    private function attribute(string $key, string $type, array $overrides = []): PropertyAttribute
    {
        return PropertyAttribute::create(array_merge([
            'column_key' => $key,
            'column_name' => ucfirst(str_replace('_', ' ', $key)),
            'aliases' => [],
            'data_type' => $type,
            'is_active' => true,
            'is_filterable' => true,
            'is_semantic' => false,
            'is_chatbot_visible' => true,
            'status' => 'approved',
        ], $overrides));
    }
}
