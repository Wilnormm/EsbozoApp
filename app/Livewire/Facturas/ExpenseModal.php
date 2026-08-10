<?php

namespace App\Livewire\Facturas;

use App\Models\Expense;
use Illuminate\Validation\Rule;
use Livewire\Component;

/**
 * Modal Livewire (hijo de `App\Livewire\Facturas\Index`) para el mini-CRUD de
 * egresos (Decisión de spec #4 del brief Fase 5: registro manual simple
 * sobre la tabla `expenses` ya existente desde Fase 1). Mismo patrón que
 * `App\Livewire\Clientes\ClienteModal`.
 */
class ExpenseModal extends Component
{
    public ?int $expenseId = null;

    public string $concept = '';

    public string $category = 'otros';

    public string $amount = '';

    public string $provider = '';

    public string $paymentMethod = 'transferencia';

    public string $status = 'pagado';

    public string $date = '';

    public function mount(?int $expenseId = null): void
    {
        $this->expenseId = $expenseId;

        if ($expenseId === null) {
            $this->date = now()->format('Y-m-d');

            return;
        }

        $expense = Expense::findOrFail($expenseId);

        $this->concept = $expense->concept;
        $this->category = $expense->category;
        $this->amount = (string) $expense->amount;
        $this->provider = (string) $expense->provider;
        $this->paymentMethod = $expense->payment_method;
        $this->status = $expense->status;
        $this->date = $expense->date->format('Y-m-d');
    }

    /**
     * @return array<string, string>
     */
    public function categorias(): array
    {
        return Expense::categorias();
    }

    /**
     * @return array<string, string>
     */
    public function metodosPago(): array
    {
        return Expense::metodosPagoLabels();
    }

    /**
     * @return array<string, string>
     */
    public function estados(): array
    {
        return Expense::estadosLabels();
    }

    /**
     * @return array<string, mixed>
     */
    protected function rules(): array
    {
        return [
            'concept' => ['required', 'string', 'max:255'],
            'category' => ['required', Rule::in(array_keys(Expense::categorias()))],
            'amount' => ['required', 'numeric', 'min:0.01'],
            'provider' => ['nullable', 'string', 'max:255'],
            'paymentMethod' => ['required', Rule::in(array_keys(Expense::metodosPagoLabels()))],
            'status' => ['required', Rule::in(array_keys(Expense::estadosLabels()))],
            'date' => ['required', 'date'],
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
            'amount.numeric' => 'El monto debe ser un número.',
            'amount.min' => 'El monto debe ser mayor a 0.',
            'date.required' => 'La fecha es obligatoria.',
        ];
    }

    public function guardar(): void
    {
        $this->validate();

        $wasCreated = $this->expenseId === null;
        $expense = $wasCreated ? new Expense : Expense::findOrFail($this->expenseId);

        $expense->fill([
            'concept' => $this->concept,
            'category' => $this->category,
            'amount' => $this->amount,
            'provider' => $this->provider !== '' ? $this->provider : null,
            'payment_method' => $this->paymentMethod,
            'status' => $this->status,
            'date' => $this->date,
        ]);

        $expense->save();

        $this->dispatch('egreso-guardado', expenseId: $expense->id, wasCreated: $wasCreated);
    }

    public function cerrar(): void
    {
        $this->dispatch('cerrar-modal-egreso');
    }

    public function render()
    {
        return view('livewire.facturas.expense-modal');
    }
}
