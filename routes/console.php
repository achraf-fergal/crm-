<?php

use App\Console\Scheduling\RagSynchronizationSchedule;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');
Schedule::command('appointments:send-reminders')->everyFifteenMinutes();
Schedule::command('visit-reports:send-follow-up-reminders')->dailyAt('08:00');
Schedule::command('notifications:clean-old')->dailyAt('02:00');
Schedule::command('backup:run')->dailyAt('02:30');
Schedule::command('maintenance:disable-scheduled')->everyMinute();
Schedule::command('property-attributes:prune-review-context')->dailyAt('02:15');
RagSynchronizationSchedule::register(Schedule::getFacadeRoot());
