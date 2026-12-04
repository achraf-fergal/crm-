<?php

namespace App\Http\Controllers;

use App\Http\Requests\PropertyTypeRequest;
use App\Models\AuditLog;
use App\Models\PropertyType;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;

class PropertyTypeController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [

            new Middleware('permission:property-types.view', only: ['index', 'show']),
            new Middleware('permission:property-types.create', only: ['create', 'store']),
            new Middleware('permission:property-types.edit', only: ['edit', 'update']),
            new Middleware('permission:property-types.delete', only: ['destroy']),

        ];
    }

    public function index(Request $request)
    {
        $search = $request->search;

        $propertyTypes = PropertyType::when($search, function ($query) use ($search) {

            $query->where('name', 'like', "%{$search}%");

        })
            ->latest()
            ->paginate(10)
            ->withQueryString();

        return view('property-types.index', compact('propertyTypes', 'search'));
    }

    public function create()
    {
        return view('property-types.create');
    }

    public function store(PropertyTypeRequest $request)
    {
        $data = $request->validated();

        $fields = [];

        if ($request->has('fields.name')) {

            foreach ($request->fields['name'] as $index => $name) {

                if (! empty($name)) {

                    $fields[$name] = $request->fields['type'][$index];

                }

            }

        }

        $data['fields'] = $fields;

        $propertyType = PropertyType::create($data);

        $risk = AuditLog::riskLevel('property_type_created');

        AuditLog::create([
            'user_id' => auth()->id(),
            'action' => 'property_type_created',
            'description' => 'Création du type de bien : '.$propertyType->name,
            'ip_address' => request()->ip(),
            'risk_score' => $risk['score'],
            'details' => [
                'created_by' => auth()->user()->name,
                'property_type_id' => $propertyType->id,
                'name' => $propertyType->name,
                'fields' => $fields,
                'risk_label' => $risk['label'],
            ],
        ]);

        return redirect()
            ->route('property-types.index')
            ->with('success', 'Type de bien ajouté avec succès.');
    }

    public function show(PropertyType $propertyType)
    {
        return view('property-types.show', compact('propertyType'));
    }

    public function edit(PropertyType $propertyType)
    {
        return view('property-types.edit', compact('propertyType'));
    }

    public function update(PropertyTypeRequest $request, PropertyType $propertyType)
    {
        $original = $propertyType->getOriginal();

        $data = $request->validated();

        $fields = [];

        if ($request->has('fields.name')) {

            foreach ($request->fields['name'] as $index => $name) {

                if (! empty($name)) {

                    $fields[$name] = $request->fields['type'][$index];

                }

            }

        }

        $data['fields'] = $fields;

        $propertyType->update($data);

        $risk = AuditLog::riskLevel('property_type_updated');

        AuditLog::create([
            'user_id' => auth()->id(),
            'action' => 'property_type_updated',
            'description' => 'Modification du type de bien : '.$propertyType->name,
            'ip_address' => request()->ip(),
            'risk_score' => $risk['score'],
            'details' => [
                'updated_by' => auth()->user()->name,
                'property_type_id' => $propertyType->id,
                'before' => [
                    'name' => $original['name'] ?? null,
                    'fields' => $original['fields'] ?? null,
                ],
                'after' => [
                    'name' => $propertyType->name,
                    'fields' => $fields,
                ],
                'risk_label' => $risk['label'],
            ],
        ]);

        return redirect()
            ->route('property-types.index')
            ->with('success', 'Type de bien modifié avec succès.');
    }

    public function destroy(PropertyType $propertyType)
    {
        $name = $propertyType->name;
        $propertyTypeId = $propertyType->id;
        $fields = $propertyType->fields;

        $propertyType->delete();

        $risk = AuditLog::riskLevel('property_type_deleted');

        AuditLog::create([
            'user_id' => auth()->id(),
            'action' => 'property_type_deleted',
            'description' => 'Suppression du type de bien : '.$name,
            'ip_address' => request()->ip(),
            'risk_score' => $risk['score'],
            'details' => [
                'deleted_by' => auth()->user()->name,
                'property_type_id' => $propertyTypeId,
                'name' => $name,
                'fields' => $fields,
                'risk_label' => $risk['label'],
            ],
        ]);

        return redirect()
            ->route('property-types.index')
            ->with('success', 'Type de bien supprimé avec succès.');
    }
}
