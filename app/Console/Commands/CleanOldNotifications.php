<?php

namespace App\Console\Commands;

use App\Models\Setting;
use Illuminate\Console\Command;
use Illuminate\Notifications\DatabaseNotification;

class CleanOldNotifications extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'notifications:clean-old
                            {--days= : Nombre de jours après lesquels une notification lue est supprimée (override du setting)}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Supprime les notifications lues de plus de X jours';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $daysOption = $this->option('days');
        $days = is_null($daysOption) ? (int) Setting::getValue('clean_read_notifications_after_days', 30) : (int) $daysOption;

        if ($days < 1) {
            $this->error('Le nombre de jours doit être supérieur ou égal à 1.');

            return self::FAILURE;
        }

        $threshold = now()->subDays($days);

        $count = DatabaseNotification::whereNotNull('read_at')
            ->where('read_at', '<', $threshold)
            ->delete();

        $this->info("{$count} notification(s) lue(s) de plus de {$days} jour(s) supprimée(s).");

        return self::SUCCESS;
    }
}
