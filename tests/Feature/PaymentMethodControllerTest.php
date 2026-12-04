<?php

namespace Tests\Feature;

use App\Models\PaymentMethod;
use App\Models\Transaction;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PaymentMethodControllerTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolePermissionSeeder::class);
        $this->user = User::factory()->create();
        $this->user->assignRole('Super Administrateur');
    }

    public function test_index_page_is_accessible(): void
    {
        PaymentMethod::factory()->count(3)->create();

        $response = $this->actingAs($this->user)->get(route('payment-methods.index'));

        $response->assertOk();
        $response->assertViewIs('payment-methods.index');
    }

    public function test_method_can_be_created(): void
    {
        $response = $this->actingAs($this->user)->post(route('payment-methods.store'), [
            'name' => 'Virement',
            'color' => '#3B82F6',
            'status' => true,
            'sort_order' => 1,
        ]);

        $response->assertRedirect(route('payment-methods.index'));
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('payment_methods', [
            'name' => 'Virement',
            'slug' => 'virement',
            'color' => '#3B82F6',
        ]);
    }

    public function test_method_can_be_updated(): void
    {
        $method = PaymentMethod::factory()->create(['name' => 'Ancien']);

        $response = $this->actingAs($this->user)->put(route('payment-methods.update', $method), [
            'name' => 'Nouveau',
            'color' => '#000000',
            'status' => false,
            'sort_order' => 5,
        ]);

        $response->assertRedirect(route('payment-methods.index'));

        $this->assertDatabaseHas('payment_methods', [
            'id' => $method->id,
            'name' => 'Nouveau',
            'slug' => 'nouveau',
            'status' => false,
        ]);
    }

    public function test_method_with_transactions_cannot_be_deleted(): void
    {
        $method = PaymentMethod::factory()->create();
        Transaction::factory()->create(['payment_method_id' => $method->id]);

        $response = $this->actingAs($this->user)->delete(route('payment-methods.destroy', $method));

        $response->assertRedirect(route('payment-methods.index'));
        $response->assertSessionHas('error');

        $this->assertDatabaseHas('payment_methods', ['id' => $method->id]);
    }

    public function test_method_without_transactions_can_be_deleted(): void
    {
        $method = PaymentMethod::factory()->create();

        $response = $this->actingAs($this->user)->delete(route('payment-methods.destroy', $method));

        $response->assertRedirect(route('payment-methods.index'));
        $response->assertSessionHas('success');

        $this->assertDatabaseMissing('payment_methods', ['id' => $method->id]);
    }

    public function test_transaction_form_uses_payment_method_dropdown(): void
    {
        $method = PaymentMethod::factory()->create(['name' => 'Espèces', 'status' => true]);

        $response = $this->actingAs($this->user)->get(route('transactions.create'));

        $response->assertOk();
        $response->assertSee('payment_method_id');
        $response->assertSee($method->name);
    }
}
