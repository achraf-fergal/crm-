<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Project;
use App\Models\ProjectApiConnection;
use App\Services\MaquetteApiService;
use App\Services\MaquetteUrlValidator;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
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
            'created_by' => auth()->id(),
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
            'published_by' => auth()->id(),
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
                'user_id' => auth()->id(),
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
