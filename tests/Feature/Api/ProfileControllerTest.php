<?php

namespace Tests\Feature\Api;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ProfileControllerTest extends TestCase
{
    use RefreshDatabase;

    private function apiToken(User $user): string
    {
        return $user->createToken('crm-api')->plainTextToken;
    }

    public function test_user_can_view_profile(): void
    {
        $user = User::factory()->create();

        $response = $this->withHeader('Authorization', "Bearer {$this->apiToken($user)}")
            ->getJson('/api/profile');

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.user.email', $user->email)
            ->assertJsonStructure([
                'data' => [
                    'user',
                    'stats' => ['total', 'active', 'failed_logins'],
                ],
            ]);
    }

    public function test_guest_cannot_view_profile(): void
    {
        $response = $this->getJson('/api/profile');

        $response->assertUnauthorized();
    }

    public function test_user_can_update_profile(): void
    {
        $user = User::factory()->create([
            'name' => 'Ancien nom',
            'email' => 'ancien@example.com',
        ]);

        $response = $this->withHeader('Authorization', "Bearer {$this->apiToken($user)}")
            ->postJson('/api/profile', [
                'name' => 'Nouveau nom',
                'email' => 'nouveau@example.com',
            ]);

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.name', 'Nouveau nom')
            ->assertJsonPath('data.email', 'nouveau@example.com');

        $user->refresh();

        $this->assertSame('Nouveau nom', $user->name);
        $this->assertSame('nouveau@example.com', $user->email);
        $this->assertNull($user->email_verified_at);

        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $user->id,
            'action' => AuditLog::PROFILE_UPDATED,
        ]);
    }

    public function test_user_can_upload_avatar(): void
    {
        if (! extension_loaded('gd')) {
            $this->markTestSkipped('L\'extension GD n\'est pas installée.');
        }

        Storage::fake('public');

        $user = User::factory()->create();
        $file = UploadedFile::fake()->image('avatar.jpg');

        $response = $this->withHeader('Authorization', "Bearer {$this->apiToken($user)}")
            ->postJson('/api/profile', [
                'name' => $user->name,
                'email' => $user->email,
                'avatar' => $file,
            ]);

        $response->assertOk()
            ->assertJsonPath('success', true);

        $user->refresh();

        Storage::disk('public')->assertExists($user->avatar);
    }

    public function test_user_can_update_password(): void
    {
        $user = User::factory()->create([
            'password' => Hash::make('old-password'),
        ]);

        $response = $this->withHeader('Authorization', "Bearer {$this->apiToken($user)}")
            ->putJson('/api/profile/password', [
                'current_password' => 'old-password',
                'password' => 'new-password',
                'password_confirmation' => 'new-password',
            ]);

        $response->assertOk()
            ->assertJsonPath('success', true);

        $user->refresh();

        $this->assertTrue(Hash::check('new-password', $user->password));

        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $user->id,
            'action' => AuditLog::PASSWORD_CHANGED,
        ]);
    }

    public function test_user_cannot_update_password_with_wrong_current_password(): void
    {
        $user = User::factory()->create([
            'password' => Hash::make('old-password'),
        ]);

        $response = $this->withHeader('Authorization', "Bearer {$this->apiToken($user)}")
            ->putJson('/api/profile/password', [
                'current_password' => 'wrong-password',
                'password' => 'new-password',
                'password_confirmation' => 'new-password',
            ]);

        $response->assertUnprocessable()
            ->assertJsonValidationErrors(['current_password']);
    }

    public function test_user_can_delete_account(): void
    {
        $user = User::factory()->create([
            'password' => Hash::make('password'),
        ]);

        $response = $this->withHeader('Authorization', "Bearer {$this->apiToken($user)}")
            ->deleteJson('/api/profile', [
                'password' => 'password',
            ]);

        $response->assertOk()
            ->assertJsonPath('success', true);

        $this->assertDatabaseMissing('users', [
            'id' => $user->id,
        ]);

        $this->assertDatabaseHas('audit_logs', [
            'email' => $user->email,
            'action' => AuditLog::ACCOUNT_DELETED,
        ]);
    }

    public function test_user_cannot_delete_account_with_wrong_password(): void
    {
        $user = User::factory()->create([
            'password' => Hash::make('password'),
        ]);

        $response = $this->withHeader('Authorization', "Bearer {$this->apiToken($user)}")
            ->deleteJson('/api/profile', [
                'password' => 'wrong-password',
            ]);

        $response->assertUnprocessable()
            ->assertJsonValidationErrors(['password']);

        $this->assertDatabaseHas('users', [
            'id' => $user->id,
        ]);
    }
}
