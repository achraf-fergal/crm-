<?php

namespace Tests\Feature;

use App\Jobs\SyncPropertyStatusToMaquette;
use App\Models\MaquetteStatusSync;
use App\Models\Property;
use App\Models\PropertyStatus;
use App\Services\MaquetteApiService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class MaquetteStatusSyncTest extends TestCase
{
    use RefreshDatabase;

    public function test_status_update_queues_only_mapped_maquette_reference_after_commit(): void
    {
        Queue::fake();
        $this->actingAsSuperAdmin(['status' => true]);
        $old = PropertyStatus::factory()->available()->create();
        $new = PropertyStatus::factory()->reserved()->create();
        $property = Property::factory()->create([
            'property_status_id' => $old->id,
            'reference' => 'CRM-0042',
            'maquette_reference' => 'I1A01',
        ]);

        $this->patch(route('properties.status.update', $property), ['property_status_id' => $new->id])
            ->assertRedirect(route('properties.index'));

        $sync = MaquetteStatusSync::query()->sole();
        $this->assertSame('pending', $sync->status);
        $this->assertSame('CRM-0042', $sync->crm_reference);
        $this->assertSame('I1A01', $sync->maquette_reference);
        $this->assertSame('R', $sync->etat);
        $this->assertSame((int) $old->id, (int) $sync->old_status_id);
        $this->assertSame((int) $new->id, (int) $sync->new_status_id);
        Queue::assertPushed(SyncPropertyStatusToMaquette::class);
    }

    public function test_missing_maquette_mapping_and_unsupported_status_do_not_dispatch(): void
    {
        Queue::fake();
        $this->actingAsSuperAdmin(['status' => true]);
        $available = PropertyStatus::factory()->available()->create();
        $reserved = PropertyStatus::factory()->reserved()->create();
        $unsupported = PropertyStatus::factory()->create(['code' => 'archived', 'name' => 'Archivé']);
        $unmappedProperty = Property::factory()->create(['property_status_id' => $available->id]);

        $this->patch(route('properties.status.update', $unmappedProperty), ['property_status_id' => $reserved->id])->assertRedirect();
        $this->assertSame('unmapped', $unmappedProperty->maquetteStatusSyncs()->sole()->status);

        $mappedProperty = Property::factory()->create(['property_status_id' => $reserved->id, 'maquette_reference' => 'I1A02']);
        $this->patch(route('properties.status.update', $mappedProperty), ['property_status_id' => $unsupported->id])->assertRedirect();
        $this->assertSame('unsupported_status', $mappedProperty->maquetteStatusSyncs()->sole()->status);
        Queue::assertNothingPushed();
    }

    public function test_service_sends_expected_contract_and_accepts_only_confirmed_success(): void
    {
        config(['services.maquette.status_url' => 'https://maquette.example.test/admin/api_status.php', 'services.maquette.token' => 'test-secret']);
        Http::fake(function ($request) {
            $this->assertSame('https://maquette.example.test/admin/api_status.php', $request->url());
            $this->assertSame(['reference' => 'I1A01', 'etat' => 'V'], $request->data());
            $this->assertSame('Bearer test-secret', $request->header('Authorization')[0]);

            return Http::response([
                'success' => true,
                'reference_input' => 'I1A01',
                'new_etat' => 'V',
            ], 200);
        });

        $result = app(MaquetteApiService::class)->syncPropertyStatus('I1A01', 'sold');

        $this->assertSame('synchronized', $result['status']);
        $this->assertSame(200, $result['http_status']);
        Http::assertSentCount(1);
    }

    public function test_service_classifies_auth_not_found_validation_and_server_errors(): void
    {
        config(['services.maquette.status_url' => 'https://maquette.example.test/admin/api_status.php', 'services.maquette.token' => 'test-secret']);
        $sequence = Http::sequence();
        foreach ([401, 403, 404, 422, 503] as $code) {
            $sequence->push(['success' => false], $code);
        }
        Http::fake(['*' => $sequence]);
        foreach ([401 => 'authentication_error', 403 => 'authentication_error', 404 => 'not_found', 422 => 'validation_error', 503 => 'server_error'] as $code => $expected) {
            $result = app(MaquetteApiService::class)->syncPropertyStatus('I1A01', 'available');
            $this->assertSame($expected, $result['failure_code']);
            $this->assertSame($code >= 500, $result['retryable']);
        }
    }

    public function test_stale_queued_status_is_not_sent_to_maquette(): void
    {
        $old = PropertyStatus::factory()->available()->create();
        $new = PropertyStatus::factory()->reserved()->create();
        $latest = PropertyStatus::factory()->sold()->create();
        $property = Property::factory()->create(['property_status_id' => $latest->id, 'maquette_reference' => 'I1A03']);
        $sync = MaquetteStatusSync::query()->create([
            'property_id' => $property->id,
            'crm_reference' => $property->reference,
            'maquette_reference' => $property->maquette_reference,
            'old_status_id' => $old->id,
            'old_status_code' => $old->code,
            'old_status_name' => $old->name,
            'new_status_id' => $new->id,
            'new_status_code' => $new->code,
            'new_status_name' => $new->name,
            'etat' => 'R',
            'status' => 'pending',
        ]);
        Http::preventStrayRequests();

        (new SyncPropertyStatusToMaquette($sync->id))->handle(app(MaquetteApiService::class));

        $this->assertSame('stale_status', $sync->fresh()->failure_code);
        $this->assertSame(0, (int) $sync->fresh()->attempts);
    }

    public function test_retryable_maquette_failure_keeps_crm_status_and_retries_job(): void
    {
        config(['services.maquette.status_url' => 'https://maquette.example.test/admin/api_status.php', 'services.maquette.token' => 'test-secret']);
        $status = PropertyStatus::factory()->reserved()->create();
        $property = Property::factory()->create(['property_status_id' => $status->id, 'maquette_reference' => 'I1A04']);
        $sync = MaquetteStatusSync::query()->create([
            'property_id' => $property->id,
            'crm_reference' => $property->reference,
            'maquette_reference' => $property->maquette_reference,
            'new_status_id' => $status->id,
            'new_status_code' => $status->code,
            'new_status_name' => $status->name,
            'etat' => 'R',
            'status' => 'pending',
        ]);
        Http::fake(['*' => Http::sequence()
            ->push(['success' => false], 503)
            ->push(['success' => true, 'reference_input' => 'I1A04', 'new_etat' => 'R'], 200)]);

        $exception = null;
        try {
            (new SyncPropertyStatusToMaquette($sync->id))->handle(app(MaquetteApiService::class));
        } catch (\Throwable $caught) {
            $exception = $caught;
        }
        $this->assertInstanceOf(\RuntimeException::class, $exception);
        $this->assertSame('Maquette status synchronization failed; retry scheduled.', $exception->getMessage());

        $this->assertSame('pending', $sync->fresh()->status);
        $this->assertSame(1, (int) $sync->fresh()->attempts);
        $this->assertSame((int) $status->id, (int) $property->fresh()->property_status_id);

        (new SyncPropertyStatusToMaquette($sync->id))->handle(app(MaquetteApiService::class));

        $this->assertSame('synchronized', $sync->fresh()->status);
        $this->assertSame(2, (int) $sync->fresh()->attempts);
    }

    public function test_maquette_reference_must_be_unique_on_property_edit(): void
    {
        $this->actingAsSuperAdmin(['status' => true]);
        $status = PropertyStatus::factory()->available()->create();
        $existing = Property::factory()->create(['property_status_id' => $status->id, 'maquette_reference' => 'I1A05']);
        $property = Property::factory()->create(['property_status_id' => $status->id]);

        $this->from(route('properties.edit', $property))
            ->put(route('properties.update', $property), [
                'phase_id' => $property->phase_id,
                'property_type_id' => $property->property_type_id,
                'property_status_id' => $status->id,
                'reference' => $property->reference,
                'maquette_reference' => $existing->maquette_reference,
                'title' => $property->title,
                'description' => $property->description,
                'surface' => $property->surface,
                'price' => $property->price,
            ])
            ->assertRedirect(route('properties.edit', $property))
            ->assertSessionHasErrors('maquette_reference');
    }
}
