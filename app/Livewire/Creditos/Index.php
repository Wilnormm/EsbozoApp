<?php

namespace App\Livewire\Creditos;

use App\Models\Debt;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Layout;
use Livewire\Attributes\On;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * Listado full-page de "Créditos/Deudas" (ruta `/creditos`, admin-only — la
 * ruta ya está protegida por el middleware `admin`, ver routes/web.php).
 * Brief: "registrar deudas y créditos pendientes y un registro de cuanto se
 * ha pagado de esa deuda... hasta que llegue a 0 (Visualizar solo para
 * administradores)".
 *
 * `type` distingue 'deuda' (la empresa le debe a alguien) de 'credito'
 * (alguien le debe a la empresa) — mismo listado, filtrable por uno u otro.
 * El estado "Activa"/"Saldada" nunca se guarda: se deriva siempre de
 * `total_amount` contra la suma de abonos (`App\Models\Debt::saldoPendiente()`),
 * así que el filtro de estado usa una subquery SQL equivalente (ver
 * `baseQuery()`) en vez de un campo de estado que podría desincronizarse.
 *
 * Mismo patrón que `App\Livewire\Cuentas\Index`: listado + modal de
 * crear/editar anidado (`DeudaModal`) + modal de confirmar eliminación,
 * todo dentro del único `<div>` raíz de la vista (footgun de Livewire
 * full-page ya documentado en varias vistas de esta app).
 */
#[Layout('layouts.app')]
class Index extends Component
{
    use WithPagination;

    #[Url(as: 'q', except: '')]
    public string $search = '';

    /**
     * @var ''|'deuda'|'credito'
     */
    #[Url(as: 'tipo', except: '')]
    public string $tipoFiltro = '';

    /**
     * @var ''|'activa'|'saldada'
     */
    #[Url(as: 'estado', except: '')]
    public string $estadoFiltro = '';

    public bool $showFormModal = false;

    public ?int $editingDebtId = null;

    /**
     * Tipo preseleccionado al crear un registro nuevo (los botones "+ Deuda"
     * / "+ Crédito" del encabezado lo fijan) — ver `crear()`.
     *
     * @var 'deuda'|'credito'
     */
    public string $tipoPreseleccionado = 'deuda';

    /**
     * Ver `Cuentas\Index::$formNonce` — mismo propósito: forzar un
     * `wire:key` fresco al abrir "Nuevo registro" varias veces seguidas.
     */
    public int $formNonce = 0;

    public bool $showDeleteModal = false;

    public ?int $deletingDebtId = null;

    public ?string $flashMessage = null;

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedTipoFiltro(): void
    {
        $this->resetPage();
    }

    public function updatedEstadoFiltro(): void
    {
        $this->resetPage();
    }

    public function crear(string $tipo = 'deuda'): void
    {
        $this->editingDebtId = null;
        $this->tipoPreseleccionado = in_array($tipo, ['deuda', 'credito'], true) ? $tipo : 'deuda';
        $this->formNonce++;
        $this->showFormModal = true;
    }

    public function editar(int $debtId): void
    {
        $this->editingDebtId = $debtId;
        $this->showFormModal = true;
    }

    #[On('deuda-guardada')]
    public function onDeudaGuardada(int $debtId, bool $wasCreated): void
    {
        $this->showFormModal = false;
        $this->editingDebtId = null;
        $this->flashMessage = $wasCreated ? 'Registro creado correctamente.' : 'Registro actualizado correctamente.';
    }

    #[On('cerrar-modal-deuda')]
    public function cerrarModalDeuda(): void
    {
        $this->showFormModal = false;
        $this->editingDebtId = null;
    }

    public function confirmarEliminar(int $debtId): void
    {
        $this->deletingDebtId = $debtId;
        $this->showDeleteModal = true;
    }

    public function cancelarEliminar(): void
    {
        $this->showDeleteModal = false;
        $this->deletingDebtId = null;
    }

    public function eliminar(): void
    {
        Debt::find($this->deletingDebtId)?->delete();

        $this->flashMessage = 'Registro eliminado correctamente.';
        $this->showDeleteModal = false;
        $this->deletingDebtId = null;
        $this->resetPage();
    }

    /**
     * @return Builder<Debt>
     */
    private function baseQuery(): Builder
    {
        $query = Debt::query();

        if ($this->search !== '') {
            $query->where(function ($q) {
                $q->where('name', 'like', '%'.$this->search.'%')
                    ->orWhere('description', 'like', '%'.$this->search.'%');
            });
        }

        if ($this->tipoFiltro !== '') {
            $query->where('type', $this->tipoFiltro);
        }

        // El estado (Activa/Saldada) no es una columna — se deriva de
        // total_amount vs. la suma de debt_payments (ver docblock de la
        // clase), así que el filtro reproduce esa misma resta como subquery
        // SQL correlacionada (soportada igual en SQLite/MySQL) en vez de
        // cargar todo a PHP para filtrar ahí y romper la paginación.
        if ($this->estadoFiltro === 'saldada') {
            $query->whereRaw('total_amount <= COALESCE((select sum(amount) from debt_payments where debt_payments.debt_id = debts.id), 0)');
        } elseif ($this->estadoFiltro === 'activa') {
            $query->whereRaw('total_amount > COALESCE((select sum(amount) from debt_payments where debt_payments.debt_id = debts.id), 0)');
        }

        return $query;
    }

    /**
     * Suma pendiente de todos los registros de un tipo — para los widgets de
     * resumen del encabezado. `withSum` evita el N+1 de cargar cada
     * `payments` por separado.
     */
    private function resumenPendientePorTipo(string $tipo): float
    {
        return (float) Debt::where('type', $tipo)
            ->withSum('payments', 'amount')
            ->get()
            ->sum(fn (Debt $debt) => max(0.0, (float) $debt->total_amount - (float) ($debt->payments_sum_amount ?? 0)));
    }

    public function render()
    {
        $debts = $this->baseQuery()
            ->with('payments')
            ->orderByDesc('created_at')
            ->paginate(10);

        return view('livewire.creditos.index', [
            'debts' => $debts,
            'totalDeudaPendiente' => $this->resumenPendientePorTipo('deuda'),
            'totalCreditoPendiente' => $this->resumenPendientePorTipo('credito'),
        ]);
    }
}
