<?php

namespace Tests\Feature\Chatbot;

use App\Console\Scheduling\RagSynchronizationSchedule;
use Illuminate\Console\Scheduling\Schedule;
use Tests\TestCase;

class RagSynchronizationScheduleTest extends TestCase
{
    public function test_automatic_rag_jobs_are_opt_in(): void
    {
        config(['chatbot-rag.automatic_sync.enabled' => false]);
        $schedule = new Schedule;

        RagSynchronizationSchedule::register($schedule);

        $this->assertSame([], $schedule->events());
    }

    public function test_opted_in_jobs_use_bounded_commands_and_overlap_guards(): void
    {
        config(['chatbot-rag.automatic_sync.enabled' => true]);
        $schedule = new Schedule;

        RagSynchronizationSchedule::register($schedule);

        $events = collect($schedule->events());
        $sync = $events->first(fn ($event): bool => str_contains($event->command, 'chatbot:rag:sync --limit=0 --chunk=100 --full-scan'));
        $embed = $events->first(fn ($event): bool => str_contains($event->command, 'chatbot:rag:embed --limit=100 --batch-size=10'));

        $this->assertNotNull($sync);
        $this->assertNotNull($embed);
        $this->assertSame('0 * * * *', $sync->expression);
        $this->assertSame('*/5 * * * *', $embed->expression);
        $this->assertTrue($sync->withoutOverlapping);
        $this->assertTrue($embed->withoutOverlapping);
    }
}
