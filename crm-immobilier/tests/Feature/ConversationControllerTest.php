<?php

namespace Tests\Feature;

use App\Models\Conversation;
use App\Models\Message;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ConversationControllerTest extends TestCase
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

    protected function commercialUser(): User
    {
        $user = User::factory()->create();
        $user->assignRole('Commercial');

        return $user;
    }

    public function test_user_with_permission_can_list_conversations(): void
    {
        $user = $this->adminUser();
        $other = $this->commercialUser();

        $conversation = Conversation::factory()->create(['created_by' => $user->id]);
        $conversation->users()->attach([$user->id, $other->id]);

        $response = $this->actingAs($user)
            ->get(route('conversations.index'));

        $response->assertOk();
        $response->assertViewIs('conversations.index');
        $response->assertSee($conversation->subject);
    }

    public function test_conversation_list_only_shows_user_conversations(): void
    {
        $user = $this->adminUser();
        $other = $this->commercialUser();

        $ownConversation = Conversation::factory()->create(['created_by' => $user->id]);
        $ownConversation->users()->attach([$user->id]);

        $otherConversation = Conversation::factory()->create(['created_by' => $other->id]);
        $otherConversation->users()->attach([$other->id]);

        $response = $this->actingAs($user)
            ->get(route('conversations.index'));

        $response->assertOk();
        $response->assertSee($ownConversation->subject);
        $response->assertDontSee($otherConversation->subject);
    }

    public function test_user_can_search_conversations(): void
    {
        $user = $this->adminUser();
        $other = $this->commercialUser();

        $conversation = Conversation::factory()->create([
            'created_by' => $user->id,
            'subject' => 'Dossier Atlas urgent',
        ]);
        $conversation->users()->attach([$user->id, $other->id]);

        $response = $this->actingAs($user)
            ->get(route('conversations.index', ['search' => 'Atlas']));

        $response->assertOk();
        $response->assertSee('Dossier Atlas urgent');
    }

    public function test_user_with_permission_can_create_conversation(): void
    {
        $user = $this->adminUser();
        $recipient = $this->commercialUser();

        $response = $this->actingAs($user)
            ->post(route('conversations.store'), [
                'subject' => 'Nouvelle conversation',
                'participants' => [$recipient->id],
                'body' => 'Bonjour, peux-tu vérifier le dossier Atlas ?',
            ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('conversations', [
            'subject' => 'Nouvelle conversation',
            'created_by' => $user->id,
        ]);
        $this->assertDatabaseHas('messages', [
            'body' => 'Bonjour, peux-tu vérifier le dossier Atlas ?',
            'sender_id' => $user->id,
        ]);
    }

    public function test_creator_is_automatically_added_as_participant(): void
    {
        $user = $this->adminUser();
        $recipient = $this->commercialUser();

        $this->actingAs($user)
            ->post(route('conversations.store'), [
                'subject' => 'Test',
                'participants' => [$recipient->id],
                'body' => 'Message',
            ]);

        $conversation = Conversation::first();
        $this->assertTrue($conversation->users->contains($user->id));
        $this->assertTrue($conversation->users->contains($recipient->id));
    }

    public function test_conversation_creation_requires_at_least_one_participant(): void
    {
        $user = $this->adminUser();

        $response = $this->actingAs($user)
            ->post(route('conversations.store'), [
                'subject' => 'Test',
                'participants' => [],
                'body' => 'Message',
            ]);

        $response->assertSessionHasErrors('participants');
    }

    public function test_user_cannot_add_self_as_participant(): void
    {
        $user = $this->adminUser();

        $response = $this->actingAs($user)
            ->post(route('conversations.store'), [
                'subject' => 'Test',
                'participants' => [$user->id],
                'body' => 'Message',
            ]);

        $response->assertSessionHasErrors('participants.0');
    }

    public function test_participant_can_view_conversation(): void
    {
        $user = $this->adminUser();
        $other = $this->commercialUser();

        $conversation = Conversation::factory()->create(['created_by' => $user->id]);
        $conversation->users()->attach([$user->id, $other->id]);

        $response = $this->actingAs($user)
            ->get(route('conversations.show', $conversation));

        $response->assertOk();
        $response->assertViewIs('conversations.show');
    }

    public function test_non_participant_cannot_view_conversation(): void
    {
        $user = $this->adminUser();
        $other = $this->commercialUser();

        $conversation = Conversation::factory()->create(['created_by' => $other->id]);
        $conversation->users()->attach([$other->id]);

        $response = $this->actingAs($user)
            ->get(route('conversations.show', $conversation));

        $response->assertForbidden();
    }

    public function test_participant_can_reply_to_conversation(): void
    {
        $user = $this->adminUser();
        $other = $this->commercialUser();

        $conversation = Conversation::factory()->create(['created_by' => $other->id]);
        $conversation->users()->attach([$user->id, $other->id]);

        $response = $this->actingAs($user)
            ->post(route('conversations.reply', $conversation), [
                'body' => 'Réponse au message',
            ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('messages', [
            'conversation_id' => $conversation->id,
            'body' => 'Réponse au message',
            'sender_id' => $user->id,
        ]);
    }

    public function test_non_participant_cannot_reply_to_conversation(): void
    {
        $user = $this->adminUser();
        $other = $this->commercialUser();

        $conversation = Conversation::factory()->create(['created_by' => $other->id]);
        $conversation->users()->attach([$other->id]);

        $response = $this->actingAs($user)
            ->post(route('conversations.reply', $conversation), [
                'body' => 'Réponse non autorisée',
            ]);

        $response->assertForbidden();
    }

    public function test_reply_requires_body(): void
    {
        $user = $this->adminUser();
        $conversation = Conversation::factory()->create(['created_by' => $user->id]);
        $conversation->users()->attach([$user->id]);

        $response = $this->actingAs($user)
            ->post(route('conversations.reply', $conversation), [
                'body' => '',
            ]);

        $response->assertSessionHasErrors('body');
    }

    public function test_participant_can_delete_conversation(): void
    {
        $user = $this->adminUser();
        $conversation = Conversation::factory()->create(['created_by' => $user->id]);
        $conversation->users()->attach([$user->id]);

        $response = $this->actingAs($user)
            ->delete(route('conversations.destroy', $conversation));

        $response->assertRedirect(route('conversations.index'));
        $this->assertDatabaseMissing('conversations', ['id' => $conversation->id]);
    }

    public function test_user_without_permission_cannot_access_conversations(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)
            ->get(route('conversations.index'));

        $response->assertForbidden();
    }

    public function test_creating_conversation_notifies_participants(): void
    {
        $user = $this->adminUser();
        $recipient = $this->commercialUser();

        $this->actingAs($user)
            ->post(route('conversations.store'), [
                'subject' => 'Notification test',
                'participants' => [$recipient->id],
                'body' => 'Message avec notification',
            ]);

        $this->assertDatabaseHas('notifications', [
            'notifiable_id' => $recipient->id,
            'notifiable_type' => User::class,
            'type' => 'App\\Notifications\\NewMessageNotification',
        ]);
    }

    public function test_reply_notifies_other_participants(): void
    {
        $user = $this->adminUser();
        $other = $this->commercialUser();

        $conversation = Conversation::factory()->create(['created_by' => $user->id]);
        $conversation->users()->attach([$user->id, $other->id]);

        $this->actingAs($user)
            ->post(route('conversations.reply', $conversation), [
                'body' => 'Nouvelle réponse',
            ]);

        $this->assertDatabaseHas('notifications', [
            'notifiable_id' => $other->id,
            'notifiable_type' => User::class,
            'type' => 'App\\Notifications\\NewMessageNotification',
        ]);
    }

    public function test_show_marks_messages_as_read_for_viewer(): void
    {
        $user = $this->adminUser();
        $other = $this->commercialUser();

        $conversation = Conversation::factory()->create(['created_by' => $other->id]);
        $conversation->users()->attach([$user->id, $other->id]);

        Message::factory()->create([
            'conversation_id' => $conversation->id,
            'sender_id' => $other->id,
        ]);

        $this->actingAs($user)
            ->get(route('conversations.show', $conversation));

        $pivot = $conversation->users()
            ->where('users.id', $user->id)
            ->first()
            ->pivot;

        $this->assertNotNull($pivot->last_read_at);
    }
}
