<?php

namespace App\Livewire\Facturas;

use App\Models\Client;
use App\Models\RecurringIncome;
use Illuminate\Support\Collection;
use Illuminate\Validation\Rule;
use Livewire\Component;

/**
 * Modal Livewire (hijo de App\Livewire\Facturas\Index, pestaña "Clientes
 * fijos") para el mini-CRUD de "Ingresos mensuales fijos" — mismo patrón
 * que App\Livewire\Facturas\ExpenseModal. Sin abort_if propio: solo se
 * alcanza a través de la ruta admin-only de Facturas\Index (mismo criterio
 * que ExpenseModal/CotizadorModal).
 */
class RecurringIncomeModal extends Component
{
    public ?int $recurringIncomeId = null;

    public string $clientId = '';

    public string $service = '';

    public string $amount = '';

    public string $recurrence = 'mensual';

    public function mount(?int $recurringIncomeId = null): void
    {
        $this->recurringIncomeId = $recurringIncomeId;

        if ($recurringIncomeId === null) {
            return;
        }

        $income = RecurringIncome::findOrFail($recurringIncomeId);

        $this->clientId = (string) $income->client_id;
        $this->service = $income->service;
        $this->amount = (string) $income->amount;
        $this->recurrence = $income->recurrence;
    }

    /**
     * @return Collection<int, Client>
     */
    public function clientesDisponibles(): Collection
    {
        return Client::query()->orderBy('name')->get(['id', 'name']);
    }

    /**
     * @return array<string, string>
     */
    public function recurrencias(): array
    {
        return RecurringIncome::recurrenceLabels();
    }

    /**
     * @return array<string, mixed>
     */
    protected function rules(): array
    {
        return [
            'clientId' => ['required', Rule::exists('clients', 'id')],
            'service' => ['required', 'string', 'max:255'],
            'amount' => ['required', 'numeric', 'min:0.01'],
            'recurrence' => ['required', Rule::in(array_keys(RecurringIncome::recurrenceLabels()))],
        ];
    }

    /**
     * @return array<string, string>
     */
    protected function messages(): array
    {
        return [
            'clientId.required' => 'Selecciona un cliente.',
            'service.required' => 'Escribe el servicio.',
            'amount.required' => 'El monto es obligatorio.',
            'amount.min' => 'El monto debe ser mayor a 0.',
        ];
    }

    public function guardar(): void
    {
        $this->validate();

        $wasCreated = $this->recurringIncomeId === null;
        $income = $wasCreated ? new RecurringIncome : RecurringIncome::findOrFail($this->recurringIncomeId);

        $income->fill([
            'client_id' => $this->clientId,
            'service' => $this->service,
            'amount' => $this->amount,
            'recurrence' => $this->recurrence,
        ]);

        $income->save();

        $this->dispatch('ingreso-fijo-guardado', recurringIncomeId: $income->id, wasCreated: $wasCreated);
    }

    public function cerrar(): void
    {
        $this->dispatch('cerrar-modal-ingreso-fijo');
    }

    public function render()
    {
        return view('livewire.facturas.recurring-income-modal', [
            'clientes' => $this->clientesDisponibles(),
        ]);
    }
}
