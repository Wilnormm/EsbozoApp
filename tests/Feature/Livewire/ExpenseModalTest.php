<?php

namespace Tests\Feature\Livewire;

use App\Livewire\Facturas\ExpenseModal;
use App\Models\Expense;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class ExpenseModalTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_creates_an_expense_and_dispatches_the_saved_event(): void
    {
        $user = User::factory()->create();

        Livewire::actingAs($user)
            ->test(ExpenseModal::class)
            ->set('concept', 'Renta de oficina')
            ->set('category', 'servicios')
            ->set('amount', '1500.50')
            ->set('provider', 'Inmobiliaria XYZ')
            ->set('paymentMethod', 'tarjeta')
            ->set('status', 'pendiente')
            ->set('date', '2026-07-01')
            ->call('guardar')
            ->assertDispatched('egreso-guardado', wasCreated: true);

        $expense = Expense::where('concept', 'Renta de oficina')->firstOrFail();
        $this->assertSame(1500.50, (float) $expense->amount);
        $this->assertSame('servicios', $expense->category);
        $this->assertSame('Inmobiliaria XYZ', $expense->provider);
        $this->assertSame('tarjeta', $expense->payment_method);
        $this->assertSame('pendiente', $expense->status);
    }

    public function test_it_defaults_category_payment_method_and_status_for_a_new_expense(): void
    {
        $user = User::factory()->create();

        Livewire::actingAs($user)
            ->test(ExpenseModal::class)
            ->assertSet('category', 'otros')
            ->assertSet('paymentMethod', 'transferencia')
            ->assertSet('status', 'pagado');
    }

    public function test_it_requires_the_mandatory_fields(): void
    {
        $user = User::factory()->create();

        Livewire::actingAs($user)
            ->test(ExpenseModal::class)
            ->set('concept', '')
            ->set('amount', '')
            ->set('date', '')
            ->call('guardar')
            ->assertHasErrors(['concept', 'amount', 'date']);
    }

    public function test_editing_prefills_the_form(): void
    {
        $user = User::factory()->create();
        $expense = Expense::factory()->create([
            'concept' => 'Software y licencias',
            'category' => 'herramientas',
            'amount' => 200,
            'provider' => 'Adobe',
            'payment_method' => 'tarjeta',
            'status' => 'pendiente',
        ]);

        Livewire::actingAs($user)
            ->test(ExpenseModal::class, ['expenseId' => $expense->id])
            ->assertSet('concept', 'Software y licencias')
            ->assertSet('category', 'herramientas')
            ->assertSet('amount', '200.00')
            ->assertSet('provider', 'Adobe')
            ->assertSet('paymentMethod', 'tarjeta')
            ->assertSet('status', 'pendiente');
    }

    public function test_editing_updates_the_expense(): void
    {
        $user = User::factory()->create();
        $expense = Expense::factory()->create(['amount' => 100]);

        Livewire::actingAs($user)
            ->test(ExpenseModal::class, ['expenseId' => $expense->id])
            ->set('amount', '250')
            ->call('guardar')
            ->assertDispatched('egreso-guardado', wasCreated: false);

        $this->assertSame(250.0, (float) $expense->fresh()->amount);
    }

    public function test_cerrar_dispatches_the_close_event(): void
    {
        $user = User::factory()->create();

        Livewire::actingAs($user)
            ->test(ExpenseModal::class)
            ->call('cerrar')
            ->assertDispatched('cerrar-modal-egreso');
    }
}
