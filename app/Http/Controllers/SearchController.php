<?php

namespace App\Http\Controllers;

use App\Models\Appointment;
use App\Models\Client;
use App\Models\Document;
use App\Models\Inquiry;
use App\Models\Project;
use App\Models\Property;
use App\Models\Task;
use App\Models\Transaction;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class SearchController extends Controller
{
    /**
     * Recherche globale dans les modules principaux du CRM.
     */
    public function __invoke(Request $request)
    {
        $query = $request->input('q');

        if (blank($query) || mb_strlen($query) < 2) {
            return view('search.results', [
                'query' => $query ?? '',
                'clients' => collect(),
                'properties' => collect(),
                'projects' => collect(),
                'transactions' => collect(),
                'appointments' => collect(),
                'inquiries' => collect(),
                'tasks' => collect(),
                'documents' => collect(),
                'warning' => 'Veuillez saisir au moins 2 caractères pour la recherche.',
            ]);
        }

        $like = '%'.$query.'%';
        $user = Auth::user();
        $isAdmin = $user->hasAnyRole(['Super Administrateur', 'Administrateur']);

        // Clients
        $clients = Client::query()
            ->where(function ($q) use ($like) {
                $q->where('first_name', 'like', $like)
                    ->orWhere('last_name', 'like', $like)
                    ->orWhere('email', 'like', $like)
                    ->orWhere('phone', 'like', $like)
                    ->orWhere('reference', 'like', $like)
                    ->orWhere('city', 'like', $like);
            })
            ->limit(8)
            ->get();

        // Biens
        $properties = Property::query()
            ->with('propertyType')
            ->where(function ($q) use ($like) {
                $q->where('title', 'like', $like)
                    ->orWhere('reference', 'like', $like)
                    ->orWhere('description', 'like', $like)
                    ->orWhereHas('propertyType', function ($sub) use ($like) {
                        $sub->where('name', 'like', $like);
                    })
                    ->orWhereHas('phase', function ($sub) use ($like) {
                        $sub->where('name', 'like', $like);
                    });
            })
            ->limit(8)
            ->get();

        // Projets
        $projects = Project::query()
            ->where(function ($q) use ($like) {
                $q->where('label', 'like', $like)
                    ->orWhere('reference', 'like', $like)
                    ->orWhere('city', 'like', $like)
                    ->orWhere('address', 'like', $like);
            })
            ->limit(8)
            ->get();

        // Transactions
        $transactionsQuery = Transaction::query()
            ->with(['client', 'property'])
            ->where(function ($q) use ($like) {
                $q->where('reference', 'like', $like)
                    ->orWhere('status', 'like', $like)
                    ->orWhereHas('client', function ($sub) use ($like) {
                        $sub->where('first_name', 'like', $like)
                            ->orWhere('last_name', 'like', $like)
                            ->orWhere('email', 'like', $like);
                    })
                    ->orWhereHas('property', function ($sub) use ($like) {
                        $sub->where('title', 'like', $like)
                            ->orWhere('reference', 'like', $like);
                    });
            });

        if (! $isAdmin) {
            $transactionsQuery->where(function ($q) use ($user) {
                $q->where('user_id', $user->id)
                    ->orWhere('created_by', $user->id);
            });
        }

        $transactions = $transactionsQuery->limit(8)->get();

        // Rendez-vous
        $appointmentsQuery = Appointment::query()
            ->with(['client', 'property'])
            ->where(function ($q) use ($like) {
                $q->where('reference', 'like', $like)
                    ->orWhere('status', 'like', $like)
                    ->orWhere('notes', 'like', $like)
                    ->orWhereHas('client', function ($sub) use ($like) {
                        $sub->where('first_name', 'like', $like)
                            ->orWhere('last_name', 'like', $like);
                    })
                    ->orWhereHas('property', function ($sub) use ($like) {
                        $sub->where('title', 'like', $like);
                    });
            });

        if (! $isAdmin) {
            $appointmentsQuery->where('user_id', $user->id);
        }

        $appointments = $appointmentsQuery->limit(8)->get();

        // Demandes portail
        $inquiries = collect();
        if ($user->hasPermissionTo('inquiries.view')) {
            $inquiriesQuery = Inquiry::query()
                ->with('client')
                ->where(function ($q) use ($like) {
                    $q->where('reference', 'like', $like)
                        ->orWhere('status', 'like', $like)
                        ->orWhereHas('client', function ($sub) use ($like) {
                            $sub->where('first_name', 'like', $like)
                                ->orWhere('last_name', 'like', $like)
                                ->orWhere('phone', 'like', $like)
                                ->orWhere('email', 'like', $like);
                        });
                });

            if (! $isAdmin) {
                $inquiriesQuery->where(function ($q) use ($user) {
                    $q->where('assigned_to', $user->id)
                        ->orWhere('created_by', $user->id);
                });
            }

            $inquiries = $inquiriesQuery->limit(8)->get();
        }

        // Tâches
        $tasks = collect();
        if ($user->hasPermissionTo('tasks.view')) {
            $tasksQuery = Task::query()
                ->with('assignedUser')
                ->where(function ($q) use ($like) {
                    $q->where('title', 'like', $like)
                        ->orWhere('reference', 'like', $like)
                        ->orWhere('description', 'like', $like)
                        ->orWhereHas('assignedUser', function ($sub) use ($like) {
                            $sub->where('name', 'like', $like);
                        });
                });

            if (! $isAdmin) {
                $tasksQuery->where('assigned_to', $user->id);
            }

            $tasks = $tasksQuery->limit(8)->get();
        }

        // Documents
        $documents = collect();
        if ($user->hasPermissionTo('documents.view')) {
            $documents = Document::query()
                ->where(function ($q) use ($like) {
                    $q->where('title', 'like', $like)
                        ->orWhere('reference', 'like', $like)
                        ->orWhere('notes', 'like', $like)
                        ->orWhereHas('category', function ($sub) use ($like) {
                            $sub->where('name', 'like', $like);
                        });
                })
                ->limit(8)
                ->get();
        }

        return view('search.results', compact(
            'query',
            'clients',
            'properties',
            'projects',
            'transactions',
            'appointments',
            'inquiries',
            'tasks',
            'documents'
        ));
    }
}
