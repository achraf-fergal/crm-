<?php

namespace Tests\Feature;

use App\Models\Task;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TaskControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_to_login(): void
    {
        $response = $this->get(route('tasks.index'));

        $response->assertRedirect(route('login'));
    }

    public function test_user_without_permission_cannot_view_index(): void
    {
        $this->actingAsRestrictedUser([]);

        $response = $this->get(route('tasks.index'));

        $response->assertForbidden();
    }

    public function test_index_displays_tasks(): void
    {
        $this->actingAsSuperAdmin();
        Task::factory()->count(3)->create();

        $response = $this->get(route('tasks.index'));

        $response->assertOk();
    }

    public function test_index_can_search_tasks(): void
    {
        $this->actingAsSuperAdmin();
        $task = Task::factory()->create(['title' => 'Relancer le client']);
        Task::factory()->create(['title' => 'Préparer contrat']);

        $response = $this->get(route('tasks.index', ['search' => 'Relancer']));

        $response->assertOk()
            ->assertSee($task->title)
            ->assertDontSee('Préparer contrat');
    }

    public function test_index_can_filter_by_status_priority_and_assigned_user(): void
    {
        $this->actingAsSuperAdmin();
        $user = User::factory()->create();
        Task::factory()->create(['status' => 'en cours', 'priority' => 'haute', 'assigned_to' => $user->id]);
        Task::factory()->create(['status' => 'terminée']);

        $response = $this->get(route('tasks.index', [
            'status' => 'en cours',
            'priority' => 'haute',
            'assigned_to' => $user->id,
        ]));

        $response->assertOk();
    }

    public function test_create_displays_form(): void
    {
        $this->actingAsSuperAdmin();
        User::factory()->create();

        $response = $this->get(route('tasks.create'));

        $response->assertOk();
    }

    public function test_store_creates_task(): void
    {
        $this->actingAsSuperAdmin();
        $assignedUser = User::factory()->create();

        $payload = [
            'title' => 'Contacter Ahmed',
            'description' => 'Confirmer la signature du contrat.',
            'assigned_to' => $assignedUser->id,
            'due_date' => now()->addDay()->format('Y-m-d\TH:i'),
            'status' => 'à faire',
            'priority' => 'haute',
        ];

        $response = $this->post(route('tasks.store'), $payload);

        $response->assertRedirect(route('tasks.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('tasks', [
            'title' => 'Contacter Ahmed',
            'assigned_to' => $assignedUser->id,
            'status' => 'à faire',
            'priority' => 'haute',
        ]);
    }

    public function test_store_requires_title_assigned_to_due_date_status_and_priority(): void
    {
        $this->actingAsSuperAdmin();

        $response = $this->post(route('tasks.store'), []);

        $response->assertSessionHasErrors([
            'title',
            'assigned_to',
            'due_date',
            'status',
            'priority',
        ]);
    }

    public function test_show_displays_task(): void
    {
        $this->actingAsSuperAdmin();
        $task = Task::factory()->create();

        $response = $this->get(route('tasks.show', $task));

        $response->assertOk()
            ->assertSee($task->title);
    }

    public function test_edit_displays_form(): void
    {
        $this->actingAsSuperAdmin();
        $task = Task::factory()->create();

        $response = $this->get(route('tasks.edit', $task));

        $response->assertOk()
            ->assertSee($task->title);
    }

    public function test_update_modifies_task(): void
    {
        $this->actingAsSuperAdmin();
        $task = Task::factory()->create(['status' => 'à faire']);
        $newUser = User::factory()->create();

        $payload = [
            'title' => 'Titre mis à jour',
            'description' => 'Nouvelle description.',
            'assigned_to' => $newUser->id,
            'due_date' => now()->addDays(2)->format('Y-m-d\TH:i'),
            'status' => 'terminée',
            'priority' => 'normale',
        ];

        $response = $this->put(route('tasks.update', $task), $payload);

        $response->assertRedirect(route('tasks.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('tasks', [
            'id' => $task->id,
            'title' => 'Titre mis à jour',
            'assigned_to' => $newUser->id,
            'status' => 'terminée',
            'priority' => 'normale',
        ]);

        $this->assertNotNull($task->fresh()->completed_at);
    }

    public function test_destroy_deletes_task(): void
    {
        $this->actingAsSuperAdmin();
        $task = Task::factory()->create();

        $response = $this->delete(route('tasks.destroy', $task));

        $response->assertRedirect(route('tasks.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('tasks', [
            'id' => $task->id,
        ]);
    }

    public function test_user_without_create_permission_cannot_store(): void
    {
        $this->actingAsRestrictedUser(['tasks.view']);
        $assignedUser = User::factory()->create();

        $response = $this->post(route('tasks.store'), [
            'title' => 'Tâche interdite',
            'assigned_to' => $assignedUser->id,
            'due_date' => now()->addDay()->format('Y-m-d\TH:i'),
            'status' => 'à faire',
            'priority' => 'normale',
        ]);

        $response->assertForbidden();
    }
}
