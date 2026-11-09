<?php

namespace Tests\Feature;

use App\Mail\NewsletterMail;
use App\Models\Client;
use App\Models\Newsletter;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class NewsletterControllerTest extends TestCase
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

    public function test_admin_can_list_newsletters(): void
    {
        $user = $this->adminUser();
        Newsletter::factory()->count(3)->create();

        $response = $this->actingAs($user)
            ->get(route('newsletters.index'));

        $response->assertOk();
        $response->assertViewIs('newsletters.index');
    }

    public function test_admin_can_create_draft_newsletter(): void
    {
        $user = $this->adminUser();

        $response = $this->actingAs($user)
            ->post(route('newsletters.store'), [
                'name' => 'Newsletter Test',
                'subject' => 'Objet test',
                'content' => 'Contenu de la newsletter',
                'action' => 'draft',
            ]);

        $response->assertRedirect(route('newsletters.index'));
        $this->assertDatabaseHas('newsletters', [
            'name' => 'Newsletter Test',
            'status' => 'draft',
        ]);
    }

    public function test_admin_can_send_newsletter(): void
    {
        Mail::fake();

        $user = $this->adminUser();
        $client = Client::factory()->create(['email' => 'client@example.com']);

        $response = $this->actingAs($user)
            ->post(route('newsletters.store'), [
                'name' => 'Envoi immédiat',
                'subject' => 'Objet',
                'content' => 'Contenu',
                'action' => 'send_now',
                'filters' => ['audience' => 'all'],
            ]);

        $response->assertRedirect(route('newsletters.index'));

        $this->assertDatabaseHas('newsletters', [
            'name' => 'Envoi immédiat',
            'status' => 'sent',
        ]);

        $this->assertDatabaseHas('newsletter_logs', [
            'recipient_email' => 'client@example.com',
            'status' => 'sent',
        ]);

        Mail::assertQueued(NewsletterMail::class, function ($mail) use ($client) {
            return $mail->hasTo($client->email);
        });
    }

    public function test_admin_can_delete_draft_newsletter(): void
    {
        $user = $this->adminUser();
        $newsletter = Newsletter::factory()->draft()->create();

        $response = $this->actingAs($user)
            ->delete(route('newsletters.destroy', $newsletter));

        $response->assertRedirect(route('newsletters.index'));
        $this->assertDatabaseMissing('newsletters', ['id' => $newsletter->id]);
    }

    public function test_cannot_delete_sent_newsletter(): void
    {
        $user = $this->adminUser();
        $newsletter = Newsletter::factory()->sent()->create();

        $response = $this->actingAs($user)
            ->delete(route('newsletters.destroy', $newsletter));

        $response->assertRedirect(route('newsletters.index'));
        $this->assertDatabaseHas('newsletters', ['id' => $newsletter->id]);
    }

    public function test_user_without_permission_cannot_access_newsletters(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)
            ->get(route('newsletters.index'));

        $response->assertForbidden();
    }
}
