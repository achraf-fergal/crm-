<?php

namespace App\Http\Controllers;

use App\Http\Requests\TaskRequest;
use App\Models\Appointment;
use App\Models\Client;
use App\Models\Property;
use App\Models\Task;
use App\Models\Transaction;
use App\Models\User;
use App\Notifications\TaskCreated;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Facades\Auth;

class TaskController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            new Middleware('permission:tasks.view', only: ['index', 'show']),
            new Middleware('permission:tasks.create', only: ['create', 'store']),
            new Middleware('permission:tasks.edit', only: ['edit', 'update']),
            new Middleware('permission:tasks.delete', only: ['destroy']),
        ];
    }

    public function index(Request $request)
    {
        $search = $request->search;
        $status = $request->status;
        $priority = $request->priority;
        $assignedTo = $request->assigned_to;

        $tasks = Task::with(['assignedUser', 'creator', 'taskable'])
            ->when(! auth()->user()->hasAnyRole(['Super Administrateur', 'Administrateur']), function ($query) {
                $userId = auth()->id();
                $query->where(function ($q) use ($userId) {
                    $q->where('assigned_to', $userId)
                        ->orWhere('created_by', $userId);
                });
            })
            ->when($search, function ($query) use ($search) {
                $query->where('title', 'like', "%{$search}%")
                    ->orWhere('reference', 'like', "%{$search}%")
                    ->orWhereHas('assignedUser', fn ($q) => $q->where('name', 'like', "%{$search}%"));
            })
            ->when($status, fn ($query) => $query->where('status', $status))
            ->when($priority, fn ($query) => $query->where('priority', $priority))
            ->when($assignedTo, fn ($query) => $query->where('assigned_to', $assignedTo))
            ->latest()
            ->paginate(10)
            ->withQueryString();

        $users = User::orderBy('name')->get();

        return view('tasks.index', compact(
            'tasks',
            'users',
            'search',
            'status',
            'priority',
            'assignedTo'
        ));
    }

    public function create(Request $request)
    {
        $users = User::orderBy('name')->get();
        $clients = Client::orderBy('last_name')->orderBy('first_name')->get();
        $properties = Property::orderBy('reference')->get();
        $transactions = Transaction::with('client', 'property')->latest()->get();
        $appointments = Appointment::with('client', 'property')->latest()->get();

        $preselected = $this->preselectedParent($request);

        return view('tasks.create', compact(
            'users',
            'clients',
            'properties',
            'transactions',
            'appointments',
            'preselected'
        ));
    }

    public function store(TaskRequest $request)
    {
        $taskable = $this->resolveTaskable($request);

        $task = Task::create([
            'title' => $request->title,
            'description' => $request->description,
            'status' => $request->status ?? 'à faire',
            'priority' => $request->priority,
            'due_date' => $request->due_date,
            'assigned_to' => $request->assigned_to,
            'created_by' => Auth::id(),
            'taskable_type' => $taskable ? get_class($taskable) : null,
            'taskable_id' => $taskable?->id,
        ]);

        $task->assignedUser->notify(new TaskCreated($task));

        return redirect()
            ->route('tasks.index')
            ->with('success', 'Tâche créée avec succès.');
    }

    public function show(Task $task)
    {
        $this->authorize('view', $task);

        $task->load(['assignedUser', 'creator', 'taskable']);

        return view('tasks.show', compact('task'));
    }

    public function edit(Task $task)
    {
        $this->authorize('update', $task);

        $task->load(['taskable']);

        $users = User::orderBy('name')->get();
        $clients = Client::orderBy('last_name')->orderBy('first_name')->get();
        $properties = Property::orderBy('reference')->get();
        $transactions = Transaction::with('client', 'property')->latest()->get();
        $appointments = Appointment::with('client', 'property')->latest()->get();

        return view('tasks.edit', compact(
            'task',
            'users',
            'clients',
            'properties',
            'transactions',
            'appointments'
        ));
    }

    public function update(TaskRequest $request, Task $task)
    {
        $this->authorize('update', $task);

        $taskable = $this->resolveTaskable($request);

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
            'completed_at' => $request->status === 'terminée' && $oldStatus !== 'terminée' ? now() : ($request->status !== 'terminée' ? null : $task->completed_at),
        ]);

        return redirect()
            ->route('tasks.index')
            ->with('success', 'Tâche mise à jour avec succès.');
    }

    public function destroy(Task $task)
    {
        $this->authorize('delete', $task);

        $task->delete();

        return redirect()
            ->route('tasks.index')
            ->with('success', 'Tâche supprimée avec succès.');
    }

    private function preselectedParent(Request $request): array
    {
        $type = $request->input('taskable_type');
        $id = $request->input('taskable_id');

        if (! $type || ! $id) {
            return [];
        }

        $model = $this->mapTypeToModel($type);

        if (! $model) {
            return [];
        }

        $record = $model::find($id);

        if (! $record) {
            return [];
        }

        return [
            'type' => $type,
            'id' => $id,
            'label' => $this->taskableLabel($record),
        ];
    }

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

    private function taskableLabel($record): string
    {
        return match (get_class($record)) {
            Client::class => $record->full_name ?? ($record->first_name.' '.$record->last_name),
            Property::class => $record->reference ?? $record->title,
            Transaction::class => $record->reference ?? 'Transaction',
            Appointment::class => $record->reference ?? 'Rendez-vous',
            default => class_basename($record),
        };
    }
}
