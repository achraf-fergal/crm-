<?php

namespace App\Services;

use App\Models\Phase;
use App\Models\Project;
use App\Models\Property;
use App\Models\PropertyAttribute;
use App\Models\PropertyStatus;
use App\Models\PropertyType;
use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

/** Read-only validation and row summaries for the property import confirmation screen. */
class PropertyImportPreviewService
{
    public function build(array $parsed, string $mode, ?int $phaseId, User $user): array
    {
        $schema = $parsed['schema'] ?? 'standard';
        $isMaquette = $schema === 'maquette';
        $phase = $isMaquette
            ? Phase::with('project')->whereKey($phaseId)->whereHas('project', fn ($q) => $q->forUser($user))->first()
            : null;
        $projects = Project::query()->forUser($user)->get();
        $propertyTypes = PropertyType::query()->where('status', true)->get();
        $statuses = PropertyStatus::query()->where('active', true)->get();
        $attributes = PropertyAttribute::approved()->with('propertyTypes')->get()->keyBy('column_key');
        $canViewInternalAttributes = $user->hasAnyRole(['Super Administrateur', 'Administrateur']);
        $mappedHeaders = [];
        foreach ($parsed['source_headers'] ?? [] as $key => $label) {
            if (! str_starts_with($key, '_unknown_')) {
                $mappedHeaders[] = ['source' => $label, 'field' => $key];
            }
        }

        $unknownHeaders = [];
        foreach ($parsed['unknown_headers'] ?? [] as $key => $label) {
            $samples = collect($parsed['records'] ?? [])
                ->pluck($key)
                ->filter(fn ($value) => $value !== null && $value !== '')
                ->unique()
                ->take(5)
                ->values()
                ->all();
            $unknownHeaders[] = ['source' => $label, 'samples' => $samples];
        }

        $rows = [];
        $seen = [];
        foreach ($parsed['records'] ?? [] as $record) {
            $sourceRow = (int) ($record['_row_number'] ?? 0);
            $errors = $record['_cell_errors'] ?? [];
            $sourceLabel = fn (string $key): string => (string) ($parsed['source_headers'][$key] ?? $key);
            $reference = $this->text($record['reference'] ?? null);
            $propertyType = null;
            $targetPhase = $phase;

            if ($isMaquette) {
                $rawType = $this->text($record['type'] ?? null);
                $surface = $this->number($record['surface_habitable'] ?? $record['surface'] ?? null);
                if ($phase === null) {
                    $errors[] = 'Choisissez une tranche accessible.';
                }
                if ($reference === null || mb_strlen($reference) > 50 || $rawType === null || $surface === null || $surface < 0) {
                    $errors[] = 'ID, TYPE et SUR_APP doivent contenir des valeurs valides.';
                }
                if ($rawType !== null) {
                    $commercial = str_contains(mb_strtolower($rawType), 'mag') || str_contains(mb_strtolower($rawType), 'commercial');
                    $expected = $commercial ? ['Magasin', 'Local commercial'] : ['Appartement'];
                    $propertyType = $propertyTypes->first(fn (PropertyType $type) => in_array($type->name, $expected, true))
                        ?? $propertyTypes->first();
                }
                if (! $propertyType) {
                    $errors[] = 'Aucun type de bien actif ne correspond.';
                }
            } else {
                foreach (['reference', 'title', 'project', 'phase', 'type'] as $required) {
                    if ($this->text($record[$required] ?? null) === null) {
                        $errors[] = $sourceLabel($required).' : ce champ est obligatoire.';
                    }
                }
                if ($this->number($record['surface'] ?? null) === null || $this->number($record['surface'] ?? null) < 0) {
                    $errors[] = $sourceLabel('surface').' : la valeur doit être un nombre positif ou nul.';
                }
                if ($this->number($record['price'] ?? null) === null || $this->number($record['price'] ?? null) < 0) {
                    $errors[] = $sourceLabel('price').' : la valeur doit être un nombre positif ou nul.';
                }
                $projectKey = $this->match($record['project'] ?? null);
                $matchedProjects = $projects->filter(fn (Project $candidate) => $this->match($candidate->label) === $projectKey || $this->match($candidate->reference) === $projectKey)->values();
                $project = $matchedProjects->count() === 1 ? $matchedProjects->first() : null;
                if (! $project) {
                    $errors[] = $matchedProjects->isEmpty() ? 'Projet introuvable ou inaccessible.' : 'Projet ambigu.';
                }
                if ($project) {
                    $phaseKey = $this->match($record['phase'] ?? null);
                    $phases = $project->phases()->get()->filter(fn (Phase $candidate) => $this->match($candidate->name) === $phaseKey || $this->match($candidate->reference) === $phaseKey)->values();
                    $targetPhase = $phases->count() === 1 ? $phases->first() : null;
                    if (! $targetPhase) {
                        $errors[] = $phases->isEmpty() ? 'Tranche introuvable dans le projet.' : 'Tranche ambiguë dans le projet.';
                    }
                }
                $typeKey = $this->match($record['type'] ?? null);
                $matchedTypes = $propertyTypes->filter(fn (PropertyType $candidate) => $this->match($candidate->name) === $typeKey)->values();
                $propertyType = $matchedTypes->count() === 1 ? $matchedTypes->first() : null;
                if (! $propertyType) {
                    $errors[] = $matchedTypes->isEmpty() ? 'Type de bien introuvable.' : 'Type de bien ambigu.';
                }
            }

            $existing = null;
            if ($reference !== null && $targetPhase) {
                $matches = app(PropertyReferenceUniqueness::class)
                    ->matchesInProject((int) $targetPhase->project_id, $reference);
                if ($matches->count() > 1) {
                    $errors[] = 'La reference existe plusieurs fois dans ce projet et doit etre reconciliee.';
                } else {
                    $existing = $matches->first();
                    if ($existing && (int) $existing->phase_id !== (int) $targetPhase->id) {
                        $errors[] = 'La reference existe dans une autre tranche du meme projet.';
                    } elseif ($existing && $mode === 'create') {
                        $errors[] = 'La reference existe deja dans ce projet en mode creation.';
                    } elseif (! $existing && $mode === 'update') {
                        $errors[] = 'Aucun bien correspondant dans ce projet en mode mise a jour.';
                    } elseif ($existing && $mode === 'update') {
                        try {
                            Gate::authorize('update', $existing);
                        } catch (\Throwable) {
                            $errors[] = 'Vous ne pouvez pas modifier ce bien.';
                        }
                    }
                }
            } elseif ($reference !== null && $mode === 'update') {
                // Keep the existing authorization feedback when an update targets
                // a project the user cannot access; never use this lookup to select
                // or update a property without a resolved, authorized project phase.
                $matches = Property::query()
                    ->whereRaw('LOWER(TRIM(reference)) = ?', [app(PropertyReferenceUniqueness::class)->normalize($reference)])
                    ->limit(2)
                    ->get();
                if ($matches->count() === 1) {
                    try {
                        Gate::authorize('update', $matches->first());
                    } catch (\Throwable) {
                        $errors[] = 'Vous ne pouvez pas modifier ce bien.';
                    }
                }
            }

            if (! $isMaquette && $mode === 'create') {
                $statusLabel = $this->text($record['status'] ?? null);
                if ($statusLabel !== null) {
                    $statusKey = $this->match($statusLabel);
                    $statusMatches = $statuses->filter(fn (PropertyStatus $status) => $this->match($status->name) === $statusKey || $this->match($status->code) === $statusKey);
                    if ($statusMatches->count() !== 1) {
                        $errors[] = 'Le statut fourni est introuvable ou ambigu.';
                    }
                } elseif (! $statuses->contains(fn (PropertyStatus $status) => $status->code === 'available')) {
                    $errors[] = 'Le statut par défaut available est absent.';
                }
            }

            $dynamicValues = array_diff_key($record, array_flip([
                'reference', 'title', 'description', 'project', 'phase', 'type', 'status', 'surface', 'price',
                'building', 'apartment_number', 'floor', 'surface_habitable', 'surface_terrasse', 'surface_cadastrale',
                't360', 'id_gesimo', 'has_2d', 'has_3d', '_row_number', '_cell_errors',
            ]));
            foreach ($dynamicValues as $key => $value) {
                if (str_starts_with((string) $key, '_unknown_') || $value === null || $value === '') {
                    continue;
                }
                $attribute = $attributes->get($key);
                if (! $attribute) {
                    $errors[] = "Attribut {$key} non approuvé.";

                    continue;
                }
                if ($propertyType && $attribute->propertyTypes->isNotEmpty() && ! $attribute->propertyTypes->contains('id', $propertyType->id)) {
                    $errors[] = "L'attribut {$attribute->column_name} ne s'applique pas à ce type de bien.";

                    continue;
                }
                try {
                    app(PropertyAttributeValueService::class)->normalizeValue($attribute, $value);
                } catch (ValidationException $exception) {
                    $source = $parsed['source_headers'][$key] ?? $key;
                    $errors[] = "{$source} : ".implode(' ', collect($exception->errors())->flatten()->all());
                }
            }

            $dynamicPreview = [];
            foreach ($dynamicValues as $key => $value) {
                if (str_starts_with((string) $key, '_unknown_') || $value === null || $value === '') {
                    continue;
                }
                $attribute = $attributes->get($key);
                if (! $attribute || (! $canViewInternalAttributes && ! $attribute->is_public)) {
                    continue;
                }
                $source = (string) ($parsed['source_headers'][$key] ?? $key);
                $rowError = collect($errors)->first(fn (string $error) => str_starts_with($error, $source.' :'));
                $dynamicPreview[] = [
                    'source' => $source,
                    'column_key' => $attribute->column_key,
                    'label' => $attribute->column_name,
                    'value' => is_scalar($value) ? (string) $value : '[valeur non affichable]',
                    'error' => $rowError,
                ];
            }

            $duplicateKey = $targetPhase && $reference !== null
                ? app(PropertyReferenceUniqueness::class)->key((int) $targetPhase->project_id, $reference)
                : ($phaseId ?? 'unresolved').':'.app(PropertyReferenceUniqueness::class)->normalize($reference ?? '');
            if ($reference !== null && isset($seen[$duplicateKey])) {
                $errors[] = 'La référence apparaît plusieurs fois dans ce fichier.';
            }
            if ($reference !== null) {
                $seen[$duplicateKey] = true;
            }

            $rows[] = [
                'number' => $sourceRow,
                'reference' => $reference ?? '',
                'title' => $this->text($record['title'] ?? null) ?? '',
                'project' => $isMaquette ? ($phase?->project?->label ?? '') : ($this->text($record['project'] ?? null) ?? ''),
                'phase' => $isMaquette ? ($phase?->name ?? '') : ($this->text($record['phase'] ?? null) ?? ''),
                'type' => $this->text($record['type'] ?? null) ?? '',
                'surface' => $this->text($record['surface_habitable'] ?? $record['surface'] ?? null) ?? '',
                'dynamic_values' => $dynamicPreview,
                'errors' => array_values(array_unique($errors)),
            ];
        }

        return [
            'schema' => $schema,
            'header_row' => $parsed['header_row'] ?? null,
            'mode' => $mode,
            'phase' => $phase,
            'phase_required' => $isMaquette,
            'mapped_headers' => $mappedHeaders,
            'unknown_headers' => $unknownHeaders,
            'parse_errors' => $parsed['errors'] ?? [],
            'rows' => $rows,
            'valid_count' => collect($rows)->filter(fn ($row) => $row['errors'] === [])->count(),
            'invalid_count' => collect($rows)->filter(fn ($row) => $row['errors'] !== [])->count(),
        ];
    }

    private function text(mixed $value): ?string
    {
        return is_scalar($value) && trim((string) $value) !== '' ? trim((string) $value) : null;
    }

    private function number(mixed $value): ?float
    {
        return is_numeric($value) && is_finite((float) $value) ? (float) $value : null;
    }

    private function match(mixed $value): string
    {
        return app(PropertyImportService::class)->normalizeMatch($value);
    }
}
