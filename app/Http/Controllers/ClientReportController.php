<?php

namespace App\Http\Controllers;

use App\Models\Client;
use App\Models\User;
use App\Services\ExportService;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ClientReportController extends Controller
{
    /**
     * Affiche le rapport clients actifs / inactifs.
     */
    public function index(Request $request)
    {
        $user = Auth::user();
        $filters = $this->getFilters($request, $user);

        $commercials = $user->hasAnyRole(['Super Administrateur', 'Administrateur'])
            ? User::orderBy('name')->get(['id', 'name'])
            : collect();

        $query = Client::with(['propertyType', 'clientSource', 'campaign', 'assignedTo'])
            ->when(! $user->hasAnyRole(['Super Administrateur', 'Administrateur']), function ($query) use ($user) {
                $query->where(function ($q) use ($user) {
                    $q->where('assigned_to', $user->id)
                        ->orWhere('created_by', $user->id);
                });
            })
            ->when($filters['commercial_id'], function ($query) use ($filters) {
                $query->where(function ($q) use ($filters) {
                    $q->where('assigned_to', $filters['commercial_id'])
                        ->orWhere('created_by', $filters['commercial_id']);
                });
            })
            ->when($filters['is_active'] !== null, function ($query) use ($filters) {
                $query->where('is_active', $filters['is_active']);
            })
            ->when($filters['status'], function ($query) use ($filters) {
                $query->where('status', $filters['status']);
            })
            ->when($filters['date_from'], function ($query) use ($filters) {
                $query->whereDate('created_at', '>=', $filters['date_from']);
            })
            ->when($filters['date_to'], function ($query) use ($filters) {
                $query->whereDate('created_at', '<=', $filters['date_to']);
            });

        $clients = (clone $query)
            ->orderBy('last_name')
            ->orderBy('first_name')
            ->paginate(20)
            ->withQueryString();

        $totalClients = (clone $query)->count();
        $activeClients = (clone $query)->where('is_active', true)->count();
        $inactiveClients = (clone $query)->where('is_active', false)->count();
        $prospectClients = (clone $query)->where('status', 'prospect')->count();
        $convertedClients = (clone $query)->where('status', 'client')->count();

        return view('reports.clients', compact(
            'clients',
            'commercials',
            'filters',
            'totalClients',
            'activeClients',
            'inactiveClients',
            'prospectClients',
            'convertedClients'
        ));
    }

    /**
     * Export PDF du rapport clients.
     */
    public function exportPdf(Request $request)
    {
        $user = Auth::user();
        $filters = $this->getFilters($request, $user);
        $data = $this->buildExportData($filters, $user);

        $pdf = Pdf::loadView('reports.clients-pdf', $data);
        $filename = 'rapport-clients-'.now()->format('Y-m-d-His').'.pdf';

        return $pdf->download($filename);
    }

    /**
     * Export Excel du rapport clients.
     */
    public function exportExcel(Request $request, ExportService $exportService)
    {
        $user = Auth::user();
        $filters = $this->getFilters($request, $user);
        $data = $this->buildExportData($filters, $user);

        $headers = [
            'Référence',
            'Nom',
            'Prénom',
            'Téléphone',
            'Email',
            'Ville',
            'Budget',
            'Type de bien',
            'Source',
            'Campagne',
            'Statut commercial',
            'Activité',
            'Commercial',
        ];

        $rows = $data['clients']->map(fn (Client $client) => [
            'reference' => $client->reference,
            'last_name' => $client->last_name,
            'first_name' => $client->first_name,
            'phone' => $client->phone,
            'email' => $client->email ?? '',
            'city' => $client->city ?? '',
            'budget' => number_format($client->budget, 2, ',', ' '),
            'property_type' => $client->propertyType?->name ?? '',
            'source' => $client->clientSource?->name ?? '',
            'campaign' => $client->campaign?->name ?? '',
            'status' => $client->status === 'client' ? 'Client' : 'Prospect',
            'is_active' => $client->is_active ? 'Actif' : 'Inactif',
            'commercial' => $client->assignedTo?->name ?? '',
        ])->toArray();

        $filename = 'rapport-clients-'.now()->format('Y-m-d-His').'.xlsx';

        return $exportService->toExcel($rows, $headers, $filename);
    }

    /**
     * Récupère et normalise les filtres.
     */
    protected function getFilters(Request $request, User $user): array
    {
        $filters = [
            'date_from' => $request->input('date_from'),
            'date_to' => $request->input('date_to'),
            'status' => $request->input('status'),
        ];

        if ($user->hasAnyRole(['Super Administrateur', 'Administrateur'])) {
            $filters['commercial_id'] = $request->input('commercial_id');
            $filters['is_active'] = $request->has('is_active') && $request->input('is_active') !== ''
                ? (bool) $request->input('is_active')
                : null;
        } else {
            $filters['commercial_id'] = null;
            $filters['is_active'] = $request->has('is_active') && $request->input('is_active') !== ''
                ? (bool) $request->input('is_active')
                : null;
        }

        // Période rapide
        if (empty($filters['date_from']) && empty($filters['date_to'])) {
            match ($request->input('period')) {
                'this_month' => $this->setDateRange($filters, now()->startOfMonth(), now()->endOfMonth()),
                'this_quarter' => $this->setDateRange($filters, now()->startOfQuarter(), now()->endOfQuarter()),
                'this_year' => $this->setDateRange($filters, now()->startOfYear(), now()->endOfYear()),
                'all' => $this->setDateRange($filters, null, null),
                default => null,
            };
        }

        return $filters;
    }

    /**
     * Applique une plage de dates rapide.
     */
    protected function setDateRange(array &$filters, ?Carbon $from, ?Carbon $to): void
    {
        $filters['date_from'] = $from ? $from->format('Y-m-d') : null;
        $filters['date_to'] = $to ? $to->format('Y-m-d') : null;
    }

    /**
     * Rassemble les données pour les exports.
     */
    protected function buildExportData(array $filters, User $user): array
    {
        $query = Client::with(['propertyType', 'clientSource', 'campaign', 'assignedTo'])
            ->when(! $user->hasAnyRole(['Super Administrateur', 'Administrateur']), function ($query) use ($user) {
                $query->where(function ($q) use ($user) {
                    $q->where('assigned_to', $user->id)
                        ->orWhere('created_by', $user->id);
                });
            })
            ->when($filters['commercial_id'], function ($query) use ($filters) {
                $query->where(function ($q) use ($filters) {
                    $q->where('assigned_to', $filters['commercial_id'])
                        ->orWhere('created_by', $filters['commercial_id']);
                });
            })
            ->when($filters['is_active'] !== null, function ($query) use ($filters) {
                $query->where('is_active', $filters['is_active']);
            })
            ->when($filters['status'], function ($query) use ($filters) {
                $query->where('status', $filters['status']);
            })
            ->when($filters['date_from'], function ($query) use ($filters) {
                $query->whereDate('created_at', '>=', $filters['date_from']);
            })
            ->when($filters['date_to'], function ($query) use ($filters) {
                $query->whereDate('created_at', '<=', $filters['date_to']);
            });

        $clients = (clone $query)
            ->orderBy('last_name')
            ->orderBy('first_name')
            ->get();

        $totalClients = (clone $query)->count();
        $activeClients = (clone $query)->where('is_active', true)->count();
        $inactiveClients = (clone $query)->where('is_active', false)->count();
        $prospectClients = (clone $query)->where('status', 'prospect')->count();
        $convertedClients = (clone $query)->where('status', 'client')->count();

        return [
            'filters' => $filters,
            'clients' => $clients,
            'totalClients' => $totalClients,
            'activeClients' => $activeClients,
            'inactiveClients' => $inactiveClients,
            'prospectClients' => $prospectClients,
            'convertedClients' => $convertedClients,
        ];
    }
}
