<?php

namespace Tests\Feature;

use App\Jobs\RefreshPropertyAttributeRagDocuments;
use App\Models\AuditLog;
use App\Models\Property;
use App\Models\PropertyAttribute;
use App\Models\PropertyAttributeValue;
use App\Models\PropertyType;
use App\Models\User;
use App\Services\PropertyAttributeValueService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class PropertyAttributeDashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_dashboard_list_is_admin_only_searchable_and_filterable(): void
    {
        $admin = $this->userWithRole('Administrateur');
        $pending = $this->attribute('terrace_area', 'Surface terrasse', 'decimal', 'pending_review');
        $this->attribute('internal_note', 'Internal note', 'text', 'approved');

        $response = $this->actingAs($admin)->get(route('property-attributes.index', [
            'q' => 'terrace_area', 'status' => 'pending_review', 'data_type' => 'decimal',
        ]));

        $response->assertOk()->assertViewIs('property-attributes.index')
            ->assertSee('Attributs dynamiques')->assertSee('terrace_area')->assertSee('Surface terrasse')
            ->assertDontSee('internal_note');
        $this->assertSame('pending_review', $pending->fresh()->status);

        $commercial = $this->userWithRole('Commercial');
        $this->actingAs($commercial)->get(route('property-attributes.index'))->assertForbidden();
        $this->actingAs($commercial)->post(route('property-attributes.store'), [])->assertForbidden();
    }

    public function test_create_adds_pending_eav_definition_without_a_physical_property_column(): void
    {
        $admin = $this->userWithRole('Administrateur');
        $type = PropertyType::factory()->create();

        $response = $this->actingAs($admin)->post(route('property-attributes.store'), [
            'column_key' => 'terrace_orientation',
            'column_name' => 'Orientation terrasse',
            'description' => 'Direction principale de la terrasse.',
            'aliases_text' => "Orientation\nFacing",
            'data_type' => 'select',
            'options_text' => "Nord\nSud",
            'unit' => null,
            'property_type_ids' => [$type->id],
            'is_public' => '1',
            'is_filterable' => '0',
            'is_semantic' => '1',
            'is_chatbot_visible' => '1',
        ]);

        $attribute = PropertyAttribute::where('column_key', 'terrace_orientation')->firstOrFail();
        $response->assertRedirect(route('property-attributes.show', $attribute));
        $this->assertSame('pending_review', $attribute->status);
        $this->assertFalse($attribute->is_active);
        $this->assertTrue($attribute->is_public);
        $this->assertFalse($attribute->is_filterable);
        $this->assertTrue($attribute->is_semantic);
        $this->assertTrue($attribute->is_chatbot_visible);
        $this->assertSame([$type->id], $attribute->propertyTypes()->pluck('property_types.id')->all());
        $this->assertSame(['Nord', 'Sud'], $attribute->options()->pluck('option_value')->all());
        $this->assertSame(['Nord', 'Sud'], $attribute->options()->pluck('option_label')->all());
        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $admin->id,
            'action' => 'property_attribute_changed',
        ]);
        $this->assertFalse(Schema::hasColumn('properties', 'terrace_orientation'));
        $this->assertNull(app(PropertyAttributeValueService::class)->resolve('Orientation terrasse'));
    }

    public function test_admin_can_disable_and_restore_an_attribute_without_reactivating_it(): void
    {
        $admin = $this->userWithRole('Administrateur');

        $attribute = $this->attribute('garden_finish', 'Garden finish', 'select', 'approved', true);
        $attribute->options()->create([
            'option_value' => 'stone', 'option_label' => 'Stone terrace', 'is_active' => true,
        ]);
        $property = Property::factory()->create();
        app(PropertyAttributeValueService::class)->save($property, [$attribute->column_key => 'stone']);
        $commercial = $this->userWithRole('Commercial');

        $this->actingAs($commercial)
            ->patch(route('property-attributes.disable', $attribute))
            ->assertForbidden();

        $this->actingAs($admin)->get(route('property-attributes.show', $attribute))
            ->assertOk()->assertSee('Archiver la définition')
            ->assertSee(route('property-attributes.disable', $attribute));

        $this->actingAs($admin)
            ->patch(route('property-attributes.disable', $attribute))
            ->assertRedirect(route('property-attributes.show', $attribute));

        $attribute->refresh();

        $this->assertSame('disabled', $attribute->status);
        $this->assertFalse($attribute->is_active);
        $this->assertDatabaseHas('property_attribute_values', [
            'property_id' => $property->id, 'attribute_key' => $attribute->column_key, 'value_text' => 'stone',
        ]);
        $this->assertDatabaseHas('property_attribute_options', [
            'property_attribute_id' => $attribute->id, 'option_value' => 'stone',
        ]);

        $this->actingAs($commercial)
            ->patch(route('property-attributes.restore', $attribute))
            ->assertForbidden();

        $this->actingAs($admin)
            ->patch(route('property-attributes.restore', $attribute))
            ->assertRedirect(route('property-attributes.show', $attribute));

        $attribute->refresh();

        $this->assertSame('approved', $attribute->status);
        $this->assertFalse($attribute->is_active);
        $this->assertDatabaseHas('property_attribute_values', [
            'property_id' => $property->id, 'attribute_key' => $attribute->column_key, 'value_text' => 'stone',
        ]);
    }

    public function test_create_detail_and_edit_pages_render_in_the_admin_layout(): void
    {
        $admin = $this->userWithRole('Administrateur');
        $attribute = $this->attribute('roof_kind', 'Roof type', 'select', 'pending_review');
        $attribute->options()->create(['option_value' => 'roof', 'option_label' => 'Private roof', 'is_active' => true]);

        $this->actingAs($admin)->get(route('property-attributes.create'))
            ->assertOk()->assertSee('Créer une définition')->assertSee('Attributs dynamiques');
        $this->actingAs($admin)->get(route('property-attributes.show', $attribute))
            ->assertOk()->assertSee('Private roof')->assertSee('Approuver la définition');
        $this->actingAs($admin)->get(route('property-attributes.edit', $attribute))
            ->assertOk()->assertSee('roof_kind')->assertSee('Enregistrer les métadonnées');
    }

    public function test_edit_keeps_stable_key_and_does_not_change_review_or_active_state(): void
    {
        $admin = $this->userWithRole('Administrateur');
        $property = Property::factory()->create();
        $attribute = $this->attribute('terrace_note', 'Terrace note', 'text', 'approved', true);
        PropertyAttributeValue::create([
            'property_id' => $property->id,
            'attribute_key' => $attribute->column_key,
            'value_text' => 'sunny',
            'source_header' => 'Terrace note',
        ]);

        $this->from(route('property-attributes.edit', $attribute))->actingAs($admin)->put(route('property-attributes.update', $attribute), [
            'column_key' => 'changed_key',
            'column_name' => 'Terrace aspect',
            'description' => 'Orientation and exposure.',
            'aliases_text' => 'Exposition',
            'data_type' => 'integer',
            'unit' => 'side',
            'is_public' => '1',
            'is_filterable' => '0',
            'is_semantic' => '1',
            'is_chatbot_visible' => '0',
        ])->assertRedirect(route('property-attributes.edit', $attribute))
            ->assertSessionHasErrors('data_type');

        $this->from(route('property-attributes.edit', $attribute))->actingAs($admin)->put(route('property-attributes.update', $attribute), [
            'column_key' => 'changed_key',
            'column_name' => 'Terrace aspect',
            'description' => 'Orientation and exposure.',
            'aliases_text' => 'Exposition',
            'data_type' => 'text',
            'unit' => null,
            'is_public' => '1',
            'is_filterable' => '0',
            'is_semantic' => '1',
            'is_chatbot_visible' => '0',
        ])->assertRedirect(route('property-attributes.show', $attribute));

        $attribute->refresh();
        $this->assertSame('terrace_note', $attribute->column_key);
        $this->assertSame('approved', $attribute->status);
        $this->assertTrue($attribute->is_active);
        $this->assertSame('Orientation and exposure.', $attribute->description);
        $this->assertTrue($attribute->is_public);
        $this->assertFalse($attribute->is_filterable);
        $this->assertTrue($attribute->is_semantic);
        $this->assertFalse($attribute->is_chatbot_visible);
        $metadataAudit = AuditLog::where('action', AuditLog::PROPERTY_ATTRIBUTE_CHANGED)
            ->get()->first(fn (AuditLog $log): bool => ($log->details['change'] ?? null) === 'metadata_updated');
        $this->assertSame('Terrace note', $metadataAudit->details['before']['definition']['column_name']);
        $this->assertSame('Terrace aspect', $metadataAudit->details['after']['definition']['column_name']);
        $this->assertSame('approved', $metadataAudit->details['after']['definition']['status']);
    }

    public function test_option_labels_can_change_but_used_values_cannot_be_deleted(): void
    {
        $admin = $this->userWithRole('Administrateur');
        $property = Property::factory()->create();
        $attribute = $this->attribute('terrace_kind', 'Terrace type', 'select', 'approved', true);
        $used = $attribute->options()->create(['option_value' => 'roof', 'option_label' => 'Roof terrace', 'is_active' => true]);
        $this->actingAs($admin)->post(route('property-attributes.options.store', $attribute), [
            'option_value' => 'garden', 'option_label' => 'Garden terrace',
        ])->assertRedirect(route('property-attributes.show', $attribute));
        $unused = $attribute->options()->where('option_value', 'garden')->firstOrFail();
        PropertyAttributeValue::create([
            'property_id' => $property->id,
            'attribute_key' => $attribute->column_key,
            'value_text' => 'roof',
            'source_header' => 'Terrace type',
        ]);

        Queue::fake();
        $this->actingAs($admin)->put(route('property-attributes.options.update', [$attribute, $used]), [
            'option_value' => 'changed-stable-key',
            'option_label' => 'Private rooftop', 'sort_order' => 4,
        ])->assertRedirect(route('property-attributes.show', $attribute));
        $this->assertSame('roof', $used->fresh()->option_value);
        $this->assertSame('Private rooftop', $used->fresh()->option_label);
        $optionAudit = AuditLog::where('action', AuditLog::PROPERTY_ATTRIBUTE_CHANGED)
            ->latest('id')->firstOrFail()->details;
        $this->assertSame('roof', $optionAudit['before']['option']['option_value']);
        $this->assertSame('Roof terrace', $optionAudit['before']['option']['option_label']);
        $this->assertSame('Private rooftop', $optionAudit['after']['option']['option_label']);
        $this->assertArrayNotHasKey('property_values', $optionAudit);
        Queue::assertPushed(RefreshPropertyAttributeRagDocuments::class,
            fn ($job) => $job->attributeKey === $attribute->column_key && $job->afterCommit === true);

        $this->actingAs($admin)->delete(route('property-attributes.options.destroy', [$attribute, $used]))
            ->assertRedirect(route('property-attributes.show', $attribute))->assertSessionHasErrors('option');
        $this->actingAs($admin)->delete(route('property-attributes.options.destroy', [$attribute, $unused]))
            ->assertRedirect(route('property-attributes.show', $attribute));
        $this->assertDatabaseHas('property_attribute_options', ['id' => $used->id, 'option_value' => 'roof']);
        $this->assertDatabaseMissing('property_attribute_options', ['id' => $unused->id]);
    }

    public function test_pending_definition_can_be_rejected_without_becoming_active_or_resolvable(): void
    {
        $admin = $this->userWithRole('Administrateur');
        $attribute = $this->attribute('unapproved_energy_label', 'Energy label', 'text', 'pending_review');

        $this->actingAs($admin)->patch(route('property-attributes.reject', $attribute))
            ->assertRedirect(route('property-attributes.index'));

        $this->assertSame('rejected', $attribute->fresh()->status);
        $this->assertFalse($attribute->fresh()->is_active);
        $this->assertNull(app(PropertyAttributeValueService::class)->resolve($attribute->column_key));
    }

    public function test_excel_review_examples_are_visible_until_the_shared_cache_context_expires(): void
    {
        $admin = $this->userWithRole('Administrateur');
        $attribute = $this->attribute('legacy_view', 'Legacy view', 'text', 'pending_review');
        Cache::store('database')->put('property_attribute_review_context:'.$attribute->id, [
            'id' => $attribute->id,
            'column_name' => 'Legacy view',
            'row_count' => 2,
            'sample_values' => ['courtyard', 'garden'],
        ], now()->addMinutes(30));

        $this->actingAs($admin)->get(route('property-attributes.index'))
            ->assertOk()->assertSee('Legacy view')->assertSee('2 ligne(s) détectée(s)')
            ->assertSee('courtyard')->assertSee('garden');

        $this->assertNotNull(Cache::store('database')->get('property_attribute_review_context:'.$attribute->id));
        $this->travel(31)->minutes();
        $this->actingAs($admin)->get(route('property-attributes.index'))
            ->assertOk()->assertDontSee('courtyard')->assertDontSee('garden');
        $this->assertNull(Cache::store('database')->get('property_attribute_review_context:'.$attribute->id));
    }

    public function test_review_context_cleanup_only_removes_expired_review_context_cache_rows(): void
    {
        $cacheTable = config('cache.stores.database.table', 'cache');
        $prefix = Cache::store('database')->getStore()->getPrefix();
        $expiredContextKey = $prefix.'property_attribute_review_context:expired-test';
        $activeContextKey = $prefix.'property_attribute_review_context:active-test';
        $unrelatedKey = $prefix.'unrelated-expired-cache-entry';
        DB::table($cacheTable)->insert([
            ['key' => $expiredContextKey, 'value' => serialize(['sample_values' => ['hidden-example']]), 'expiration' => now()->subMinute()->timestamp],
            ['key' => $activeContextKey, 'value' => serialize(['sample_values' => ['still-needed']]), 'expiration' => now()->addMinute()->timestamp],
            ['key' => $unrelatedKey, 'value' => serialize(['other' => true]), 'expiration' => now()->subMinute()->timestamp],
        ]);

        $this->assertSame(0, Artisan::call('property-attributes:prune-review-context'));

        $this->assertDatabaseMissing($cacheTable, ['key' => $expiredContextKey]);
        $this->assertDatabaseHas($cacheTable, ['key' => $activeContextKey]);
        $this->assertDatabaseHas($cacheTable, ['key' => $unrelatedKey]);
    }

    public function test_admin_can_reopen_rejected_definition_and_commercial_is_forbidden(): void
    {
        $admin = $this->userWithRole('Administrateur');
        $commercial = $this->userWithRole('Commercial');
        $attribute = $this->attribute('rejected_view', 'Rejected view', 'text', 'rejected', false);

        $this->actingAs($commercial)
            ->patch(route('property-attributes.reopen', $attribute))
            ->assertForbidden();
        $this->assertSame('rejected', $attribute->fresh()->status);

        $this->actingAs($admin)
            ->get(route('property-attributes.show', $attribute))
            ->assertOk()
            ->assertSee(route('property-attributes.reopen', $attribute), false)
            ->assertSee('Rouvrir pour revue', false);

        $this->actingAs($admin)
            ->patch(route('property-attributes.reopen', $attribute))
            ->assertRedirect(route('property-attributes.show', $attribute));

        $attribute->refresh();
        $this->assertSame('pending_review', $attribute->status);
        $this->assertFalse($attribute->is_active);

        $audit = AuditLog::query()
            ->where('action', AuditLog::PROPERTY_ATTRIBUTE_CHANGED)
            ->latest('id')
            ->first();
        $this->assertNotNull($audit);
        $this->assertSame($attribute->id, $audit->details['attribute_id'] ?? null);
        $this->assertSame('reopened', $audit->details['change'] ?? null);
        $this->assertSame('rejected', $audit->details['before']['definition']['status'] ?? null);
        $this->assertSame('pending_review', $audit->details['after']['definition']['status'] ?? null);
    }

    public function test_simplified_approval_ux_defaults_to_all_types_suggests_boolean_and_keeps_advanced_flags_off(): void
    {
        $admin = $this->userWithRole('Administrateur');
        $commercial = $this->userWithRole('Commercial');
        $villa = PropertyType::factory()->create(['name' => 'Villa', 'status' => true]);
        $attribute = PropertyAttribute::create([
            'column_key' => 'private_pool_ux',
            'column_name' => 'Piscine privée',
            'aliases' => ['Piscine privée'],
            'data_type' => 'text',
            'status' => 'pending_review',
            'is_active' => false,
            'is_public' => false,
            'is_filterable' => false,
            'is_semantic' => false,
            'is_chatbot_visible' => false,
        ]);

        Cache::store('database')->put('property_attribute_review_context:'.$attribute->id, [
            'id' => $attribute->id,
            'column_name' => 'Piscine privée',
            'row_count' => 2,
            'sample_values' => ['Oui', 'Non'],
        ], now()->addMinutes(30));

        $this->actingAs($commercial)->get(route('property-attributes.show', $attribute))->assertForbidden();

        $this->actingAs($admin)->get(route('property-attributes.show', $attribute))
            ->assertOk()
            ->assertSee('Tous les types de biens')
            ->assertSee('Paramètres avancés')
            ->assertSee('Type suggéré d’après les exemples Excel :')
            ->assertSee('boolean');

        $this->actingAs($admin)->get(route('property-attributes.edit', $attribute))
            ->assertOk()
            ->assertSee('Tous les types de biens')
            ->assertSee('Paramètres avancés')
            ->assertDontSee('name="column_key"', false);

        // Approve without selecting property_type_ids or advanced visibility flags
        $this->actingAs($admin)->patch(route('property-attributes.approve', $attribute), [
            'column_name' => 'Piscine privée',
            'description' => 'Piscine privative rattachée au bien.',
            'data_type' => 'boolean',
            'aliases_text' => 'مسبح خاص',
        ])->assertRedirect(route('property-attributes.show', $attribute));

        $attribute->refresh();
        $this->assertSame('approved', $attribute->status);
        $this->assertSame('boolean', $attribute->data_type);
        $this->assertNull($attribute->unit);
        $this->assertFalse($attribute->is_active);
        $this->assertFalse($attribute->is_public);
        $this->assertFalse($attribute->is_filterable);
        $this->assertFalse($attribute->is_semantic);
        $this->assertFalse($attribute->is_chatbot_visible);
        $this->assertCount(0, $attribute->propertyTypes);

        // Explicit restriction in edit preserves selected property types
        $this->actingAs($admin)->put(route('property-attributes.update', $attribute), [
            'column_name' => 'Piscine privée',
            'description' => 'Piscine privative rattachée au bien.',
            'data_type' => 'boolean',
            'aliases_text' => 'مسبح خاص',
            'property_type_ids' => [$villa->id],
        ])->assertRedirect(route('property-attributes.show', $attribute));

        $this->assertSame([$villa->id], $attribute->fresh()->propertyTypes->pluck('id')->all());
    }

    private function userWithRole(string $roleName): User
    {
        $user = User::factory()->create(['status' => true]);
        $user->assignRole(Role::firstOrCreate(['name' => $roleName, 'guard_name' => 'web']));

        return $user;
    }

    private function attribute(string $key, string $name, string $type, string $status, bool $active = false): PropertyAttribute
    {
        return PropertyAttribute::create([
            'column_key' => $key,
            'column_name' => $name,
            'description' => 'Attribute description.',
            'aliases' => [$name],
            'data_type' => $type,
            'is_active' => $active,
            'is_public' => false,
            'is_filterable' => false,
            'is_semantic' => false,
            'is_chatbot_visible' => false,
            'status' => $status,
        ]);
    }
}
