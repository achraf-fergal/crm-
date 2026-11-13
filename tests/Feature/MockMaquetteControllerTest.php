<?php

namespace Tests\Feature;

use App\Models\Property;
use App\Models\PropertyStatus;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MockMaquetteControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_mock_page_displays_the_current_crm_data_and_json(): void
    {
        $this->actingAsSuperAdmin(['status' => true]);
        $status = PropertyStatus::factory()->sold()->create();
        Property::factory()->create([
            'reference' => 'APT-MOCK-001',
            'property_status_id' => $status->id,
        ]);

        $this->get(route('maquette-mock.index', ['code_bien' => 'APT-MOCK-001']))
            ->assertOk()
            ->assertSee('APT-MOCK-001')
            ->assertSee('sold')
            ->assertSee($status->name)
            ->assertSee('Refresh')
            ->assertSee('Réponse JSON complète');
    }

    public function test_refresh_shows_a_status_changed_since_the_previous_request(): void
    {
        $this->actingAsSuperAdmin(['status' => true]);
        $oldStatus = PropertyStatus::factory()->available()->create();
        $newStatus = PropertyStatus::factory()->sold()->create();
        $property = Property::factory()->create([
            'reference' => 'APT-MOCK-REFRESH',
            'property_status_id' => $oldStatus->id,
        ]);
        $url = route('maquette-mock.index', ['code_bien' => $property->reference]);

        $this->get($url)->assertOk()->assertSee('available');

        $property->update(['property_status_id' => $newStatus->id]);

        $this->get($url)
            ->assertOk()
            ->assertSee('sold')
            ->assertSee($newStatus->name);
    }

    public function test_mock_page_reports_a_missing_property_clearly(): void
    {
        $this->actingAsSuperAdmin(['status' => true]);

        $this->get(route('maquette-mock.index', ['code_bien' => 'UNKNOWN-CODE']))
            ->assertOk()
            ->assertSee('Aucun bien CRM ne correspond à ce CodeBien.');
    }

    public function test_mock_page_validates_an_empty_code_bien(): void
    {
        $this->actingAsSuperAdmin(['status' => true]);

        $this->get(route('maquette-mock.index', ['code_bien' => '']))
            ->assertRedirect()
            ->assertSessionHasErrors('code_bien');
    }

    public function test_mock_page_requires_authentication_and_property_view_permission(): void
    {
        $this->get(route('maquette-mock.index'))->assertRedirect(route('login'));

        $this->actingAsRestrictedUser([], ['status' => true]);

        $this->get(route('maquette-mock.index'))->assertForbidden();
    }
}
