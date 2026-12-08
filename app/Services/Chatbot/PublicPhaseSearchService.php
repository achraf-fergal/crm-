<?php

namespace App\Services\Chatbot;

use App\Models\Phase;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class PublicPhaseSearchService
{
    /**
     * Search phases that are currently visible on the public portal.
     *
     * @param  array<string, mixed>  $criteria
     * @return array<int, array<string, mixed>>
     *
     * @throws ValidationException
     */
    public function search(array $criteria = []): array
    {
        $criteria = $this->validateCriteria($criteria);
        $limit = min(5, (int) ($criteria['limit'] ?? 5));

        $query = Phase::query()
            ->published()
            ->select(['id', 'project_id', 'reference', 'name', 'description'])
            ->with(['project:id,reference,label,city']);

        if (filled($criteria['project_reference'] ?? null)) {
            $query->whereHas('project', fn (Builder $project) => $project
                ->where('reference', $criteria['project_reference']));
        }

        if (filled($criteria['city'] ?? null)) {
            $query->whereHas('project', fn (Builder $project) => $project
                ->where('city', 'like', '%'.$criteria['city'].'%'));
        }

        if (filled($criteria['exact_city'] ?? null)) {
            $exactCity = app(PublicCityResolver::class)->resolve($criteria['exact_city']);
            $query->whereHas('project', fn (Builder $project) => $project
                ->where('city', $exactCity));
        }

        if (filled($criteria['exact_reference'] ?? null)) {
            $query->where('reference', $criteria['exact_reference']);
        }

        if (filled($criteria['search'] ?? null)) {
            $term = '%'.$criteria['search'].'%';
            $query->where(fn (Builder $phase) => $phase
                ->where('reference', 'like', $term)
                ->orWhere('name', 'like', $term)
                ->orWhere('description', 'like', $term)
                ->orWhereHas('project', fn (Builder $project) => $project
                    ->where('reference', 'like', $term)
                    ->orWhere('label', 'like', $term)
                    ->orWhere('city', 'like', $term)));
        }

        return $query
            ->orderBy('name')
            ->orderBy('id')
            ->limit($limit)
            ->get()
            ->map(fn (Phase $phase): array => $this->toPublicData($phase))
            ->all();
    }

    /** @param array<string, mixed> $criteria
     * @return array<string, mixed>
     */
    public function validateCriteria(array $criteria): array
    {
        $allowed = array_flip(['search', 'project_reference', 'city', 'exact_city', 'exact_reference', 'limit']);
        $unknown = array_diff_key($criteria, $allowed);

        if ($unknown !== []) {
            throw ValidationException::withMessages([
                'criteria' => 'Unsupported search criteria: '.implode(', ', array_keys($unknown)),
            ]);
        }

        $validated = Validator::make($criteria, [
            'search' => ['nullable', 'string', 'max:100'],
            'project_reference' => ['nullable', 'string', 'max:80'],
            'city' => ['nullable', 'string', 'max:80'],
            'exact_city' => ['nullable', 'string', 'max:80'],
            'exact_reference' => ['nullable', 'string', 'max:80'],
            'limit' => ['nullable', 'integer', 'min:1', 'max:5'],
        ])->validate();

        foreach (['search', 'project_reference', 'city', 'exact_city', 'exact_reference'] as $key) {
            if (isset($validated[$key])) {
                $validated[$key] = trim($validated[$key]);
            }
        }

        if (isset($validated['limit'])) {
            $validated['limit'] = (int) $validated['limit'];
        }

        return $validated;
    }

    /** @return array<string, mixed> */
    private function toPublicData(Phase $phase): array
    {
        return [
            'reference' => $phase->reference,
            'name' => $phase->name,
            'description' => filled($phase->description)
                ? mb_substr(trim(strip_tags($phase->description)), 0, 1000)
                : null,
            'project' => [
                'reference' => $phase->project->reference,
                'name' => $phase->project->label,
                'city' => $phase->project->city,
            ],
        ];
    }
}
