<?php

namespace App\Services;

use App\Models\Phase;
use App\Models\Property;
use Illuminate\Database\Eloquent\Collection;

class PropertyReferenceUniqueness
{
    public function normalize(string $reference): string
    {
        return strtolower(trim($reference));
    }

    public function key(int $projectId, string $reference): string
    {
        return $projectId.':'.$this->normalize($reference);
    }

    /**
     * @return Collection<int, Property>
     */
    public function matchesInProject(int $projectId, string $reference, ?int $exceptPropertyId = null): Collection
    {
        return Property::query()
            ->whereRaw('LOWER(TRIM(properties.reference)) = ?', [$this->normalize($reference)])
            ->whereHas('phase', fn ($query) => $query->where('project_id', $projectId))
            ->when($exceptPropertyId !== null, fn ($query) => $query->where('properties.id', '!=', $exceptPropertyId))
            ->get();
    }

    /** @return list<string> */
    public function conflictsWhenMovingPhase(Phase $phase, int $destinationProjectId): array
    {
        $conflicts = [];

        foreach ($phase->properties()->pluck('reference') as $reference) {
            $exists = Property::query()
                ->whereRaw('LOWER(TRIM(properties.reference)) = ?', [$this->normalize((string) $reference)])
                ->whereHas('phase', fn ($query) => $query
                    ->where('project_id', $destinationProjectId)
                    ->where('phases.id', '!=', $phase->getKey()))
                ->exists();

            if ($exists) {
                $conflicts[$this->normalize((string) $reference)] = trim((string) $reference);
            }
        }

        return array_values($conflicts);
    }
}