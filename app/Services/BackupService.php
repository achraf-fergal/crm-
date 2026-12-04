<?php

namespace App\Services;

use App\Models\BackupLog;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Http\File;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\Process\Process;

class BackupService
{
    private string $disk = 'local';

    private string $backupPath = 'backups';

    /**
     * Lance une sauvegarde complète et retourne le BackupLog créé.
     */
    public function run(string $type = 'auto', ?User $user = null): BackupLog
    {

        $start = now();

        $log = BackupLog::create([
            'type' => $type,
            'status' => 'pending',
            'created_by' => $user?->id,
        ]);

        try {
            if (app()->environment('production')) {
    throw new \RuntimeException(
        'UserSeeder is disabled in production.'
    );
}
            if (! Setting::getValue('backup_enabled', true)) {
                throw new \RuntimeException('Les sauvegardes sont désactivées dans les paramètres.');
            }

            $filename = $this->generateFilename();
            $tempDir = storage_path('app/temp-backup-'.uniqid());
            mkdir($tempDir, 0755, true);

            $databaseDump = $tempDir.'/database.sql';
            $this->backupDatabase($databaseDump);

            $includeFiles = (bool) Setting::getValue('backup_include_files', true);
            $filesDir = $tempDir.'/files';
            if ($includeFiles) {
                $this->backupFiles($filesDir);
            }

            $zipPath = $this->createZip($tempDir, $filename);
            $storagePath = $this->backupPath.'/'.$filename;
            Storage::disk($this->disk)->putFileAs($this->backupPath, new File($zipPath), $filename);

            $this->deleteOldBackups();

            $this->cleanupTemp($tempDir);

            $size = Storage::disk($this->disk)->size($storagePath);
            $duration = (int) $start->diffInSeconds(now());

            $log->update([
                'status' => 'success',
                'filename' => $filename,
                'path' => $storagePath,
                'size' => $size,
                'duration' => $duration,
                'message' => 'Sauvegarde créée avec succès.',
            ]);

            $this->sendEmail($log);
        } catch (\Throwable $e) {
            $log->update([
                'status' => 'failed',
                'duration' => (int) $start->diffInSeconds(now()),
                'message' => $e->getMessage(),
            ]);

            Log::error('Backup failed', ['error' => $e->getMessage(), 'log_id' => $log->id]);
        }

        return $log;
    }

    /**
     * Exporte la base de données avec mysqldump.
     */
    private function backupDatabase(string $outputPath): void
    {
        $config = config('database.connections.mysql');
        $mysqldump = $this->resolveMysqldumpPath();

        $command = [
            $mysqldump,
            '--host='.($config['host'] ?? '127.0.0.1'),
            '--port='.($config['port'] ?? 3306),
            '--user='.($config['username'] ?? 'root'),
        ];

        if (! empty($config['password'])) {
            $command[] = '--password='.$config['password'];
        }

        $command[] = '--single-transaction';
        $command[] = '--routines';
        $command[] = $config['database'];

        $process = new Process($command, null, $this->buildProcessEnvironment());
        $process->setTimeout(300);
        $process->run();

        if (! $process->isSuccessful()) {
            throw new \RuntimeException('mysqldump a échoué : '.$process->getErrorOutput());
        }

        file_put_contents($outputPath, $process->getOutput());
    }

    /**
     * Construit l'environnement à passer aux processus fils.
     * Sur Windows, s'assure que SystemRoot et SystemDrive sont présents,
     * sans quoi mysqldump ne peut pas créer de socket TCP/IP.
     */
    private function buildProcessEnvironment(): array
    {
        $env = getenv() ?: [];

        if (PHP_OS_FAMILY === 'Windows') {
            $env['SystemRoot'] = $env['SystemRoot'] ?? 'C:\\Windows';
            $env['SystemDrive'] = $env['SystemDrive'] ?? 'C:';
        }

        return $env;
    }

