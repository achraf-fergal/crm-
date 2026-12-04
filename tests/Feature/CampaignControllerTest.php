<?php

namespace Tests\Feature;

use App\Models\Campaign;
use App\Models\Client;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CampaignControllerTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->artisan('migrate');
        $this->seed(RolePermissionSeeder::class);
    }

    protected function adminUser(): User
    {
        $user = User::factory()->create();
        $user->assignRole('Administrateur');

        return $user;
    }

    public function test_admin_can_list_campaigns(): void
    {
        $user = $this->adminUser();

        Campaign::factory()->count(3)->create();

        $response = $this->actingAs($user)
            ->get(route('campaigns.index'));

        $response->assertOk();
        $response->assertViewIs('campaigns.index');
    }

    public function test_admin_can_create_campaign(): void
    {
        $user = $this->adminUser();

        $response = $this->actingAs($user)
            ->post(route('campaigns.store'), [
                'name' => 'Résidence Atlas - Été 2026',
                'type' => 'advertising',
                'channel' => 'facebook',
                'budget' => 20000,
                'start_date' => '2026-08-01',
                'end_date' => '2026-08-31',
                'status' => 'active',
                'target_audience' => 'Prospects intéressés par les appartements',
                'landing_url' => 'https://example.com/campagne',
            ]);

        $response->assertRedirect(route('campaigns.index'));
        $this->assertDatabaseHas('campaigns', [
            'name' => 'Résidence Atlas - Été 2026',
            'status' => 'active',
        ]);
    }

    public function test_admin_can_update_campaign(): void
    {
        $user = $this->adminUser();
        $campaign = Campaign::factory()->create();

        $response = $this->actingAs($user)
            ->put(route('campaigns.update', $campaign), [
                'name' => 'Campagne modifiée',
                'type' => $campaign->type,
                'channel' => $campaign->channel,
                'budget' => $campaign->budget,
                'status' => 'completed',
            ]);

        $response->assertRedirect(route('campaigns.index'));
        $this->assertDatabaseHas('campaigns', [
            'id' => $campaign->id,
            'name' => 'Campagne modifiée',
            'status' => 'completed',
        ]);
    }

    public function test_admin_can_delete_campaign_without_clients(): void
    {
        $user = $this->adminUser();
        $campaign = Campaign::factory()->create();

        $response = $this->actingAs($user)
            ->delete(route('campaigns.destroy', $campaign));

        $response->assertRedirect(route('campaigns.index'));
        $this->assertDatabaseMissing('campaigns', ['id' => $campaign->id]);
    }

    public function test_cannot_delete_campaign_with_clients(): void
    {
        $user = $this->adminUser();
        $campaign = Campaign::factory()->create();
        Client::factory()->create(['campaign_id' => $campaign->id]);

        $response = $this->actingAs($user)
            ->delete(route('campaigns.destroy', $campaign));

        $response->assertRedirect(route('campaigns.index'));
        $this->assertDatabaseHas('campaigns', ['id' => $campaign->id]);
    }

    public function test_user_without_permission_cannot_access_campaigns(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)
            ->get(route('campaigns.index'));

        $response->assertForbidden();
    }
}
