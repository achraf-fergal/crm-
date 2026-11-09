<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\PropertyStatus;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Validation\Rule;

class PropertyStatusController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            new Middleware('permission:property-statuses.view', only: ['index', 'show']),
            new Middleware('permission:property-statuses.create', only: ['create', 'store']),
            new Middleware('permission:property-statuses.edit', only: ['edit', 'update']),
            new Middleware('permission:property-statuses.delete', only: ['destroy']),
        ];
    }

    public function index(Request $request)
    {
        $search = $request->search;

        $propertyStatuses = PropertyStatus::when($search, function ($query) use ($search) {
            $query->where('name', 'like', "%{$search}%")
                ->orWhere('code', 'like', "%{$search}%");
        })
            ->orderBy('sort_order')
            ->orderBy('name')
            ->paginate(10)
            ->withQueryString();

        return view('property-statuses.index', compact('propertyStatuses', 'search'));
    }

    public function create()
    {
        return view('property-statuses.create');
    }

    public function store(Request $request)
    {
        $data = $request->validate($this->rules());

        $status = PropertyStatus::create($data);

        if ($status->is_default) {
            PropertyStatus::where('id', '!=', $status->id)->update(['is_default' => false]);
        }

        $risk = AuditLog::riskLevel('property_status_created');
        AuditLog::create([
            'user_id' => auth()->id(),
            'action' => 'property_status_created',
            'description' => 'Création du statut de bien : '.$status->name,
            'ip_address' => request()->ip(),
            'risk_score' => $risk['score'],
            'details' => [
                'created_by' => auth()->user()->name,
                'property_status_id' => $status->id,
                'name' => $status->name,
                'code' => $status->code,
                'risk_label' => $risk['label'],
            ],
        ]);

        return redirect()
            ->route('property-statuses.index')
            ->with('success', 'Statut de bien ajouté avec succès.');
    }

    public function show(PropertyStatus $propertyStatus)
    {
        return view('property-statuses.show', compact('propertyStatus'));
    }

    public function edit(PropertyStatus $propertyStatus)
    {
        return view('property-statuses.edit', compact('propertyStatus'));
    }

    public function update(Request $request, PropertyStatus $propertyStatus)
    {
        $original = $propertyStatus->getOriginal();

        $data = $request->validate($this->rules($propertyStatus));

        // Le code est immutable.
        unset($data['code']);

        $propertyStatus->update($data);

        if ($propertyStatus->is_default) {
            PropertyStatus::where('id', '!=', $propertyStatus->id)->update(['is_default' => false]);
        }

        $risk = AuditLog::riskLevel('property_status_updated');
        AuditLog::create([
            'user_id' => auth()->id(),
            'action' => 'property_status_updated',
            'description' => 'Modification du statut de bien : '.$propertyStatus->name,
            'ip_address' => request()->ip(),
            'risk_score' => $risk['score'],
            'details' => [
                'updated_by' => auth()->user()->name,
                'property_status_id' => $propertyStatus->id,
                'before' => [
                    'name' => $original['name'] ?? null,
                    'color' => $original['color'] ?? null,
                    'is_default' => $original['is_default'] ?? null,
                    'active' => $original['active'] ?? null,
                ],
                'after' => [
                    'name' => $propertyStatus->name,
                    'color' => $propertyStatus->color,
                    'is_default' => $propertyStatus->is_default,
                    'active' => $propertyStatus->active,
                ],
                'risk_label' => $risk['label'],
            ],
        ]);

        return redirect()
            ->route('property-statuses.index')
            ->with('success', 'Statut de bien modifié avec succès.');
    }

    public function destroy(PropertyStatus $propertyStatus)
    {
        $name = $propertyStatus->name;
        $statusId = $propertyStatus->id;

        if ($propertyStatus->properties()->exists()) {
            return redirect()
                ->route('property-statuses.index')
                ->with('error', 'Impossible de supprimer ce statut car il est utilisé par des biens.');
        }

        if ($propertyStatus->is_default) {
            return redirect()
                ->route('property-statuses.index')
                ->with('error', 'Impossible de supprimer le statut par défaut.');
        }

        $propertyStatus->delete();

        $risk = AuditLog::riskLevel('property_status_deleted');
        AuditLog::create([
            'user_id' => auth()->id(),
            'action' => 'property_status_deleted',
            'description' => 'Suppression du statut de bien : '.$name,
            'ip_address' => request()->ip(),
            'risk_score' => $risk['score'],
            'details' => [
                'deleted_by' => auth()->user()->name,
                'property_status_id' => $statusId,
                'name' => $name,
                'risk_label' => $risk['label'],
            ],
        ]);

        return redirect()
            ->route('property-statuses.index')
            ->with('success', 'Statut de bien supprimé avec succès.');
    }

    protected function rules(?PropertyStatus $propertyStatus = null): array
    {
        $id = $propertyStatus?->id;

        return [
            'code' => $id
                ? ['nullable', 'string', 'max:50', Rule::unique('property_statuses')->ignore($id)]
                : ['required', 'string', 'max:50', Rule::unique('property_statuses')],
            'name' => ['required', 'string', 'max:100'],
            'color' => ['nullable', 'string', 'max:7', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'icon' => ['nullable', 'string', 'max:50'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
            'is_default' => ['boolean'],
            'active' => ['boolean'],
        ];
    }
}
