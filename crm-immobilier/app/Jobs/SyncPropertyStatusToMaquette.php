<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Models\MaquetteStatusSync;
use App\Models\ProjectApiConnection;
use App\Services\MaquetteApiService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class SyncPropertyStatusToMaquette implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 4;

    public function __construct(public readonly int $syncId)
    {
        $this->afterCommit();
    }

    /** @return array<int, int> */
    public function backoff(): array
    {
        return [10, 60, 300];
    }

    public function handle(MaquetteApiService $service): void
    {
        $sync = MaquetteStatusSync::query()
            ->with(['apiConnection', 'property.maquetteApiConnection'])
            ->find($this->syncId);

        if (! $sync || $sync->status !== 'pending') {
            return;
        }

        $property = $sync->property()->with(['propertyStatus', 'maquetteApiConnection', 'phase'])->first();
        if (! $property || (int) $property->property_status_id !== (int) $sync->new_status_id) {
            $sync->update([
                'status' => 'failed',
                'http_outcome' => 'stale_status',
                'failure_code' => 'stale_status',
                'failure_message' => 'A newer CRM status replaced this queued update.',
                'last_attempt_at' => now(),
            ]);

            return;
        }

        if ((int) ($sync->api_connection_id ?? 0) !== (int) ($property->maquette_api_connection_id ?? 0)) {
            $sync->update([
                'status' => 'failed',
                'http_outcome' => 'connection_changed',
                'failure_code' => 'connection_changed',
                'failure_message' => 'The property Maquette connection changed after this synchronization was queued.',
                'last_attempt_at' => now(),
            ]);
            return;
        }

        $connection = $sync->apiConnection ?? $property->maquetteApiConnection;

        if ($connection && (int) $connection->project_id !== (int) $property->phase?->project_id) {
            $sync->update([
                'status' => 'failed',
                'http_outcome' => 'connection_project_mismatch',
                'failure_code' => 'connection_project_mismatch',
                'failure_message' => 'The Maquette API connection does not belong to the property project.',
                'last_attempt_at' => now(),
            ]);
            return;
        }

        // Verify connection state if a connection is assigned
        if ($connection instanceof ProjectApiConnection) {
            if ($connection->isArchived()) {
                $sync->update([
                    'status' => 'failed',
                    'http_outcome' => 'connection_archived',
                    'failure_code' => 'connection_archived',
                    'failure_message' => 'La connexion API associée est archivée.',
                    'last_attempt_at' => now(),
                ]);

                return;
            }

            if ($connection->isPaused()) {
                $sync->update([
                    'status' => 'failed',
                    'http_outcome' => 'connection_paused',
                    'failure_code' => 'connection_paused',
                    'failure_message' => 'La connexion API associée est suspendue.',
                    'last_attempt_at' => now(),
                ]);

                return;
            }

            if (! $connection->isPublished()) {
                $sync->update([
                    'status' => 'failed',
                    'http_outcome' => 'connection_not_published',
                    'failure_code' => 'connection_not_published',
                    'failure_message' => 'La connexion API associée n\'est pas encore publiée.',
                    'last_attempt_at' => now(),
                ]);

                return;
            }
        }

        $sync->update([
            'attempts' => $sync->attempts + 1,
            'last_attempt_at' => now(),
        ]);

        $result = $service->syncPropertyStatus(
            $sync->maquette_reference,
            $sync->new_status_code,
            $sync->etat,
            $connection
        );

        $sync->update([
            'status' => $result['retryable'] ? 'pending' : $result['status'],
            'http_status' => $result['http_status'],
            'http_outcome' => $result['outcome'],
            'failure_code' => $result['failure_code'],
            'failure_message' => $result['failure_message'],
        ]);

        if ($result['retryable']) {
            throw new \RuntimeException('Maquette status synchronization failed; retry scheduled.');
        }
    }

    public function failed(?\Throwable $exception): void
    {
        MaquetteStatusSync::query()->whereKey($this->syncId)->where('status', 'pending')->update([
            'status' => 'failed',
            'http_outcome' => 'retries_exhausted',
            'failure_code' => 'retries_exhausted',
            'failure_message' => 'Maquette synchronization failed after the retry limit.',
            'last_attempt_at' => now(),
        ]);
    }
}
