<?php

namespace Tests\Feature;

use App\Models\Phase;
use App\Models\Project;
use App\Models\Property;
use App\Models\PropertyStatus;
use App\Models\PropertyType;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class MaquetteControllerTest extends TestCase
{
    use RefreshDatabase;

    private Project $project;
    private Phase $phase;
    private PropertyType $propertyType;
    private PropertyStatus $availableStatus;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'services.maquette.base_url' => 'https://maquette.test/api',
        ]);

        $this->availableStatus =
            PropertyStatus::factory()->available()->create();

        $this->project = Project::factory()->create([
            'status' => true,
            'is_published' => true,
        ]);

        $this->phase = Phase::factory()->create([
            'project_id' => $this->project->id,
            'status' => true,
            'is_published' => true,
        ]);

        $this->propertyType = PropertyType::factory()->create([
            'name' => 'Appartement',
            'status' => true,
        ]);

        $user = User::factory()->create(['status' => true]);
        $this->actingAs($user);
    }

    private function createProperty(
        string $reference,
        bool $published = true
    ): Property {
        return Property::factory()->create([
            'phase_id' => $this->phase->id,
            'property_type_id' => $this->propertyType->id,
            'property_status_id' => $this->availableStatus->id,
            'reference' => $reference,
            'is_published' => $published,
        ]);
    }

    private function apartmentPayload(
        string $id,
        ?string $reference = null
    ): array {
        return [
            'success' => true,
            'data' => [
                'id_apartment' => $id,
                'reference' => $reference ?? $id,
                'element_id' => 'BIM-'.$id,
                'floor' => 'R+1',
                'surface' => 120,
                'rooms' => 4,
                'bedrooms' => 3,
                'bathrooms' => 2,
            ],
        ];
    }

    public function test_guest_is_redirected_to_login_and_intended_url_is_preserved(): void
    {
        auth()->logout();

        $response = $this->get(
            route('public.maquette.apartments.show', 'APT-102')
        );

        $response->assertRedirect(route('login'));
        $this->assertSame(
            route('public.maquette.apartments.show', 'APT-102'),
            session('url.intended')
        );
    }

    public function test_guest_logging_in_is_redirected_to_maquette_apartment(): void
    {
        auth()->logout();
        $this->createProperty('APT-102');

        Http::fake([
            'https://maquette.test/api/apartments/APT-102'
                => Http::response($this->apartmentPayload('APT-102'), 200),
        ]);

        $user = User::factory()->create(['status' => true, 'password' => bcrypt('password')]);

        $response = $this->get(
            route('public.maquette.apartments.show', 'APT-102')
        );
        $response->assertRedirect(route('login'));

        $loginResponse = $this->post(route('login'), [
            'email' => $user->email,
            'password' => 'password',
        ]);

        $loginResponse->assertRedirect(route('public.maquette.apartments.show', 'APT-102'));

        $followResponse = $this->get($loginResponse->headers->get('Location'));
        $followResponse->assertRedirect(route('public.properties.show', 'APT-102'));
    }

    public function test_it_redirects_to_existing_bien_page(): void
    {
        $this->createProperty('APT-102');

        Http::fake([
            'https://maquette.test/api/apartments/APT-102'
                => Http::response(
                    $this->apartmentPayload('APT-102'),
                    200
                ),
        ]);

        $response = $this->get(
            route('public.maquette.apartments.show', 'APT-102')
        );

        $response->assertRedirect(
            route('public.properties.show', 'APT-102')
        );

        $this->assertDatabaseCount('properties', 1);
    }

    public function test_unknown_apartment_returns_404(): void
    {
        Http::fake([
            'https://maquette.test/api/apartments/UNKNOWN'
                => Http::response([], 404),
        ]);

        $this->get(
            route('public.maquette.apartments.show', 'UNKNOWN')
        )->assertNotFound();
    }

    public function test_unpublished_property_is_not_exposed(): void
    {
        $this->createProperty('APT-102', false);

        Http::fake([
            'https://maquette.test/api/apartments/APT-102'
                => Http::response(
                    $this->apartmentPayload('APT-102'),
                    200
                ),
        ]);

        $this->get(
            route('public.maquette.apartments.show', 'APT-102')
        )->assertNotFound();
    }

    public function test_api_response_with_wrong_id_is_rejected(): void
    {
        Http::fake([
            'https://maquette.test/api/apartments/APT-102'
                => Http::response(
                    $this->apartmentPayload('APT-103'),
                    200
                ),
        ]);

        $this->get(
            route('public.maquette.apartments.show', 'APT-102')
        )->assertStatus(502);
    }

    public function test_provider_error_returns_503(): void
    {
        Http::fake([
            'https://maquette.test/api/apartments/APT-102'
                => Http::response(['error' => 'Unavailable'], 500),
        ]);

        $this->get(
            route('public.maquette.apartments.show', 'APT-102')
        )->assertStatus(503);
    }

    public function test_missing_crm_property_does_not_create_a_new_one(): void
    {
        Http::fake([
            'https://maquette.test/api/apartments/APT-102'
                => Http::response(
                    $this->apartmentPayload('APT-102'),
                    200
                ),
        ]);

        $this->get(
            route('public.maquette.apartments.show', 'APT-102')
        )->assertNotFound();

        $this->assertDatabaseCount('properties', 0);
    }
}
