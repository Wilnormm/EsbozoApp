<?php

namespace App\Livewire\Creditos;

use App\Models\Debt;
use App\Models\DebtPayment;
use Illuminate\Support\Collection;
use Illuminate\Validation\Rule;
use Livewire\Component;

/**
 * Modal Livewire anidado (hijo de `App\Livewire\Creditos\Index`) para
 * crear/editar un crédito/deuda. Mismo criterio que
 * `App\Livewire\Cuentas\CuentaModal::$selectedCardIds` ("Tarjetas
 * asignadas"): la sección de "Abonos" (registro de pagos) solo tiene
 * sentido editando un registro ya existente (`$debtId` no null) — un
 * registro recién creado no tiene abonos que mostrar todavía, así que el
 * admin guarda primero y vuelve a entrar en modo edición para registrar
 * pagos.
 */
class DeudaModal extends Component
{
    public ?int $debtId = null;

    public bool $esNueva = false;

    /**
     * @var 'deuda'|'credito'
     */
    public string $type = 'deuda';

    public string $name = '';

    public string $description = '';

    public string $totalAmount = '';

    public string $dueDate = '';

    public string $nuevoPagoMonto = '';

    public string $nuevoPagoFecha = '';

    public string $nuevoPagoNotas = '';

    public ?string $flashMessage = null;

    public function mount(?int $debtId = null, string $tipoPreseleccionado = 'deuda'): void
    {
        $this->esNueva = $debtId === null;
        $this->nuevoPagoFecha = now()->format('Y-m-d');

        if ($debtId === null) {
            $this->type = in_array($tipoPreseleccionado, ['deuda', 'credito'], true) ? $tipoPreseleccionado : 'deuda';

            return;
        }

        $debt = Debt::findOrFail($debtId);

        $this->debtId = $debt->id;
        $this->type = $debt->type;
        $this->name = $debt->name;
        $this->description = (string) $debt->description;
        $this->totalAmount = (string) $debt->total_amount;
        $this->dueDate = $debt->due_date?->format('Y-m-d') ?? '';
    }

    /**
     * @return Collection<int, DebtPayment>
     */
    public function pagos(): Collection
    {
        if (! $this->debtId) {
            return collect();
        }

        return DebtPayment::where('debt_id', $this->debtId)
            ->orderByDesc('payment_date')
            ->orderByDesc('id')
            ->get();
    }

    public function totalPagado(): float
    {
        return (float) $this->pagos()->sum('amount');
    }

    public function saldoPendiente(): float
    {
        return max(0.0, round((float) $this->totalAmount - $this->totalPagado(), 2));
    }

    public function progresoPago(): int
    {
        $total = (float) $this->totalAmount;

        if ($total <= 0.0) {
            return 0;
        }

        return (int) round(min(100, ($this->totalPagado() / $total) * 100));
    }

    /**
     * @return array<string, mixed>
     */
    protected function rules(): array
    {
        return [
            'type' => ['required', Rule::in(['deuda', 'credito'])],
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:1000'],
            'totalAmount' => ['required', 'numeric', 'min:0.01'],
            'dueDate' => ['nullable', 'date'],
        ];
    }

    /**
     * @return array<string, string>
     */
    protected function messages(): array
    {
        return [
            'name.required' => 'Escribe el nombre de la persona o entidad.',
            'totalAmount.required' => 'Escribe el monto total.',
            'totalAmount.min' => 'El monto total debe ser mayor a 0.',
        ];
    }

    public function guardar(): void
    {
        abort_if(auth()->user()->role !== 'admin', 403);

        $this->validate();

        $wasCreated = $this->debtId === null;
        $debt = $wasCreated ? new Debt(['created_by' => auth()->id()]) : Debt::findOrFail($this->debtId);

        $debt->fill([
            'type' => $this->type,
            'name' => $this->name,
            'description' => $this->description !== '' ? $this->description : null,
            'total_amount' => $this->totalAmount,
            'due_date' => $this->dueDate !== '' ? $this->dueDate : null,
        ]);
        $debt->save();

        $this->dispatch('deuda-guardada', debtId: $debt->id, wasCreated: $wasCreated);
    }

    public function agregarPago(): void
    {
        abort_if(auth()->user()->role !== 'admin', 403);

        if (! $this->debtId) {
            return;
        }

        $this->validate([
            'nuevoPagoMonto' => ['required', 'numeric', 'min:0.01'],
            'nuevoPagoFecha' => ['required', 'date'],
            'nuevoPagoNotas' => ['nullable', 'string', 'max:255'],
        ], [
            'nuevoPagoMonto.required' => 'Escribe el monto del abono.',
            'nuevoPagoMonto.min' => 'El monto debe ser mayor a 0.',
            'nuevoPagoFecha.required' => 'Elige la fecha del abono.',
        ]);

        DebtPayment::create([
            'debt_id' => $this->debtId,
            'amount' => $this->nuevoPagoMonto,
            'payment_date' => $this->nuevoPagoFecha,
            'notes' => $this->nuevoPagoNotas !== '' ? $this->nuevoPagoNotas : null,
            'created_by' => auth()->id(),
        ]);

        $this->nuevoPagoMonto = '';
        $this->nuevoPagoNotas = '';
        $this->nuevoPagoFecha = now()->format('Y-m-d');
        $this->flashMessage = 'Abono registrado correctamente.';
    }

    public function eliminarPago(int $paymentId): void
    {
        abort_if(auth()->user()->role !== 'admin', 403);

        DebtPayment::where('debt_id', $this->debtId)->where('id', $paymentId)->delete();
    }

    public function cerrar(): void
    {
        $this->dispatch('cerrar-modal-deuda');
    }

    public function render()
    {
        return view('livewire.creditos.deuda-modal', [
            'pagos' => $this->pagos(),
            'totalPagado' => $this->totalPagado(),
            'saldoPendiente' => $this->saldoPendiente(),
            'progresoPago' => $this->progresoPago(),
        ]);
    }
}
