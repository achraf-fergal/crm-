<?php

namespace App\Services\Chatbot;

use App\Models\Phase;
use App\Models\Project;
use App\Models\Property;
use App\Support\AttributeHeadingNormalizer;
use App\Support\BooleanValueParser;
use App\Support\PropertyCoreAttributeMap;
use Generator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

class PublicKnowledgeDocumentBuilder
{
    private const DOCUMENT_VERSION = 3;

    /** @var array<string, true> */
    private const APPROVED_BOOLEAN_FIELDS = [
        'Balcon' => true,
        'Jardin' => true,
        'Garage' => true,
        'Piscine' => true,
        'Piscine privée' => true,
        'Vue panoramique' => true,
        'Ascenseur' => true,
        'Meublé' => true,
        'Vitrine' => true,
    ];

    /** @var array<string, string> */
    private const APPROVED_NUMERIC_FIELDS = [
        'Nombre de chambres' => 'integer',
        'Nombre de salles de bain' => 'integer',
        'Nombre de bureaux' => 'integer',
        'Surface stockage' => 'decimal',
    ];

    /**
     * Build deterministic public project and property documents in memory.
     *
     * @return array<int, array<string, mixed>>
     */
    public function build(): array
    {
        $projects = $this->publishedProjectQuery()
            ->orderBy('id')
            ->get();

        $properties = Property::query()
            ->published()
            ->available()
            ->select([
                'id', 'phase_id', 'property_type_id', 'reference', 'title',
                'description', 'dynamic_fields', 'floor', 'surface_habitable',
                'surface_terrasse', 'surface_cadastrale', 'has_2d', 'has_3d', 'id_gesimo',
            ])
            ->with([
                'phase:id,project_id,name',
                'phase.project:id,reference,label,city',
                'propertyType:id,name,fields',
                'attributeValues.attribute.propertyTypes:id',
            ])
            ->orderBy('id')
            ->get();

        $projectDocuments = [];
        $phaseDocuments = [];

        foreach ($projects as $project) {
            $projectDocuments[] = $this->buildProjectDocument($project);

            foreach ($project->phases as $phase) {
                $phaseDocuments[] = $this->buildPhaseDocument($phase, $project);
            }
        }

        return [
            ...$projectDocuments,
            ...$phaseDocuments,
            ...$properties->map(fn (Property $property): array => $this->buildPropertyDocument($property))->all(),
        ];
    }

    /**
     * Iterate currently eligible documents in bounded, round-robin batches across each source type.
     *
     * @return Generator<int, array<string, mixed>>
     */
    public function iterateEligibleDocuments(int $chunkSize = 100): Generator
    {
        if ($chunkSize < 1) {
            throw new \InvalidArgumentException('RAG document chunk size must be positive.');
        }

        $queries = [
            'project' => Project::query()->published()->select('id')->reorder(),
            'phase' => Phase::query()->published()->select('id')->reorder(),
            'property' => Property::query()->published()->available()->select('id')->reorder(),
        ];
        $iterators = [];
        foreach ($queries as $type => $query) {
            $iterators[$type] = $query->lazyById($chunkSize, 'id')->getIterator();
            $iterators[$type]->rewind();
        }

        do {
            $yielded = false;
            foreach ($iterators as $type => $iterator) {
                if (! $iterator->valid()) {
                    continue;
                }

                $candidate = $this->buildForCandidate($type.':'.$iterator->current()->id);
                $iterator->next();
                if ($candidate !== null) {
                    $yielded = true;
                    yield $candidate;
                }
            }
        } while ($yielded || collect($iterators)->contains(fn ($iterator): bool => $iterator->valid()));
    }

    /**
     * Rebuild one eligible public document directly from its SQLite source.
     *
     * @return array<string, mixed>|null
     */
    public function buildForCandidate(string $documentKey): ?array
    {
        if (! preg_match('/\A(project|phase|property):([1-9][0-9]*)\z/', $documentKey, $matches)) {
            return null;
        }

        $id = filter_var($matches[2], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);

        if ($id === false) {
            return null;
        }

        return match ($matches[1]) {
            'project' => $this->buildProjectCandidate((int) $id),
            'phase' => $this->buildPhaseCandidate((int) $id),
            'property' => $this->buildPropertyCandidate((int) $id),
        };
    }

    /** @return array<string, mixed>|null */
    private function buildProjectCandidate(int $id): ?array
    {
        $project = $this->publishedProjectQuery()->whereKey($id)->first();

        return $project ? $this->buildProjectDocument($project) : null;
    }

