<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;

class AuditLogController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            new Middleware('permission:audit-logs.view', only: ['index']),
        ];
    }

    public function index(Request $request)
    {
        $query = AuditLog::with('user')->latest();

        if ($request->filled('action')) {
            $query->where('action', $request->input('action'));
        }

        if ($request->filled('date_from')) {
            $query->whereDate('created_at', '>=', $request->input('date_from'));
        }

        if ($request->filled('date_to')) {
            $query->whereDate('created_at', '<=', $request->input('date_to'));
        }

        $statsQuery = AuditLog::query();

        if ($request->filled('date_from')) {
            $statsQuery->whereDate('created_at', '>=', $request->input('date_from'));
        }

        if ($request->filled('date_to')) {
            $statsQuery->whereDate('created_at', '<=', $request->input('date_to'));
        }

        $stats = [
            'total' => (clone $statsQuery)->count(),
            'success' => (clone $statsQuery)->where('action', 'login_success')->count(),
            'failed' => (clone $statsQuery)->where('action', 'login_failed')->count(),
            'suspect' => (clone $statsQuery)->where('risk_score', '>=', 60)->count(),
        ];

        $logs = $query->paginate(100);

        return view('users.logs', [
            'logs' => $logs,
            'stats' => $stats,
            'actions' => AuditLog::actions(),
        ]);
    }
}
