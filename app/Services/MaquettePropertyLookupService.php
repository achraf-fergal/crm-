<?php

namespace App\Services;

use App\Models\ProjectApiConnection;
use App\Models\Property;
use App\Models\User;

class MaquettePropertyLookupService
{
    public function findForUser(
        string $codeBien,
        User $user,
        ?string $projectReference = null,
        ?string $connectionPublicId = null
    ): Property {
        $query = Property::query()
            ->with(['propertyStatus', 'phase.project'])
            ->forUser($user);

        if ($projectReference !== null && trim($projectReference) !== '') {
            $query->whereHas('phase.project', fn ($project) => $project->where('reference', trim($projectReference)));
        }

        if ($connectionPublicId !== null && trim($connectionPublicId) !== '') {
            $connection = ProjectApiConnection::query()
                ->where('public_id', trim($connectionPublicId))
                ->first();
            abort_unless($connection, 404);

            $query->whereHas('phase', fn ($phase) => $phase->where('project_id', $connection->project_id))
                ->where(function ($property) use ($codeBien, $connection) {
                    $property->where('reference', trim($codeBien))
                        ->orWhere(function ($maquette) use ($codeBien, $connection) {
                            $maquette->where('maquette_api_connection_id', $connection->id)
                                ->where('maquette_reference', trim($codeBien));
                        });
                });
        } else {
            $query->where('reference', trim($codeBien));
        }

        $matches = $query->limit(2)->get();

        if ($matches->isEmpty()) {
            abort(404);
        }

        if ($matches->count() > 1) {
            abort(409, 'Property reference is ambiguous; provide project or connection context.');
        }

        $property = $matches->first();
        if ($connectionPublicId !== null && trim($connectionPublicId) !== '') {
            abort_unless((int) $property->phase?->project_id === (int) $connection->project_id, 409);
        }

        return $property;
    }

    /** @return array{CodeBien: string, status: array{code: string, name: string, color: ?string}|null, updated_at: ?string} */
    public function toMaquetteData(Property $property): array
    {
        $status = $property->propertyStatus;

        return [
            'CodeBien' => $property->reference,
            'status' => $status ? [
                'code' => $status->code,
                'name' => $status->name,
                'color' => $status->color,
            ] : null,
            'updated_at' => $property->updated_at?->toIso8601String(),
        ];
    }
}
