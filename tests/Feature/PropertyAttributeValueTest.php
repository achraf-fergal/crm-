<?php

namespace Tests\Feature;

use App\Models\Property;
use App\Models\PropertyAttribute;
use App\Models\PropertyAttributeValue;
use App\Models\PropertyType;
use App\Models\User;
use App\Services\Chatbot\PublicPropertySearchService;
use App\Services\PropertyAttributeValueService;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class PropertyAttributeValueTest extends TestCase
{
    use RefreshDatabase;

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

    public function test_unapproved_attributes_cannot_be_saved_or_resolved(): void
    {
        $property = Property::factory()->create();
        $attribute = PropertyAttribute::create([
            'column_key' => 'unknown_test', 'column_name' => 'Unknown', 'aliases' => ['Unknown'],
            'data_type' => 'text', 'status' => 'pending_review', 'is_active' => false,
        ]);
        $service = app(PropertyAttributeValueService::class);

        $this->assertNull($service->resolve('Unknown'));
        try {
            $service->save($property, [$attribute->column_key => 'value']);
            $this->fail('A pending definition must not accept property values.');
        } catch (ValidationException) {
            $this->assertDatabaseMissing('property_attribute_values', ['attribute_key' => 'unknown_test']);
        }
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

    public function test_property_type_applicability_is_checked_before_saving(): void
    {
        $property = Property::factory()->create();
        $attribute = $this->attribute('pool_type', 'text');
        $otherType = PropertyType::factory()->create();
        $attribute->propertyTypes()->attach($otherType->id);

        $this->expectException(ValidationException::class);
        app(PropertyAttributeValueService::class)->save($property, [$attribute->column_key => 'private']);
    }

    public function test_administrator_approval_activates_definition_and_public_permissions(): void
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
            'is_semantic' => '1',
            'is_chatbot_visible' => '1',
        ])->assertRedirect(route('property-attributes.index'));

        $attribute->refresh();
        $this->assertSame('approved', $attribute->status);
        $this->assertTrue($attribute->is_active);
        $this->assertTrue($attribute->is_filterable);
        $this->assertTrue($attribute->is_semantic);
        $this->assertTrue($attribute->is_chatbot_visible);
        $this->assertSame('boolean', $attribute->data_type);

        $this->actingAs($administrator)->patch(route('property-attributes.disable', $attribute))
            ->assertRedirect(route('property-attributes.index'));
        $this->assertSame('disabled', $attribute->fresh()->status);
        $this->assertFalse($attribute->fresh()->is_active);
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
