<?php

namespace Tests\Feature;

use App\Models\Phase;
use App\Models\Property;
use App\Models\PropertyAttribute;
use App\Models\PropertyImage;
use App\Models\PropertyStatus;
use App\Models\PropertyType;
use App\Services\PropertyAttributeValueService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PropertyControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_to_login(): void
    {
        $response = $this->get(route('properties.index'));

        $response->assertRedirect(route('login'));
    }

    public function test_user_without_permission_cannot_view_index(): void
    {
        $this->actingAsRestrictedUser([]);

        $response = $this->get(route('properties.index'));

        $response->assertForbidden();
    }

    public function test_index_displays_properties(): void
    {
        $this->actingAsSuperAdmin();
        Property::factory()->count(3)->create();

        $response = $this->get(route('properties.index'));

        $response->assertOk();
    }

    public function test_index_can_search_properties(): void
    {
        $this->actingAsSuperAdmin();
        Property::factory()->create(['reference' => 'PROP-ALPHA', 'title' => 'Villa luxueuse']);
        Property::factory()->create(['reference' => 'PROP-BETA', 'title' => 'Appartement cosy']);

        $response = $this->get(route('properties.index', ['search' => 'ALPHA']));

        $response->assertOk()
            ->assertSee('PROP-ALPHA')
            ->assertDontSee('PROP-BETA');
    }

    public function test_index_can_filter_by_property_type_and_status(): void
    {
        $this->actingAsSuperAdmin();
        $type = PropertyType::factory()->create();
        $availableStatus = PropertyStatus::factory()->available()->create();
        $reservedStatus = PropertyStatus::factory()->reserved()->create();

        Property::factory()->create([
            'property_type_id' => $type->id,
            'property_status_id' => $availableStatus->id,
        ]);
        Property::factory()->create([
            'property_status_id' => $reservedStatus->id,
        ]);

        $response = $this->get(route('properties.index', [
            'property_type_id' => $type->id,
            'property_status_id' => $availableStatus->id,
        ]));

        $response->assertOk();
    }

    public function test_create_displays_form(): void
    {
        $this->actingAsSuperAdmin();
        Phase::factory()->create();
        PropertyType::factory()->create();

        $response = $this->get(route('properties.create'));

        $response->assertOk();
    }

    public function test_store_creates_property(): void
    {
        $this->actingAsSuperAdmin();
        $phase = Phase::factory()->create();
        $propertyType = PropertyType::factory()->create();
        $status = PropertyStatus::factory()->available()->create();

        $payload = [
            'phase_id' => $phase->id,
            'property_type_id' => $propertyType->id,
            'property_status_id' => $status->id,
            'reference' => 'PROP-TEST-001',
            'title' => 'Bien de test',
            'description' => 'Description du bien',
            'surface' => 120.50,
            'surface_habitable' => 120,
            'price' => 350000,
            'dynamic_fields' => [
                'Jardin' => 'Oui',
            ],
        ];

        $response = $this->post(route('properties.store'), $payload);

        $response->assertRedirect(route('properties.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('properties', [
            'reference' => 'PROP-TEST-001',
            'title' => 'Bien de test',
            'phase_id' => $phase->id,
            'property_type_id' => $propertyType->id,
            'property_status_id' => $status->id,
        ]);

        $property = Property::where('reference', 'PROP-TEST-001')->first();
        $this->assertSame(['Jardin' => 'Oui'], $property->dynamic_fields);
        $this->assertEquals(120, $property->surface_habitable);

        $this->assertDatabaseHas('audit_logs', [
            'action' => 'property_created',
        ]);
    }

    public function test_manual_property_creation_uses_the_typed_attribute_value_service(): void
    {
        $this->actingAsSuperAdmin();
        $phase = Phase::factory()->create();
        $propertyType = PropertyType::factory()->create();
        $status = PropertyStatus::factory()->available()->create();
        PropertyAttribute::create([
            'column_key' => 'near_sea', 'column_name' => 'Near sea', 'description' => 'Distance to the sea.',
            'aliases' => ['Près de la mer'], 'data_type' => 'boolean', 'is_active' => true,
            'is_filterable' => true, 'is_semantic' => false, 'is_chatbot_visible' => true, 'status' => 'approved',
        ]);

        $this->post(route('properties.store'), [
            'phase_id' => $phase->id,
            'property_type_id' => $propertyType->id,
            'property_status_id' => $status->id,
            'reference' => 'PROP-ATTRIBUTE-001',
            'title' => 'Bien avec attribut',
            'surface' => 80,
            'price' => 400000,
            'attributes' => ['near_sea' => '0'],
        ])->assertRedirect(route('properties.index'));

        $property = Property::where('reference', 'PROP-ATTRIBUTE-001')->firstOrFail();
        $this->assertDatabaseHas('property_attribute_values', [
            'property_id' => $property->id,
            'attribute_key' => 'near_sea',
            'value_boolean' => 0,
        ]);
    }

    public function test_false_boolean_attribute_round_trips_through_edit_form_and_unchanged_update(): void
    {
        $this->actingAsSuperAdmin();
        $property = Property::factory()->create(['dynamic_fields' => ['Étage' => 4, 'Balcon' => true]]);
        $attribute = PropertyAttribute::create([
            'column_key' => 'quiet_area', 'column_name' => 'Quiet area', 'aliases' => [],
            'data_type' => 'boolean', 'is_active' => true, 'is_filterable' => false,
            'is_semantic' => false, 'is_chatbot_visible' => false, 'status' => 'approved',
        ]);
        app(PropertyAttributeValueService::class)->save($property, ['quiet_area' => false]);

        $this->get(route('properties.edit', $property))
            ->assertOk()
            ->assertSee('option value="0" selected', false);

        $this->put(route('properties.update', $property), [
            'phase_id' => $property->phase_id,
            'property_type_id' => $property->property_type_id,
            'property_status_id' => $property->property_status_id,
            'reference' => $property->reference,
            'title' => $property->title,
            'description' => $property->description,
            'surface' => $property->surface,
            'price' => $property->price,
            'attributes' => [$attribute->column_key => '0'],
        ])->assertRedirect(route('properties.index'));

        $this->assertDatabaseHas('property_attribute_values', [
            'property_id' => $property->id, 'attribute_key' => $attribute->column_key, 'value_boolean' => 0,
        ]);
        $this->assertSame(['Étage' => 4, 'Balcon' => true], $property->fresh()->dynamic_fields);
    }

    public function test_core_attribute_has_one_editable_control_and_legacy_definition_is_hidden(): void
    {
        $this->actingAsSuperAdmin();
        $type = PropertyType::factory()->create(['fields' => ['Étage' => 'integer', 'SUR_TER' => 'decimal']]);
        $property = Property::factory()->create(['property_type_id' => $type->id, 'floor' => 4]);
        PropertyAttribute::create([
            'column_key' => 'legacy_floor_copy', 'column_name' => 'Étage', 'aliases' => ['floor'],
            'data_type' => 'integer', 'is_active' => true, 'is_filterable' => true,
            'is_semantic' => true, 'is_chatbot_visible' => true, 'status' => 'approved',
        ]);

        $this->get(route('properties.edit', $property))->assertOk()
            ->assertSee('name="floor"', false)
            ->assertDontSee('name="attributes[legacy_floor_copy]"', false)
            ->assertDontSee('name="dynamic_fields[Étage]"', false)
            ->assertDontSee('name="dynamic_fields[SUR_TER]"', false);
    }

    public function test_store_can_upload_images(): void
    {
        if (! extension_loaded('gd')) {
            $this->markTestSkipped('L\'extension GD n\'est pas installée.');
        }

        Storage::fake('public');
        $this->actingAsSuperAdmin();
        $phase = Phase::factory()->create();
        $propertyType = PropertyType::factory()->create();

        $image = UploadedFile::fake()->image('property.jpg', 800, 600);

        $status = PropertyStatus::factory()->available()->create();

        $response = $this->post(route('properties.store'), [
            'phase_id' => $phase->id,
            'property_type_id' => $propertyType->id,
            'property_status_id' => $status->id,
            'reference' => 'PROP-IMG-001',
            'title' => 'Bien avec image',
            'surface' => 100,
            'price' => 200000,
            'images' => [$image],
        ]);

        $response->assertRedirect(route('properties.index'));

        $property = Property::where('reference', 'PROP-IMG-001')->first();
        $this->assertCount(1, $property->images);
        Storage::disk('public')->assertExists($property->images->first()->path);
    }

    public function test_store_requires_phase_id_property_type_id_reference_title_surface_price_and_status(): void
    {
        $this->actingAsSuperAdmin();

        $response = $this->post(route('properties.store'), []);

        $response->assertSessionHasErrors([
            'phase_id',
            'property_type_id',
            'reference',
            'title',
            'surface',
            'price',
            'property_status_id',
        ]);
    }

    public function test_show_displays_property(): void
    {
        $this->actingAsSuperAdmin();
        $property = Property::factory()->create();

        $response = $this->get(route('properties.show', $property));

        $response->assertOk()
            ->assertSee($property->reference);
    }

    public function test_edit_displays_form(): void
    {
        $this->actingAsSuperAdmin();
        $property = Property::factory()->create();

        $response = $this->get(route('properties.edit', $property));

        $response->assertOk()
            ->assertSee($property->reference);
    }

    public function test_update_modifies_property(): void
    {
        $this->actingAsSuperAdmin();
        $property = Property::factory()->create(['title' => 'Old Title']);
        $newPhase = Phase::factory()->create();
        $newType = PropertyType::factory()->create();
        $newStatus = PropertyStatus::factory()->reserved()->create();

        $payload = [
            'phase_id' => $newPhase->id,
            'property_type_id' => $newType->id,
            'property_status_id' => $newStatus->id,
            'reference' => $property->reference,
            'title' => 'Updated Title',
            'description' => 'Updated description',
            'surface' => 150,
            'price' => 400000,
            'dynamic_fields' => [
                'Jardin' => 'Oui',
            ],
        ];

        $response = $this->put(route('properties.update', $property), $payload);

        $response->assertRedirect(route('properties.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('properties', [
            'id' => $property->id,
            'title' => 'Updated Title',
            'phase_id' => $newPhase->id,
            'property_type_id' => $newType->id,
            'property_status_id' => $newStatus->id,
        ]);

        $this->assertDatabaseHas('audit_logs', [
            'action' => 'property_updated',
        ]);
    }

    public function test_update_can_set_cover_image(): void
    {
        $this->actingAsSuperAdmin();
        $property = Property::factory()->create();
        $image = PropertyImage::factory()->create(['property_id' => $property->id, 'is_cover' => false]);

        $response = $this->put(route('properties.update', $property), [
            'phase_id' => $property->phase_id,
            'property_type_id' => $property->property_type_id,
            'property_status_id' => $property->property_status_id,
            'reference' => $property->reference,
            'title' => $property->title,
            'surface' => $property->surface,
            'price' => $property->price,
            'cover_image_id' => $image->id,
        ]);

        $response->assertRedirect(route('properties.index'));

        $this->assertTrue($image->fresh()->is_cover);
    }

    public function test_update_can_delete_images(): void
    {
        Storage::fake('public');
        $this->actingAsSuperAdmin();
        $property = Property::factory()->create();
        $image = PropertyImage::factory()->create([
            'property_id' => $property->id,
            'path' => 'properties/'.$property->id.'/image.jpg',
        ]);
        Storage::disk('public')->put($image->path, 'content');

        $response = $this->put(route('properties.update', $property), [
            'phase_id' => $property->phase_id,
            'property_type_id' => $property->property_type_id,
            'property_status_id' => $property->property_status_id,
            'reference' => $property->reference,
            'title' => $property->title,
            'surface' => $property->surface,
            'price' => $property->price,
            'delete_images' => [$image->id],
        ]);

        $response->assertRedirect(route('properties.index'));

        $this->assertDatabaseMissing('property_images', [
            'id' => $image->id,
        ]);
        Storage::disk('public')->assertMissing($image->path);
    }

    public function test_destroy_deletes_property_and_images(): void
    {
        Storage::fake('public');
        $this->actingAsSuperAdmin();
        $property = Property::factory()->create();
        $image = PropertyImage::factory()->create([
            'property_id' => $property->id,
            'path' => 'properties/'.$property->id.'/image.jpg',
        ]);
        Storage::disk('public')->put($image->path, 'content');

        $response = $this->delete(route('properties.destroy', $property));

        $response->assertRedirect(route('properties.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('properties', [
            'id' => $property->id,
        ]);

        $this->assertDatabaseMissing('property_images', [
            'id' => $image->id,
        ]);

        Storage::disk('public')->assertMissing($image->path);

        $this->assertDatabaseHas('audit_logs', [
            'action' => 'property_deleted',
        ]);
    }

    public function test_destroy_image_deletes_image(): void
    {
        Storage::fake('public');
        $this->actingAsSuperAdmin();
        $property = Property::factory()->create();
        $image = PropertyImage::factory()->create([
            'property_id' => $property->id,
            'path' => 'properties/'.$property->id.'/image.jpg',
        ]);
        Storage::disk('public')->put($image->path, 'content');

        $response = $this->deleteJson(route('property-images.destroy', $image));

        $response->assertOk()
            ->assertJson(['success' => true]);

        $this->assertDatabaseMissing('property_images', [
            'id' => $image->id,
        ]);
        Storage::disk('public')->assertMissing($image->path);
    }

    public function test_user_without_create_permission_cannot_store(): void
    {
        $this->actingAsRestrictedUser(['properties.view']);
        $phase = Phase::factory()->create();
        $propertyType = PropertyType::factory()->create();
        $status = PropertyStatus::factory()->available()->create();

        $response = $this->post(route('properties.store'), [
            'phase_id' => $phase->id,
            'property_type_id' => $propertyType->id,
            'property_status_id' => $status->id,
            'reference' => 'PROP-TEST-002',
            'title' => 'Test',
            'surface' => 100,
            'price' => 100000,
        ]);

        $response->assertForbidden();
    }
}
