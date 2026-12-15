<?php

namespace App\Services\Chatbot;

use App\Models\Property;
use App\Models\PropertyAttribute;
use App\Services\PropertyAttributeValueService;
use App\Support\BooleanValueParser;
use App\Support\PropertyCoreAttributeMap;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class PublicPropertySearchService
{
    private const DYNAMIC_KEYS = [
        'bedrooms' => 'Nombre de chambres',
        'bathrooms' => 'Nombre de salles de bain',
        'balcony' => 'Balcon',
        'terrace' => 'Surface terrasse',
    ];

    /**
     * Search CRM properties that are publicly published and currently available.
     *
     * @param  array<string, mixed>  $criteria
     * @return array<int, array<string, mixed>>
     *
     * @throws ValidationException
     */
    public function search(array $criteria = []): array
    {
        $criteria = $this->validateCriteria($criteria);
        $limit = min(
            5,
            max(1, (int) config('chatbot.property_search.max_results', 5)),
            (int) ($criteria['limit'] ?? config('chatbot.property_search.max_results', 5)),
        );

        $query = Property::query()
            ->published()
            ->available()
            ->with([
                'phase.project:id,reference,label,address,city',
                'propertyType:id,name',
                'maquetteApiConnection:id,public_id',
                'attributeValues.attribute.propertyTypes:id',
                'attributeValues.attribute.options',
            ])
            ->select([
                'id', 'phase_id', 'property_type_id', 'property_status_id',
                'maquette_api_connection_id', 'reference', 'title', 'description',
                'surface', 'surface_habitable', 'surface_terrasse', 'price',
                'building', 'apartment_number', 'floor', 'dynamic_fields',
            ]);

        if (filled($criteria['city'] ?? null)) {
            $city = trim($criteria['city']);
            $query->whereHas('phase.project', fn (Builder $project) => $project->where('city', 'like', '%'.$city.'%'));
        }

        if (filled($criteria['reference'] ?? null)) {
            $query->where('reference', trim($criteria['reference']));
        }

        if (filled($criteria['project_reference'] ?? null)) {
            $projectReference = trim($criteria['project_reference']);
            $query->whereHas('phase.project', fn (Builder $project) => $project->where('reference', $projectReference));
        }

        if (filled($criteria['exact_city'] ?? null)) {
            $exactCity = app(PublicCityResolver::class)->resolve($criteria['exact_city']);
            $query->whereHas('phase.project', fn (Builder $project) => $project->where('city', $exactCity));
        }

        if (filled($criteria['property_type'] ?? null)) {
            $type = app(PublicPropertyTypeResolver::class)->resolve($criteria['property_type']);
            $query->whereHas('propertyType', fn (Builder $propertyType) => $propertyType->where('name', 'like', '%'.$type.'%'));
        }

        foreach ($criteria['attribute_filters'] ?? [] as $filter) {
            $attribute = PropertyAttribute::approved()
                ->where('column_key', $filter['code'])
                ->where('is_public', true)
                ->where('is_filterable', true)
                ->where('is_chatbot_visible', true)
                ->first();
            if (! $attribute || PropertyCoreAttributeMap::isCoreDefinition($attribute->column_name, $attribute->aliases)) {
                throw ValidationException::withMessages(['attribute_filters' => 'Un attribut filtrable approuvé est requis.']);
            }
            $applicableTypeIds = $attribute->propertyTypes()->pluck('property_types.id');
            if ($applicableTypeIds->isNotEmpty()) {
                $query->whereIn('property_type_id', $applicableTypeIds);
            }
            $valueColumn = match ($attribute->data_type) {
                'boolean' => 'value_boolean',
                'integer' => 'value_integer',
                'decimal' => 'value_number',
                'select', 'text' => 'value_text',
                default => throw ValidationException::withMessages(['attribute_filters' => 'Type d’attribut non filtrable.']),
            };
            $normalizer = app(PropertyAttributeValueService::class);
            if ($filter['operator'] === 'in') {
                $valuesToMatch = array_map(fn ($value) => $normalizer->normalizeValue($attribute, $value), $filter['value']);
                $query->whereHas('attributeValues', function (Builder $values) use ($attribute, $valueColumn, $valuesToMatch): void {
                    $values->where('attribute_key', $attribute->column_key)->whereIn($valueColumn, $valuesToMatch);
                });

                continue;
            }

            $value = $normalizer->normalizeValue($attribute, $filter['value']);
            if ($filter['operator'] === 'contains') {
                $value = '%'.$value.'%';
            }
            $propertyOperator = match ($filter['operator']) {
                'equals' => '=', 'not_equals' => '<>',
                'greater_than' => '>', 'greater_than_or_equal' => '>=',
                'less_than' => '<', 'less_than_or_equal' => '<=',
                'contains' => 'like',
                default => throw ValidationException::withMessages(['attribute_filters' => 'Opérateur non autorisé.']),
            };
            $query->whereHas('attributeValues', function (Builder $values) use ($attribute, $valueColumn, $propertyOperator, $value): void {
                $values->where('attribute_key', $attribute->column_key)->where($valueColumn, $propertyOperator, $value);
            });
        }

        if (filled($criteria['search'] ?? null)) {
            $term = trim($criteria['search']);
            $query->where(function (Builder $property) use ($term): void {
                $like = '%'.$term.'%';
                $property
                    ->where('reference', 'like', $like)
                    ->orWhere('title', 'like', $like)
                    ->orWhere('description', 'like', $like)
                    ->orWhere('building', 'like', $like)
                    ->orWhere('apartment_number', 'like', $like)
                    ->orWhereHas('phase.project', fn (Builder $project) => $project
                        ->where('reference', 'like', $like)
                        ->orWhere('label', 'like', $like)
                        ->orWhere('city', 'like', $like));
            });
        }

        foreach (['min_price' => '>=', 'max_price' => '<='] as $key => $operator) {
            if (isset($criteria[$key])) {
                $query->where('price', $operator, $criteria[$key]);
            }
        }

        $effectiveSurfaceSql = 'COALESCE(NULLIF(surface_habitable, 0), surface)';

        foreach ([
            'min_surface' => '>=',
            'max_surface' => '<=',
        ] as $key => $operator) {
            if (! isset($criteria[$key])) {
                continue;
            }

            $surface = $criteria[$key];

            $query->where(
                function (Builder $surfaceQuery) use (
                    $operator,
                    $surface
                ): void {
                    // Prefer the habitable surface when it is positive.
                    $surfaceQuery->where(
                        function (Builder $habitable) use (
                            $operator,
                            $surface
                        ): void {
                            $habitable
                                ->whereNotNull('surface_habitable')
                                ->where('surface_habitable', '>', 0)
                                ->where(
                                    'surface_habitable',
                                    $operator,
                                    $surface
                                );
                        });

                    // Otherwise use the main property surface.
                    $surfaceQuery->orWhere(
                        function (Builder $main) use (
                            $operator,
                            $surface
                        ): void {
                            $main->where(
                                function (Builder $missing) {
                                    $missing
                                        ->whereNull('surface_habitable')
                                        ->orWhere('surface_habitable', '<=', 0);
                                }
                            )->where('surface', $operator, $surface);
                        }
                    );
                }
            );
        }

        // JSON filtering is deliberately done after the indexed/public SQL filters. The
        // candidate scan is capped to bound work and avoid SQLite JSON portability issues.
        $dynamicCriteria = [
            'bedrooms',
            'bathrooms',
            'balcony',
            'min_terrace_surface',
        ];

        $requiresDynamicFiltering = collect($dynamicCriteria)->contains(
            fn (string $key): bool => array_key_exists($key, $criteria)
                && $criteria[$key] !== null
        );

        $matches = collect();

        if (! $requiresDynamicFiltering) {
            // SQL can handle the complete search without scanning extra records.
            $matches = $query
                ->orderBy('price')
                ->orderBy('id')
                ->limit($limit)
                ->get();
        } else {
            // Scan in stable, price-ordered batches until enough matches are found.
            $batchSize = max(
                25,
                min(
                    500,
                    (int) config('chatbot.property_search.batch_size', 200)
                )
            );

            $offset = 0;

            while ($matches->count() < $limit) {
                $batch = (clone $query)
                    ->orderBy('price')
                    ->orderBy('id')
                    ->offset($offset)
                    ->limit($batchSize)
                    ->get();

                if ($batch->isEmpty()) {
                    break;
                }

                $offset += $batch->count();

                $remaining = $limit - $matches->count();

                $batchMatches = $batch
                    ->filter(
                        fn (Property $property): bool => $this->matchesDynamicCriteria($property, $criteria)
                    )
                    ->take($remaining);

                $matches = $matches->concat($batchMatches);

                if ($batch->count() < $batchSize) {
                    break;
                }
            }
        }

        $matches = $matches
            ->take($limit)
            ->values();

        // Recheck publication and availability immediately before exposing details.
        $publicIds = Property::query()
            ->published()
            ->available()
            ->whereKey($matches->pluck('id')->all())
            ->pluck('id')
            ->map(fn ($id): int => (int) $id)
            ->all();

        $matches = $matches->whereIn('id', $publicIds)->values();
        $urls = $this->publicUrlsFor($matches->all());

        return $matches->map(fn (Property $property): array => $this->toPublicData($property, $urls[$property->id] ?? null))
            ->values()
            ->all();
    }

    /**
     * Search for a requested property type, then run one bounded alternative
     * search without that type only when the typed search has no matches.
     * Alternatives are kept separate from the requested results.
     *
     * @param  array<string, mixed>  $criteria
     * @return array<string, mixed>
     *
     * @throws ValidationException
     */
    public function searchWithTypeFallback(array $criteria = []): array
    {
        $criteria = $this->validateCriteria($criteria);
        $properties = $this->search($criteria);
        $alternativeTypesSearch = null;

        if (filled($criteria['property_type'] ?? null) && $properties === []) {
            $alternativeCriteria = $criteria;
            unset($alternativeCriteria['property_type']);

            $alternatives = $this->search($alternativeCriteria);
            $alternativeTypesSearch = [
                'criteria' => $alternativeCriteria,
                'result_count' => count($alternatives),
                'properties' => $alternatives,
            ];
        }

        return [
            'criteria' => $criteria,
            'result_count' => count($properties),
            'properties' => $properties,
            'alternative_types_search' => $alternativeTypesSearch,
        ];
    }

    /** @param array<string, mixed> $criteria
     * @return array<string, mixed>
     */
    public function validateCriteria(array $criteria): array
    {
        $allowed = array_flip([
            'search', 'city', 'reference', 'project_reference', 'exact_city', 'property_type', 'min_price', 'max_price',
            'min_surface', 'max_surface', 'bedrooms', 'bathrooms',
            'balcony', 'min_terrace_surface', 'limit',
            'attribute_filters',
        ]);
        $unknown = array_diff_key($criteria, $allowed);
        if ($unknown !== []) {
            throw ValidationException::withMessages([
                'criteria' => 'Unsupported search criteria: '.implode(', ', array_keys($unknown)),
            ]);
        }

        $validator = Validator::make($criteria, [
            'search' => ['nullable', 'string', 'max:100'],
            'city' => ['nullable', 'string', 'max:80'],
            'reference' => ['nullable', 'string', 'max:80'],
            'project_reference' => ['nullable', 'string', 'max:80'],
            'exact_city' => ['nullable', 'string', 'max:80'],
            'property_type' => ['nullable', 'string', 'max:80'],
            'min_price' => ['nullable', 'numeric', 'min:0'],
            'max_price' => ['nullable', 'numeric', 'min:0'],
            'min_surface' => ['nullable', 'numeric', 'min:0'],
            'max_surface' => ['nullable', 'numeric', 'min:0'],
            'bedrooms' => ['nullable', 'integer', 'min:0', 'max:30'],
            'bathrooms' => ['nullable', 'integer', 'min:0', 'max:20'],
            'balcony' => ['nullable', 'boolean'],
            'min_terrace_surface' => ['nullable', 'numeric', 'min:0'],
            'limit' => ['nullable', 'integer', 'min:1', 'max:5'],
            'attribute_filters' => ['nullable', 'array', 'max:10'],
            'attribute_filters.*' => ['required', 'array:code,operator,value'],
            'attribute_filters.*.code' => ['required', 'string', 'max:120'],
            'attribute_filters.*.operator' => ['required', 'in:equals,not_equals,greater_than,greater_than_or_equal,less_than,less_than_or_equal,contains,in'],
            'attribute_filters.*.value' => ['required'],
        ]);

        $validator->after(function ($validator) use ($criteria): void {
            foreach ([['min_price', 'max_price'], ['min_surface', 'max_surface']] as [$minimum, $maximum]) {
                if (isset($criteria[$minimum], $criteria[$maximum])
                    && is_numeric($criteria[$minimum])
                    && is_numeric($criteria[$maximum])
                    && (float) $criteria[$minimum] > (float) $criteria[$maximum]) {
                    $validator->errors()->add($maximum, "The {$maximum} must be greater than or equal to {$minimum}.");
                }
            }
        });

        $validated = $validator->validate();

        foreach ($validated['attribute_filters'] ?? [] as $index => $filter) {
            $attribute = PropertyAttribute::approved()
                ->where('column_key', $filter['code'])
                ->where('is_public', true)
                ->where('is_filterable', true)
                ->where('is_chatbot_visible', true)
                ->first();
            if (! $attribute || PropertyCoreAttributeMap::isCoreDefinition($attribute->column_name, $attribute->aliases)) {
                $validator->errors()->add("attribute_filters.{$index}.code", 'Attribut inconnu, non approuvé ou non autorisé.');

                continue;
            }
            $operators = self::permittedFilterOperations($attribute->data_type);
            if (! in_array($filter['operator'], $operators, true)) {
                $validator->errors()->add("attribute_filters.{$index}.operator", 'Cet opérateur ne correspond pas au type autorisé.');

                continue;
            }
            if ($filter['operator'] === 'in') {
                if (! is_array($filter['value']) || ! array_is_list($filter['value']) || $filter['value'] === []
                    || count($filter['value']) > 20 || count(array_filter($filter['value'], 'is_scalar')) !== count($filter['value'])) {
                    $validator->errors()->add("attribute_filters.{$index}.value", 'Une liste non vide de valeurs simples est requise (20 maximum).');

                    continue;
                }
                foreach ($filter['value'] as $item) {
                    try {
                        app(PropertyAttributeValueService::class)->normalizeValue($attribute, $item);
                    } catch (ValidationException $exception) {
                        foreach ($exception->errors() as $messages) {
                            $validator->errors()->add("attribute_filters.{$index}.value", $messages[0]);
                        }
                    }
                }

                continue;
            }
            if (! is_scalar($filter['value'])) {
                $validator->errors()->add("attribute_filters.{$index}.value", 'Une valeur simple est requise pour cet opérateur.');

                continue;
            }
            try {
                app(PropertyAttributeValueService::class)->normalizeValue($attribute, $filter['value']);
            } catch (ValidationException $exception) {
                foreach ($exception->errors() as $messages) {
                    $validator->errors()->add("attribute_filters.{$index}.value", $messages[0]);
                }
            }
        }
        if ($validator->errors()->isNotEmpty()) {
            throw ValidationException::withMessages($validator->errors()->toArray());
        }

        foreach (['search', 'city', 'reference', 'project_reference', 'exact_city', 'property_type'] as $key) {
            if (isset($validated[$key])) {
                $validated[$key] = trim($validated[$key]);
            }
        }

        foreach (['min_price', 'max_price', 'min_surface', 'max_surface', 'min_terrace_surface'] as $key) {
            if (isset($validated[$key])) {
                $validated[$key] = (float) $validated[$key];
            }
        }

        foreach (['bedrooms', 'bathrooms', 'limit'] as $key) {
            if (isset($validated[$key])) {
                $validated[$key] = (int) $validated[$key];
            }
        }

        if (array_key_exists('balcony', $validated) && $validated['balcony'] !== null) {
            $validated['balcony'] = filter_var($validated['balcony'], FILTER_VALIDATE_BOOLEAN);
        }

        return $validated;
    }

    /** @return list<string> */
    public static function permittedFilterOperations(string $dataType): array
    {
        return match ($dataType) {
            'boolean' => ['equals', 'not_equals'],
            'integer', 'decimal' => ['equals', 'not_equals', 'greater_than', 'greater_than_or_equal', 'less_than', 'less_than_or_equal'],
            'text' => ['equals', 'not_equals', 'contains'],
            'select' => ['equals', 'not_equals', 'in'],
            default => [],
        };
    }

    private function matchesDynamicCriteria(Property $property, array $criteria): bool
    {
        foreach (['bedrooms', 'bathrooms'] as $key) {
            if (isset($criteria[$key])) {
                $value = $this->numericValue($this->dynamicValue($property, self::DYNAMIC_KEYS[$key], true));
                if ($value === null || $value != (int) $criteria[$key]) {
                    return false;
                }
            }
        }

        if (array_key_exists('balcony', $criteria) && $criteria['balcony'] !== null) {
            $value = $this->booleanValue($this->dynamicValue($property, self::DYNAMIC_KEYS['balcony'], true));
            if ($value === null || $value !== (bool) $criteria['balcony']) {
                return false;
            }
        }

        if (isset($criteria['min_terrace_surface'])) {
            $value = $this->numericValue($this->dynamicValue($property, self::DYNAMIC_KEYS['terrace'], true));
            $value ??= $this->numericValue($property->surface_terrasse);
            if ($value === null || $value < (float) $criteria['min_terrace_surface']) {
                return false;
            }
        }

        return true;
    }

    private function effectiveSurface(Property $property): ?float
    {
        $habitableSurface = $this->numericValue(
            $property->surface_habitable
        );

        if ($habitableSurface !== null && $habitableSurface > 0) {
            return $habitableSurface;
        }

        return $this->numericValue($property->surface);
    }

    private function dynamicValue(Property $property, string $key, bool $forFiltering = false): mixed
    {
        $coreField = PropertyCoreAttributeMap::field($key);
        if ($coreField !== null && $property->getAttribute($coreField) !== null) {
            return $property->getAttribute($coreField);
        }
        $expected = $this->normalizeKey($key);
        $attributeValues = $coreField === null ? $property->attributeValues->filter(function ($candidate) use ($expected, $property, $forFiltering): bool {
            $attribute = $candidate->attribute;
            if (! $attribute || $attribute->status !== 'approved' || ! $attribute->is_active
                || ($forFiltering && (! $attribute->is_public || ! $attribute->is_filterable || ! $attribute->is_chatbot_visible))) {
                return false;
            }
            if ($attribute->propertyTypes->isNotEmpty() && ! $attribute->propertyTypes->contains('id', (int) $property->property_type_id)) {
                return false;
            }
            foreach ([$attribute->column_name, ...($attribute->aliases ?? [])] as $heading) {
                if ($this->normalizeKey((string) $heading) === $expected) {
                    return true;
                }
            }

            return false;
        }) : null;
        if ($attributeValues?->isNotEmpty()) {
            if ($attributeValues->count() !== 1) {
                return null;
            }
            $attributeValue = $attributeValues->first();
            if (! $attributeValue->attribute->is_public || ! $attributeValue->attribute->is_chatbot_visible
                || ($forFiltering && ! $attributeValue->attribute->is_filterable)) {
                return null;
            }

            return $attributeValue->typedValue();
        }

        // Legacy dynamic JSON has no independent public/chatbot visibility flags.
        if ($coreField === null) {
            return null;
        }

        $fields = $property->dynamic_fields;
        if (! is_array($fields)) {
            return null;
        }

        $legacyCandidates = [];
        foreach ($fields as $field => $value) {
            if (is_string($field)
                && ($coreField === null
                    ? PropertyCoreAttributeMap::field($field) === null && $this->normalizeKey($field) === $expected
                    : PropertyCoreAttributeMap::field($field) === $coreField)) {
                $legacyCandidates[serialize($value)] = $value;
            }
        }

        return count($legacyCandidates) === 1 ? reset($legacyCandidates) : null;
    }

    private function normalizeKey(string $key): string
    {
        return preg_replace('/[^a-z0-9]+/', '', Str::ascii(Str::lower(trim($key)))) ?? '';
    }

    private function numericValue(mixed $value): ?float
    {
        if ((! is_int($value) && ! is_float($value) && ! is_string($value)) || ! is_numeric($value)) {
            return null;
        }

        $number = (float) $value;

        return is_finite($number) ? $number : null;
    }

    private function booleanValue(mixed $value): ?bool
    {
        return BooleanValueParser::parse($value);
    }

    /** @param array<int, Property> $properties
     * @return array<int, string|null>
     */
    private function publicUrlsFor(array $properties): array
    {
        $references = collect($properties)->pluck('reference')->filter()->unique()->values();
        if ($references->isEmpty()) {
            return [];
        }

        $published = Property::query()
            ->published()
            ->where(fn (Builder $query) => $query
                ->whereIn('reference', $references)
                ->orWhereIn('maquette_reference', $references))
            ->with(['phase.project:id,reference', 'maquetteApiConnection:id,public_id'])
            ->get(['id', 'reference', 'maquette_reference', 'phase_id', 'maquette_api_connection_id']);

        $urls = [];
        foreach ($properties as $property) {
            $projectReference = $property->phase?->project?->reference;
            $connection = $property->maquetteApiConnection;
            $sameReference = $published->where('reference', $property->reference);

            if ($connection?->public_id) {
                $sameContextCount = $published->filter(fn (Property $candidate): bool => (int) $candidate->maquette_api_connection_id === (int) $connection->id
                    && ($candidate->reference === $property->reference
                        || $candidate->maquette_reference === $property->reference))->count();
                $params = ['reference' => $property->reference, 'connection' => $connection->public_id];
                $safe = $sameContextCount === 1;
            } elseif ($projectReference) {
                $sameContextCount = $sameReference->filter(fn (Property $candidate): bool => $candidate->phase?->project?->reference === $projectReference)->count();
                $params = ['reference' => $property->reference, 'project' => $projectReference];
                $safe = $sameContextCount === 1;
            } else {
                $params = ['reference' => $property->reference];
                $safe = $sameReference->count() === 1;
            }

            $urls[$property->id] = $safe ? route('public.properties.show', $params) : null;
        }

        return $urls;
    }

    private function toPublicData(Property $property, ?string $url): array
    {
        $project = $property->phase?->project;
        $description = trim(strip_tags((string) $property->description));
        $terrace = $this->numericValue($this->dynamicValue($property, self::DYNAMIC_KEYS['terrace']))
            ?? $this->numericValue($property->surface_terrasse);

        return [
            'reference' => $property->reference,
            'title' => $property->title,
            'property_type' => $property->propertyType?->name,
            'project' => [
                'reference' => $project?->reference,
                'name' => $project?->label,
                'city' => $project?->city,
                'address' => $project?->address,
            ],
            'price' => $this->numericValue($property->price),
            'surface_m2' => $this->effectiveSurface($property),
            'bedrooms' => $this->numericValue($this->dynamicValue($property, self::DYNAMIC_KEYS['bedrooms'])),
            'bathrooms' => $this->numericValue($this->dynamicValue($property, self::DYNAMIC_KEYS['bathrooms'])),
            'balcony' => $this->booleanValue($this->dynamicValue($property, self::DYNAMIC_KEYS['balcony'])),
            'terrace_m2' => $terrace,
            'building' => $property->building,
            'apartment_number' => $property->apartment_number,
            'floor' => $this->numericValue($property->floor)
                ?? $this->numericValue($this->dynamicValue($property, 'Étage')),
            'attributes' => $property->attributeValues
                ->filter(fn ($value): bool => $value->attribute !== null
                    && $value->attribute->status === 'approved'
                    && $value->attribute->is_active
                    && $value->attribute->is_public
                    && $value->attribute->is_chatbot_visible
                    && ! PropertyCoreAttributeMap::isCoreDefinition($value->attribute->column_name, $value->attribute->aliases)
                    && ($value->attribute->propertyTypes->isEmpty()
                        || $value->attribute->propertyTypes->contains('id', (int) $property->property_type_id))
                    && $value->typedValue() !== null)
                ->map(fn ($value): array => [
                    'code' => $value->attribute->column_key,
                    'label' => $value->attribute->column_name,
                    'value' => $value->displayValue(),
                    'unit' => $value->attribute->unit,
                ])->values()->all(),
            'description' => $description !== '' ? Str::limit($description, 400) : null,
            'availability' => 'available',
            'url' => $url,
        ];
    }
}
