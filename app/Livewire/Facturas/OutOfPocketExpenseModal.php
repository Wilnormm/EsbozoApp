<?php

namespace App\Livewire\Facturas;

use App\Models\OutOfPocketExpense;
use Illuminate\Validation\Rule;
use Livewire\Component;

/**
 * Modal Livewire (hijo de App\Livewire\Facturas\Index, pestaña "Clientes
 * fijos") para el mini-CRUD de "Gastos cubiertos de su bolsillo" — mismo
 * patrón que App\Livewire\Facturas\ExpenseModal. Siempre se guarda contra
 * `auth()->id()`: cada admin gestiona solo sus propios aportes (ver
 * docblock de la migración `create_out_of_pocket_expenses_table`) — un admin
 * NUNCA puede editar/eliminar el aporte de otro, ni siquiera pasando un id
 * ajeno a mano.
 */
class OutOfPocketExpenseModal extends Component
{
    public ?int $outOfPocketExpenseId = null;

    public string $concept = '';

    public string $amount = '';

    public string $category = 'otro';

    public function mount(?int $outOfPocketExpenseId = null): void
    {
        $this->outOfPocketExpenseId = $outOfPocketExpenseId;

        if ($outOfPocketExpenseId === null) {
            return;
        }

        $expense = OutOfPocketExpense::where('user_id', auth()->id())->findOrFail($outOfPocketExpenseId);

        $this->concept = $expense->concept;
        $this->amount = (string) $expense->amount;
        $this->category = $expense->category;
    }

    /**
     * @return array<string, string>
     */
    public function categorias(): array
    {
        return OutOfPocketExpense::categorias();
    }

    /**
     * @return array<string, mixed>
     */
    protected function rules(): array
    {
        return [
            'concept' => ['required', 'string', 'max:255'],
            'amount' => ['required', 'numeric', 'min:0.01'],
            'category' => ['required', Rule::in(array_keys(OutOfPocketExpense::categorias()))],
        ];
    }

    /**
     * @return array<string, string>
     */
    protected function messages(): array
    {
        return [
            'concept.required' => 'El concepto es obligatorio.',
            'amount.required' => 'El monto es obligatorio.',
            'amount.min' => 'El monto debe ser mayor a 0.',
        ];
    }

    public function guardar(): void
    {
        $this->validate();

        $wasCreated = $this->outOfPocketExpenseId === null;
        $expense = $wasCreated
            ? new OutOfPocketExpense
            : OutOfPocketExpense::where('user_id', auth()->id())->findOrFail($this->outOfPocketExpenseId);

        $expense->fill([
            'user_id' => auth()->id(),
            'concept' => $this->concept,
            'amount' => $this->amount,
            'category' => $this->category,
        ]);

        $expense->save();

        $this->dispatch('aporte-personal-guardado', outOfPocketExpenseId: $expense->id, wasCreated: $wasCreated);
    }

    public function cerrar(): void
    {
        $this->dispatch('cerrar-modal-aporte-personal');
    }

    public function render()
    {
        return view('livewire.facturas.out-of-pocket-expense-modal');
    }
}
