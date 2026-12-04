<?php

namespace Tests\Feature\Api;

use App\Models\Campaign;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class CampaignControllerTest extends TestCase
{
    use RefreshDatabase;

    private function apiUser(): array
    {
        $role = Role::findOrCreate('Super Administrateur', 'web');
        $role->syncPermissions(Permission::all());

        $user = User::factory()->create([
            'name' => 'Super Administrateur',
            'email' => 'super.admin@example.com',
            'password' => Hash::make('password'),
        ]);

        $user->assignRole($role);

        $token = $user->createToken('crm-api')->plainTextToken;

        return ['Authorization' => "Bearer {$token}"];
    }

    public function test_can_list_campaigns(): void
    {
        Campaign::factory()->count(3)->create();

        $response = $this->withHeaders($this->apiUser())
            ->getJson('/api/campaigns');

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonStructure([
                'success',
                'data' => [
                    '*' => [
                        'id',
                        'reference',
                        'name',
                        'type',
                        'type_label',
                        'channel',
                        'channel_label',
                        'budget',
                        'status',
                        'status_label',
                        'created_at',
                        'updated_at',
                    ],
                ],
                'meta' => [
                    'current_page',
                    'last_page',
                    'per_page',
                    'total',
                ],
            ])
            ->assertJsonPath('meta.total', 3);
    }

    public function test_can_search_campaigns(): void
    {
        Campaign::factory()->create(['name' => 'Campagne Atlas']);
        Campaign::factory()->create(['name' => 'Campagne Riviera']);

        $response = $this->withHeaders($this->apiUser())
            ->getJson('/api/campaigns?search=Atlas');

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('meta.total', 1);
    }

    public function test_can_filter_campaigns_by_status(): void
    {
        Campaign::factory()->create(['status' => 'active']);
        Campaign::factory()->create(['status' => 'draft']);

        $response = $this->withHeaders($this->apiUser())
            ->getJson('/api/campaigns?status=active');

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('meta.total', 1);
    }

    public function test_can_show_campaign(): void
    {
        $campaign = Campaign::factory()->create();

        $response = $this->withHeaders($this->apiUser())
            ->getJson("/api/campaigns/{$campaign->id}");

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.id', $campaign->id)
            ->assertJsonPath('data.reference', $campaign->reference);
    }

    public function test_guest_cannot_access_campaigns(): void
    {
        $response = $this->getJson('/api/campaigns');

        $response->assertUnauthorized();
    }
}
