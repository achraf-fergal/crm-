<?php

namespace Tests\Feature\Api;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class NotificationControllerTest extends TestCase
{
    use RefreshDatabase;

    private function apiUser(): array
    {
        $role = Role::findOrCreate('Super Administrateur', 'web');

        $user = User::factory()->create([
            'password' => Hash::make('password'),
        ]);
        $user->assignRole($role);

        $token = $user->createToken('crm-api')->plainTextToken;

        return [
            'user' => $user,
            'token' => $token,
            'header' => ['Authorization' => "Bearer {$token}"],
        ];
    }

    private function sendTestNotification(User $user): string
    {
        $notification = new class extends Notification
        {
            public function via(object $notifiable): array
            {
                return ['database'];
            }

            public function toDatabase(object $notifiable): array
            {
                return [
                    'title' => 'Notification de test',
                    'body' => 'Ceci est une notification de test.',
                ];
            }
        };

        $user->notify($notification);

        return $user->notifications()->latest('id')->first()->id;
    }

    public function test_index_returns_paginated_notifications(): void
    {
        $auth = $this->apiUser();

        $this->sendTestNotification($auth['user']);
        $this->sendTestNotification($auth['user']);

        $response = $this->withHeaders($auth['header'])
            ->getJson(route('api.notifications.index'));

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonStructure([
                'success',
                'data' => [
                    '*' => [
                        'id',
                        'type',
                        'data',
                        'read_at',
                        'created_at',
                    ],
                ],
                'meta' => [
                    'current_page',
                    'last_page',
                    'per_page',
                    'total',
                ],
            ])
            ->assertJsonPath('meta.total', 2);
    }

    public function test_unread_count_returns_unread_notifications(): void
    {
        $auth = $this->apiUser();

        $this->sendTestNotification($auth['user']);
        $this->sendTestNotification($auth['user']);
        $auth['user']->notifications()->first()->markAsRead();

        $response = $this->withHeaders($auth['header'])
            ->getJson(route('api.notifications.unread-count'));

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonStructure([
                'success',
                'data' => [
                    'unread_count',
                ],
            ])
            ->assertJsonPath('data.unread_count', 1);
    }

    public function test_mark_as_read_marks_single_notification(): void
    {
        $auth = $this->apiUser();
        $notificationId = $this->sendTestNotification($auth['user']);

        $this->assertDatabaseHas('notifications', [
            'id' => $notificationId,
            'read_at' => null,
        ]);

        $response = $this->withHeaders($auth['header'])
            ->postJson(route('api.notifications.mark-as-read', $notificationId));

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('message', 'Notification marquée comme lue.')
            ->assertJsonStructure([
                'success',
                'message',
            ]);

        $this->assertDatabaseMissing('notifications', [
            'id' => $notificationId,
            'read_at' => null,
        ]);
    }

    public function test_mark_all_as_read_marks_all_notifications(): void
    {
        $auth = $this->apiUser();

        $id1 = $this->sendTestNotification($auth['user']);
        $id2 = $this->sendTestNotification($auth['user']);

        $this->assertDatabaseHas('notifications', [
            'id' => $id1,
            'read_at' => null,
        ]);
        $this->assertDatabaseHas('notifications', [
            'id' => $id2,
            'read_at' => null,
        ]);

        $response = $this->withHeaders($auth['header'])
            ->postJson(route('api.notifications.mark-all-as-read'));

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('message', 'Toutes les notifications ont été marquées comme lues.')
            ->assertJsonStructure([
                'success',
                'message',
            ]);

        $this->assertDatabaseMissing('notifications', [
            'id' => $id1,
            'read_at' => null,
        ]);
        $this->assertDatabaseMissing('notifications', [
            'id' => $id2,
            'read_at' => null,
        ]);
    }
}