    /**
     * Détermine le chemin de mysqldump à utiliser.
     * Essaye d'abord le chemin configuré, puis les chemins courants,
     * enfin la commande système 'mysqldump'.
     */
    private function resolveMysqldumpPath(): string
    {
        $customPath = Setting::getValue('backup_mysqldump_path', '');
        $candidates = array_filter([
            $customPath,
            'C:\\xampp\\mysql\\bin\\mysqldump.exe',
            'C:\\wamp64\\bin\\mysql\\mysqldump.exe',
            'C:\\wamp\\bin\\mysql\\mysqldump.exe',
            'C:\\laragon\\bin\\mysql\\mysqldump.exe',
            'C:\\Program Files\\MySQL\\MySQL Server 8.0\\bin\\mysqldump.exe',
            'C:\\Program Files\\MySQL\\MySQL Server 8.4\\bin\\mysqldump.exe',
            'C:\\Program Files\\MySQL\\MySQL Server 5.7\\bin\\mysqldump.exe',
            'C:\\Program Files\\MariaDB 10.4\\bin\\mysqldump.exe',
            'C:\\Program Files\\MariaDB 10.5\\bin\\mysqldump.exe',
            'C:\\Program Files\\MariaDB 10.6\\bin\\mysqldump.exe',
            'C:\\Program Files\\MariaDB 10.11\\bin\\mysqldump.exe',
            'mysqldump',
        ]);

        foreach ($candidates as $candidate) {
            if ($this->isValidMysqldump($candidate)) {
                return $candidate;
            }
        }

        throw new \RuntimeException('Impossible de trouver un exécutable mysqldump fonctionnel. Veuillez configurer le chemin dans Paramètres → Sauvegardes.');
    }

    /**
     * Vérifie si un chemin mysqldump est exécutable.
     */
    private function isValidMysqldump(string $path): bool
    {
        $process = new Process([$path, '--version'], null, $this->buildProcessEnvironment());
        $process->setTimeout(10);
        $process->run();

        return $process->isSuccessful() && str_contains($process->getOutput(), 'mysqldump');
    }

    /**
     * Copie les fichiers uploadés importants dans le dossier temporaire.
     */
    private function backupFiles(string $outputDir): void
    {
        mkdir($outputDir, 0755, true);
        $paths = [
            storage_path('app/private') => $outputDir.'/private',
            storage_path('app/public') => $outputDir.'/public',
        ];

        foreach ($paths as $source => $destination) {
            if (! is_dir($source)) {
                continue;
            }

            $this->copyDirectory($source, $destination);
        }
    }

    /**
     * Copie récursive d'un dossier.
     */
    private function copyDirectory(string $source, string $destination): void
    {
        mkdir($destination, 0755, true);

        $iterator = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($source, \RecursiveDirectoryIterator::SKIP_DOTS),
            \RecursiveIteratorIterator::SELF_FIRST
        );

