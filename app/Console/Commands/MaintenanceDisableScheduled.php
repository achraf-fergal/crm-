<?php

namespace App\Console\Commands;

use App\Models\Setting;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Artisan;

class MaintenanceDisableScheduled extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'maintenance:disable-scheduled';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Désactive le mode maintenance si l\'heure de fin programmée est atteinte';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $endTime = Setting::getValue('maintenance_end_time');

        if (empty($endTime)) {
            $this->info('Aucune heure de fin de maintenance programmée.');

            return self::SUCCESS;
        }

        try {
            $end = Carbon::parse($endTime);
        } catch (\Throwable $e) {
            $this->error('Heure de fin de maintenance invalide : '.$endTime);

            return self::FAILURE;
        }

        if ($end->isFuture()) {
            $this->info('La maintenance est programmée jusqu\'au '.$end->format('d/m/Y H:i').'. Aucune action.');

            return self::SUCCESS;
        }

        if (! Setting::getValue('maintenance_mode', false)) {
            $this->info('Le mode maintenance est déjà désactivé.');

            return self::SUCCESS;
        }

        Setting::setValue('maintenance_mode', '0', [
            'type' => 'boolean',
            'group' => 'maintenance',
            'label' => 'Mode maintenance',
        ]);

        Artisan::call('up');

        $this->info('Mode maintenance désactivé automatiquement à l\'heure programmée.');

        return self::SUCCESS;
    }
}
