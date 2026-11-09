<?php

namespace Tests\Feature;

use App\Models\Setting;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SettingControllerTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->cleanupDownFile();

        $this->seed(RolePermissionSeeder::class);
        $this->user = User::factory()->create();
        $this->user->assignRole('Super Administrateur');
    }

    protected function tearDown(): void
    {
        $this->cleanupDownFile();

        parent::tearDown();
    }

    private function cleanupDownFile(): void
    {
        $downPath = storage_path('framework/down');
        if (file_exists($downPath)) {
            @unlink($downPath);
        }
    }

    public function test_settings_page_is_accessible(): void
    {
        $response = $this->actingAs($this->user)->get(route('settings.index'));

        $response->assertOk();
        $response->assertViewIs('settings.index');
    }

    public function test_settings_page_requires_authentication(): void
    {
        $response = $this->get(route('settings.index'));

        $response->assertRedirect(route('login'));
    }

    public function test_default_settings_are_created_on_first_visit(): void
    {
        $this->assertDatabaseCount('settings', 0);

        $this->actingAs($this->user)->get(route('settings.index'));

        $this->assertDatabaseHas('settings', [
            'key' => 'site_name',
            'group' => 'general',
        ]);

        $this->assertDatabaseHas('settings', [
            'key' => 'currency',
            'group' => 'regional',
        ]);
    }

    public function test_settings_can_be_updated(): void
    {
        $this->actingAs($this->user)->get(route('settings.index'));

        $response = $this->actingAs($this->user)->put(route('settings.update'), [
            'settings' => [
                'site_name' => 'Agence Test',
                'site_phone' => '0123456789',
                'currency' => 'MAD',
                'theme_mode' => 'dark',
            ],
        ]);

        $response->assertRedirect(route('settings.index'));
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('settings', [
            'key' => 'site_name',
            'value' => 'Agence Test',
        ]);

        $this->assertDatabaseHas('settings', [
            'key' => 'theme_mode',
            'value' => 'dark',
        ]);

        $this->assertEquals('Agence Test', setting('site_name'));
        $this->assertEquals('dark', setting('theme_mode'));
    }

    public function test_logo_can_be_uploaded(): void
    {
        Storage::fake('public');

        $this->actingAs($this->user)->get(route('settings.index'));

        $tmpPath = tempnam(sys_get_temp_dir(), 'logo');
        file_put_contents($tmpPath, 'fake-image-content');

        $file = new UploadedFile(
            $tmpPath,
            'logo.png',
            'image/png',
            null,
            true
        );

        $response = $this->actingAs($this->user)->put(route('settings.update'), [
            'settings' => [
                'site_name' => 'Agence Test',
                'site_logo' => $file,
            ],
        ]);

        $response->assertRedirect(route('settings.index'));

        $setting = Setting::where('key', 'site_logo')->first();
        $this->assertNotNull($setting);
        Storage::disk('public')->assertExists($setting->value);

        @unlink($tmpPath);
    }

    public function test_maintenance_settings_are_saved_when_enabled(): void
    {
        $this->actingAs($this->user)->get(route('settings.index'));

        $response = $this->actingAs($this->user)->post(route('settings.maintenance.enable'), [
            'settings' => [
                'maintenance_message' => 'Maintenance de test',
                'maintenance_allowed_ips' => "127.0.0.1\n192.168.1.1",
                'maintenance_end_time' => now()->addHour()->toDateTimeString(),
            ],
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');
        $this->assertDatabaseHas('settings', [
            'key' => 'maintenance_mode',
            'value' => '1',
        ]);
        $this->assertDatabaseHas('settings', [
            'key' => 'maintenance_message',
            'value' => 'Maintenance de test',
        ]);
        $this->assertDatabaseHas('settings', [
            'key' => 'maintenance_allowed_ips',
            'value' => "127.0.0.1\n192.168.1.1",
        ]);
    }

    public function test_maintenance_can_be_disabled(): void
    {
        Setting::setValue('maintenance_mode', '1', [
            'type' => 'boolean',
            'group' => 'maintenance',
            'label' => 'Mode maintenance',
        ]);

        $response = $this->actingAs($this->user)->post(route('settings.maintenance.disable'));

        $response->assertRedirect();
        $response->assertSessionHas('success');
        $this->assertDatabaseHas('settings', [
            'key' => 'maintenance_mode',
            'value' => '0',
        ]);
    }

    public function test_user_without_maintenance_manage_permission_cannot_toggle_maintenance(): void
    {
        $user = User::factory()->create();
        $user->assignRole('Commercial');

        $this->actingAs($user)->post(route('settings.maintenance.enable'))
            ->assertForbidden();

        $this->actingAs($user)->post(route('settings.maintenance.disable'))
            ->assertForbidden();
    }
}