        foreach ($iterator as $item) {
            $targetPath = $destination.DIRECTORY_SEPARATOR.$iterator->getSubPathName();

            if ($item->isDir()) {
                mkdir($targetPath, 0755, true);
            } else {
                copy($item->getPathname(), $targetPath);
            }
        }
    }

    /**
     * Crée une archive ZIP à partir du dossier temporaire.
     */
    private function createZip(string $tempDir, string $filename): string
    {
        $zipPath = storage_path('app/'.$filename);
        $zip = new \ZipArchive;

        if ($zip->open($zipPath, \ZipArchive::CREATE | \ZipArchive::OVERWRITE) !== true) {
            throw new \RuntimeException('Impossible de créer l\'archive ZIP.');
        }

        $zip->addFile($tempDir.'/database.sql', 'database.sql');

        if (is_dir($tempDir.'/files')) {
            $this->addDirectoryToZip($zip, $tempDir.'/files', 'files');
        }

        $zip->close();

        return $zipPath;
    }

    /**
     * Ajoute un dossier à une archive ZIP existante.
     */
    private function addDirectoryToZip(\ZipArchive $zip, string $sourceDir, string $zipDir): void
    {
        $iterator = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($sourceDir, \RecursiveDirectoryIterator::SKIP_DOTS),
            \RecursiveIteratorIterator::SELF_FIRST
        );

        foreach ($iterator as $item) {
            $relativePath = $zipDir.'/'.$iterator->getSubPathName();

            if ($item->isDir()) {
                $zip->addEmptyDir($relativePath);
            } else {
                $zip->addFile($item->getPathname(), $relativePath);
            }
        }
    }

    /**
     * Supprime les sauvegardes les plus anciennes selon le paramètre de conservation.
     */
    private function deleteOldBackups(): void
    {
        $keepCount = (int) Setting::getValue('backup_keep_count', 7);
        $files = collect(Storage::disk($this->disk)->files($this->backupPath))
            ->filter(fn (string $file) => str_ends_with($file, '.zip'))
            ->sortByDesc(fn (string $file) => Storage::disk($this->disk)->lastModified($file));

        if ($files->count() <= $keepCount) {
            return;
        }

        $files->slice($keepCount)->each(function (string $file): void {
            Storage::disk($this->disk)->delete($file);
        });
    }

    /**
     * Supprime le dossier temporaire de travail.
     */
    private function cleanupTemp(string $tempDir): void
    {
        $iterator = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($tempDir, \RecursiveDirectoryIterator::SKIP_DOTS),
            \RecursiveIteratorIterator::CHILD_FIRST
        );

        foreach ($iterator as $item) {
            if ($item->isDir()) {
                rmdir($item->getPathname());
            } else {
                unlink($item->getPathname());
            }
        }

        rmdir($tempDir);
    }

    /**
     * Génère un nom de fichier de sauvegarde.
     */
    private function generateFilename(): string
    {
        return 'backup-'.now()->format('Y-m-d-His').'-'.uniqid().'.zip';
    }

    /**
     * Envoie un email de notification après une sauvegarde.
     */
    private function sendEmail(BackupLog $log): void
    {
        $email = Setting::getValue('backup_email_notifications');

        if (empty($email)) {
            return;
        }

        try {
            Mail::raw(
                "Sauvegarde CRM Immobilier\n\n".
                "Statut : {$log->status}\n".
                "Fichier : {$log->filename}\n".
                "Taille : {$log->humanReadableSize()}\n".
                "Durée : {$log->duration} s\n".
                "Message : {$log->message}",
                function ($message) use ($email): void {
                    $message->to($email)
                        ->subject('Notification de sauvegarde CRM Immobilier');
                }
            );
        } catch (\Throwable $e) {
            Log::warning('Backup email notification failed', ['error' => $e->getMessage()]);
        }
    }

    /**
     * Retourne la liste des sauvegardes disponibles avec leurs logs associés.
     *
     * @return array<int, array{filename: string, path: string, size: int, size_human: string, created_at: ?Carbon, log: ?BackupLog}>
     */
    public function getBackups(): array
    {
        $files = collect(Storage::disk($this->disk)->files($this->backupPath))
            ->filter(fn (string $file) => str_ends_with($file, '.zip'))
            ->sortByDesc(fn (string $file) => Storage::disk($this->disk)->lastModified($file));

        $logs = BackupLog::whereIn('filename', $files->map(fn ($f) => basename($f))->toArray())
            ->get()
            ->keyBy('filename');

        return $files->map(function (string $file) use ($logs): array {
            $filename = basename($file);
            $log = $logs->get($filename);
            $size = Storage::disk($this->disk)->size($file);

            return [
                'filename' => $filename,
                'path' => $file,
                'size' => $size,
                'size_human' => $this->formatBytes($size),
                'created_at' => $log?->created_at,
                'log' => $log,
            ];
        })->values()->toArray();
    }

    /**
     * Supprime une sauvegarde et son log associé.
     */
    public function delete(string $filename): bool
    {
        $path = $this->backupPath.'/'.$filename;

        if (! Storage::disk($this->disk)->exists($path)) {
            return false;
        }

        Storage::disk($this->disk)->delete($path);
        BackupLog::where('filename', $filename)->delete();

        return true;
    }

    /**
     * Formate une taille en bytes en lecture humaine.
     */
    private function formatBytes(int $bytes): string
    {
        if ($bytes >= 1073741824) {
            return number_format($bytes / 1073741824, 2).' Go';
        }

        if ($bytes >= 1048576) {
            return number_format($bytes / 1048576, 2).' Mo';
        }

        if ($bytes >= 1024) {
            return number_format($bytes / 1024, 2).' Ko';
        }

        return $bytes.' octets';
    }
}
