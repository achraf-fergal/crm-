<?php

namespace App\Console\Commands;

use App\Services\BackupService;
use Illuminate\Console\Command;

class BackupRun extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'backup:run
                            {--manual : Indique que la sauvegarde est lancée manuellement}
                            {--notify-email= : Email de notification (override du setting)}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Lance une sauvegarde de la base de données et des fichiers';

    /**
     * Execute the console command.
     */
    public function handle(BackupService $backupService): int
    {
        $type = $this->option('manual') ? 'manual' : 'auto';

        $this->info('Démarrage de la sauvegarde...');

        $log = $backupService->run($type);

        if ($log->status === 'success') {
            $this->info("Sauvegarde réussie : {$log->filename} ({$log->humanReadableSize()}) en {$log->duration}s");

            return self::SUCCESS;
        }

        $this->error("Sauvegarde échouée : {$log->message}");

        return self::FAILURE;
    }
}
