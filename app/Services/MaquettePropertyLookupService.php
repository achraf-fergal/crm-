<?php

namespace App\Services;

use App\Models\Property;
use App\Models\User;

class MaquettePropertyLookupService
{
    public function findForUser(string $codeBien, User $user): Property
    {
        return Property::query()
            ->with('propertyStatus')
            ->forUser($user)
            ->where('reference', $codeBien)
            ->firstOrFail();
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
