<?php

namespace Tests\Feature;

use App\Models\Phase;
use App\Models\Property;
use App\Models\PropertyStatus;
use App\Models\PropertyType;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PropertyStatusControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_index_page_is_accessible(): void
    {
        $this->actingAsSuperAdmin();
        PropertyStatus::factory()->count(3)->create();

        $response = $this->get(route('property-statuses.index'));

        $response->assertOk()
            ->assertViewIs('property-statuses.index');
    }

    public function test_status_can_be_created(): void
    {
        $this->actingAsSuperAdmin();

        $response = $this->post(route('property-statuses.store'), [
            'code' => 'custom',
            'name' => 'Statut personnalisé',
            'color' => '#123456',
            'sort_order' => 5,
            'is_default' => '0',
            'active' => '1',
        ]);

        $response->assertRedirect(route('property-statuses.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('property_statuses', [
            'code' => 'custom',
            'name' => 'Statut personnalisé',
        ]);
    }

    public function test_default_status_is_unique(): void
    {
        $this->actingAsSuperAdmin();
        $first = PropertyStatus::factory()->available()->create();
        $second = PropertyStatus::factory()->reserved()->create();

        $this->assertTrue($first->fresh()->is_default);
        $this->assertFalse($second->fresh()->is_default);

        $this->put(route('property-statuses.update', $second), [
            'name' => $second->name,
            'is_default' => true,
            'active' => true,
        ]);

        $this->assertFalse($first->fresh()->is_default);
        $this->assertTrue($second->fresh()->is_default);
    }

    public function test_status_with_properties_cannot_be_deleted(): void
    {
        $this->actingAsSuperAdmin();
        $status = PropertyStatus::factory()->available()->create();
        Property::factory()->create(['property_status_id' => $status->id]);

        $response = $this->delete(route('property-statuses.destroy', $status));

        $response->assertRedirect(route('property-statuses.index'))
            ->assertSessionHas('error');

        $this->assertModelExists($status);
    }

    public function test_status_without_properties_can_be_deleted(): void
    {
        $this->actingAsSuperAdmin();
        $status = PropertyStatus::factory()->create();

        $response = $this->delete(route('property-statuses.destroy', $status));

        $response->assertRedirect(route('property-statuses.index'))
            ->assertSessionHas('success');

        $this->assertModelMissing($status);
    }

    public function test_default_status_cannot_be_deleted(): void
    {
        $this->actingAsSuperAdmin();
        $status = PropertyStatus::factory()->available()->create();

        $response = $this->delete(route('property-statuses.destroy', $status));

        $response->assertRedirect(route('property-statuses.index'))
            ->assertSessionHas('error');

        $this->assertModelExists($status);
    }

    public function test_property_form_uses_status_dropdown(): void
    {
        $this->actingAsSuperAdmin();
        PropertyStatus::factory()->available()->create();
        $phase = Phase::factory()->create();
        $type = PropertyType::factory()->create();

        $response = $this->get(route('properties.create'));

        $response->assertOk()
            ->assertSee('property_status_id');
    }
}
