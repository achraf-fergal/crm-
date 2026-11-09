<?php

namespace Tests\Feature\Api;

use App\Models\Client;
use App\Models\Inquiry;
use App\Models\Project;
use App\Models\Property;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class InquiryControllerTest extends TestCase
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

    public function test_can_list_inquiries(): void
    {
        Inquiry::factory()->count(3)->create();

        $response = $this->withHeaders($this->apiUser())
            ->getJson('/api/inquiries');

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonStructure([
                'success',
                'data' => [
                    '*' => [
                        'id',
                        'reference',
                        'inquiry_type',
                        'subject',
                        'status',
                        'client',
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

    public function test_can_search_inquiries(): void
    {
        $client = Client::factory()->create(['first_name' => 'Sara', 'last_name' => 'Lamsiah']);
        Inquiry::factory()->create(['client_id' => $client->id, 'subject' => 'Demande spécifique']);
        Inquiry::factory()->create();

        $response = $this->withHeaders($this->apiUser())
            ->getJson('/api/inquiries?search=Sara');

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('meta.total', 1);
    }

    public function test_can_filter_inquiries_by_status(): void
    {
        Inquiry::factory()->create(['status' => 'new']);
        Inquiry::factory()->create(['status' => 'processed']);

        $response = $this->withHeaders($this->apiUser())
            ->getJson('/api/inquiries?status=new');

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('meta.total', 1);
    }

    public function test_can_show_inquiry(): void
    {
        $inquiry = Inquiry::factory()->create();

        $response = $this->withHeaders($this->apiUser())
            ->getJson("/api/inquiries/{$inquiry->id}");

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.id', $inquiry->id)
            ->assertJsonPath('data.reference', $inquiry->reference);
    }

    public function test_can_create_inquiry_with_new_client(): void
    {
        $response = $this->withHeaders($this->apiUser())
            ->postJson('/api/inquiries', [
                'first_name' => 'Karim',
                'last_name' => 'Benali',
                'phone' => '0611223344',
                'email' => 'karim@example.com',
                'inquiry_type' => 'contact',
                'message' => 'Je suis intéressé par vos biens.',
            ]);

        $response->assertCreated()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.status', 'new')
            ->assertJsonPath('data.inquiry_type', 'contact');

        $this->assertDatabaseHas('clients', [
            'first_name' => 'Karim',
            'last_name' => 'Benali',
            'email' => 'karim@example.com',
        ]);

        $this->assertDatabaseHas('inquiries', [
            'message' => 'Je suis intéressé par vos biens.',
            'status' => 'new',
        ]);
    }

    public function test_can_create_inquiry_with_property_reference(): void
    {
        $property = Property::factory()->create();

        $response = $this->withHeaders($this->apiUser())
            ->postJson('/api/inquiries', [
                'first_name' => 'Karim',
                'last_name' => 'Benali',
                'phone' => '0611223344',
                'email' => 'karim@example.com',
                'inquiry_type' => 'info_property',
                'property_reference' => $property->reference,
            ]);

        $response->assertCreated()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.property.id', $property->id);
    }

    public function test_can_create_inquiry_with_project_reference(): void
    {
        $project = Project::factory()->create();

        $response = $this->withHeaders($this->apiUser())
            ->postJson('/api/inquiries', [
                'first_name' => 'Karim',
                'last_name' => 'Benali',
                'phone' => '0611223344',
                'email' => 'karim@example.com',
                'inquiry_type' => 'info_project',
                'project_reference' => $project->reference,
            ]);

        $response->assertCreated()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.project.id', $project->id);
    }

    public function test_inquiry_creation_requires_first_name_and_phone(): void
    {
        $response = $this->withHeaders($this->apiUser())
            ->postJson('/api/inquiries', [
                'last_name' => 'Benali',
                'inquiry_type' => 'contact',
            ]);

        $response->assertUnprocessable()
            ->assertJsonValidationErrors(['first_name', 'phone']);
    }

    public function test_guest_cannot_access_inquiries(): void
    {
        $response = $this->getJson('/api/inquiries');

        $response->assertUnauthorized();
    }
}