    /** @return array<string, mixed>|null */
    private function buildPhaseCandidate(int $id): ?array
    {
        $phase = Phase::query()
            ->published()
            ->select(['id', 'project_id', 'reference', 'name', 'description'])
            ->with(['project:id,reference,label,city'])
            ->whereKey($id)
            ->first();

        return $phase ? $this->buildPhaseDocument($phase, $phase->project) : null;
    }

    /** @return array<string, mixed>|null */
    private function buildPropertyCandidate(int $id): ?array
    {
        $property = Property::query()
            ->published()
            ->available()
            ->select([
                'id', 'phase_id', 'property_type_id', 'reference', 'title',
                'description', 'dynamic_fields', 'floor', 'surface_habitable',
                'surface_terrasse', 'surface_cadastrale', 'has_2d', 'has_3d', 'id_gesimo',
            ])
            ->with([
                'phase:id,project_id,name',
                'phase.project:id,reference,label,city',
                'propertyType:id,name,fields',
                'attributeValues.attribute.propertyTypes:id',
            ])
            ->whereKey($id)
            ->first();

        return $property ? $this->buildPropertyDocument($property) : null;
    }

    private function publishedProjectQuery(): Builder
    {
        return Project::query()
            ->published()
            ->select(['id', 'reference', 'label', 'city', 'address', 'description'])
            ->with(['phases' => fn ($phases) => $phases
                ->published()
                ->select(['id', 'project_id', 'reference', 'name', 'description'])
                ->orderBy('id')]);
    }

    /** @return array<string, mixed> */
    private function buildProjectDocument(Project $project): array
    {
        $lines = [
            'Projet: '.$this->text($project->label),
            'Référence: '.$this->text($project->reference),
        ];

        $this->appendLine($lines, 'Ville', $project->city);
        $this->appendLine($lines, 'Adresse', $project->address);
        $this->appendLine($lines, 'Description', $project->description);

        $phaseReferences = [];

        if ($project->phases->isNotEmpty()) {
            $lines[] = '';
            $lines[] = 'Phases publiées:';

            foreach ($project->phases as $phase) {
                $phaseReferences[] = $phase->reference;
                $lines[] = '- '.$this->text($phase->name);
                $this->appendLine($lines, 'Référence', $phase->reference, '  ');
            }
        }

        return $this->document(
            documentType: 'project',
            sourceType: 'project',
            sourceId: (int) $project->getKey(),
            sourceReference: $project->reference,
            title: $project->label,
            content: implode("\n", $lines),
            metadata: array_filter([
                'city' => $this->nullableText($project->city),
                'phase_references' => $phaseReferences,
            ], fn ($value): bool => $value !== null),
        );
    }

    /** @return array<string, mixed> */
    private function buildPhaseDocument(Phase $phase, Project $project): array
    {
        $lines = [
            'Phase: '.$this->text($phase->name),
            'Référence: '.$this->text($phase->reference),
            'Projet: '.$this->text($project->label),
            'Référence du projet: '.$this->text($project->reference),
        ];

        $this->appendLine($lines, 'Ville', $project->city);
        $this->appendLine($lines, 'Description', $phase->description);

        return $this->document(
            documentType: 'phase',
            sourceType: 'phase',
            sourceId: (int) $phase->getKey(),
            sourceReference: $phase->reference,
            title: $phase->name,
            content: implode("\n", $lines),
            metadata: array_filter([
                'project_reference' => $this->nullableText($project->reference),
                'city' => $this->nullableText($project->city),
            ], fn ($value): bool => $value !== null),
        );
    }

