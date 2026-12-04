<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\ClientSource;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Validation\Rule;

class ClientSourceController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            new Middleware('permission:client-sources.view', only: ['index', 'show']),
            new Middleware('permission:client-sources.create', only: ['create', 'store']),
            new Middleware('permission:client-sources.edit', only: ['edit', 'update']),
            new Middleware('permission:client-sources.delete', only: ['destroy']),
        ];
    }

    public function index(Request $request)
    {
        $search = $request->search;

        $clientSources = ClientSource::when($search, function ($query) use ($search) {
            $query->where('name', 'like', "%{$search}%");
        })
            ->orderBy('sort_order')
            ->orderBy('name')
            ->paginate(10)
            ->withQueryString();

        return view('client-sources.index', compact('clientSources', 'search'));
    }

    public function create()
    {
        return view('client-sources.create');
    }

    public function store(Request $request)
    {
        $data = $request->validate($this->rules());

        $source = ClientSource::create($data);

        $risk = AuditLog::riskLevel('client_source_created');
        AuditLog::create([
            'user_id' => auth()->id(),
            'action' => 'client_source_created',
            'description' => 'Création de la source prospect : '.$source->name,
            'ip_address' => request()->ip(),
            'risk_score' => $risk['score'],
            'details' => [
                'created_by' => auth()->user()->name,
                'client_source_id' => $source->id,
                'name' => $source->name,
                'risk_label' => $risk['label'],
            ],
        ]);

        return redirect()
            ->route('client-sources.index')
            ->with('success', 'Source de prospect ajoutée avec succès.');
    }

    public function show(ClientSource $clientSource)
    {
        return view('client-sources.show', compact('clientSource'));
    }

    public function edit(ClientSource $clientSource)
    {
        return view('client-sources.edit', compact('clientSource'));
    }

    public function update(Request $request, ClientSource $clientSource)
    {
        $original = $clientSource->getOriginal();

        $data = $request->validate($this->rules($clientSource));

        $clientSource->update($data);

        $risk = AuditLog::riskLevel('client_source_updated');
        AuditLog::create([
            'user_id' => auth()->id(),
            'action' => 'client_source_updated',
            'description' => 'Modification de la source prospect : '.$clientSource->name,
            'ip_address' => request()->ip(),
            'risk_score' => $risk['score'],
            'details' => [
                'updated_by' => auth()->user()->name,
                'client_source_id' => $clientSource->id,
                'before' => [
                    'name' => $original['name'] ?? null,
                    'color' => $original['color'] ?? null,
                    'status' => $original['status'] ?? null,
                ],
                'after' => [
                    'name' => $clientSource->name,
                    'color' => $clientSource->color,
                    'status' => $clientSource->status,
                ],
                'risk_label' => $risk['label'],
            ],
        ]);

        return redirect()
            ->route('client-sources.index')
            ->with('success', 'Source de prospect modifiée avec succès.');
    }

    public function destroy(ClientSource $clientSource)
    {
        $name = $clientSource->name;
        $sourceId = $clientSource->id;

        if ($clientSource->clients()->exists()) {
            return redirect()
                ->route('client-sources.index')
                ->with('error', 'Impossible de supprimer cette source car elle est utilisée par des clients.');
        }

        $clientSource->delete();

        $risk = AuditLog::riskLevel('client_source_deleted');
        AuditLog::create([
            'user_id' => auth()->id(),
            'action' => 'client_source_deleted',
            'description' => 'Suppression de la source prospect : '.$name,
            'ip_address' => request()->ip(),
            'risk_score' => $risk['score'],
            'details' => [
                'deleted_by' => auth()->user()->name,
                'client_source_id' => $sourceId,
                'name' => $name,
                'risk_label' => $risk['label'],
            ],
        ]);

        return redirect()
            ->route('client-sources.index')
            ->with('success', 'Source de prospect supprimée avec succès.');
    }

    protected function rules(?ClientSource $clientSource = null): array
    {
        $id = $clientSource?->id;

        return [
            'name' => ['required', 'string', 'max:100', Rule::unique('client_sources')->ignore($id)],
            'description' => ['nullable', 'string', 'max:500'],
            'color' => ['nullable', 'string', 'max:7', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'status' => ['boolean'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
        ];
    }
}
