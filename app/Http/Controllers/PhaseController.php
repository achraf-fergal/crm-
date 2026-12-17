<?php

namespace App\Http\Controllers;

use App\Http\Requests\PhaseRequest;
use App\Models\AuditLog;
use App\Models\Phase;
use App\Models\Project;
use App\Services\PropertyReferenceUniqueness;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;

class PhaseController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [

            new Middleware('permission:phases.view', only: ['index', 'show']),
            new Middleware('permission:phases.create', only: ['create', 'store']),
            new Middleware('permission:phases.edit', only: ['edit', 'update']),
            new Middleware('permission:phases.delete', only: ['destroy']),

        ];
    }

    /**
     * Liste des tranches
     */
    public function index(Request $request)
    {
        $search = $request->search;
        $projectId = $request->project_id;
        $status = $request->status;

        $projects = Project::forUser(auth()->user())->where('status', true)
            ->orderBy('label')
            ->get(['id', 'label']);

        $phases = Phase::with('project')
            ->forUser(auth()->user())
            ->when($search, function ($query) use ($search) {
                $query->where(function ($q) use ($search) {
                    $q->where('reference', 'like', "%{$search}%")
                        ->orWhere('name', 'like', "%{$search}%")
                        ->orWhereHas('project', function ($sub) use ($search) {
                            $sub->where('label', 'like', "%{$search}%");
                        });
                });
            })
            ->when($projectId, function ($query) use ($projectId) {
                $query->where('project_id', $projectId);
            })
            ->when($status !== null && $status !== '', function ($query) use ($status) {
                $query->where('status', (bool) $status);
            })
            ->latest()
            ->paginate(10)
            ->withQueryString();

        return view('phases.index', compact('phases', 'search', 'projects', 'projectId', 'status'));
    }

    /**
     * Formulaire création
     */
    public function create()
    {
        $projects = Project::forUser(auth()->user())->where('status', true)
            ->orderBy('label')
            ->get();
        $selectedProjectId = request()->query('project_id');

        return view('phases.create', compact('projects', 'selectedProjectId'));
    }

    /**
     * Enregistrement
     */
    public function store(PhaseRequest $request)
    {
        $data = $request->validated();
        $project = Project::findOrFail($data['project_id']);
        $this->authorize('create', [Phase::class, $project]);
        $phase = Phase::create($data);

        $risk = AuditLog::riskLevel('phase_created');

        AuditLog::create([
            'user_id' => auth()->id(),
            'action' => 'phase_created',
            'description' => 'Création de la tranche : '.$phase->name,
            'ip_address' => request()->ip(),
            'risk_score' => $risk['score'],
            'details' => [
                'created_by' => auth()->user()->name,
                'phase_id' => $phase->id,
                'reference' => $phase->reference,
                'name' => $phase->name,
                'project_id' => $phase->project_id,
                'risk_label' => $risk['label'],
            ],
        ]);

        return redirect()
            ->route('phases.index')
            ->with('success', 'Tranche créée avec succès.');
    }

    /**
     * Détails
     */
    public function show(Phase $phase)
    {
        $this->authorize('view', $phase);

        $phase->load('project');

        return view('phases.show', compact('phase'));
    }

    /**
     * Formulaire modification
     */
    public function edit(Phase $phase)
    {
        $this->authorize('update', $phase);

        $projects = Project::forUser(auth()->user())->where('status', true)
            ->orderBy('label')
            ->get();

        return view('phases.edit', compact('phase', 'projects'));
    }

    /**
     * Mise à jour
     */
    public function update(PhaseRequest $request, Phase $phase, PropertyReferenceUniqueness $referenceUniqueness)
    {
        $this->authorize('update', $phase);

        $original = $phase->getOriginal();
        $data = $request->validated();
        $destination = Project::findOrFail($data['project_id']);
        $this->authorize('create', [Phase::class, $destination]);

        if ((int) $phase->project_id !== (int) $destination->id) {
            $conflicts = $referenceUniqueness->conflictsWhenMovingPhase($phase, (int) $destination->id);
            if ($conflicts !== []) {
                return back()->withInput()->withErrors([
                    'project_id' => 'Le deplacement creerait des references deja utilisees dans le projet cible : '.implode(', ', $conflicts).'.',
                ]);
            }
        }

        $phase->update($data);

        $risk = AuditLog::riskLevel('phase_updated');

        AuditLog::create([
            'user_id' => auth()->id(),
            'action' => 'phase_updated',
            'description' => 'Modification de la tranche : '.$phase->name,
            'ip_address' => request()->ip(),
            'risk_score' => $risk['score'],
            'details' => [
                'updated_by' => auth()->user()->name,
                'phase_id' => $phase->id,
                'before' => [
                    'reference' => $original['reference'] ?? null,
                    'name' => $original['name'] ?? null,
                    'project_id' => $original['project_id'] ?? null,
                ],
                'after' => [
                    'reference' => $phase->reference,
                    'name' => $phase->name,
                    'project_id' => $phase->project_id,
                ],
                'risk_label' => $risk['label'],
            ],
        ]);

        return redirect()
            ->route('phases.index')
            ->with('success', 'Tranche modifiée avec succès.');
    }

    /**
     * Suppression
     */
    public function destroy(Phase $phase)
    {
        $this->authorize('delete', $phase);

        $name = $phase->name;
        $reference = $phase->reference;
        $phaseId = $phase->id;
        $projectId = $phase->project_id;

        $phase->delete();

        $risk = AuditLog::riskLevel('phase_deleted');

        AuditLog::create([
            'user_id' => auth()->id(),
            'action' => 'phase_deleted',
            'description' => 'Suppression de la tranche : '.$name,
            'ip_address' => request()->ip(),
            'risk_score' => $risk['score'],
            'details' => [
                'deleted_by' => auth()->user()->name,
                'phase_id' => $phaseId,
                'reference' => $reference,
                'name' => $name,
                'project_id' => $projectId,
                'risk_label' => $risk['label'],
            ],
        ]);

        return redirect()
            ->route('phases.index')
            ->with('success', 'Tranche supprimée avec succès.');
    }
}