    /** @return array<string, mixed> */
    private function buildPropertyDocument(Property $property): array
    {
        $project = $property->phase?->project;
        $propertyType = $property->propertyType;

        $lines = [
            'Bien immobilier: '.$this->text($property->title),
            'Référence: '.$this->text($property->reference),
        ];

        $this->appendLine($lines, 'Type de bien', $propertyType?->name);
        $this->appendLine($lines, 'Projet', $project?->label);
        $this->appendLine($lines, 'Ville', $project?->city);
        $this->appendLine($lines, 'Phase', $property->phase?->name);
        $this->appendLine($lines, 'Description', $property->description);
        $this->appendLine($lines, 'Étage', $this->corePropertyValue($property, 'floor'));
        $this->appendLine($lines, 'Surface habitable', $this->corePropertyValue($property, 'surface_habitable'));
        $this->appendLine($lines, 'Surface terrasse', $this->corePropertyValue($property, 'surface_terrasse'));
        $this->appendLine($lines, 'Surface cadastrale', $this->corePropertyValue($property, 'surface_cadastrale'));
        $has2d = BooleanValueParser::parse($this->corePropertyValue($property, 'has_2d'));
        $has3d = BooleanValueParser::parse($this->corePropertyValue($property, 'has_3d'));
        $this->appendLine($lines, 'Plan 2D disponible', $has2d === null ? null : ($has2d ? 'oui' : 'non'));
        $this->appendLine($lines, 'Plan 3D disponible', $has3d === null ? null : ($has3d ? 'oui' : 'non'));

        $booleanCharacteristics = $this->approvedBooleanCharacteristics($property);
        $numericCharacteristics = $this->approvedNumericCharacteristics($property);
        $semanticAttributes = $this->approvedSemanticAttributes($property);

        $positiveCharacteristics = array_filter($booleanCharacteristics, fn (bool $value): bool => $value);

        if ($positiveCharacteristics !== []) {
            $lines[] = '';
            $lines[] = 'Caractéristiques:';

            foreach ($positiveCharacteristics as $name => $_) {
                $lines[] = '- '.$name;
            }
        }

        if ($semanticAttributes !== []) {
            $lines[] = '';
            $lines[] = 'Caractéristiques sémantiques approuvées du CRM :';
            foreach ($semanticAttributes as $attribute) {
                $meaning = filled($attribute['description']) ? ' — '.$attribute['description'] : '';
                $unit = filled($attribute['unit']) ? ' '.$attribute['unit'] : '';
                $lines[] = '- '.$attribute['label'].$meaning.' : '.(is_bool($attribute['value']) ? ($attribute['value'] ? 'oui' : 'non') : $attribute['value']).$unit;
            }
        }

        return $this->document(
            documentType: 'property',
            sourceType: 'property',
            sourceId: (int) $property->getKey(),
            sourceReference: $property->reference,
            title: $property->title,
            content: implode("\n", $lines),
            metadata: array_filter([
                'property_type' => $this->nullableText($propertyType?->name),
                'project_reference' => $this->nullableText($project?->reference),
                'city' => $this->nullableText($project?->city),
                'phase_name' => $this->nullableText($property->phase?->name),
                'boolean_characteristics' => $booleanCharacteristics === [] ? null : $booleanCharacteristics,
                'numeric_characteristics' => $numericCharacteristics === [] ? null : $numericCharacteristics,
                'semantic_attributes' => $semanticAttributes === [] ? null : $semanticAttributes,
            ], fn ($value): bool => $value !== null),
        );
    }

    /** @param array<string, bool> $characteristics */
    private function approvedBooleanCharacteristics(Property $property): array
    {
        $dynamicFields = is_array($property->dynamic_fields) ? $property->dynamic_fields : [];
        $definitions = $property->propertyType?->fields;
        $definitions = is_array($definitions) ? $definitions : [];
        $characteristics = [];

        foreach (self::APPROVED_BOOLEAN_FIELDS as $name => $_) {
            if (PropertyCoreAttributeMap::field($name) !== null || $this->hasApprovedAttributeValueForHeading($property, $name)) {
                continue;
            }
            if (($definitions[$name] ?? null) !== 'boolean' || ! array_key_exists($name, $dynamicFields)) {
                continue;
            }

            $value = $this->booleanValue($dynamicFields[$name]);

            if ($value !== null) {
                $characteristics[$name] = $value;
            }
        }

        ksort($characteristics);

        return $characteristics;
    }

    /** @return array<string, int|float> */
    private function approvedNumericCharacteristics(Property $property): array
    {
        $dynamicFields = is_array($property->dynamic_fields) ? $property->dynamic_fields : [];
        $definitions = $property->propertyType?->fields;
        $definitions = is_array($definitions) ? $definitions : [];
        $characteristics = [];

        foreach (self::APPROVED_NUMERIC_FIELDS as $name => $expectedType) {
            if (PropertyCoreAttributeMap::field($name) !== null || $this->hasApprovedAttributeValueForHeading($property, $name)) {
                continue;
            }
            if (($definitions[$name] ?? null) !== $expectedType || ! array_key_exists($name, $dynamicFields)) {
                continue;
            }

            $value = $dynamicFields[$name];

            if (! is_int($value) && ! is_float($value) && ! (is_string($value) && is_numeric($value))) {
                continue;
            }

            if ($expectedType === 'integer') {
                if ((float) $value !== (float) (int) $value) {
                    continue;
                }

                $characteristics[$name] = (int) $value;
            } else {
                $characteristics[$name] = (float) $value;
            }
        }

        ksort($characteristics);

        return $characteristics;
    }

