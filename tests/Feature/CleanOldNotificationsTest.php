<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Str;
use Tests\TestCase;

class CleanOldNotificationsTest extends TestCase
{
    use RefreshDatabase;

    public function test_command_deletes_only_read_notifications_older_than_threshold(): void
    {
        $user = User::factory()->create();

        $oldRead = DatabaseNotification::create([
            'id' => (string) Str::uuid(),
            'type' => 'App\Notifications\TransactionStatusChanged',
            'notifiable_type' => User::class,
            'notifiable_id' => $user->id,
            'data' => ['message' => 'old read'],
            'read_at' => now()->subDays(31),
            'created_at' => now()->subDays(35),
        ]);

        $recentRead = DatabaseNotification::create([
            'id' => (string) Str::uuid(),
            'type' => 'App\Notifications\TransactionStatusChanged',
            'notifiable_type' => User::class,
            'notifiable_id' => $user->id,
            'data' => ['message' => 'recent read'],
            'read_at' => now()->subDays(5),
            'created_at' => now()->subDays(10),
        ]);

        $oldUnread = DatabaseNotification::create([
            'id' => (string) Str::uuid(),
            'type' => 'App\Notifications\TransactionStatusChanged',
            'notifiable_type' => User::class,
            'notifiable_id' => $user->id,
            'data' => ['message' => 'old unread'],
            'read_at' => null,
            'created_at' => now()->subDays(40),
        ]);

        $this->artisan('notifications:clean-old')
            ->assertSuccessful()
            ->expectsOutputToContain('1 notification(s) lue(s) de plus de 30 jour(s) supprimée(s).');

        $this->assertDatabaseMissing('notifications', ['id' => $oldRead->id]);
        $this->assertDatabaseHas('notifications', ['id' => $recentRead->id]);
        $this->assertDatabaseHas('notifications', ['id' => $oldUnread->id]);
    }

    public function test_command_accepts_custom_days_option(): void
    {
        $user = User::factory()->create();

        $read = DatabaseNotification::create([
            'id' => (string) Str::uuid(),
            'type' => 'App\Notifications\TransactionStatusChanged',
            'notifiable_type' => User::class,
            'notifiable_id' => $user->id,
            'data' => ['message' => 'read'],
            'read_at' => now()->subDays(10),
            'created_at' => now()->subDays(15),
        ]);

        $this->artisan('notifications:clean-old', ['--days' => 5])
            ->assertSuccessful();

        $this->assertDatabaseMissing('notifications', ['id' => $read->id]);
    }

    public function test_command_rejects_invalid_days_option(): void
    {
        $this->artisan('notifications:clean-old', ['--days' => 0])
            ->assertFailed()
            ->expectsOutput('Le nombre de jours doit être supérieur ou égal à 1.');
    }
}
