<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Project;
use App\Models\ProjectApiConnection;
use App\Models\Property;
use App\Models\User;
use App\Services\MaquetteApiService;
use App\Services\MaquetteUrlValidator;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;

class ProjectApiConnectionController extends Controller
{
    public function index(Project $project): RedirectResponse
    {
        $this->authorize('viewAny', [ProjectApiConnection::class, $project]);

        return redirect()->route('commercial.projects.maquette-connections.index', $project);
    }

    public function manage(Project $project)
    {
        $this->authorize('viewAny', [ProjectApiConnection::class, $project]);

        $connections = $project->apiConnections()
            ->withCount(['properties', 'statusSyncs'])
            ->latest()
            ->get();

        return view('commercial.projects.maquette-connections.index', compact('project', 'connections'));
    }

    public function store(Request $request, Project $project): RedirectResponse|JsonResponse
    {
        $this->authorize('create', [ProjectApiConnection::class, $project]);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'provider' => ['nullable', 'string', 'in:maquette'],
            'base_url' => ['required', 'string', 'max:255', 'url'],
            'status_url' => ['nullable', 'string', 'max:255', 'url'],
            'endpoint_mode' => ['nullable', 'string', 'in:v1'],
            'token' => ['nullable', 'string', 'max:500'],
        ]);

        try {
            $baseUrl = MaquetteUrlValidator::validate($validated['base_url']);
            $statusUrl = ! empty($validated['status_url'])
                ? MaquetteUrlValidator::validate($validated['status_url'])
                : null;
        } catch (InvalidArgumentException $e) {
            throw ValidationException::withMessages([
                'base_url' => [$e->getMessage()],
            ]);
        }

        $credentials = [];
        if (! empty($validated['token'])) {
            $credentials['token'] = trim($validated['token']);
        }

        $connection = $project->apiConnections()->create([
            'public_id' => (string) Str::uuid(),
            'name' => trim($validated['name']),
            'provider' => $validated['provider'] ?? ProjectApiConnection::PROVIDER_MAQUETTE,
            'base_url' => $baseUrl,
            'status_url' => $statusUrl,
            'endpoint_mode' => $validated['endpoint_mode'] ?? ProjectApiConnection::ENDPOINT_MODE_V1,
            'credentials' => $credentials,
            'publication_status' => ProjectApiConnection::PUBLICATION_DRAFT,
            'health_status' => 'unknown',
            'created_by' => Auth::id(),
        ]);

        $this->audit('project_api_connection_created', "Création de la connexion API Maquette : {$connection->name}", [
            'project_id' => $project->id,
            'connection_id' => $connection->id,
            'connection_name' => $connection->name,
            'provider' => $connection->provider,
        ]);

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Connexion API créée avec succès.',
                'connection' => [
                    'id' => $connection->id,
                    'name' => $connection->name,
                    'provider' => $connection->provider,
                    'publication_status' => $connection->publication_status,
                    'health_status' => $connection->health_status,
                    'has_credentials' => ! empty($connection->credentials),
                ],
            ]);
        }

        return redirect()->route($this->pageRouteName(), $project)
            ->with('success', 'Connexion API ajoutée avec succès en mode brouillon.');
    }

    public function edit(Project $project, ProjectApiConnection $api_connection): JsonResponse
    {
        $this->ensureBelongsToProject($project, $api_connection);
        $this->authorize('update', $api_connection);

        return response()->json([
            'id' => $api_connection->id,
            'name' => $api_connection->name,
            'provider' => $api_connection->provider,
            'base_url' => $api_connection->base_url,
            'status_url' => $api_connection->status_url,
            'endpoint_mode' => $api_connection->endpoint_mode,
            'has_token' => ! empty($api_connection->credentials['token']),
            'publication_status' => $api_connection->publication_status,
        ]);
    }

    public function update(Request $request, Project $project, ProjectApiConnection $api_connection): RedirectResponse|JsonResponse
    {
        $this->ensureBelongsToProject($project, $api_connection);
        $this->authorize('update', $api_connection);

        if ($api_connection->isArchived() && ! $request->wantsJson()) {
            return redirect()->route($this->pageRouteName(), $project)
                ->with('error', 'Cette connexion est archivée et ne peut pas être modifiée. Créez une nouvelle connexion Maquette.');
        }

        if ($api_connection->isArchived() && $request->wantsJson()) {
            abort(422, 'Une connexion archivée ne peut pas être modifiée.');
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'provider' => ['nullable', 'string', 'in:maquette'],
            'base_url' => ['required', 'string', 'max:255', 'url'],
            'status_url' => ['nullable', 'string', 'max:255', 'url'],
            'endpoint_mode' => ['nullable', 'string', 'in:v1'],
            'token' => ['nullable', 'string', 'max:500'],
        ]);

        try {
            $baseUrl = MaquetteUrlValidator::validate($validated['base_url']);
            $statusUrl = ! empty($validated['status_url'])
                ? MaquetteUrlValidator::validate($validated['status_url'])
                : null;
        } catch (InvalidArgumentException $e) {
            throw ValidationException::withMessages([
                'base_url' => [$e->getMessage()],
            ]);
        }

        $credentials = $api_connection->credentials ?? [];
        if ($request->filled('token')) {
            $credentials['token'] = trim($request->input('token'));
        }

        $api_connection->update([
            'name' => trim($validated['name']),
            'provider' => $validated['provider'] ?? $api_connection->provider,
            'base_url' => $baseUrl,
            'status_url' => $statusUrl,
            'endpoint_mode' => $validated['endpoint_mode'] ?? $api_connection->endpoint_mode,
            'credentials' => $credentials,
            'health_status' => 'unknown',
            'last_error_code' => null,
            'last_error_message' => null,
        ]);

        $this->audit('project_api_connection_updated', "Mise à jour de la connexion API Maquette : {$api_connection->name}", [
            'project_id' => $project->id,
            'connection_id' => $api_connection->id,
            'connection_name' => $api_connection->name,
        ]);

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Connexion API mise à jour avec succès.',
                'connection' => [
                    'id' => $api_connection->id,
                    'name' => $api_connection->name,
                    'provider' => $api_connection->provider,
                    'publication_status' => $api_connection->publication_status,
                    'health_status' => $api_connection->health_status,
                    'has_credentials' => ! empty($api_connection->credentials),
                ],
            ]);
        }

        return redirect()->route($this->pageRouteName(), $project)
            ->with('success', 'Connexion API mise à jour avec succès.');
    }

    public function test(Request $request, Project $project, ProjectApiConnection $api_connection, MaquetteApiService $service): RedirectResponse|JsonResponse
    {
        $this->ensureBelongsToProject($project, $api_connection);
        $this->authorize('test', $api_connection);

        $result = $service->testConnection($api_connection);

        $this->audit('project_api_connection_tested', "Test de la connexion API Maquette : {$api_connection->name}", [
            'project_id' => $project->id,
            'connection_id' => $api_connection->id,
            'success' => $result['success'],
            'error_code' => $result['error_code'],
        ]);

        if ($request->wantsJson()) {
            return response()->json($result);
        }

        if ($result['success']) {
            return redirect()->route($this->pageRouteName(), $project)
                ->with('success', "Test de connexion réussi pour « {$api_connection->name} ».");
        }

        return redirect()->route($this->pageRouteName(), $project)
            ->with('error', "Échec du test de connexion pour « {$api_connection->name} » : " . ($result['error_message'] ?? 'Erreur inconnue.'));
    }

    public function publish(Request $request, Project $project, ProjectApiConnection $api_connection, MaquetteApiService $service): RedirectResponse|JsonResponse
    {
        $this->ensureBelongsToProject($project, $api_connection);
        $this->authorize('publish', $api_connection);

        if ($api_connection->isArchived()) {
            return redirect()->route($this->pageRouteName(), $project)
                ->with('error', 'Une connexion archivée ne peut pas être publiée.');
        }

        // Test connection first if not healthy
        if ($api_connection->health_status !== 'healthy') {
            $testResult = $service->testConnection($api_connection);
            if (! $testResult['success']) {
                return redirect()->route($this->pageRouteName(), $project)
                    ->with('error', 'La connexion ne peut pas être publiée car le test de santé a échoué : ' . ($testResult['error_message'] ?? 'Erreur.'));
            }
        }

        $api_connection->update([
            'publication_status' => ProjectApiConnection::PUBLICATION_PUBLISHED,
            'published_by' => Auth::id(),
            'published_at' => now(),
        ]);

        $this->audit('project_api_connection_published', "Publication de la connexion API Maquette : {$api_connection->name}", [
            'project_id' => $project->id,
            'connection_id' => $api_connection->id,
        ]);

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Connexion API publiée avec succès.',
            ]);
        }

        return redirect()->route($this->pageRouteName(), $project)
            ->with('success', "La connexion « {$api_connection->name} » est maintenant publiée et active.");
    }

    public function pause(Request $request, Project $project, ProjectApiConnection $api_connection): RedirectResponse|JsonResponse
    {
        $this->ensureBelongsToProject($project, $api_connection);
        $this->authorize('pause', $api_connection);

        if ($api_connection->isArchived()) {
            return redirect()->route($this->pageRouteName(), $project)
                ->with('error', 'Une connexion archivée ne peut pas être suspendue.');
        }

        $api_connection->update([
            'publication_status' => ProjectApiConnection::PUBLICATION_PAUSED,
        ]);

        $this->audit('project_api_connection_paused', "Suspension de la connexion API Maquette : {$api_connection->name}", [
            'project_id' => $project->id,
            'connection_id' => $api_connection->id,
        ]);

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Connexion API suspendue.',
            ]);
        }

        return redirect()->route($this->pageRouteName(), $project)
            ->with('warning', "La connexion « {$api_connection->name} » a été suspendue.");
    }

    public function archive(Request $request, Project $project, ProjectApiConnection $api_connection): RedirectResponse|JsonResponse
    {
        $this->ensureBelongsToProject($project, $api_connection);
        $this->authorize('archive', $api_connection);

        $api_connection->update([
            'publication_status' => ProjectApiConnection::PUBLICATION_ARCHIVED,
            'archived_at' => now(),
        ]);

        $this->audit('project_api_connection_archived', "Archivage de la connexion API Maquette : {$api_connection->name}", [
            'project_id' => $project->id,
            'connection_id' => $api_connection->id,
        ]);

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Connexion API archivée.',
            ]);
        }

        return redirect()->route($this->pageRouteName(), $project)
            ->with('info', "La connexion « {$api_connection->name} » a été archivée.");
    }

    public function destroy(Request $request, Project $project, ProjectApiConnection $api_connection): RedirectResponse|JsonResponse
    {
        $this->ensureBelongsToProject($project, $api_connection);
        $this->authorize('archive', $api_connection);

        if ($api_connection->properties()->exists() || $api_connection->statusSyncs()->exists()) {
            $msg = 'Impossible de supprimer cette connexion car elle possède des biens associés ou un historique de synchronisation. Utilisez l\'archivage à la place.';
            if ($request->wantsJson()) {
                return response()->json(['success' => false, 'message' => $msg], 422);
            }
            return redirect()->route($this->pageRouteName(), $project)->with('error', $msg);
        }

        $name = $api_connection->name;
        $id = $api_connection->id;
        $api_connection->delete();

        $this->audit('project_api_connection_deleted', "Suppression de la connexion API Maquette : {$name}", [
            'project_id' => $project->id,
            'connection_id' => $id,
        ]);

        if ($request->wantsJson()) {
            return response()->json(['success' => true, 'message' => 'Connexion supprimée avec succès.']);
        }

        return redirect()->route($this->pageRouteName(), $project)->with('success', "La connexion « {$name} » a été supprimée.");
    }

    /*
    |--------------------------------------------------------------------------
    | Administration Centralisée des Connexions Maquette API (Admin / Super Admin)
    |--------------------------------------------------------------------------
    */

    public function adminIndex(Request $request)
    {
        $this->authorize('manageAll', ProjectApiConnection::class);

        $query = ProjectApiConnection::query()
            ->with(['project.agents', 'creator'])
            ->withCount(['properties', 'statusSyncs']);

        if ($request->filled('commercial_id')) {
            $commercialId = (int) $request->input('commercial_id');
            $query->whereHas('project.agents', function ($q) use ($commercialId) {
                $q->where('users.id', $commercialId);
            });
        }

        if ($request->filled('project_id')) {
            $query->where('project_id', $request->input('project_id'));
        }

        if ($request->filled('publication_status')) {
            $query->where('publication_status', $request->input('publication_status'));
        }

        if ($request->filled('health_status')) {
            $query->where('health_status', $request->input('health_status'));
        }

        if ($request->filled('search')) {
            $search = trim((string) $request->input('search'));
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('base_url', 'like', "%{$search}%")
                    ->orWhere('external_project_reference', 'like', "%{$search}%")
                    ->orWhereHas('project', function ($sub) use ($search) {
                        $sub->where('label', 'like', "%{$search}%")
                            ->orWhere('reference', 'like', "%{$search}%");
                    });
            });
        }

        $connections = $query->latest()->paginate(15)->withQueryString();

        $totalConnections = ProjectApiConnection::count();
        $publishedConnections = ProjectApiConnection::published()->count();
        $healthyConnections = ProjectApiConnection::where('health_status', 'healthy')->count();
        $failedConnections = ProjectApiConnection::where('health_status', 'failed')->count();
        $unlinkedPropertiesCount = Property::whereNull('maquette_api_connection_id')
            ->whereNotNull('maquette_reference')
            ->where('maquette_reference', '!=', '')
            ->count();

        $commercials = User::role('Commercial')->orderBy('name')->get();
        $projects = Project::orderBy('label')->get();

        return view('admin.maquette-api-connections.index', compact(
            'connections',
            'totalConnections',
            'publishedConnections',
            'healthyConnections',
            'failedConnections',
            'unlinkedPropertiesCount',
            'commercials',
            'projects'
        ));
    }

    public function adminCreate()
    {
        $this->authorize('manageAll', ProjectApiConnection::class);

        $commercials = User::role('Commercial')
            ->with(['projects' => fn($q) => $q->orderBy('label')])
            ->orderBy('name')
            ->get();

        $projects = Project::with('agents')->orderBy('label')->get();

        return view('admin.maquette-api-connections.create', compact('commercials', 'projects'));
    }

    public function adminStore(Request $request)
    {
        $this->authorize('manageAll', ProjectApiConnection::class);

        $validated = $request->validate([
            'commercial_id' => ['nullable', 'exists:users,id'],
            'commercial_ids' => ['nullable', 'array'],
            'commercial_ids.*' => ['exists:users,id'],
            'project_id' => ['required', 'exists:projects,id'],
            'name' => ['required', 'string', 'max:255'],
            'provider' => ['nullable', 'string', 'in:maquette'],
            'base_url' => ['required', 'string', 'max:255', 'url'],
            'status_url' => ['nullable', 'string', 'max:255'],
            'external_project_reference' => ['nullable', 'string', 'max:100'],
            'sample_apartment_reference' => ['nullable', 'string', 'max:100'],
            'endpoint_mode' => ['nullable', 'string', 'in:v1'],
            'token' => ['nullable', 'string', 'max:500'],
        ]);

        $project = Project::findOrFail($validated['project_id']);

        if ($request->boolean('sync_commercials') || $request->has('commercial_ids')) {
            $commercialIds = array_values(array_unique(array_map('intval', $validated['commercial_ids'] ?? [])));
            $project->agents()->sync($commercialIds);
        } elseif (! empty($validated['commercial_id'])) {
            $project->agents()->syncWithoutDetaching([(int) $validated['commercial_id']]);
            $commercialIds = [(int) $validated['commercial_id']];
        } else {
            $commercialIds = $project->agents()->pluck('users.id')->all();
        }

        try {
            $baseUrl = MaquetteUrlValidator::validate($validated['base_url']);
            $statusUrl = ! empty($validated['status_url'])
                ? MaquetteUrlValidator::validate($validated['status_url'])
                : null;
        } catch (InvalidArgumentException $e) {
            throw ValidationException::withMessages([
                'base_url' => [$e->getMessage()],
            ]);
        }

        $credentials = [];
        if (! empty($validated['token'])) {
            $credentials['token'] = trim($validated['token']);
        }

        $connection = $project->apiConnections()->create([
            'public_id' => (string) Str::uuid(),
            'name' => trim($validated['name']),
            'provider' => $validated['provider'] ?? ProjectApiConnection::PROVIDER_MAQUETTE,
            'base_url' => $baseUrl,
            'status_url' => $statusUrl,
            'external_project_reference' => ! empty($validated['external_project_reference']) ? trim($validated['external_project_reference']) : null,
            'sample_apartment_reference' => ! empty($validated['sample_apartment_reference']) ? trim($validated['sample_apartment_reference']) : null,
            'endpoint_mode' => $validated['endpoint_mode'] ?? ProjectApiConnection::ENDPOINT_MODE_V1,
            'credentials' => $credentials,
            'publication_status' => ProjectApiConnection::PUBLICATION_DRAFT,
            'health_status' => 'unknown',
            'created_by' => Auth::id(),
        ]);

        $this->audit('admin_project_api_connection_created', "Création centralisée de la connexion API Maquette : {$connection->name}", [
            'project_id' => $project->id,
            'commercial_ids' => $commercialIds,
            'connection_id' => $connection->id,
            'connection_name' => $connection->name,
        ]);

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Connexion API créée avec succès.',
                'connection_id' => $connection->id,
            ]);
        }

        return redirect()->route('admin.maquette-api-connections.index')
            ->with('success', "Connexion API « {$connection->name} » créée avec succès en mode brouillon pour le projet {$project->label}.");
    }

    public function adminShow(ProjectApiConnection $connection)
    {
        $this->authorize('manageAll', ProjectApiConnection::class);

        $connection->load([
            'project.agents',
            'creator',
            'properties.propertyType',
            'properties.propertyStatus',
        ]);
        $connection->loadCount(['properties', 'statusSyncs']);
        $phases = $connection->project->phases()->orderBy('name')->get();

        $recentSyncs = $connection->statusSyncs()
            ->with('property')
            ->latest()
            ->limit(20)
            ->get();

        return view('admin.maquette-api-connections.show', compact('connection', 'recentSyncs', 'phases'));
    }

    public function adminEdit(ProjectApiConnection $connection)
    {
        $this->authorize('manageAll', ProjectApiConnection::class);

        $connection->load(['project.agents']);

        $commercials = User::role('Commercial')
            ->with(['projects' => fn($q) => $q->orderBy('label')])
            ->orderBy('name')
            ->get();

        $projects = Project::orderBy('label')->get();

        return view('admin.maquette-api-connections.edit', compact('connection', 'commercials', 'projects'));
    }

    public function adminUpdate(Request $request, ProjectApiConnection $connection)
    {
        $this->authorize('manageAll', ProjectApiConnection::class);

        if ($connection->isArchived()) {
            return redirect()->route('admin.maquette-api-connections.index')
                ->with('error', 'Une connexion archivée ne peut pas être modifiée.');
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'project_id' => ['required', 'exists:projects,id'],
            'commercial_id' => ['nullable', 'exists:users,id'],
            'provider' => ['nullable', 'string', 'in:maquette'],
            'base_url' => ['required', 'string', 'max:255', 'url'],
            'status_url' => ['nullable', 'string', 'max:255'],
            'external_project_reference' => ['nullable', 'string', 'max:100'],
            'sample_apartment_reference' => ['nullable', 'string', 'max:100'],
            'endpoint_mode' => ['nullable', 'string', 'in:v1'],
            'token' => ['nullable', 'string', 'max:500'],
        ]);

        $newProjectId = (int) $validated['project_id'];
        if ($newProjectId !== (int) $connection->project_id) {
            if ($connection->properties()->exists() || $connection->statusSyncs()->exists()) {
                throw ValidationException::withMessages([
                    'project_id' => ['Impossible de changer le projet d\'une connexion possédant déjà des biens associés ou un historique de synchronisation.'],
                ]);
            }

            if (! empty($validated['commercial_id'])) {
                $newProject = Project::findOrFail($newProjectId);
                if (! $newProject->agents()->where('users.id', $validated['commercial_id'])->exists()) {
                    throw ValidationException::withMessages([
                        'project_id' => ['Le commercial sélectionné n\'est pas assigné au nouveau projet.'],
                    ]);
                }
            }
        }

        try {
            $baseUrl = MaquetteUrlValidator::validate($validated['base_url']);
            $statusUrl = ! empty($validated['status_url'])
                ? MaquetteUrlValidator::validate($validated['status_url'])
                : null;
        } catch (InvalidArgumentException $e) {
            throw ValidationException::withMessages([
                'base_url' => [$e->getMessage()],
            ]);
        }

        $credentials = $connection->credentials ?? [];
        if ($request->filled('token')) {
            $credentials['token'] = trim($request->input('token'));
        }

        $externalProjectReference = ! empty($validated['external_project_reference']) ? trim($validated['external_project_reference']) : null;
        $sampleApartmentReference = ! empty($validated['sample_apartment_reference']) ? trim($validated['sample_apartment_reference']) : null;
        $urlChanged = $connection->base_url !== $baseUrl || $connection->status_url !== $statusUrl;
        $tokenChanged = $request->filled('token');
        $healthConfigurationChanged = $urlChanged || $tokenChanged
            || $connection->external_project_reference !== $externalProjectReference
            || $connection->sample_apartment_reference !== $sampleApartmentReference;

        $connection->update([
            'project_id' => $newProjectId,
            'name' => trim($validated['name']),
            'provider' => $validated['provider'] ?? $connection->provider,
            'base_url' => $baseUrl,
            'status_url' => $statusUrl,
            'external_project_reference' => $externalProjectReference,
            'sample_apartment_reference' => $sampleApartmentReference,
            'endpoint_mode' => $validated['endpoint_mode'] ?? $connection->endpoint_mode,
            'credentials' => $credentials,
            'health_status' => $healthConfigurationChanged ? 'unknown' : $connection->health_status,
            'last_tested_at' => $healthConfigurationChanged ? null : $connection->last_tested_at,
            'last_success_at' => $healthConfigurationChanged ? null : $connection->last_success_at,
            'last_error_code' => $healthConfigurationChanged ? null : $connection->last_error_code,
            'last_error_message' => $healthConfigurationChanged ? null : $connection->last_error_message,
        ]);

        $this->audit('admin_project_api_connection_updated', "Mise à jour centralisée de la connexion : {$connection->name}", [
            'connection_id' => $connection->id,
            'project_id' => $connection->project_id,
        ]);

        return redirect()->route('admin.maquette-api-connections.index')
            ->with('success', "Connexion « {$connection->name} » mise à jour avec succès.");
    }

    public function adminTest(Request $request, ProjectApiConnection $connection, MaquetteApiService $service): RedirectResponse|JsonResponse
    {
        $this->authorize('manageAll', ProjectApiConnection::class);

        $result = $service->testConnection($connection);

        $this->audit('admin_project_api_connection_tested', "Test centralisé de la connexion API Maquette : {$connection->name}", [
            'project_id' => $connection->project_id,
            'connection_id' => $connection->id,
            'success' => $result['success'],
            'error_code' => $result['error_code'],
        ]);

        if ($request->wantsJson()) {
            return response()->json($result);
        }

        if ($result['success']) {
            return back()->with('success', "Test réussi pour « {$connection->name} ».");
        }

        return back()->with('error', "Échec du test pour « {$connection->name} » : " . ($result['error_message'] ?? 'Erreur inconnue.'));
    }

    public function adminPublish(Request $request, ProjectApiConnection $connection, MaquetteApiService $service): RedirectResponse|JsonResponse
    {
        $this->authorize('manageAll', ProjectApiConnection::class);

        if ($connection->isArchived()) {
            return back()->with('error', 'Une connexion archivée ne peut pas être publiée.');
        }

        if ($connection->health_status !== 'healthy') {
            $testResult = $service->testConnection($connection);
            if (! $testResult['success']) {
                return back()->with('error', 'La connexion ne peut pas être publiée car le test de santé a échoué : ' . ($testResult['error_message'] ?? 'Erreur.'));
            }
        }

        $connection->update([
            'publication_status' => ProjectApiConnection::PUBLICATION_PUBLISHED,
            'published_by' => Auth::id(),
            'published_at' => now(),
        ]);

        $this->audit('admin_project_api_connection_published', "Publication de la connexion API Maquette : {$connection->name}", [
            'project_id' => $connection->project_id,
            'connection_id' => $connection->id,
        ]);

        if ($request->wantsJson()) {
            return response()->json(['success' => true, 'message' => 'Connexion publiée avec succès.']);
        }

        return back()->with('success', "La connexion « {$connection->name} » est maintenant publiée et active.");
    }

    public function adminPause(Request $request, ProjectApiConnection $connection): RedirectResponse|JsonResponse
    {
        $this->authorize('manageAll', ProjectApiConnection::class);

        if ($connection->isArchived()) {
            return back()->with('error', 'Une connexion archivée ne peut pas être suspendue.');
        }

        $connection->update([
            'publication_status' => ProjectApiConnection::PUBLICATION_PAUSED,
        ]);

        $this->audit('admin_project_api_connection_paused', "Suspension de la connexion API Maquette : {$connection->name}", [
            'project_id' => $connection->project_id,
            'connection_id' => $connection->id,
        ]);

        if ($request->wantsJson()) {
            return response()->json(['success' => true, 'message' => 'Connexion suspendue.']);
        }

        return back()->with('warning', "La connexion « {$connection->name} » a été suspendue.");
    }

    public function adminArchive(Request $request, ProjectApiConnection $connection): RedirectResponse|JsonResponse
    {
        $this->authorize('manageAll', ProjectApiConnection::class);

        $connection->update([
            'publication_status' => ProjectApiConnection::PUBLICATION_ARCHIVED,
            'archived_at' => now(),
        ]);

        $this->audit('admin_project_api_connection_archived', "Archivage de la connexion API Maquette : {$connection->name}", [
            'project_id' => $connection->project_id,
            'connection_id' => $connection->id,
        ]);

        if ($request->wantsJson()) {
            return response()->json(['success' => true, 'message' => 'Connexion archivée.']);
        }

        return back()->with('info', "La connexion « {$connection->name} » a été archivée.");
    }

    public function adminDestroy(Request $request, ProjectApiConnection $connection): RedirectResponse|JsonResponse
    {
        $this->authorize('manageAll', ProjectApiConnection::class);

        if ($connection->properties()->exists() || $connection->statusSyncs()->exists()) {
            $msg = 'Impossible de supprimer cette connexion car elle possède des biens associés ou un historique de synchronisation. Utilisez l\'archivage à la place.';
            if ($request->wantsJson()) {
                return response()->json(['success' => false, 'message' => $msg], 422);
            }
            return back()->with('error', $msg);
        }

        $name = $connection->name;
        $id = $connection->id;
        $connection->delete();

        $this->audit('admin_project_api_connection_deleted', "Suppression de la connexion API Maquette : {$name}", [
            'connection_id' => $id,
        ]);

        if ($request->wantsJson()) {
            return response()->json(['success' => true, 'message' => 'Connexion supprimée avec succès.']);
        }

        return redirect()->route('admin.maquette-api-connections.index')
            ->with('success', "La connexion « {$name} » a été supprimée.");
    }

    public function adminMigration(Request $request)
    {
        $this->authorize('manageAll', ProjectApiConnection::class);

        $unlinkedProperties = Property::query()
            ->whereNull('maquette_api_connection_id')
            ->whereNotNull('maquette_reference')
            ->where('maquette_reference', '!=', '')
            ->with(['phase.project.apiConnections', 'propertyType', 'propertyStatus'])
            ->paginate(25);

        return view('admin.maquette-api-connections.migration', compact('unlinkedProperties'));
    }

    public function adminMigrateProperty(Request $request, Property $property)
    {
        $this->authorize('manageAll', ProjectApiConnection::class);

        $validated = $request->validate([
            'connection_id' => ['required', 'exists:project_api_connections,id'],
        ]);

        $connection = ProjectApiConnection::findOrFail($validated['connection_id']);

        if ((int) $connection->project_id !== (int) $property->phase?->project_id) {
            throw ValidationException::withMessages([
                'connection_id' => ['La connexion choisie n\'appartient pas au projet de cet appartement.'],
            ]);
        }

        $property->update([
            'maquette_api_connection_id' => $connection->id,
        ]);

        $this->audit('admin_property_connection_migrated', "Association du bien {$property->reference} à la connexion {$connection->name}", [
            'property_id' => $property->id,
            'connection_id' => $connection->id,
        ]);

        if ($request->wantsJson()) {
            return response()->json(['success' => true, 'message' => 'Bien associé avec succès.']);
        }

        return back()->with('success', "Le bien {$property->reference} a été associé à la connexion « {$connection->name} ».");
    }

    /**
     * Import / Synchronize all apartments from the Maquette API (Commercial Project Route).
     */
    public function importApartments(Request $request, Project $project, ProjectApiConnection $connection, \App\Services\MaquetteApartmentImportService $importService): RedirectResponse|JsonResponse
    {
        $this->ensureBelongsToProject($project, $connection);
        return $this->processImport($request, $connection, $importService);
    }

    /**
     * Import / Synchronize all apartments from the Maquette API (Central Admin Route).
     */
    public function adminImportApartments(Request $request, ProjectApiConnection $connection, \App\Services\MaquetteApartmentImportService $importService): RedirectResponse|JsonResponse
    {
        return $this->processImport($request, $connection, $importService);
    }

    private function processImport(Request $request, ProjectApiConnection $connection, \App\Services\MaquetteApartmentImportService $importService): RedirectResponse|JsonResponse
    {
        $this->authorize('update', $connection);

        $phaseId = $request->input('phase_id') ? (int) $request->input('phase_id') : null;

        try {
            $summary = $importService->import($connection, $phaseId);

            $msg = "Importation réussie : {$summary['created']} bien(s) créé(s), {$summary['updated']} mis à jour sur un total de {$summary['total']} bien(s) trouvés dans la maquette.";

            $this->audit('maquette_apartments_imported', $msg, [
                'connection_id' => $connection->id,
                'project_id' => $connection->project_id,
                'summary' => $summary,
            ]);

            if ($request->wantsJson()) {
                return response()->json([
                    'success' => true,
                    'message' => $msg,
                    'summary' => $summary,
                ]);
            }

            return back()->with('success', $msg);
        } catch (\Throwable $e) {
            if ($request->wantsJson()) {
                return response()->json([
                    'success' => false,
                    'error' => $e->getMessage(),
                ], 422);
            }

            return back()->with('error', "Erreur lors de l'importation depuis la Maquette : " . $e->getMessage());
        }
    }

    private function ensureBelongsToProject(Project $project, ProjectApiConnection $connection): void
    {
        if ((int) $connection->project_id !== (int) $project->id) {
            abort(404, 'Connexion introuvable pour ce projet.');
        }
    }

    private function pageRouteName(): string
    {
        return request()->routeIs('commercial.projects.maquette-connections.*')
            ? 'commercial.projects.maquette-connections.index'
            : 'projects.show';
    }

    private function audit(string $action, string $description, array $details): void
    {
        try {
            AuditLog::create([
                'user_id' => Auth::id(),
                'action' => $action,
                'description' => $description,
                'ip_address' => request()->ip(),
                'risk_score' => 10,
                'details' => $details,
            ]);
        } catch (\Throwable $e) {
            report($e);
        }
    }
}