    /** Return public, approved semantic values only; structured SQL fields stay out of embeddings. */
    private function approvedSemanticAttributes(Property $property): array
    {
        $attributes = [];
        foreach ($property->attributeValues as $value) {
            $definition = $value->attribute;
            if (! $definition || $definition->status !== 'approved' || ! $definition->is_active
                || ! $definition->is_chatbot_visible || ! $definition->is_semantic) {
                continue;
            }
            if (PropertyCoreAttributeMap::isCoreDefinition($definition->column_name, $definition->aliases)) {
                continue;
            }
            if ($definition->propertyTypes->isNotEmpty()
                && ! $definition->propertyTypes->contains('id', (int) $property->property_type_id)) {
                continue;
            }
            $typedValue = $value->typedValue();
            if ($typedValue === null || $typedValue === '') {
                continue;
            }
            $attributes[] = [
                'column_key' => $definition->column_key,
                'label' => $definition->column_name,
                'description' => $definition->description,
                'data_type' => $definition->data_type,
                'value' => $typedValue,
                'unit' => $definition->unit,
            ];
        }
        usort($attributes, fn (array $left, array $right): int => strcmp($left['column_key'], $right['column_key']));

        return $attributes;
    }

    private function hasApprovedAttributeValueForHeading(Property $property, string $heading): bool
    {
        $expected = AttributeHeadingNormalizer::normalize($heading);

        return $property->attributeValues->contains(function ($value) use ($expected): bool {
            $attribute = $value->attribute;
            if (! $attribute || $attribute->status !== 'approved' || ! $attribute->is_active) {
                return false;
            }
            $headings = [$attribute->column_name, ...($attribute->aliases ?? [])];

            return collect($headings)->contains(fn ($candidate) => AttributeHeadingNormalizer::normalize((string) $candidate) === $expected);
        });
    }

    private function corePropertyValue(Property $property, string $column): mixed
    {
        $value = $property->getAttribute($column);
        if ($value !== null) {
            return $value;
        }
        $legacy = is_array($property->dynamic_fields) ? $property->dynamic_fields : [];
        $candidates = [];
        foreach ($legacy as $heading => $candidate) {
            if (is_string($heading) && PropertyCoreAttributeMap::field($heading) === $column && $candidate !== null && $candidate !== '') {
                $candidates[serialize($candidate)] = $candidate;
            }
        }

        return count($candidates) === 1 ? reset($candidates) : null;
    }

    private function booleanValue(mixed $value): ?bool
    {
        return BooleanValueParser::parse($value);
    }

    /** @param array<int, string> $lines */
    private function appendLine(array &$lines, string $label, mixed $value, string $indent = ''): void
    {
        $text = $this->nullableText($value);

        if ($text !== null) {
            $lines[] = $indent.$label.': '.$text;
        }
    }

    private function text(mixed $value): string
    {
        return $this->nullableText($value) ?? '';
    }

    private function nullableText(mixed $value): ?string
    {
        if (! is_string($value) && ! is_numeric($value)) {
            return null;
        }

        $text = trim(strip_tags((string) $value));
        $text = preg_replace('/\s+/u', ' ', $text) ?? $text;

        return $text === '' ? null : $text;
    }

    /** @param array<string, mixed> $metadata
     * @return array<string, mixed>
     */
    private function document(
        string $documentType,
        string $sourceType,
        int $sourceId,
        ?string $sourceReference,
        ?string $title,
        string $content,
        array $metadata,
    ): array {
        $metadata = $this->canonicalize($metadata);
        $content = trim($content);
        $documentVersion = self::DOCUMENT_VERSION;
        $hashPayload = json_encode([
            'document_version' => $documentVersion,
            'document_type' => $documentType,
            'content' => $content,
            'metadata' => $metadata,
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRESERVE_ZERO_FRACTION | JSON_THROW_ON_ERROR);

        return [
            'document_key' => $sourceType.':'.$sourceId,
            'document_type' => $documentType,
            'source_type' => $sourceType,
            'source_id' => $sourceId,
            'source_reference' => $this->nullableText($sourceReference),
            'title' => $this->nullableText($title),
            'content' => $content,
            'metadata' => $metadata,
            'content_hash' => hash('sha256', $hashPayload),
            'document_version' => $documentVersion,
        ];
    }

    private function canonicalize(mixed $value): mixed
    {
        if ($value instanceof Collection) {
            $value = $value->all();
        }

        if (! is_array($value)) {
            return $value;
        }

        foreach ($value as $key => $nestedValue) {
            $value[$key] = $this->canonicalize($nestedValue);
        }

        if (! array_is_list($value)) {
            ksort($value);
        }

        return $value;
    }
}
