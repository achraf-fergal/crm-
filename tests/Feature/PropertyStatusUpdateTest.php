<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Property;
use App\Models\PropertyStatus;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PropertyStatusUpdateTest extends TestCase
{
    use RefreshDatabase;

    public function test_property_index_renders_inline_status_form_for_authorized_user(): void
    {
        $this->actingAsSuperAdmin(['status' => true]);
        $currentStatus = PropertyStatus::factory()->available()->create();
        $nextStatus = PropertyStatus::factory()->reserved()->create();
        $property = Property::factory()->create(['property_status_id' => $currentStatus->id]);

        $this->get(route('properties.index'))
            ->assertOk()
            ->assertSee(route('properties.status.update', $property), false)
            ->assertSee($currentStatus->name)
            ->assertSee($nextStatus->name)
            ->assertSee('Enregistrer');
    }

    public function test_status_can_be_changed_without_changing_other_property_columns_and_is_audited(): void
    {
        $user = $this->actingAsSuperAdmin(['status' => true]);
        $oldStatus = PropertyStatus::factory()->available()->create();
        $newStatus = PropertyStatus::factory()->reserved()->create();
        $property = Property::factory()->create([
            'property_status_id' => $oldStatus->id,
            'reference' => 'PROP-STATUS-001',
            'title' => 'Appartement test',
            'description' => 'Description à préserver',
            'surface' => 87.5,
            'price' => 1250000,
            'dynamic_fields' => ['balcony' => true],
        ]);
        $before = $property->fresh()->getAttributes();

        $response = $this->patch(route('properties.status.update', $property), [
            'property_status_id' => $newStatus->id,
        ]);

        $response->assertRedirect(route('properties.index'))
            ->assertSessionHas('success');

        $after = $property->fresh()->getAttributes();
        $this->assertSame((int) $newStatus->id, (int) $after['property_status_id']);
        unset($before['property_status_id'], $after['property_status_id']);
        ksort($before);
        ksort($after);
        $this->assertSame($before, $after);

        $log = AuditLog::query()
            ->where('action', AuditLog::PROPERTY_STATUS_CHANGED)
            ->sole();

        $this->assertSame((int) $user->id, (int) $log->user_id);
        $this->assertSame('127.0.0.1', $log->ip_address);
        $this->assertSame('PROP-STATUS-001', $log->details['reference']);
        $this->assertSame([
            'id' => $oldStatus->id,
            'code' => $oldStatus->code,
            'name' => $oldStatus->name,
        ], $log->details['old_status']);
        $this->assertSame([
            'id' => $newStatus->id,
            'code' => $newStatus->code,
            'name' => $newStatus->name,
        ], $log->details['new_status']);
        $this->assertNotEmpty($log->details['changed_at']);
    }

    public function test_status_change_rejects_a_nonexistent_status(): void
    {
        $this->actingAsSuperAdmin(['status' => true]);
        $property = Property::factory()->create();

        $response = $this->from(route('properties.index'))
            ->patch(route('properties.status.update', $property), [
                'property_status_id' => 999999,
            ]);

        $response->assertRedirect(route('properties.index'))
            ->assertSessionHasErrors('property_status_id');
        $this->assertDatabaseMissing('audit_logs', ['action' => AuditLog::PROPERTY_STATUS_CHANGED]);
    }

    public function test_status_change_rejects_an_inactive_status(): void
    {
        $this->actingAsSuperAdmin(['status' => true]);
        $property = Property::factory()->create();
        $inactiveStatus = PropertyStatus::factory()->create(['active' => false]);

        $response = $this->from(route('properties.index'))
            ->patch(route('properties.status.update', $property), [
                'property_status_id' => $inactiveStatus->id,
            ]);

        $response->assertRedirect(route('properties.index'))
            ->assertSessionHasErrors('property_status_id');
        $this->assertDatabaseMissing('audit_logs', ['action' => AuditLog::PROPERTY_STATUS_CHANGED]);
    }

    public function test_status_change_requires_edit_permission(): void
    {
        $this->actingAsRestrictedUser(['properties.view'], ['status' => true]);
        $property = Property::factory()->create();
        $newStatus = PropertyStatus::factory()->reserved()->create();

        $this->patch(route('properties.status.update', $property), [
            'property_status_id' => $newStatus->id,
        ])->assertForbidden();

        $this->assertDatabaseMissing('audit_logs', ['action' => AuditLog::PROPERTY_STATUS_CHANGED]);
    }

    public function test_status_change_respects_property_update_policy_scope(): void
    {
        $this->actingAsRestrictedUser(['properties.edit'], ['status' => true]);
        $property = Property::factory()->create();
        $newStatus = PropertyStatus::factory()->reserved()->create();

        $this->patch(route('properties.status.update', $property), [
            'property_status_id' => $newStatus->id,
        ])->assertForbidden();

        $this->assertDatabaseMissing('audit_logs', ['action' => AuditLog::PROPERTY_STATUS_CHANGED]);
    }

    public function test_regular_property_update_route_still_updates_full_property(): void
    {
        $this->actingAsSuperAdmin(['status' => true]);
        $property = Property::factory()->create(['title' => 'Ancien titre']);

        $response = $this->put(route('properties.update', $property), [
            'phase_id' => $property->phase_id,
            'property_type_id' => $property->property_type_id,
            'property_status_id' => $property->property_status_id,
            'reference' => $property->reference,
            'title' => 'Titre modifié',
            'description' => $property->description,
            'surface' => $property->surface,
            'price' => $property->price,
        ]);

        $response->assertRedirect(route('properties.index'));
        $this->assertSame('Titre modifié', $property->fresh()->title);
    }
}
