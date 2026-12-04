<?php

namespace Tests\Feature\Api;

use App\Models\Property;
use App\Models\PropertyStatus;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MaquettePropertyLookupTest extends TestCase
{
    use RefreshDatabase;

    private function apiHeaders(): array
    {
        $user = $this->actingAsSuperAdmin(['status' => true]);

        return ['Authorization' => 'Bearer '.$user->createToken('maquette-test')->plainTextToken];
    }

    public function test_maquette_can_retrieve_a_property_by_its_code_bien(): void
    {
        $headers = $this->apiHeaders();
        $status = PropertyStatus::factory()->sold()->create();
        $property = Property::factory()->create([
            'reference' => 'APT-001',
            'property_status_id' => $status->id,
        ]);

        $this->withHeaders($headers)
            ->getJson(route('api.maquette.properties.show-by-codebien', 'APT-001'))
            ->assertOk()
            ->assertExactJson([
                'success' => true,
                'data' => [
                    'CodeBien' => $property->reference,
                    'status' => [
                        'code' => 'sold',
                        'name' => $status->name,
                        'color' => $status->color,
                    ],
                    'updated_at' => $property->updated_at?->toIso8601String(),
                ],
            ]);
    }

    public function test_reserved_and_sold_properties_are_both_returned(): void
    {
        $headers = $this->apiHeaders();

        foreach (['reserved', 'sold'] as $statusCode) {
            $status = PropertyStatus::factory()->create([
                'code' => $statusCode,
                'name' => ucfirst($statusCode),
            ]);
            $property = Property::factory()->create([
                'reference' => 'APT-'.strtoupper($statusCode),
                'property_status_id' => $status->id,
            ]);

            $this->withHeaders($headers)
                ->getJson(route('api.maquette.properties.show-by-codebien', $property->reference))
                ->assertOk()
                ->assertJsonPath('data.CodeBien', $property->reference)
                ->assertJsonPath('data.status.code', $statusCode);
        }
    }

    public function test_endpoint_returns_the_current_database_status_on_each_request(): void
    {
        $headers = $this->apiHeaders();
        $oldStatus = PropertyStatus::factory()->available()->create();
        $newStatus = PropertyStatus::factory()->reserved()->create();
        $property = Property::factory()->create([
            'reference' => 'APT-LATEST',
            'property_status_id' => $oldStatus->id,
        ]);

        $this->withHeaders($headers)
            ->getJson(route('api.maquette.properties.show-by-codebien', $property->reference))
            ->assertJsonPath('data.status.code', 'available');

        $property->update(['property_status_id' => $newStatus->id]);

        $this->withHeaders($headers)
            ->getJson(route('api.maquette.properties.show-by-codebien', $property->reference))
            ->assertOk()
            ->assertJsonPath('data.status.code', 'reserved');
    }

    public function test_unknown_code_bien_returns_not_found(): void
    {
        $this->withHeaders($this->apiHeaders())
            ->getJson(route('api.maquette.properties.show-by-codebien', 'DOES-NOT-EXIST'))
            ->assertNotFound();
    }

    public function test_endpoint_requires_authentication_and_property_view_permission(): void
    {
        $property = Property::factory()->create(['reference' => 'APT-SECURE']);
        $url = route('api.maquette.properties.show-by-codebien', $property->reference);

        $this->getJson($url)->assertUnauthorized();

        $user = $this->actingAsRestrictedUser([], ['status' => true]);
        $headers = ['Authorization' => 'Bearer '.$user->createToken('maquette-no-permission')->plainTextToken];

        $this->withHeaders($headers)->getJson($url)->assertForbidden();
    }
}
