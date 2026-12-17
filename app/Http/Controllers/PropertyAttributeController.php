<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\PropertyAttribute;
use App\Models\PropertyAttributeOption;
use App\Models\PropertyType;
use App\Services\PropertyAttributeLegacyBackfillService;
use App\Services\PropertyAttributeRagRefreshDispatcher;
use App\Services\PropertyAttributeReviewContextStore;
use App\Support\AttributeHeadingNormalizer;
use App\Support\PropertyAttributeValueNormalizer;
use App\Support\PropertyCoreAttributeMap;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class PropertyAttributeController extends Controller
{
    private const DATA_TYPES = ['boolean', 'integer', 'decimal', 'text', 'select'];

    private const STATUSES = ['pending_review', 'approved', 'disabled', 'rejected'];

    public function index(Request $request): View
    {
        $this->ensureAdministrator($request);

        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:120'],
            'status' => ['nullable', 'in:pending_review,approved,disabled,rejected'],
            'data_type' => ['nullable', 'in:boolean,integer,decimal,text,select'],
        ]);

        $query = PropertyAttribute::query()->with(['propertyTypes', 'options'])->withCount('values');
        $query->when($filters['q'] ?? null, function ($attributes, string $search): void {
            $search = trim($search);
            $attributes->where(function ($matches) use ($search): void {
                $matches->where('column_name', 'like', '%'.$search.'%')
                    ->orWhere('column_key', 'like', '%'.$search.'%');
            });
        });
        $query->when($filters['status'] ?? null, fn ($attributes, string $status) => $attributes->where('status', $status));
        $query->when($filters['data_type'] ?? null, fn ($attributes, string $type) => $attributes->where('data_type', $type));
        $attributes = $query->orderByRaw("CASE WHEN status = 'pending_review' THEN 0 ELSE 1 END")
            ->orderBy('column_name')->paginate(20)->withQueryString();

        $reviewContext = app(PropertyAttributeReviewContextStore::class)
            ->forAttributes($attributes->getCollection());
        $legacySelectOptionSuggestions = app(PropertyAttributeLegacyBackfillService::class)
            ->suggestedSelectOptionsFor($attributes->getCollection()->where('data_type', 'select'));

        return view('property-attributes.index', [
            'attributes' => $attributes,
            'propertyTypes' => PropertyType::orderBy('name')->get(),
            'pendingCount' => PropertyAttribute::where('status', 'pending_review')->count(),
            'legacySelectOptionSuggestions' => $legacySelectOptionSuggestions,
            'excelReviewContext' => $reviewContext,
            'filters' => $filters,
        ]);
    }

    public function create(Request $request): View
    {
        $this->ensureAdministrator($request);

        return view('property-attributes.create', ['propertyTypes' => PropertyType::orderBy('name')->get()]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->ensureAdministrator($request);

        $data = $request->validate($this->definitionRules(true));
        $aliases = $this->normalizeLines($data['aliases_text'] ?? '');
        $options = $this->normalizeLines($data['options_text'] ?? '');

        if ($this->hasCoreHeading($data['column_key'], $data['column_name'], $aliases)) {
            return back()->withErrors(['aliases_text' => 'A core property field cannot be registered as a dynamic attribute.'])->withInput();
        }
        if ($this->hasDuplicateAlias($data['column_key'], $data['column_name'], $aliases)) {
            return back()->withErrors(['aliases_text' => 'This heading or alias is already assigned to another definition.'])->withInput();
        }
        if ($data['data_type'] === 'select' && $options === []) {
            return back()->withErrors(['options_text' => 'A select attribute needs at least one option.'])->withInput();
        }
        if (collect($options)->contains(fn (string $option): bool => mb_strlen($option) > 255)) {
            return back()->withErrors(['options_text' => 'Each option value must be 255 characters or fewer.'])->withInput();
        }

        $attribute = DB::transaction(function () use ($data, $aliases, $options): PropertyAttribute {
            $attribute = PropertyAttribute::create([
                'column_key' => $data['column_key'],
                'column_name' => $data['column_name'],
                'description' => $data['description'],
                'aliases' => array_values(array_unique([$data['column_name'], ...$aliases])),
                'data_type' => $data['data_type'],
                'unit' => in_array($data['data_type'], ['integer', 'decimal'], true) ? ($data['unit'] ?? null) : null,
                'is_active' => false,
                'is_public' => (bool) ($data['is_public'] ?? false),
                'is_filterable' => (bool) ($data['is_filterable'] ?? false),
                'is_semantic' => (bool) ($data['is_semantic'] ?? false),
                'is_chatbot_visible' => (bool) ($data['is_chatbot_visible'] ?? false),
                'status' => 'pending_review',
            ]);
            $attribute->propertyTypes()->sync($data['property_type_ids'] ?? []);
            $this->createOptions($attribute, $options);

            return $attribute;
        });

        $this->audit($request, $attribute, 'created_pending_review', ['definition']);

        return redirect()->route('property-attributes.show', $attribute)
            ->with('success', 'Definition created in the review queue. It is inactive until an administrator approves it.');
    }

    public function show(Request $request, PropertyAttribute $propertyAttribute): View
    {
        $this->ensureAdministrator($request);
        $propertyAttribute->load(['propertyTypes', 'options'])->loadCount('values');
        $reviewContext = app(PropertyAttributeReviewContextStore::class)
            ->forAttributes(collect([$propertyAttribute]))[$propertyAttribute->id] ?? null;
        $suggestedDataType = $propertyAttribute->status === 'pending_review' && $propertyAttribute->values_count === 0
            ? $this->suggestDataType($reviewContext['sample_values'] ?? [])
            : null;

        return view('property-attributes.show', [
            'attribute' => $propertyAttribute,
            'propertyTypes' => PropertyType::orderBy('name')->get(),
            'reviewContext' => $reviewContext,
            'suggestedDataType' => $suggestedDataType,
        ]);
    }

    public function edit(Request $request, PropertyAttribute $propertyAttribute): View
    {
        $this->ensureAdministrator($request);
        $propertyAttribute->load(['propertyTypes', 'options'])->loadCount('values');

        return view('property-attributes.edit', [
            'attribute' => $propertyAttribute,
            'propertyTypes' => PropertyType::orderBy('name')->get(),
        ]);
    }

    public function update(Request $request, PropertyAttribute $propertyAttribute): RedirectResponse
    {
        $this->ensureAdministrator($request);
        abort_if($propertyAttribute->status === 'rejected', 403);

        $data = $request->validate($this->definitionRules(false));
        $aliases = $this->normalizeLines($data['aliases_text'] ?? '');
        if ($this->hasCoreHeading($propertyAttribute->column_key, $data['column_name'], $aliases)) {
            return back()->withErrors(['aliases_text' => 'A core property field cannot be registered as a dynamic attribute.'])->withInput();
        }
        if ($this->hasDuplicateAlias($propertyAttribute->column_key, $data['column_name'], $aliases, $propertyAttribute->id)) {
            return back()->withErrors(['aliases_text' => 'This heading or alias is already assigned to another definition.'])->withInput();
        }
        if ($propertyAttribute->values()->exists() && $data['data_type'] !== $propertyAttribute->data_type) {
            return back()->withErrors(['data_type' => 'The data type cannot change while property values use this definition.'])->withInput();
        }
        if ($data['data_type'] === 'select' && ! $propertyAttribute->options()->where('is_active', true)->exists()) {
            return back()->withErrors(['data_type' => 'Add at least one approved option before using the select data type.'])->withInput();
        }

        $oldSnapshot = $this->definitionSnapshot($propertyAttribute);
        $oldVisibility = $this->visibilityState($propertyAttribute);
        $visibilityUpdates = $this->visibilityUpdates($data);
        $reconciliation = DB::transaction(function () use ($data, $aliases, $visibilityUpdates, $propertyAttribute): array {
            if ($propertyAttribute->data_type === 'select' && $data['data_type'] !== 'select') {
                $propertyAttribute->options()->delete();
            }
            $propertyAttribute->update([
                'column_name' => $data['column_name'],
                'description' => $data['description'],
                'data_type' => $data['data_type'],
                'aliases' => array_values(array_unique([$data['column_name'], ...$aliases])),
                'unit' => in_array($data['data_type'], ['integer', 'decimal'], true) ? ($data['unit'] ?? null) : null,
                ...$visibilityUpdates,
            ]);
            $propertyAttribute->propertyTypes()->sync($data['property_type_ids'] ?? []);

            return app(PropertyAttributeLegacyBackfillService::class)->reconcile($propertyAttribute->fresh());
        });

        $propertyAttribute->refresh();
        $this->audit($request, $propertyAttribute, 'metadata_updated', ['definition'], [
            'before' => ['definition' => $oldSnapshot],
            'after' => ['definition' => $this->definitionSnapshot($propertyAttribute)],
        ]);
        if ($oldVisibility !== $this->visibilityState($propertyAttribute)) {
            $this->audit($request, $propertyAttribute, 'visibility_updated', ['public', 'filterable', 'semantic', 'chatbot']);
        }
        app(PropertyAttributeRagRefreshDispatcher::class)->dispatchAttribute($propertyAttribute);

        $response = redirect()->route('property-attributes.show', $propertyAttribute);
        if ($reconciliation['unresolved'] > 0) {
            return $response->with('warning', $reconciliation['unresolved'].' legacy value(s) could not be reconciled. Visibility settings were preserved; unresolved values remain excluded from EAV and public RAG.');
        }

        return $response->with('success', 'Attribute metadata updated. Review status and active state were not changed.');
    }

    public function approve(Request $request, PropertyAttribute $propertyAttribute): RedirectResponse
    {
        $this->ensureAdministrator($request);
        abort_unless($propertyAttribute->status === 'pending_review', 422);

        $data = $request->validate($this->definitionRules(false));
        $aliases = $this->normalizeLines($data['aliases_text'] ?? '');
        if ($this->hasCoreHeading($propertyAttribute->column_key, $data['column_name'], $aliases)) {
            return back()->withErrors(['aliases_text' => 'A core property field cannot be registered as a dynamic attribute.'])->withInput();
        }
        if ($this->hasDuplicateAlias($propertyAttribute->column_key, $data['column_name'], $aliases, $propertyAttribute->id)) {
            return back()->withErrors(['aliases_text' => 'This heading or alias is already assigned to another definition.'])->withInput();
        }
        if ($propertyAttribute->values()->exists() && $data['data_type'] !== $propertyAttribute->data_type) {
            return back()->withErrors(['data_type' => 'The data type cannot change while property values use this definition.'])->withInput();
        }
        if ($data['data_type'] === 'select' && ! $propertyAttribute->options()->where('is_active', true)->exists()) {
            return back()->withErrors(['data_type' => 'Add at least one option before approving a select attribute.'])->withInput();
        }

        $oldSnapshot = $this->definitionSnapshot($propertyAttribute);
        $oldVisibility = $this->visibilityState($propertyAttribute);
        $visibilityUpdates = $this->visibilityUpdates($data);
        $reconciliation = DB::transaction(function () use ($data, $aliases, $visibilityUpdates, $propertyAttribute): array {
            $propertyAttribute->update([
                'column_name' => $data['column_name'],
                'description' => $data['description'],
                'data_type' => $data['data_type'],
                'aliases' => array_values(array_unique([$data['column_name'], ...$aliases])),
                'unit' => in_array($data['data_type'], ['integer', 'decimal'], true) ? ($data['unit'] ?? null) : null,
                ...$visibilityUpdates,
                'status' => 'approved',
                'is_active' => true,
            ]);
            $propertyAttribute->propertyTypes()->sync($data['property_type_ids'] ?? []);
            $reconciliation = app(PropertyAttributeLegacyBackfillService::class)->reconcile($propertyAttribute->fresh());
            $propertyAttribute->update(['is_active' => false]);

            return $reconciliation;
        });

        $propertyAttribute->refresh();
        $this->audit($request, $propertyAttribute, 'approved', ['status'], [
            'before' => ['definition' => $oldSnapshot],
            'after' => ['definition' => $this->definitionSnapshot($propertyAttribute)],
        ]);
        app(PropertyAttributeReviewContextStore::class)->forget($propertyAttribute);
        if ($oldVisibility !== $this->visibilityState($propertyAttribute)) {
            $this->audit($request, $propertyAttribute, 'visibility_updated', ['public', 'filterable', 'semantic', 'chatbot']);
        }
        app(PropertyAttributeRagRefreshDispatcher::class)->dispatchAttribute($propertyAttribute);

        $response = redirect()->route('property-attributes.show', $propertyAttribute);
        if ($reconciliation['unresolved'] > 0) {
            return $response->with('warning', sprintf(
                'Definition approved but remains inactive. %d legacy value(s) require review; visibility choices were preserved.',
                $reconciliation['unresolved'],
            ));
        }

        return $response->with('success', 'Definition approved and remains inactive until explicitly enabled. Visibility choices were preserved.');
    }

    public function setActive(Request $request, PropertyAttribute $propertyAttribute): RedirectResponse
    {
        $this->ensureAdministrator($request);
        $data = $request->validate(['is_active' => ['required', 'boolean']]);
        $before = $this->definitionSnapshot($propertyAttribute);
        $active = (bool) $data['is_active'];
        if ($active && $propertyAttribute->status !== 'approved') {
            return back()->withErrors(['is_active' => 'Only an approved definition can be activated.']);
        }

        $reconciliation = DB::transaction(function () use ($propertyAttribute, $active): array {
            $propertyAttribute->update(['is_active' => $active]);

            return $active
                ? app(PropertyAttributeLegacyBackfillService::class)->reconcile($propertyAttribute->fresh())
                : ['unresolved' => 0];
        });
        $this->audit($request, $propertyAttribute, $active ? 'activated' : 'deactivated', ['is_active'], [
            'before' => ['definition' => $before],
            'after' => ['definition' => $this->definitionSnapshot($propertyAttribute)],
        ]);
        app(PropertyAttributeRagRefreshDispatcher::class)->dispatchAttribute($propertyAttribute->fresh());

        $response = redirect()->route('property-attributes.show', $propertyAttribute);
        if ($reconciliation['unresolved'] > 0) {
            return $response->with('warning', $active
                ? 'Attribute activated. Some legacy values remain unresolved and are excluded from EAV and public RAG.'
                : 'Attribute deactivated. Visibility settings were preserved.');
        }

        return $response->with('success', $active ? 'Attribute activated.' : 'Attribute deactivated.');
    }

    public function disable(
        Request $request,
        PropertyAttribute $propertyAttribute
    ): RedirectResponse {
        $this->ensureAdministrator($request);

        abort_unless($propertyAttribute->status === 'approved', 422);
        $before = $this->definitionSnapshot($propertyAttribute);

        DB::transaction(function () use ($propertyAttribute): void {
            $propertyAttribute->update([
                'status' => 'disabled',
                'is_active' => false,
            ]);
        });

        $propertyAttribute->refresh();

        $this->audit(
            $request,
            $propertyAttribute,
            'disabled',
            ['status', 'is_active'],
            [
                'before' => ['definition' => $before],
                'after' => ['definition' => $this->definitionSnapshot($propertyAttribute)],
            ]
        );

        app(PropertyAttributeRagRefreshDispatcher::class)
            ->dispatchAttribute($propertyAttribute);

        return redirect()
            ->route('property-attributes.show', $propertyAttribute)
            ->with(
                'success',
                'Attribute disabled. It can be restored as approved but inactive.'
            );
    }

    public function reject(Request $request, PropertyAttribute $propertyAttribute): RedirectResponse
    {
        $this->ensureAdministrator($request);
        abort_unless($propertyAttribute->status === 'pending_review', 422);

        $before = $this->definitionSnapshot($propertyAttribute);
        $propertyAttribute->update(['status' => 'rejected', 'is_active' => false]);
        $this->audit($request, $propertyAttribute, 'rejected', ['status'], [
            'before' => ['definition' => $before],
            'after' => ['definition' => $this->definitionSnapshot($propertyAttribute)],
        ]);
        app(PropertyAttributeReviewContextStore::class)->forget($propertyAttribute);
        app(PropertyAttributeRagRefreshDispatcher::class)->dispatchAttribute($propertyAttribute->fresh());

        return redirect()->route('property-attributes.index')->with('success', 'Definition rejected and retained for audit. No property values were imported.');
    }

    public function reopen(Request $request, PropertyAttribute $propertyAttribute): RedirectResponse
    {
        $this->ensureAdministrator($request);
        abort_unless($propertyAttribute->status === 'rejected', 422);

        $before = $this->definitionSnapshot($propertyAttribute);
        $propertyAttribute->update(['status' => 'pending_review', 'is_active' => false]);
        $this->audit($request, $propertyAttribute, 'reopened', ['status', 'is_active'], [
            'before' => ['definition' => $before],
            'after' => ['definition' => $this->definitionSnapshot($propertyAttribute)],
        ]);

        return redirect()->route('property-attributes.show', $propertyAttribute)->with('success', 'Definition reopened. The attribute remains inactive and pending review.');
    }

    public function restore(Request $request, PropertyAttribute $propertyAttribute): RedirectResponse
    {
        $this->ensureAdministrator($request);
        abort_unless($propertyAttribute->status === 'disabled', 422);

        $before = $this->definitionSnapshot($propertyAttribute);
        $propertyAttribute->update(['status' => 'approved', 'is_active' => false]);
        $this->audit($request, $propertyAttribute, 'restored_inactive', ['status'], [
            'before' => ['definition' => $before],
            'after' => ['definition' => $this->definitionSnapshot($propertyAttribute)],
        ]);

        return redirect()->route('property-attributes.show', $propertyAttribute)->with('success', 'Approval restored. The attribute remains inactive until separately enabled.');
    }

    public function storeOption(Request $request, PropertyAttribute $propertyAttribute): RedirectResponse
    {
        $this->ensureAdministrator($request);
        abort_unless($propertyAttribute->data_type === 'select', 422);
        $request->merge([
            'option_value' => trim((string) $request->input('option_value', '')),
            'option_label' => trim((string) $request->input('option_label', '')),
        ]);
        $data = $request->validate([
            'option_value' => ['required', 'string', 'min:1', 'max:255', 'unique:property_attribute_options,option_value,NULL,id,property_attribute_id,'.$propertyAttribute->id],
            'option_label' => ['required', 'string', 'min:1', 'max:255'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:65535'],
        ]);

        $option = $propertyAttribute->options()->create([
            'option_value' => trim($data['option_value']),
            'option_label' => trim($data['option_label']),
            'sort_order' => $data['sort_order'] ?? ($propertyAttribute->options()->max('sort_order') + 1),
            'is_active' => true,
        ]);
        $this->audit($request, $propertyAttribute, 'option_created', ['options'], [
            'before' => ['option' => null],
            'after' => ['option' => $this->optionSnapshot($option)],
        ]);
        app(PropertyAttributeRagRefreshDispatcher::class)->dispatchAttribute($propertyAttribute->fresh());

        return redirect()->route('property-attributes.show', $propertyAttribute)->with('success', 'Select option added. Its stored value is stable.');
    }

    public function updateOption(Request $request, PropertyAttribute $propertyAttribute, PropertyAttributeOption $option): RedirectResponse
    {
        $this->ensureAdministrator($request);
        $this->assertOptionBelongsToAttribute($propertyAttribute, $option);
        $request->merge(['option_label' => trim((string) $request->input('option_label', ''))]);
        $data = $request->validate([
            'option_label' => ['required', 'string', 'min:1', 'max:255'],
            'sort_order' => ['required', 'integer', 'min:0', 'max:65535'],
        ]);
        $before = $this->optionSnapshot($option);
        DB::transaction(function () use ($option, $data): void {
            $option->update(['option_label' => trim($data['option_label']), 'sort_order' => $data['sort_order']]);
        });
        $option->refresh();
        $this->audit($request, $propertyAttribute, 'option_label_updated', ['options'], [
            'before' => ['option' => $before],
            'after' => ['option' => $this->optionSnapshot($option)],
        ]);
        app(PropertyAttributeRagRefreshDispatcher::class)->dispatchAttribute($propertyAttribute->fresh());

        return redirect()->route('property-attributes.show', $propertyAttribute)->with('success', 'Option label updated; the stable option value was not changed.');
    }

    public function destroyOption(Request $request, PropertyAttribute $propertyAttribute, PropertyAttributeOption $option): RedirectResponse
    {
        $this->ensureAdministrator($request);
        $this->assertOptionBelongsToAttribute($propertyAttribute, $option);
        $inUse = DB::table('property_attribute_values')
            ->where('attribute_key', $propertyAttribute->column_key)
            ->where('value_text', $option->option_value)
            ->exists();
        if ($inUse) {
            return redirect()->route('property-attributes.show', $propertyAttribute)
                ->withErrors(['option' => 'This option is used by a property and cannot be deleted.']);
        }

        $before = $this->optionSnapshot($option);
        $option->delete();
        $this->audit($request, $propertyAttribute, 'option_deleted', ['options'], [
            'before' => ['option' => $before],
            'after' => ['option' => null],
        ]);

        return redirect()->route('property-attributes.show', $propertyAttribute)->with('success', 'Unused option deleted.');
    }

    private function ensureAdministrator(Request $request): void
    {
        abort_unless($request->user()?->hasAnyRole(['Super Administrateur', 'Administrateur']), 403);
    }

    /** @param list<mixed> $sampleValues */
    private function suggestDataType(array $sampleValues): ?string
    {
        $samples = array_values(array_filter(
            $sampleValues,
            static fn ($value): bool => $value !== null && trim((string) $value) !== '',
        ));
        if ($samples === []) {
            return null;
        }

        foreach (['boolean', 'integer', 'decimal'] as $candidateType) {
            $allMatch = true;
            foreach ($samples as $sample) {
                if (! PropertyAttributeValueNormalizer::normalize($candidateType, $sample)['valid']) {
                    $allMatch = false;
                    break;
                }
            }
            if ($allMatch) {
                return $candidateType;
            }
        }

        return null;
    }

    private function definitionRules(bool $creating): array
    {
        return [
            ...($creating ? ['column_key' => ['required', 'string', 'max:120', 'regex:/^[a-z][a-z0-9_]*$/', 'unique:property_attributes,column_key']] : []),
            'column_name' => ['required', 'string', 'max:255'],
            'description' => ['required', 'string', 'max:3000'],
            'data_type' => ['required', 'in:'.implode(',', self::DATA_TYPES)],
            'aliases_text' => ['nullable', 'string', 'max:8000'],
            'unit' => ['nullable', 'string', 'max:40'],
            'property_type_ids' => ['nullable', 'array'],
            'property_type_ids.*' => ['integer', 'exists:property_types,id'],
            ...($creating ? ['options_text' => ['nullable', 'string', 'max:10000']] : []),
            'is_filterable' => ['nullable', 'boolean'],
            'is_public' => ['nullable', 'boolean'],
            'is_semantic' => ['nullable', 'boolean'],
            'is_chatbot_visible' => ['nullable', 'boolean'],
        ];
    }

    /** @return list<string> */
    private function normalizeLines(string $input): array
    {
        return array_values(array_unique(array_filter(array_map('trim', preg_split('/\R/u', $input) ?: []), static fn (string $line): bool => $line !== '')));
    }

    /** @param list<string> $aliases */
    private function hasCoreHeading(string $key, string $name, array $aliases): bool
    {
        foreach ([$key, $name, ...$aliases] as $heading) {
            if ($this->isCorePropertyHeading($heading)) {
                return true;
            }
        }

        return false;
    }

    /** @param list<string> $aliases */
    private function hasDuplicateAlias(string $key, string $name, array $aliases, ?int $exceptId = null): bool
    {
        $normalized = array_map(AttributeHeadingNormalizer::normalize(...), [$key, $name, ...$aliases]);
        $query = PropertyAttribute::query()->when($exceptId !== null, fn ($attributes) => $attributes->whereKeyNot($exceptId));
        foreach ($query->get(['column_key', 'column_name', 'aliases']) as $existing) {
            foreach ([$existing->column_key, $existing->column_name, ...($existing->aliases ?? [])] as $existingAlias) {
                if (in_array(AttributeHeadingNormalizer::normalize((string) $existingAlias), $normalized, true)) {
                    return true;
                }
            }
        }

        return false;
    }

    private function isCorePropertyHeading(string $heading): bool
    {
        if (PropertyCoreAttributeMap::field($heading) !== null) {
            return true;
        }

        $coreHeadings = [
            'reference', 'référence', 'ref', 'title', 'titre', 'description', 'project', 'projet',
            'phase', 'tranche', 'type', 'type de bien', 'status', 'statut', 'surface', 'prix', 'price',
        ];

        return in_array(
            AttributeHeadingNormalizer::normalize($heading),
            array_map(AttributeHeadingNormalizer::normalize(...), $coreHeadings),
            true,
        );
    }

    /** @param list<string> $lines */
    private function createOptions(PropertyAttribute $attribute, array $lines): void
    {
        foreach ($lines as $position => $value) {
            $attribute->options()->create([
                'option_value' => $value,
                'option_label' => $value,
                'sort_order' => $position,
                'is_active' => true,
            ]);
        }
    }

    private function assertOptionBelongsToAttribute(PropertyAttribute $attribute, PropertyAttributeOption $option): void
    {
        abort_unless((int) $option->property_attribute_id === (int) $attribute->id, 404);
    }

    /** @return array<string, bool> */
    private function visibilityState(PropertyAttribute $attribute): array
    {
        return [
            'is_public' => (bool) $attribute->is_public,
            'is_filterable' => (bool) $attribute->is_filterable,
            'is_semantic' => (bool) $attribute->is_semantic,
            'is_chatbot_visible' => (bool) $attribute->is_chatbot_visible,
        ];
    }

    /** @return array<string, mixed> */
    private function definitionSnapshot(PropertyAttribute $attribute): array
    {
        return [
            'column_name' => $attribute->column_name,
            'description' => $attribute->description,
            'data_type' => $attribute->data_type,
            'unit' => $attribute->unit,
            'aliases' => array_values($attribute->aliases ?? []),
            'status' => $attribute->status,
            'is_active' => (bool) $attribute->is_active,
            'is_public' => (bool) $attribute->is_public,
            'is_filterable' => (bool) $attribute->is_filterable,
            'is_semantic' => (bool) $attribute->is_semantic,
            'is_chatbot_visible' => (bool) $attribute->is_chatbot_visible,
        ];
    }

    /** @return array{id: int, option_value: string, option_label: string, sort_order: int, is_active: bool} */
    private function optionSnapshot(PropertyAttributeOption $option): array
    {
        return [
            'id' => (int) $option->getKey(),
            'option_value' => (string) $option->option_value,
            'option_label' => (string) $option->option_label,
            'sort_order' => (int) $option->sort_order,
            'is_active' => (bool) $option->is_active,
        ];
    }

    /** @param array<string, mixed> $data
     * @return array<string, bool>
     */
    private function visibilityUpdates(array $data): array
    {
        $updates = [];
        foreach (['is_public', 'is_filterable', 'is_semantic', 'is_chatbot_visible'] as $flag) {
            if (array_key_exists($flag, $data)) {
                $updates[$flag] = (bool) $data[$flag];
            }
        }

        return $updates;
    }

    /** @param list<string> $changedFields */
    private function audit(
        Request $request,
        PropertyAttribute $attribute,
        string $action,
        array $changedFields,
        array $snapshots = [],
    ): void {
        $risk = AuditLog::riskLevel(AuditLog::PROPERTY_ATTRIBUTE_CHANGED);
        AuditLog::create([
            'user_id' => $request->user()?->getKey(),
            'action' => AuditLog::PROPERTY_ATTRIBUTE_CHANGED,
            'description' => 'Property attribute '.$action,
            'ip_address' => $request->ip(),
            'risk_score' => $risk['score'],
            'details' => [
                'attribute_id' => $attribute->id,
                'column_key' => $attribute->column_key,
                'change' => $action,
                'changed_fields' => $changedFields,
                'risk_label' => $risk['label'],
                ...$snapshots,
            ],
        ]);
    }
}
