<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\ProjectRequest;
use App\Http\Resources\ProjectResource;
use App\Models\AuditLog;
use App\Models\Project;
use App\Models\ProjectImage;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class ProjectController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            new Middleware('permission:projects.view', only: ['index', 'show']),
            new Middleware('permission:projects.create', only: ['store']),
            new Middleware('permission:projects.edit', only: ['update']),
            new Middleware('permission:projects.delete', only: ['destroy']),
            new Middleware('permission:project-images.delete', only: ['destroyImage']),
        ];
    }

    /**
     * Liste des projets immobiliers.
     */
    public function index(Request $request): JsonResponse
    {
        try {
            $search = $request->search;

            $projects = Project::forUser($request->user())
                ->when($search, function ($query) use ($search) {
                    $query->where(function ($searchQuery) use ($search) {
                        $searchQuery->where('reference', 'like', "%{$search}%")
                            ->orWhere('label', 'like', "%{$search}%")
                            ->orWhere('city', 'like', "%{$search}%");
                    });
                })
                ->latest()
                ->paginate(10)
                ->withQueryString();

            return response()->json([
                'success' => true,
                'data' => ProjectResource::collection($projects),
                'meta' => [
                    'current_page' => $projects->currentPage(),
                    'last_page' => $projects->lastPage(),
                    'per_page' => $projects->perPage(),
                    'total' => $projects->total(),
                ],
            ]);

        } catch (\Throwable $e) {

            report($e);

            return response()->json([
                'success' => false,
                'message' => 'Une erreur est survenue lors de la récupération des projets.',
            ], 500);

        }
    }

    /**
     * Créer un projet immobilier.
     */
    public function store(ProjectRequest $request): JsonResponse
    {
        try {

            $project = DB::transaction(function () use ($request) {
                $user = $request->user();
                $isAdmin = $user->hasAnyRole(['Super Administrateur', 'Administrateur']);

                $project = Project::create($request->validated());

                if ($isAdmin) {
                    $project->agents()->sync($request->input('agent_ids', []));
                } else {
                    $project->agents()->sync([$user->id]);
                }

                $this->handleImagesUpload($request, $project);

                $risk = AuditLog::riskLevel('project_created');

                AuditLog::create([
                    'user_id' => $user->id,
                    'action' => 'project_created',
                    'description' => 'Création du projet : '.$project->label,
                    'ip_address' => $request->ip(),
                    'risk_score' => $risk['score'],
                    'details' => [
                        'created_by' => $user->name,
                        'project_id' => $project->id,
                        'reference' => $project->reference,
                        'label' => $project->label,
                        'city' => $project->city,
                        'risk_label' => $risk['label'],
                    ],
                ]);

                return $project;
            });

            return response()->json([
                'success' => true,
                'message' => 'Projet créé avec succès.',
                'data' => new ProjectResource($project->load('phases', 'agents', 'images', 'coverImage')),
            ], 201);

        } catch (\Throwable $e) {

            report($e);

            return response()->json([
                'success' => false,
                'message' => 'Une erreur est survenue lors de la création du projet.',
            ], 500);

        }
    }

    /**
     * Afficher un projet immobilier.
     */
    public function show(Project $project): JsonResponse
    {
        $this->authorize('view', $project);

        $project->load('phases', 'images', 'coverImage');

        return response()->json([
            'success' => true,
            'data' => new ProjectResource($project),
        ]);
    }

    /**
     * Modifier un projet immobilier.
     */
    public function update(ProjectRequest $request, Project $project): JsonResponse
    {
        $this->authorize('update', $project);

        try {

            $project = DB::transaction(function () use ($request, $project) {
                $user = $request->user();
                $isAdmin = $user->hasAnyRole(['Super Administrateur', 'Administrateur']);

                $original = $project->getOriginal();

                $project->update($request->validated());

                if ($isAdmin && $request->has('agent_ids')) {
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
                    'user_id' => $user->id,
                    'action' => 'project_updated',
                    'description' => 'Modification du projet : '.$project->label,
                    'ip_address' => $request->ip(),
                    'risk_score' => $risk['score'],
                    'details' => [
                        'updated_by' => $user->name,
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

                return $project;

            });

            return response()->json([
                'success' => true,
                'message' => 'Projet modifié avec succès.',
                'data' => new ProjectResource($project->load('phases', 'agents', 'images', 'coverImage')),
            ]);

        } catch (\Throwable $e) {

            report($e);

            return response()->json([
                'success' => false,
                'message' => 'Une erreur est survenue lors de la modification du projet.',
            ], 500);

        }
    }

    /**
     * Supprimer un projet immobilier.
     */
    public function destroy(Request $request, Project $project): JsonResponse
    {
        $this->authorize('delete', $project);

        try {

            DB::transaction(function () use ($request, $project) {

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
                    'user_id' => $request->user()->id,
                    'action' => 'project_deleted',
                    'description' => 'Suppression du projet : '.$label,
                    'ip_address' => $request->ip(),
                    'risk_score' => $risk['score'],
                    'details' => [
                        'deleted_by' => $request->user()->name,
                        'project_id' => $projectId,
                        'reference' => $reference,
                        'label' => $label,
                        'city' => $city,
                        'risk_label' => $risk['label'],
                    ],
                ]);

            });

            return response()->json([
                'success' => true,
                'message' => 'Projet supprimé avec succès.',
            ]);

        } catch (\Throwable $e) {

            report($e);

            return response()->json([
                'success' => false,
                'message' => 'Une erreur est survenue lors de la suppression du projet.',
            ], 500);

        }
    }

    public function destroyImage(ProjectImage $image): JsonResponse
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
