<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProjectRequest;
use App\Models\AuditLog;
use App\Models\Project;
use App\Models\ProjectImage;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ProjectController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [

            new Middleware('permission:projects.view', only: ['index', 'show']),
            new Middleware('permission:projects.create', only: ['create', 'store']),
            new Middleware('permission:projects.edit', only: ['edit', 'update']),
            new Middleware('permission:projects.delete', only: ['destroy']),
            new Middleware('permission:project-images.delete', only: ['destroyImage']),

        ];
    }

    public function index(Request $request)
    {
        $search = $request->search;
        $status = $request->status;
        $city = $request->city;

        $cities = Project::distinct()
            ->whereNotNull('city')
            ->orderBy('city')
            ->pluck('city');

        $projects = Project::with('coverImage')
            ->forUser(auth()->user())
            ->when($search, function ($query) use ($search) {
                $query->where(function ($q) use ($search) {
                    $q->where('reference', 'like', "%{$search}%")
                        ->orWhere('label', 'like', "%{$search}%")
                        ->orWhere('city', 'like', "%{$search}%");
                });
            })
            ->when($status !== null && $status !== '', function ($query) use ($status) {
                $query->where('status', (bool) $status);
            })
            ->when($city, function ($query) use ($city) {
                $query->where('city', $city);
            })
            ->latest()
            ->paginate(10)
            ->withQueryString();

        return view('projects.index', compact('projects', 'search', 'status', 'city', 'cities'));
    }

    public function create()
    {
        $this->authorize('create', Project::class);

        return view('projects.create');
    }

    public function commercialCreate()
    {
        $this->authorize('create', Project::class);

        abort_unless(auth()->user()->hasRole('Commercial'), 403);

        return view('commercial.projects.create');
    }

    public function commercialStore(ProjectRequest $request)
    {
        $this->authorize('create', Project::class);
        abort_unless($request->user()->hasRole('Commercial'), 403);

        $data = $request->validated();
        unset($data['agent_ids'], $data['created_by'], $data['reference']);
        do {
            $data['reference'] = 'PRJ-'.Str::upper(Str::random(12));
        } while (Project::where('reference', $data['reference'])->exists());

        $project = DB::transaction(function () use ($request, $data) {
            $project = Project::create($data);
            $project->agents()->attach($request->user()->id);
            $this->handleImagesUpload($request, $project);

            return $project;
        });

        return redirect()->route('commercial.projects.maquette-connections.index', $project)
            ->with('success', 'Projet créé. Vous pouvez maintenant configurer ses connexions Maquette.');
    }

    public function store(ProjectRequest $request)
    {
        $this->authorize('create', Project::class);
        $user = $request->user();
        $data = $request->validated();

        if ($user->hasRole('Commercial')) {
            unset($data['agent_ids']);
            do {
                $data['reference'] = 'PRJ-'.Str::upper(Str::random(12));
            } while (Project::where('reference', $data['reference'])->exists());
        }

        $project = Project::create($data);

        $project->agents()->sync($user->hasRole('Commercial') ? [$user->id] : $request->input('agent_ids', []));

        $this->handleImagesUpload($request, $project);

        $risk = AuditLog::riskLevel('project_created');

        AuditLog::create([
            'user_id' => auth()->id(),
            'action' => 'project_created',
            'description' => 'Création du projet : '.$project->label,
            'ip_address' => request()->ip(),
            'risk_score' => $risk['score'],
            'details' => [
                'created_by' => auth()->user()->name,
                'project_id' => $project->id,
                'reference' => $project->reference,
                'label' => $project->label,
                'city' => $project->city,
                'risk_label' => $risk['label'],
            ],
        ]);

        return redirect()
            ->route($user->hasRole('Commercial') ? 'projects.show' : 'projects.index', $user->hasRole('Commercial') ? $project : [])
            ->with('success', 'Projet créé avec succès.');
    }

    public function show(Project $project)
    {
        $this->authorize('view', $project);

        $project->load([
            'images',
            'phases.properties.propertyStatus',
            'documents.category',
            'apiConnections' => fn ($q) => $q->withCount(['properties', 'statusSyncs'])->with(['createdBy', 'publishedBy'])->latest(),
        ]);

        return view('projects.show', compact('project'));
    }

    public function edit(Project $project)
    {
        $this->authorize('update', $project);

        $project->load('images');

        return view('projects.edit', compact('project'));
    }

    public function update(ProjectRequest $request, Project $project)
    {
        $this->authorize('update', $project);

        $original = $project->getOriginal();

        $user = $request->user();
        $data = $request->validated();
        if ($user->hasRole('Commercial')) {
            unset($data['reference'], $data['agent_ids']);
        }
        $project->update($data);

        if (! $user->hasRole('Commercial')) {
            $project->agents()->sync($request->input('agent_ids', []));
        }

        if ($request->filled('delete_images')) {

            $images = ProjectImage::whereIn('id', $request->delete_images)
                ->where('project_id', $project->id)
                ->get();

            foreach ($images as $image) {

                Storage::disk('public')->delete($image->path);

                $image->delete();

            }

        }

        $this->handleImagesUpload($request, $project);

        if ($request->filled('cover_image_id')) {

            $project->images()->update(['is_cover' => false]);

            ProjectImage::where('id', $request->cover_image_id)
                ->where('project_id', $project->id)
                ->update(['is_cover' => true]);

        }

        $risk = AuditLog::riskLevel('project_updated');

        AuditLog::create([
            'user_id' => auth()->id(),
            'action' => 'project_updated',
            'description' => 'Modification du projet : '.$project->label,
            'ip_address' => request()->ip(),
            'risk_score' => $risk['score'],
            'details' => [
                'updated_by' => auth()->user()->name,
                'project_id' => $project->id,
                'before' => [
                    'reference' => $original['reference'] ?? null,
                    'label' => $original['label'] ?? null,
                    'city' => $original['city'] ?? null,
                ],
                'after' => [
                    'reference' => $project->reference,
                    'label' => $project->label,
                    'city' => $project->city,
                ],
                'risk_label' => $risk['label'],
            ],
        ]);

        return redirect()
            ->route($user->hasRole('Commercial') ? 'projects.show' : 'projects.index', $user->hasRole('Commercial') ? $project : [])
            ->with('success', 'Projet modifié avec succès.');
    }

    public function destroy(Project $project)
    {
        $this->authorize('delete', $project);

        $label = $project->label;
        $projectId = $project->id;
        $reference = $project->reference;
        $city = $project->city;

        foreach ($project->images as $image) {

            Storage::disk('public')->delete($image->path);

        }

        $project->delete();

        $risk = AuditLog::riskLevel('project_deleted');

        AuditLog::create([
            'user_id' => auth()->id(),
            'action' => 'project_deleted',
            'description' => 'Suppression du projet : '.$label,
            'ip_address' => request()->ip(),
            'risk_score' => $risk['score'],
            'details' => [
                'deleted_by' => auth()->user()->name,
                'project_id' => $projectId,
                'reference' => $reference,
                'label' => $label,
                'city' => $city,
                'risk_label' => $risk['label'],
            ],
        ]);

        return redirect()
            ->route('projects.index')
            ->with('success', 'Projet supprimé avec succès.');
    }

    public function destroyImage(ProjectImage $image)
    {
        $image->loadMissing('project');
        abort_unless($image->project, 404);
        $this->authorize('update', $image->project);

        Storage::disk('public')->delete($image->path);

        $image->delete();

        return response()->json(['success' => true]);
    }

    private function handleImagesUpload(Request $request, Project $project): void
    {
        if (! $request->hasFile('images')) {

            return;

        }

        $hasCover = $project->images()->where('is_cover', true)->exists();

        $sortStart = $project->images()->max('sort_order') + 1;

        foreach ($request->file('images') as $index => $file) {

            $path = $file->store("projects/{$project->id}", 'public');

            ProjectImage::create([
                'project_id' => $project->id,
                'path' => $path,
                'original_name' => $file->getClientOriginalName(),
                'is_cover' => ! $hasCover && $index === 0,
                'sort_order' => $sortStart + $index,
            ]);

        }
    }
}
