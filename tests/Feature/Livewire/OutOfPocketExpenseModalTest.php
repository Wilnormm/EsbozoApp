<?php

namespace Tests\Feature\Livewire;

use App\Livewire\Facturas\OutOfPocketExpenseModal;
use App\Models\OutOfPocketExpense;
use App\Models\User;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class OutOfPocketExpenseModalTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_creates_an_out_of_pocket_expense_owned_by_the_current_user(): void
    {
        $user = User::factory()->create();

        Livewire::actingAs($user)
            ->test(OutOfPocketExpenseModal::class)
            ->set('concept', 'Crédito 1')
            ->set('amount', '67')
            ->set('category', 'tarjeta')
            ->call('guardar')
            ->assertDispatched('aporte-personal-guardado', wasCreated: true);

        $expense = OutOfPocketExpense::where('concept', 'Crédito 1')->firstOrFail();
        $this->assertSame($user->id, $expense->user_id);
        $this->assertSame(67.0, (float) $expense->amount);
        $this->assertSame('tarjeta', $expense->category);
    }

    public function test_it_requires_the_mandatory_fields(): void
    {
        $user = User::factory()->create();

        Livewire::actingAs($user)
            ->test(OutOfPocketExpenseModal::class)
            ->set('concept', '')
            ->set('amount', '')
            ->call('guardar')
            ->assertHasErrors(['concept', 'amount']);
    }

    public function test_mounting_someone_elses_entry_fails_instead_of_leaking_it(): void
    {
        $user = User::factory()->create();
        $otro = User::factory()->create();
        $expense = OutOfPocketExpense::factory()->create(['user_id' => $otro->id]);

        $this->expectException(ModelNotFoundException::class);

        Livewire::actingAs($user)->test(OutOfPocketExpenseModal::class, ['outOfPocketExpenseId' => $expense->id]);
    }

    public function test_editing_updates_the_expense(): void
    {
        $user = User::factory()->create();
        $expense = OutOfPocketExpense::factory()->create(['user_id' => $user->id, 'amount' => 100]);

        Livewire::actingAs($user)
            ->test(OutOfPocketExpenseModal::class, ['outOfPocketExpenseId' => $expense->id])
            ->set('amount', '250')
            ->call('guardar')
            ->assertDispatched('aporte-personal-guardado', wasCreated: false);

        $this->assertSame(250.0, (float) $expense->fresh()->amount);
    }

    public function test_cerrar_dispatches_the_close_event(): void
    {
        $user = User::factory()->create();

        Livewire::actingAs($user)
            ->test(OutOfPocketExpenseModal::class)
            ->call('cerrar')
            ->assertDispatched('cerrar-modal-aporte-personal');
    }
}
