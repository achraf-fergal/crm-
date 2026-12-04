<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\TaskRequest;
use App\Http\Resources\TaskResource;
use App\Models\Appointment;
use App\Models\AuditLog;
use App\Models\Client;
use App\Models\Property;
use App\Models\Task;
use App\Models\Transaction;
use App\Notifications\TaskCreated;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Facades\DB;

class TaskController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            new Middleware('permission:tasks.view', only: ['index', 'show']),
            new Middleware('permission:tasks.create', only: ['store']),
            new Middleware('permission:tasks.edit', only: ['update']),
            new Middleware('permission:tasks.delete', only: ['destroy']),
        ];
    }

    /**
     * Liste des tâches.
     */
    public function index(Request $request): JsonResponse
    {
        $search = $request->search;
        $status = $request->status;
        $priority = $request->priority;
        $assignedTo = $request->assigned_to;

        $tasks = Task::with(['assignedUser', 'creator', 'taskable'])
            ->when($search, function ($query) use ($search) {
                $query->where('title', 'like', "%{$search}%")
                    ->orWhere('reference', 'like', "%{$search}%")
                    ->orWhereHas('assignedUser', fn ($q) => $q->where('name', 'like', "%{$search}%"));
            })
            ->when($status, fn ($query) => $query->where('status', $status))
            ->when($priority, fn ($query) => $query->where('priority', $priority))
            ->when($assignedTo, fn ($query) => $query->where('assigned_to', $assignedTo))
            ->latest()
            ->paginate($request->input('per_page', 10))
            ->withQueryString();

        return response()->json([
            'success' => true,
            'data' => TaskResource::collection($tasks),
            'meta' => [
                'current_page' => $tasks->currentPage(),
                'last_page' => $tasks->lastPage(),
                'per_page' => $tasks->perPage(),
                'total' => $tasks->total(),
            ],
        ]);
    }

    /**
     * Créer une tâche.
     */
    public function store(TaskRequest $request): JsonResponse
    {
        try {
            $task = DB::transaction(function () use ($request) {
                $taskable = $this->resolveTaskable($request);
                $user = $request->user();

                $task = Task::create([
                    'title' => $request->title,
                    'description' => $request->description,
                    'status' => $request->status ?? 'à faire',
                    'priority' => $request->priority,
                    'due_date' => $request->due_date,
                    'assigned_to' => $request->assigned_to,
                    'created_by' => $user->id,
                    'taskable_type' => $taskable ? get_class($taskable) : null,
                    'taskable_id' => $taskable?->id,
                ]);

                $task->assignedUser->notify(new TaskCreated($task));

                $risk = AuditLog::riskLevel(AuditLog::TASK_CREATED);

                AuditLog::create([
                    'user_id' => $user->id,
                    'action' => AuditLog::TASK_CREATED,
                    'description' => 'Création de la tâche : '.$task->title,
                    'ip_address' => $request->ip(),
                    'user_agent' => $request->userAgent(),
                    'risk_score' => $risk['score'],
                    'details' => [
                        'created_by' => $user->name,
                        'task_id' => $task->id,
                        'title' => $task->title,
                        'status' => $task->status,
                        'priority' => $task->priority,
                        'assigned_to' => $task->assigned_to,
                        'risk_label' => $risk['label'],
                    ],
                ]);

                return $task;
            });

            return response()->json([
                'success' => true,
                'message' => 'Tâche créée avec succès.',
                'data' => new TaskResource($task->load(['assignedUser', 'creator', 'taskable'])),
            ], 201);

        } catch (\Throwable $e) {
            report($e);

            return response()->json([
                'success' => false,
                'message' => 'Une erreur est survenue lors de la création de la tâche.',
            ], 500);
        }
    }

    /**
     * Afficher une tâche.
     */
    public function show(Task $task): JsonResponse
    {
        $task->load(['assignedUser', 'creator', 'taskable']);

        return response()->json([
            'success' => true,
            'data' => new TaskResource($task),
        ]);
    }

    /**
     * Modifier une tâche.
     */
    public function update(TaskRequest $request, Task $task): JsonResponse
    {
        try {
            $task = DB::transaction(function () use ($request, $task) {
                $user = $request->user();
                $taskable = $this->resolveTaskable($request);

                $original = $task->getOriginal();
                $oldStatus = $task->status;

                $task->update([
                    'title' => $request->title,
                    'description' => $request->description,
                    'status' => $request->status,
                    'priority' => $request->priority,
                    'due_date' => $request->due_date,
                    'assigned_to' => $request->assigned_to,
                    'taskable_type' => $taskable ? get_class($taskable) : null,
                    'taskable_id' => $taskable?->id,
                    'completed_at' => $request->status === 'terminée' && $oldStatus !== 'terminée'
                        ? now()
                        : ($request->status !== 'terminée' ? null : $task->completed_at),
                ]);

                $risk = AuditLog::riskLevel(AuditLog::TASK_UPDATED);

                AuditLog::create([
                    'user_id' => $user->id,
                    'action' => AuditLog::TASK_UPDATED,
                    'description' => 'Modification de la tâche : '.$task->title,
                    'ip_address' => $request->ip(),
                    'user_agent' => $request->userAgent(),
                    'risk_score' => $risk['score'],
                    'details' => [
                        'updated_by' => $user->name,
                        'task_id' => $task->id,
                        'before' => [
                            'title' => $original['title'] ?? null,
                            'status' => $original['status'] ?? null,
                            'priority' => $original['priority'] ?? null,
                            'assigned_to' => $original['assigned_to'] ?? null,
                        ],
                        'after' => [
                            'title' => $task->title,
                            'status' => $task->status,
                            'priority' => $task->priority,
                            'assigned_to' => $task->assigned_to,
                        ],
                        'risk_label' => $risk['label'],
                    ],
                ]);

                return $task;
            });

            return response()->json([
                'success' => true,
                'message' => 'Tâche mise à jour avec succès.',
                'data' => new TaskResource($task->load(['assignedUser', 'creator', 'taskable'])),
            ]);

        } catch (\Throwable $e) {
            report($e);

            return response()->json([
                'success' => false,
                'message' => 'Une erreur est survenue lors de la modification de la tâche.',
            ], 500);
        }
    }

    /**
     * Supprimer une tâche.
     */
    public function destroy(Request $request, Task $task): JsonResponse
    {
        try {
            DB::transaction(function () use ($request, $task) {
                $user = $request->user();
                $taskId = $task->id;
                $title = $task->title;

                $task->delete();

                $risk = AuditLog::riskLevel(AuditLog::TASK_DELETED);

                AuditLog::create([
                    'user_id' => $user->id,
                    'action' => AuditLog::TASK_DELETED,
                    'description' => 'Suppression de la tâche : '.$title,
                    'ip_address' => $request->ip(),
                    'user_agent' => $request->userAgent(),
                    'risk_score' => $risk['score'],
                    'details' => [
                        'deleted_by' => $user->name,
                        'task_id' => $taskId,
                        'title' => $title,
                        'risk_label' => $risk['label'],
                    ],
                ]);
            });

            return response()->json([
                'success' => true,
                'message' => 'Tâche supprimée avec succès.',
            ]);

        } catch (\Throwable $e) {
            report($e);

            return response()->json([
                'success' => false,
                'message' => 'Une erreur est survenue lors de la suppression de la tâche.',
            ], 500);
        }
    }

    /**
     * Resolve the linked taskable entity from the request.
     */
    private function resolveTaskable(TaskRequest $request): ?Model
    {
        $type = $request->taskable_type;
        $id = $request->taskable_id;

        if (! $type || ! $id) {
            return null;
        }

        $model = $this->mapTypeToModel($type);

        return $model ? $model::find($id) : null;
    }

    /**
     * Map the taskable type string to the corresponding model class.
     */
    private function mapTypeToModel(?string $type): ?string
    {
        return match ($type) {
            'client' => Client::class,
            'property' => Property::class,
            'transaction' => Transaction::class,
            'appointment' => Appointment::class,
            default => null,
        };
    }
}
