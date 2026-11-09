<?php

namespace Tests\Feature;

use App\Models\Appointment;
use App\Models\Campaign;
use App\Models\Client;
use App\Models\Transaction;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MarketingStatisticsControllerTest extends TestCase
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

    public function test_admin_can_view_marketing_statistics_page(): void
    {
        $user = $this->adminUser();

        $response = $this->actingAs($user)
            ->get(route('marketing.statistics'));

        $response->assertOk();
        $response->assertViewIs('marketing.statistics');
    }

    public function test_statistics_calculate_kpis_correctly(): void
    {
        $user = $this->adminUser();

        $campaign = Campaign::factory()->create([
            'budget' => 10000,
            'status' => 'active',
        ]);

        $client = Client::factory()->create([
            'campaign_id' => $campaign->id,
            'status' => 'prospect',
        ]);

        Appointment::factory()->create(['client_id' => $client->id]);
        Transaction::factory()->create([
            'client_id' => $client->id,
            'status' => 'vendu',
        ]);

        $response = $this->actingAs($user)
            ->get(route('marketing.statistics'));

        $response->assertOk();
        $response->assertViewHas('activeCampaigns', 1);
        $response->assertViewHas('totalBudget', 10000.0);
        $response->assertViewHas('totalProspects', 1);
        $response->assertViewHas('totalVisits', 1);
        $response->assertViewHas('totalTransactions', 1);
        $response->assertViewHas('totalSales', 1);
        $response->assertViewHas('conversionRate', 100.0);
        $response->assertViewHas('costPerProspect', 10000.0);
        $response->assertViewHas('costPerSale', 10000.0);
    }

    public function test_user_without_permission_cannot_view_statistics(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)
            ->get(route('marketing.statistics'));

        $response->assertForbidden();
    }

    public function test_api_returns_marketing_statistics_json(): void
    {
        $user = $this->adminUser();

        Campaign::factory()->create([
            'budget' => 5000,
            'status' => 'active',
        ]);

        $response = $this->actingAs($user)
            ->getJson('/api/marketing/statistics');

        $response->assertOk();
        $response->assertJsonPath('success', true);
        $response->assertJsonPath('data.active_campaigns', 1);
        $response->assertJsonPath('data.total_budget', 5000);
    }
}
