<?php

namespace App\Services;

use App\Jobs\SyncPropertyStatusToMaquette;
use App\Models\MaquetteStatusSync;
use App\Models\Property;
use App\Models\PropertyStatus;

class PropertyStatusSyncManager
{
    public function record(Property $property, ?PropertyStatus $oldStatus, PropertyStatus $newStatus, ?int $userId, ?string $ipAddress): MaquetteStatusSync
    {
        $mapping = [
            'available'      => 'D',
            'reserved'       => 'R',
            'negotiation'    => 'R',
            'under_contract' => 'R',
            'pending'        => 'R',
            'to_renovate'    => 'R',
            'sold'           => 'V',
            'rented'         => 'V',
        ];

        $code = strtolower(trim($newStatus->code));
        $etat = $mapping[$code] ?? null;

        // Auto-link active published connection if property is missing one
        $connectionId = $property->maquette_api_connection_id;
        if (! $connectionId && $property->phase?->project_id) {
            $activeConn = \App\Models\ProjectApiConnection::where('project_id', $property->phase->project_id)
                ->published()
                ->first();
            if ($activeConn) {
                $connectionId = $activeConn->id;
                $property->updateQuietly(['maquette_api_connection_id' => $activeConn->id]);
            }
        }

        $maquetteRef = !blank($property->maquette_reference)
            ? trim((string) $property->maquette_reference)
            : (!empty($connectionId) || preg_match('/^I[1-6]/i', (string) $property->reference)
                ? trim((string) $property->reference)
                : (!blank($property->reference) ? trim((string) $property->reference) : null));

        $state = $etat === null ? 'unsupported_status' : (blank($maquetteRef) ? 'unmapped' : 'pending');

        return $property->maquetteStatusSyncs()->create([
            'api_connection_id' => $connectionId,
            'user_id' => $userId,
            'crm_reference' => $property->reference,
            'maquette_reference' => $maquetteRef,
            'old_status_id' => $oldStatus?->id,
            'old_status_code' => $oldStatus?->code,
            'old_status_name' => $oldStatus?->name,
            'new_status_id' => $newStatus->id,
            'new_status_code' => $newStatus->code,
            'new_status_name' => $newStatus->name,
            'etat' => $etat,
            'status' => $state,
            'http_outcome' => $state === 'pending' ? null : $state,
            'failure_code' => $state === 'pending' ? null : $state,
            'failure_message' => match ($state) {
                'unmapped' => 'No Maquette reference is configured for this property.',
                'unsupported_status' => 'This CRM status has no Maquette equivalent.',
                default => null,
            },
            'ip_address' => $ipAddress,
        ]);
    }

    public function dispatch(MaquetteStatusSync $sync): void
    {
        if ($sync->status !== 'pending') {
            return;
        }

        try {
            SyncPropertyStatusToMaquette::dispatch($sync->id)->afterCommit();
        } catch (\Throwable $exception) {
            report($exception);
            $sync->update([
                'status' => 'failed',
                'http_outcome' => 'queue_error',
                'failure_code' => 'queue_error',
                'failure_message' => 'The Maquette synchronization could not be queued.',
            ]);
        }
    }
}
