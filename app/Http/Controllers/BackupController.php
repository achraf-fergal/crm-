<?php

namespace App\Http\Controllers;

use App\Models\BackupLog;
use App\Services\BackupService;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Facades\Storage;

class BackupController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            new Middleware('permission:backups.view', only: ['index']),
            new Middleware('permission:backups.create', only: ['store']),
            new Middleware('permission:backups.download', only: ['download']),
            new Middleware('permission:backups.delete', only: ['destroy']),
        ];
    }

    /**
     * Affiche la liste des sauvegardes et de leur historique.
     */
    public function index(BackupService $backupService)
    {
        $backups = $backupService->getBackups();
        $logs = BackupLog::orderByDesc('created_at')->paginate(15);

        return view('backups.index', compact('backups', 'logs'));
    }

    /**
     * Lance une sauvegarde manuelle.
     */
    public function store(Request $request, BackupService $backupService)
    {
        $log = $backupService->run('manual', $request->user());

        if ($log->status === 'success') {
            return redirect()
                ->route('backups.index')
                ->with('success', "Sauvegarde créée avec succès : {$log->filename} ({$log->humanReadableSize()}).");
        }

        return redirect()
            ->route('backups.index')
            ->with('error', "La sauvegarde a échoué : {$log->message}");
    }

    /**
     * Télécharge une sauvegarde.
     */
    public function download(string $filename)
    {
        $path = 'backups/'.$filename;

        if (! Storage::disk('local')->exists($path)) {
            abort(404, 'Fichier de sauvegarde introuvable.');
        }

        return Storage::disk('local')->download($path, $filename, [
            'Content-Type' => 'application/zip',
        ]);
    }

    /**
     * Supprime une sauvegarde.
     */
    public function destroy(string $filename, BackupService $backupService)
    {
        $deleted = $backupService->delete($filename);

        if (! $deleted) {
            return redirect()
                ->route('backups.index')
                ->with('error', 'Fichier de sauvegarde introuvable.');
        }

        return redirect()
            ->route('backups.index')
            ->with('success', 'Sauvegarde supprimée avec succès.');
    }
}
