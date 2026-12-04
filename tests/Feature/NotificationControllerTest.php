<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NotificationControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_to_login_on_mark_as_read(): void
    {
        $response = $this->post(route('notifications.read', 1));

        $response->assertRedirect(route('login'));
    }

    public function test_mark_as_read_redirects_to_notification_url(): void
    {
        $user = $this->actingAsSuperAdmin();
        $notification = $user->notifications()->create([
            'id' => 'notification-id-1',
            'type' => 'App\Notifications\TestNotification',
            'data' => ['url' => route('dashboard'), 'message' => 'Test'],
            'read_at' => null,
        ]);

        $response = $this->post(route('notifications.read', $notification->id));

        $response->assertRedirect(route('dashboard'));
        $this->assertNotNull($notification->fresh()->read_at);
    }

    public function test_mark_as_read_redirects_to_dashboard_when_no_url(): void
    {
        $user = $this->actingAsSuperAdmin();
        $notification = $user->notifications()->create([
            'id' => 'notification-id-2',
            'type' => 'App\Notifications\TestNotification',
            'data' => ['message' => 'Test'],
            'read_at' => null,
        ]);

        $response = $this->post(route('notifications.read', $notification->id));

        $response->assertRedirect(route('dashboard'));
        $this->assertNotNull($notification->fresh()->read_at);
    }

    public function test_mark_all_as_read_marks_unread_notifications(): void
    {
        $user = $this->actingAsSuperAdmin();
        $user->notifications()->create([
            'id' => 'notification-id-3',
            'type' => 'App\Notifications\TestNotification',
            'data' => ['message' => 'Test 1'],
            'read_at' => null,
        ]);
        $user->notifications()->create([
            'id' => 'notification-id-4',
            'type' => 'App\Notifications\TestNotification',
            'data' => ['message' => 'Test 2'],
            'read_at' => null,
        ]);

        $response = $this->post(route('notifications.read-all'));

        $response->assertRedirect();
        $this->assertSame(0, $user->notifications()->whereNull('read_at')->count());
    }
}
