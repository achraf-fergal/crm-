<?php

namespace App\Http\Controllers;

use App\Http\Requests\ClientFieldRequest;
use App\Models\AuditLog;
use App\Models\ClientField;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;

class ClientFieldController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [

            new Middleware('permission:client-fields.view', only: ['index', 'show']),
            new Middleware('permission:client-fields.create', only: ['create', 'store']),
            new Middleware('permission:client-fields.edit', only: ['edit', 'update']),
            new Middleware('permission:client-fields.delete', only: ['destroy']),

        ];
    }

    /**
     * Liste des champs personnalisés
     */
    public function index(Request $request)
    {
        $search = $request->search;

        $clientFields = ClientField::when($search, function ($query) use ($search) {

            $query->where('name', 'like', "%{$search}%")
                ->orWhere('slug', 'like', "%{$search}%")
                ->orWhere('type', 'like', "%{$search}%");

        })

            ->orderBy('sort_order')
            ->paginate(10)
            ->withQueryString();

        return view('client-fields.index', compact('clientFields', 'search'));
    }

    /**
     * Formulaire de création
     */
    public function create()
    {
        return view('client-fields.create');
    }

    /**
     * Enregistrement
     */
    public function store(ClientFieldRequest $request)
    {
        $clientField = ClientField::create($request->validated());

        $risk = AuditLog::riskLevel('client_field_created');

        AuditLog::create([
            'user_id' => auth()->id(),
            'action' => 'client_field_created',
            'description' => 'Création du champ : '.$clientField->name,
            'ip_address' => request()->ip(),
            'risk_score' => $risk['score'],
            'details' => [
                'created_by' => auth()->user()->name,
                'field_id' => $clientField->id,
                'name' => $clientField->name,
                'slug' => $clientField->slug,
                'type' => $clientField->type,
                'risk_label' => $risk['label'],
            ],
        ]);

        return redirect()
            ->route('client-fields.index')
            ->with('success', 'Champ créé avec succès.');
    }

    /**
     * Détails
     */
    public function show(ClientField $clientField)
    {
        return view('client-fields.show', compact('clientField'));
    }

    /**
     * Formulaire de modification
     */
    public function edit(ClientField $clientField)
    {
        return view('client-fields.edit', compact('clientField'));
    }

    /**
     * Mise à jour
     */
    public function update(ClientFieldRequest $request, ClientField $clientField)
    {
        $original = $clientField->getOriginal();

        $clientField->update($request->validated());

        $risk = AuditLog::riskLevel('client_field_updated');

        AuditLog::create([
            'user_id' => auth()->id(),
            'action' => 'client_field_updated',
            'description' => 'Modification du champ : '.$clientField->name,
            'ip_address' => request()->ip(),
            'risk_score' => $risk['score'],
            'details' => [
                'updated_by' => auth()->user()->name,
                'field_id' => $clientField->id,
                'before' => $original,
                'after' => $clientField->fresh()->toArray(),
                'risk_label' => $risk['label'],
            ],
        ]);

        return redirect()
            ->route('client-fields.index')
            ->with('success', 'Champ modifié avec succès.');
    }

    /**
     * Suppression
     */
    public function destroy(ClientField $clientField)
    {
        $name = $clientField->name;
        $fieldId = $clientField->id;

        $clientField->delete();

        $risk = AuditLog::riskLevel('client_field_deleted');

        AuditLog::create([
            'user_id' => auth()->id(),
            'action' => 'client_field_deleted',
            'description' => 'Suppression du champ : '.$name,
            'ip_address' => request()->ip(),
            'risk_score' => $risk['score'],
            'details' => [
                'deleted_by' => auth()->user()->name,
                'field_id' => $fieldId,
                'name' => $name,
                'risk_label' => $risk['label'],
            ],
        ]);

        return redirect()
            ->route('client-fields.index')
            ->with('success', 'Champ supprimé avec succès.');
    }
}
