<?php

namespace App\Services\Chatbot;

use App\Models\Project;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class PublicProjectSearchService
{
    /**
     * Search projects currently published on the public portal.
     *
     * @param  array<string, mixed>  $criteria
     * @return array<int, array<string, mixed>>
     *
     * @throws ValidationException
     */
    public function search(array $criteria = []): array
    {
        $criteria = $this->validateCriteria($criteria);
        $configuredLimit = (int) config('chatbot.project_search.max_results', 5);
        $limit = min(5, max(1, $configuredLimit), (int) ($criteria['limit'] ?? $configuredLimit));

        $query = Project::query()
            ->published()
            ->select([
                'id', 'reference', 'label', 'city', 'address',
                'description', 'opening_date',
            ])
            ->with([
                'phases' => fn ($phases) => $phases
                    ->published()
                    ->select(['id', 'project_id'])
                    ->withCount([
                        'properties' => fn (Builder $properties) => $properties
                            ->published()
                            ->available(),
                    ]),
            ]);

        if (filled($criteria['city'] ?? null)) {
            $city = $criteria['city'];
            $query->where('city', 'like', '%'.$city.'%');
        }

        if (filled($criteria['exact_city'] ?? null)) {
            $exactCity = app(PublicCityResolver::class)->resolve($criteria['exact_city']);
            $query->where('city', $exactCity);
        }

        if (filled($criteria['exact_reference'] ?? null)) {
            $query->where('reference', $criteria['exact_reference']);
        }

        if (filled($criteria['reference'] ?? null)) {
            $reference = $criteria['reference'];
            $query->where('reference', 'like', '%'.$reference.'%');
        }

        if (filled($criteria['search'] ?? null)) {
            $term = $criteria['search'];
            $like = '%'.$term.'%';
            $query->where(fn (Builder $projects) => $projects
                ->where('label', 'like', $like)
                ->orWhere('reference', 'like', $like)
                ->orWhere('address', 'like', $like)
                ->orWhere('description', 'like', $like));
        }

        return $query
            ->orderBy('label')
            ->orderBy('id')
            ->limit($limit)
            ->get()
            ->map(fn (Project $project): array => $this->toPublicData($project))
            ->all();
    }

    /** @param array<string, mixed> $criteria
     * @return array<string, mixed>
     */
    public function validateCriteria(array $criteria): array
    {
        $allowed = array_flip(['search', 'city', 'reference', 'exact_city', 'exact_reference', 'limit']);
        $unknown = array_diff_key($criteria, $allowed);
        if ($unknown !== []) {
            throw ValidationException::withMessages([
                'criteria' => 'Unsupported search criteria: '.implode(', ', array_keys($unknown)),
            ]);
        }

        $validated = Validator::make($criteria, [
            'search' => ['nullable', 'string', 'max:100'],
            'city' => ['nullable', 'string', 'max:80'],
            'reference' => ['nullable', 'string', 'max:80'],
            'exact_city' => ['nullable', 'string', 'max:80'],
            'exact_reference' => ['nullable', 'string', 'max:80'],
            'limit' => ['nullable', 'integer', 'min:1', 'max:5'],
        ])->validate();

        foreach (['search', 'city', 'reference', 'exact_city', 'exact_reference'] as $key) {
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
    private function toPublicData(Project $project): array
    {
        $availablePropertiesCount = $project->phases->sum(
            fn ($phase): int => (int) $phase->properties_count
        );
        $reference = trim((string) $project->reference);
        // The projects migration enforces a unique reference, which is the
        // required parameter for the public project detail route.
        $safeReference = $reference !== '';

        return [
            'reference' => $reference !== '' ? $reference : null,
            'name' => $project->label,
            'city' => $project->city,
            'address' => $project->address,
            'description' => filled($project->description)
                ? Str::limit(trim(strip_tags($project->description)), 1000)
                : null,
            'opening_date' => $project->opening_date?->toDateString(),
            'available_properties_count' => $availablePropertiesCount,
            'url' => $safeReference
                ? route('public.projects.show', ['reference' => $reference])
                : null,
            'url_unavailable_reason' => $safeReference
                ? null
                : 'Une référence unique est nécessaire pour identifier la page publique du projet.',
        ];
    }
}
