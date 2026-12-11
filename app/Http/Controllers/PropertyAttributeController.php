<?php

namespace App\Http\Controllers;

use App\Models\PropertyAttribute;
use App\Models\PropertyType;
use App\Support\AttributeHeadingNormalizer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PropertyAttributeController extends Controller
{
    public function index(Request $request): View
    {
        abort_unless($request->user()?->hasAnyRole(['Super Administrateur', 'Administrateur']), 403);
        $attributes = PropertyAttribute::with('propertyTypes')->orderByRaw("CASE WHEN status = 'pending_review' THEN 0 ELSE 1 END")
            ->orderBy('column_name')->paginate(30);
        $propertyTypes = PropertyType::orderBy('name')->get();

        return view('property-attributes.index', compact('attributes', 'propertyTypes'));
    }

    public function approve(Request $request, PropertyAttribute $propertyAttribute): RedirectResponse
    {
        abort_unless($request->user()?->hasAnyRole(['Super Administrateur', 'Administrateur']), 403);
        $data = $request->validate([
            'description' => ['required', 'string', 'max:3000'],
            'column_name' => ['required', 'string', 'max:255'],
            'data_type' => ['required', 'in:boolean,integer,decimal,text,select'],
            'aliases_text' => ['nullable', 'string', 'max:8000'],
            'unit' => ['nullable', 'string', 'max:40'],
            'property_type_ids' => ['nullable', 'array'],
            'property_type_ids.*' => ['integer', 'exists:property_types,id'],
            'options_text' => ['nullable', 'string', 'max:10000'],
            'is_filterable' => ['nullable', 'boolean'],
            'is_semantic' => ['nullable', 'boolean'],
            'is_chatbot_visible' => ['nullable', 'boolean'],
        ]);
        $aliases = preg_split('/\R/u', (string) ($data['aliases_text'] ?? '')) ?: [];
        $options = preg_split('/\R/u', (string) ($data['options_text'] ?? '')) ?: [];
        $aliases = array_values(array_unique(array_filter(array_map('trim', $aliases))));
        $options = array_values(array_unique(array_filter(array_map('trim', $options))));
        $candidateAliases = array_values(array_unique([$data['column_name'], ...$aliases]));
        $normalizedAliases = array_map(AttributeHeadingNormalizer::normalize(...), $candidateAliases);
        foreach (PropertyAttribute::query()->where('id', '<>', $propertyAttribute->id)->get(['column_name', 'aliases']) as $existing) {
            foreach ([$existing->column_name, ...($existing->aliases ?? [])] as $existingAlias) {
                if (in_array(AttributeHeadingNormalizer::normalize((string) $existingAlias), $normalizedAliases, true)) {
                    return back()->withErrors(['aliases_text' => 'Cet alias correspond déjà à une autre définition.'])->withInput();
                }
            }
        }
        if ($data['data_type'] === 'select' && $options === []) {
            return back()->withErrors(['options' => 'Un attribut de type liste doit avoir au moins un choix.'])->withInput();
        }

        $propertyAttribute->update([
            'column_name' => $data['column_name'],
            'description' => $data['description'],
            'data_type' => $data['data_type'],
            'aliases' => array_values(array_unique(array_filter([$data['column_name'], ...$aliases]))),
            'unit' => $data['unit'] ?? null,
            'is_active' => true,
            'is_filterable' => (bool) ($data['is_filterable'] ?? false),
            'is_semantic' => (bool) ($data['is_semantic'] ?? false),
            'is_chatbot_visible' => (bool) ($data['is_chatbot_visible'] ?? false),
            'status' => 'approved',
        ]);
        $propertyAttribute->propertyTypes()->sync($data['property_type_ids'] ?? []);
        if ($data['data_type'] === 'select') {
            $propertyAttribute->options()->delete();
            foreach ($options as $position => $value) {
                if (filled($value)) {
                    $propertyAttribute->options()->create([
                        'option_value' => trim($value), 'option_label' => trim($value), 'sort_order' => $position,
                    ]);
                }
            }
        }

        return redirect()->route('property-attributes.index')->with('success', 'La définition est approuvée.');
    }

    public function disable(Request $request, PropertyAttribute $propertyAttribute): RedirectResponse
    {
        abort_unless($request->user()?->hasAnyRole(['Super Administrateur', 'Administrateur']), 403);
        $propertyAttribute->update(['status' => 'disabled', 'is_active' => false]);

        return redirect()->route('property-attributes.index')->with('success', 'La définition est désactivée.');
    }
}
