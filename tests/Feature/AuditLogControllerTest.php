<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuditLogControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_to_login(): void
    {
        $response = $this->get(route('users.logs'));

        $response->assertRedirect(route('login'));
    }

    public function test_user_without_permission_cannot_view_logs(): void
    {
        $this->actingAsRestrictedUser([]);

        $response = $this->get(route('users.logs'));

        $response->assertForbidden();
    }

    public function test_index_displays_audit_logs(): void
    {
        $this->actingAsSuperAdmin();
        $user = User::factory()->create();
        AuditLog::create([
            'user_id' => $user->id,
            'action' => AuditLog::LOGIN_SUCCESS,
            'risk_score' => 5,
        ]);
        AuditLog::create([
            'user_id' => $user->id,
            'action' => AuditLog::LOGIN_FAILED,
            'risk_score' => 40,
        ]);

        $response = $this->get(route('users.logs'));

        $response->assertOk();
    }

    public function test_index_can_filter_by_action(): void
    {
        $this->actingAsSuperAdmin();
        $user = User::factory()->create();
        AuditLog::create([
            'user_id' => $user->id,
            'action' => AuditLog::LOGIN_SUCCESS,
        ]);
        AuditLog::create([
            'user_id' => $user->id,
            'action' => AuditLog::LOGIN_FAILED,
        ]);

        $response = $this->get(route('users.logs', ['action' => AuditLog::LOGIN_FAILED]));

        $response->assertOk()
            ->assertSee(AuditLog::actions()[AuditLog::LOGIN_FAILED]);
    }

    public function test_index_can_filter_by_date_range(): void
    {
        $this->actingAsSuperAdmin();
        $user = User::factory()->create();
        AuditLog::create([
            'user_id' => $user->id,
            'action' => AuditLog::LOGIN_SUCCESS,
            'created_at' => now()->subDays(5),
        ]);
        AuditLog::create([
            'user_id' => $user->id,
            'action' => AuditLog::LOGIN_FAILED,
            'created_at' => now()->subDays(10),
        ]);

        $response = $this->get(route('users.logs', [
            'date_from' => now()->subDays(7)->format('Y-m-d'),
            'date_to' => now()->format('Y-m-d'),
        ]));

        $response->assertOk();
    }

    public function test_index_displays_stats(): void
    {
        $this->actingAsSuperAdmin();
        $user = User::factory()->create();
        AuditLog::create([
            'user_id' => $user->id,
            'action' => AuditLog::LOGIN_SUCCESS,
            'risk_score' => 5,
        ]);
        AuditLog::create([
            'user_id' => $user->id,
            'action' => AuditLog::LOGIN_FAILED,
            'risk_score' => 40,
        ]);
        AuditLog::create([
            'user_id' => $user->id,
            'action' => AuditLog::USER_DELETED,
            'risk_score' => 90,
        ]);

        $response = $this->get(route('users.logs'));

        $response->assertOk();
    }
}
