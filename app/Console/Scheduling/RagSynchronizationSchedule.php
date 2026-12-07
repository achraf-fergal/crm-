<?php

namespace App\Console\Scheduling;

use Illuminate\Console\Scheduling\Schedule;

class RagSynchronizationSchedule
{
    public static function register(Schedule $schedule): void
    {
        if (! config('chatbot-rag.automatic_sync.enabled', false)) {
            return;
        }

        $schedule->command('chatbot:rag:sync --limit=0 --chunk=100 --full-scan')
            ->hourly()
            ->withoutOverlapping();

        $schedule->command('chatbot:rag:embed --limit=100 --batch-size=10')
            ->everyFiveMinutes()
            ->withoutOverlapping();
    }
}
