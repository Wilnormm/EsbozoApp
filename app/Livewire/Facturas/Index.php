<?php

namespace App\Livewire\Facturas;

use App\Models\Alert;
use App\Models\Client;
use App\Models\ExchangeRate;
use App\Models\Expense;
use App\Models\Invoice;
use App\Models\OutOfPocketExpense;
use App\Models\OverheadExpense;
use App\Models\PayrollPayment;
use App\Models\RecurringIncome;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Livewire\Attributes\Layout;
use Livewire\Attributes\On;
use Livewire\Attributes\Session;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * Listado full-page de "Finanzas": pestañas Ingresos / Egresos dentro del
 * MISMO componente (no dos componentes separados) — el modal de factura y
 * el modal de egreso ya vivían anidados aquí desde antes (ver footgun de
 * Livewire full-page en `resources/views/livewire/facturas/index.blade.php`),
 * partirlos en dos componentes distintos duplicaría ese riesgo sin
 * necesidad. `$tab` decide qué sección se muestra; ambas comparten el mismo
 * `wire:id`.
 *
 * Reportes vive en su propia ruta/componente (`App\Livewire\Reportes\Index`)
 * — la pestaña "Reportes" del tab-bar es un link normal hacia allá, no un
 * tercer estado de `$tab` (son gráficas Chart.js independientes, fusionarlas
 * aquí no aporta nada y sí arriesga el footgun de wire:ignore).
 */
#[Layout('layouts.app')]
class Index extends Component
{
    use WithPagination;

    #[Url(as: 'tab', except: 'ingresos')]
    public string $tab = 'ingresos';

    /**
     * Divisa de visualización en la pestaña Ingresos — persistida por sesión
     * de navegador (brief: toggle USD/COP). Los montos guardados en DB
     * siguen siendo USD siempre; esto es puramente de presentación.
     */
    #[Session]
    public string $moneda = 'USD';

    #[Url(as: 'q', except: '')]
    public string $search = '';

    #[Url(except: '')]
    public string $estado = '';

    #[Url(as: 'cliente', except: '')]
    public string $clienteId = '';

    #[Url(as: 'desde', except: '')]
    public string $fechaDesde = '';

    #[Url(as: 'hasta', except: '')]
    public string $fechaHasta = '';

    /**
     * Orden de la tabla de facturas (brief: "el filtro de facturas debe
     * tener la opción de ordenar por número de factura, por cliente,
     * fecha, estado y monto, pero el más importante es por factura ID...
     * este debe ser el orden predeterminado").
     *
     * @var 'id'|'cliente'|'fecha'|'estado'|'monto'
     */
    #[Url(as: 'orden', except: 'id')]
    public string $orden = 'id';

    /**
     * Histórico por año/mes (brief: "agregar un histórico de facturas por
     * año y por mes para que sea más fácil encontrarlas") — filtran sobre
     * `issue_date` igual que fechaDesde/fechaHasta, pero como selects en vez
     * de tener que escoger un rango de fechas exacto.
     */
    #[Url(as: 'anio', except: '')]
    public string $anioFiltro = '';

    #[Url(as: 'mes', except: '')]
    public string $mesFiltro = '';

    /**
     * Filtro por divisa de la factura (brief: "debe añadirse filtro por
     * moneda en finanzas") — distinto del toggle `$moneda` de arriba (ese es
     * puramente de presentación/conversión). `currency` sí es un dato real
     * de la factura: en qué divisa se le facturó al cliente (ver
     * `App\Models\Invoice::$currency` y `FacturaModal::monedas()`).
     */
    #[Url(as: 'moneda_f', except: '')]
    public string $monedaFiltro = '';

    /**
     * Filtros de Egresos/Nómina (pestaña Egresos) — independientes de
     * año/mes de Ingresos porque viven en una pestaña distinta del mismo
     * componente y filtran otra cosa (`Expense::date`/`PayrollPayment::payment_date`,
     * no `Invoice::issue_date`).
     */
    #[Url(as: 'e_anio', except: '')]
    public string $egresoAnioFiltro = '';

    #[Url(as: 'e_mes', except: '')]
    public string $egresoMesFiltro = '';

    /**
     * Filtros nuevos del rediseño de Egresos (mockup: categoría, responsable/
     * proveedor, forma de pago, estado) — reactivos sobre la tabla
     * "Histórico de egresos", independientes de año/mes de arriba.
     */
    #[Url(as: 'e_categoria', except: '')]
    public string $egresoCategoriaFiltro = '';

    #[Url(as: 'e_proveedor', except: '')]
    public string $egresoProveedorFiltro = '';

    #[Url(as: 'e_metodo', except: '')]
    public string $egresoMetodoFiltro = '';

    #[Url(as: 'e_estado', except: '')]
    public string $egresoEstadoFiltro = '';

    /**
     * Modo del resumen combinado "Egresos + Nómina" (brief: "sumar egresos y
     * nóminas en un apartado diferente... que se pueda filtrar por mes e
     * histórico"): 'mes' usa el mes de referencia de egresos (arriba),
     * 'historico' sume todo lo registrado sin importar fecha.
     *
     * @var 'mes'|'historico'
     */
    #[Url(as: 'resumen_gastos', except: 'mes')]
    public string $resumenGastosPeriodo = 'mes';

    /**
     * "Debe haber una opción en cada pestaña que permita ocultar los montos"
     * — un solo toggle (persistido por sesión) porque Ingresos/Egresos viven
     * en el mismo componente; oculta todas las cifras monetarias de ambas
     * pestañas sin afectar el resto de los datos (fechas, clientes, estado).
     */
    #[Session]
    public bool $montosOcultos = false;

    public bool $showFormModal = false;

    public ?int $editingInvoiceId = null;

    public int $formNonce = 0;

    /**
     * Cotizador de precios (brief: "el cotizador debe ser un forms al lado
     * del botón de crear nueva factura") — no edita nada existente, cada
     * apertura es una cotización nueva en blanco (por eso no hay
     * "editingCotizadorId", a diferencia de `editingInvoiceId`).
     */
    public bool $showCotizadorModal = false;

    public int $cotizadorModalNonce = 0;

    public bool $showDeleteModal = false;

    public ?int $deletingInvoiceId = null;

    public bool $showAnularModal = false;

    public ?int $anulandoInvoiceId = null;

    public bool $showExpenseModal = false;

    public ?int $editingExpenseId = null;

    public int $expenseFormNonce = 0;

    public bool $showExpenseDeleteModal = false;

    public ?int $deletingExpenseId = null;

    /**
     * Modales de la pestaña "Clientes fijos" — mismo patrón mini-CRUD que
     * showExpenseModal/showExpenseDeleteModal de arriba.
     */
    public bool $showRecurringIncomeModal = false;

    public ?int $editingRecurringIncomeId = null;

    public int $recurringIncomeFormNonce = 0;

    public bool $showRecurringIncomeDeleteModal = false;

    public ?int $deletingRecurringIncomeId = null;

    public bool $showOutOfPocketModal = false;

    public ?int $editingOutOfPocketId = null;

    public int $outOfPocketFormNonce = 0;

    public bool $showOutOfPocketDeleteModal = false;

    public ?int $deletingOutOfPocketId = null;

    /**
     * Buscador de la pestaña "Clientes fijos" (filtra "Ingresos mensuales
     * fijos" por nombre de cliente) — propiedad propia, NO reutiliza
     * `$search` de Ingresos: son pestañas distintas del mismo componente y
     * cambiar de pestaña no debe arrastrar un texto de búsqueda ajeno.
     */
    #[Url(as: 'cf_q', except: '')]
    public string $clientesFijosSearch = '';

    public ?string $flashMessage = null;

    /**
     * Valores crudos de `Invoice::status` en el orden que deben aparecer en
     * el dropdown de filtro (value => label humanizado).
     *
     * @return array<string, string>
     */
    public function estadosDisponibles(): array
    {
        return [
            'borrador' => 'Borrador',
            'pagada' => 'Pagada',
            'pendiente' => 'Pendiente',
            'vencida' => 'Vencida',
            'en_progreso' => 'En progreso',
            'anulada' => 'Anulada',
        ];
    }

    /**
     * @return Collection<int, Client>
     */
    public function clientesDisponibles(): Collection
    {
        return Client::query()->orderBy('name')->get(['id', 'name']);
    }

    /**
     * Años con al menos una factura emitida, más reciente primero — para el
     * select del histórico por año.
     *
     * @return array<int, int>
     */
    public function aniosDisponibles(): array
    {
        // En memoria (no DISTINCT/YEAR() por SQL) para no depender de una
        // función de fecha específica de MySQL vs SQLite (tests) — el
        // volumen de facturas de esta agencia hace el costo irrelevante.
        return Invoice::query()
            ->pluck('issue_date')
            ->map(fn ($fecha) => $fecha->year)
            ->unique()
            ->sortDesc()
            ->values()
            ->all();
    }

    /**
     * @return array<int, string>
     */
    public function mesesDisponibles(): array
    {
        return [
            1 => 'Enero', 2 => 'Febrero', 3 => 'Marzo', 4 => 'Abril',
            5 => 'Mayo', 6 => 'Junio', 7 => 'Julio', 8 => 'Agosto',
            9 => 'Septiembre', 10 => 'Octubre', 11 => 'Noviembre', 12 => 'Diciembre',
        ];
    }

    /**
     * Mismas divisas que `App\Livewire\Facturas\FacturaModal::monedas()` —
     * valores crudos de `Invoice::currency` => etiqueta para el filtro.
     *
     * @return array<string, string>
     */
    public function monedasDisponibles(): array
    {
        return [
            'USD' => 'USD - Dólar estadounidense',
            'MXN' => 'MXN - Peso mexicano',
            'COP' => 'COP - Peso colombiano',
            'EUR' => 'EUR - Euro',
        ];
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedEstado(): void
    {
        $this->resetPage();
    }

    public function updatedOrden(): void
    {
        $this->resetPage();
    }

    public function updatedAnioFiltro(): void
    {
        $this->resetPage();
    }

    public function updatedMesFiltro(): void
    {
        $this->resetPage();
    }

    public function updatedClienteId(): void
    {
        $this->resetPage();
    }

    public function updatedFechaDesde(): void
    {
        $this->resetPage();
    }

    public function updatedFechaHasta(): void
    {
        $this->resetPage();
    }

    public function updatedMonedaFiltro(): void
    {
        $this->resetPage();
    }

    public function limpiarFiltros(): void
    {
        $this->reset(['search', 'estado', 'clienteId', 'fechaDesde', 'fechaHasta', 'orden', 'anioFiltro', 'mesFiltro', 'monedaFiltro']);
        $this->resetPage();
    }

    public function updatedEgresoAnioFiltro(): void
    {
        $this->resetPage('egresosPage');
    }

    public function updatedEgresoMesFiltro(): void
    {
        $this->resetPage('egresosPage');
    }

    public function updatedEgresoCategoriaFiltro(): void
    {
        $this->resetPage('egresosPage');
    }

    public function updatedEgresoProveedorFiltro(): void
    {
        $this->resetPage('egresosPage');
    }

    public function updatedEgresoMetodoFiltro(): void
    {
        $this->resetPage('egresosPage');
    }

    public function updatedEgresoEstadoFiltro(): void
    {
        $this->resetPage('egresosPage');
    }

    public function limpiarFiltrosEgresos(): void
    {
        $this->reset(['egresoAnioFiltro', 'egresoMesFiltro', 'egresoCategoriaFiltro', 'egresoProveedorFiltro', 'egresoMetodoFiltro', 'egresoEstadoFiltro']);
        $this->resetPage('egresosPage');
    }

    public function verResumenGastosMes(): void
    {
        $this->resumenGastosPeriodo = 'mes';
    }

    public function verResumenGastosHistorico(): void
    {
        $this->resumenGastosPeriodo = 'historico';
    }

    public function verIngresos(): void
    {
        $this->tab = 'ingresos';
    }

    public function verEgresos(): void
    {
        $this->tab = 'egresos';
    }

    public function verClientesFijos(): void
    {
        $this->tab = 'clientes_fijos';
    }

    public function usarUsd(): void
    {
        $this->moneda = 'USD';
    }

    public function usarCop(): void
    {
        $this->moneda = 'COP';
    }

    public function toggleMontosOcultos(): void
    {
        $this->montosOcultos = ! $this->montosOcultos;
    }

    /**
     * Envuelve un monto ya formateado (p. ej. el resultado de
     * `formatearMonto()` o un `number_format(...)` manual) y lo reemplaza por
     * una máscara mientras `montosOcultos` esté activo.
     */
    public function mostrarOMascara(string $montoFormateado): string
    {
        return $this->montosOcultos ? '••••••' : $montoFormateado;
    }

    /**
     * Formatea un monto (siempre almacenado en USD) según la divisa de
     * visualización activa — usa la última tasa sincronizada por
     * `exchange-rate:sync` (ver `App\Models\ExchangeRate`). Si `moneda` es
     * COP pero todavía no hay ninguna tasa sincronizada (p. ej. recién
     * desplegado), cae de vuelta a USD sin romper la vista.
     */
    public function formatearMonto(float $montoUsd): string
    {
        if ($this->moneda === 'COP') {
            $tasa = ExchangeRate::latestRate();

            if ($tasa) {
                return '$'.number_format($montoUsd * (float) $tasa->usd_to_cop, 0).' COP';
            }
        }

        return '$'.number_format($montoUsd, 2).' USD';
    }

    public function crear(): void
    {
        $this->editingInvoiceId = null;
        $this->formNonce++;
        $this->showFormModal = true;
    }

    public function abrirCotizador(): void
    {
        $this->cotizadorModalNonce++;
        $this->showCotizadorModal = true;
    }

    #[On('cerrar-modal-cotizador')]
    public function cerrarModalCotizador(): void
    {
        $this->showCotizadorModal = false;
    }

    public function editar(int $invoiceId): void
    {
        $this->editingInvoiceId = $invoiceId;
        $this->formNonce++;
        $this->showFormModal = true;
    }

    #[On('factura-guardada')]
    public function onFacturaGuardada(int $invoiceId, bool $wasCreated): void
    {
        $this->showFormModal = false;
        $this->editingInvoiceId = null;
        $this->flashMessage = $wasCreated ? 'Factura creada correctamente.' : 'Factura actualizada correctamente.';
    }

    #[On('cerrar-modal-factura')]
    public function cerrarModalFactura(): void
    {
        $this->showFormModal = false;
        $this->editingInvoiceId = null;
    }

    public function confirmarEliminar(int $invoiceId): void
    {
        $this->deletingInvoiceId = $invoiceId;
        $this->showDeleteModal = true;
    }

    public function cancelarEliminar(): void
    {
        $this->showDeleteModal = false;
        $this->deletingInvoiceId = null;
    }

    /**
     * Soft delete real (`SoftDeletes` en el modelo `Invoice`).
     */
    public function eliminar(): void
    {
        if ($this->deletingInvoiceId) {
            Invoice::find($this->deletingInvoiceId)?->delete();
        }

        $this->showDeleteModal = false;
        $this->deletingInvoiceId = null;
        $this->flashMessage = 'Contenido eliminado correctamente.';
        $this->resetPage();
    }

    /**
     * Confirmación con modal de marca (mismo patrón que "Eliminar"), no
     * `wire:confirm` nativo del navegador — deviation conocida #2 del brief
     * de fidelidad de diseño. El texto dentro del modal deja explícito que
     * anula, no elimina.
     */
    public function confirmarAnular(int $invoiceId): void
    {
        $this->anulandoInvoiceId = $invoiceId;
        $this->showAnularModal = true;
    }

    public function cancelarAnular(): void
    {
        $this->showAnularModal = false;
        $this->anulandoInvoiceId = null;
    }

    /**
     * Acción de negocio distinta a eliminar: cambia `status` a `anulada` sin
     * borrar el registro (brief Fase 5, punto 4).
     */
    public function anular(): void
    {
        $invoice = $this->anulandoInvoiceId ? Invoice::find($this->anulandoInvoiceId) : null;

        if ($invoice && $invoice->status !== 'anulada') {
            $invoice->status = 'anulada';
            $invoice->save();

            $this->flashMessage = 'Factura anulada correctamente.';
        }

        $this->showAnularModal = false;
        $this->anulandoInvoiceId = null;
    }

    /**
     * Saca una factura BORRADOR (ver `Invoice::borradorDelMes()`, alimentada
     * por el botón "Facturable" de las tarjetas del tablero) del estado de
     * borrador — pasa a `pendiente`, el mismo punto de partida que una
     * factura creada normalmente desde este módulo. Acción manual y
     * explícita: una tarjeta marcada "Facturable" nunca emite la factura por
     * sí sola (brief: "que no se emita la factura, solo sería agregar ese
     * concepto").
     */
    public function emitirBorrador(int $invoiceId): void
    {
        $invoice = Invoice::find($invoiceId);

        if (! $invoice || $invoice->status !== 'borrador') {
            return;
        }

        $invoice->status = 'pendiente';
        $invoice->save();

        $this->flashMessage = 'Factura emitida correctamente.';
    }

    /**
     * Marca la factura como pagada y genera la Alert `pago_recibido`
     * correspondiente (brief Fase 5, punto 6). `InvoiceObserver::saved()`
     * (ya cableado desde Fase 1) recalcula el estado de deuda del cliente en
     * la misma operación.
     */
    public function marcarPagada(int $invoiceId): void
    {
        $invoice = Invoice::find($invoiceId);

        if (! $invoice || $invoice->status === 'pagada') {
            return;
        }

        $invoice->status = 'pagada';
        $invoice->save();

        Alert::create([
            'user_id' => null,
            'title' => 'Pago recibido',
            'body' => sprintf(
                'Se recibió el pago de la factura %s por $%s de %s.',
                $invoice->code,
                number_format((float) $invoice->total, 2),
                $invoice->client_name,
            ),
            'type' => 'pago_recibido',
            'related_type' => Invoice::class,
            'related_id' => $invoice->id,
        ]);

        $this->flashMessage = 'Factura marcada como pagada.';
    }

    public function crearEgreso(): void
    {
        $this->editingExpenseId = null;
        $this->expenseFormNonce++;
        $this->showExpenseModal = true;
    }

    public function editarEgreso(int $expenseId): void
    {
        $this->editingExpenseId = $expenseId;
        $this->expenseFormNonce++;
        $this->showExpenseModal = true;
    }

    #[On('egreso-guardado')]
    public function onEgresoGuardado(int $expenseId, bool $wasCreated): void
    {
        $this->showExpenseModal = false;
        $this->editingExpenseId = null;
        $this->flashMessage = $wasCreated ? 'Egreso registrado correctamente.' : 'Egreso actualizado correctamente.';
    }

    #[On('cerrar-modal-egreso')]
    public function cerrarModalEgreso(): void
    {
        $this->showExpenseModal = false;
        $this->editingExpenseId = null;
    }

    public function confirmarEliminarEgreso(int $expenseId): void
    {
        $this->deletingExpenseId = $expenseId;
        $this->showExpenseDeleteModal = true;
    }

    public function cancelarEliminarEgreso(): void
    {
        $this->showExpenseDeleteModal = false;
        $this->deletingExpenseId = null;
    }

    public function eliminarEgreso(): void
    {
        if ($this->deletingExpenseId) {
            Expense::find($this->deletingExpenseId)?->delete();
        }

        $this->showExpenseDeleteModal = false;
        $this->deletingExpenseId = null;
        $this->flashMessage = 'Egreso eliminado correctamente.';
    }

    public function crearIngresoFijo(): void
    {
        $this->editingRecurringIncomeId = null;
        $this->recurringIncomeFormNonce++;
        $this->showRecurringIncomeModal = true;
    }

    public function editarIngresoFijo(int $recurringIncomeId): void
    {
        $this->editingRecurringIncomeId = $recurringIncomeId;
        $this->recurringIncomeFormNonce++;
        $this->showRecurringIncomeModal = true;
    }

    #[On('ingreso-fijo-guardado')]
    public function onIngresoFijoGuardado(): void
    {
        $this->showRecurringIncomeModal = false;
        $this->editingRecurringIncomeId = null;
        $this->flashMessage = 'Ingreso fijo guardado correctamente.';
    }

    #[On('cerrar-modal-ingreso-fijo')]
    public function cerrarModalIngresoFijo(): void
    {
        $this->showRecurringIncomeModal = false;
        $this->editingRecurringIncomeId = null;
    }

    public function confirmarEliminarIngresoFijo(int $recurringIncomeId): void
    {
        $this->deletingRecurringIncomeId = $recurringIncomeId;
        $this->showRecurringIncomeDeleteModal = true;
    }

    public function cancelarEliminarIngresoFijo(): void
    {
        $this->showRecurringIncomeDeleteModal = false;
        $this->deletingRecurringIncomeId = null;
    }

    public function eliminarIngresoFijo(): void
    {
        if ($this->deletingRecurringIncomeId) {
            RecurringIncome::find($this->deletingRecurringIncomeId)?->delete();
        }

        $this->showRecurringIncomeDeleteModal = false;
        $this->deletingRecurringIncomeId = null;
        $this->flashMessage = 'Ingreso fijo eliminado correctamente.';
    }

    public function crearAportePersonal(): void
    {
        $this->editingOutOfPocketId = null;
        $this->outOfPocketFormNonce++;
        $this->showOutOfPocketModal = true;
    }

    public function editarAportePersonal(int $outOfPocketExpenseId): void
    {
        $this->editingOutOfPocketId = $outOfPocketExpenseId;
        $this->outOfPocketFormNonce++;
        $this->showOutOfPocketModal = true;
    }

    #[On('aporte-personal-guardado')]
    public function onAportePersonalGuardado(): void
    {
        $this->showOutOfPocketModal = false;
        $this->editingOutOfPocketId = null;
        $this->flashMessage = 'Aporte guardado correctamente.';
    }

    #[On('cerrar-modal-aporte-personal')]
    public function cerrarModalAportePersonal(): void
    {
        $this->showOutOfPocketModal = false;
        $this->editingOutOfPocketId = null;
    }

    public function confirmarEliminarAportePersonal(int $outOfPocketExpenseId): void
    {
        $this->deletingOutOfPocketId = $outOfPocketExpenseId;
        $this->showOutOfPocketDeleteModal = true;
    }

    public function cancelarEliminarAportePersonal(): void
    {
        $this->showOutOfPocketDeleteModal = false;
        $this->deletingOutOfPocketId = null;
    }

    /**
     * Scoped por `auth()->id()`: un admin nunca elimina el aporte de otro,
     * ni pasando un id ajeno a mano (mismo criterio que `RecurringIncomeModal`
     * al editar).
     */
    public function eliminarAportePersonal(): void
    {
        if ($this->deletingOutOfPocketId) {
            OutOfPocketExpense::where('user_id', auth()->id())->find($this->deletingOutOfPocketId)?->delete();
        }

        $this->showOutOfPocketDeleteModal = false;
        $this->deletingOutOfPocketId = null;
        $this->flashMessage = 'Aporte eliminado correctamente.';
    }

    /**
     * @return Builder<Invoice>
     */
    private function baseQuery()
    {
        // with('client'): la tabla muestra la foto de perfil del cliente si
        // tiene una (Client::photo_path) — sin esto cada fila dispara su
        // propia query N+1 para resolver `$invoice->client`.
        $query = Invoice::with('client');

        if ($this->estado !== '') {
            $query->where('status', $this->estado);
        }

        if ($this->clienteId !== '') {
            $query->where('client_id', $this->clienteId);
        }

        if ($this->fechaDesde !== '') {
            $query->whereDate('issue_date', '>=', $this->fechaDesde);
        }

        if ($this->fechaHasta !== '') {
            $query->whereDate('issue_date', '<=', $this->fechaHasta);
        }

        if ($this->anioFiltro !== '') {
            $query->whereYear('issue_date', $this->anioFiltro);
        }

        if ($this->mesFiltro !== '') {
            $query->whereMonth('issue_date', $this->mesFiltro);
        }

        if ($this->monedaFiltro !== '') {
            $query->where('currency', $this->monedaFiltro);
        }

        if ($this->search !== '') {
            $query->where(function ($q) {
                $q->where('code', 'like', '%'.$this->search.'%')
                    ->orWhere('client_name', 'like', '%'.$this->search.'%');
            });
        }

        return $query;
    }

    /**
     * Rango [inicio, fin] de un mes calendario dado.
     *
     * @return array{0: Carbon, 1: Carbon}
     */
    private function rangoDelMes(int $anio, int $mes): array
    {
        $inicio = Carbon::create($anio, $mes, 1)->startOfMonth();

        return [$inicio, $inicio->copy()->endOfMonth()];
    }

    /**
     * Mes/año que las tarjetas de "Ingresos" usan como "mes de referencia"
     * (brief: "al filtrar por meses en finanzas, deben cambiar los ingresos
     * totales y mensuales correspondientes a ese mes filtrado") — el mes/año
     * elegido en el filtro Año/Mes si hay uno, si no el mes calendario real
     * de hoy (comportamiento previo, sin filtro).
     *
     * @return array{0: int, 1: int} [año, mes]
     */
    private function ingresosMesReferencia(): array
    {
        return [
            $this->anioFiltro !== '' ? (int) $this->anioFiltro : now()->year,
            $this->mesFiltro !== '' ? (int) $this->mesFiltro : now()->month,
        ];
    }

    /**
     * Etiqueta legible del mes de referencia de Ingresos (p. ej. "Julio
     * 2026") — reemplaza el "Ingresos del mes" fijo de la tarjeta resumen
     * para dejar explícito CUÁL mes se está mostrando cuando hay un filtro
     * activo.
     */
    public function ingresosMesReferenciaLabel(): string
    {
        [$anio, $mes] = $this->ingresosMesReferencia();

        return $this->mesesDisponibles()[$mes].' '.$anio;
    }

    /**
     * Si hay algún filtro que afecte a las tarjetas resumen de Ingresos
     * (cliente/moneda/año/mes) — usado para relabel "Ingresos totales" a
     * "Total facturado (filtrado)" y dejar claro que ya no es el histórico
     * completo.
     */
    public function ingresosFiltroActivo(): bool
    {
        return $this->clienteId !== '' || $this->monedaFiltro !== '' || $this->anioFiltro !== '' || $this->mesFiltro !== '';
    }

    /**
     * Query base de "ingresos" (facturas YA COBRADAS) que alimenta las
     * tarjetas resumen — reacciona a cliente/moneda/año/mes, pero a
     * propósito ignora `estado`/`search`/`orden`/`fechaDesde`/`fechaHasta`:
     * el resumen siempre representa dinero cobrado (status pagada), sin
     * importar qué estado esté mostrando la tabla de facturas de abajo.
     *
     * @return Builder<Invoice>
     */
    private function ingresosPagadasQuery(): Builder
    {
        $query = Invoice::where('status', 'pagada');

        if ($this->clienteId !== '') {
            $query->where('client_id', $this->clienteId);
        }

        if ($this->monedaFiltro !== '') {
            $query->where('currency', $this->monedaFiltro);
        }

        if ($this->anioFiltro !== '') {
            $query->whereYear('issue_date', $this->anioFiltro);
        }

        if ($this->mesFiltro !== '') {
            $query->whereMonth('issue_date', $this->mesFiltro);
        }

        return $query;
    }

    /**
     * Mismos filtros que `ingresosPagadasQuery()` pero para facturas AÚN NO
     * cobradas (pendiente/vencida/en_progreso) — alimenta la tarjeta
     * "Pendiente por cobrar". `anulada`/`borrador` quedan fuera a propósito:
     * no representan dinero que la agencia esté esperando cobrar.
     *
     * @return Builder<Invoice>
     */
    private function ingresosPendientesQuery(): Builder
    {
        $query = Invoice::whereIn('status', ['pendiente', 'vencida', 'en_progreso']);

        if ($this->clienteId !== '') {
            $query->where('client_id', $this->clienteId);
        }

        if ($this->monedaFiltro !== '') {
            $query->where('currency', $this->monedaFiltro);
        }

        if ($this->anioFiltro !== '') {
            $query->whereYear('issue_date', $this->anioFiltro);
        }

        if ($this->mesFiltro !== '') {
            $query->whereMonth('issue_date', $this->mesFiltro);
        }

        return $query;
    }

    /**
     * Segunda fila de métricas de Ingresos (brief: mockup con "Facturas
     * vencidas / Cliente con mayor facturación / Promedio por factura /
     * Mejor día de facturación / Tasa de cobranza") — a propósito una
     * ventana FIJA de los últimos 30 días, no reactiva a los filtros de
     * arriba (cliente/moneda/año/mes): son métricas de pulso reciente del
     * negocio, no un desglose histórico filtrable como las tarjetas
     * principales.
     *
     * @return array{
     *     facturasVencidasCount: int, facturasVencidasMonto: float,
     *     clienteTopNombre: ?string, clienteTopMonto: float,
     *     promedioPorFactura: float,
     *     mejorDiaFecha: ?Carbon, mejorDiaMonto: float,
     *     tasaCobranza: float,
     * }
     */
    private function ingresosSegundaFila(): array
    {
        $desde30Dias = now()->subDays(30)->startOfDay();

        $vencidas = Invoice::where('status', 'vencida');

        $clienteTop = Invoice::where('status', 'pagada')
            ->selectRaw('client_name, SUM(total) as total_facturado')
            ->groupBy('client_name')
            ->orderByDesc('total_facturado')
            ->first();

        $pagadasCount = (int) Invoice::where('status', 'pagada')->count();
        $pagadasMonto = (float) Invoice::where('status', 'pagada')->sum('total');

        $pagadasUltimos30 = Invoice::where('status', 'pagada')->where('issue_date', '>=', $desde30Dias);
        $mejorDia = $pagadasUltimos30->clone()
            ->selectRaw('issue_date, SUM(total) as total_dia')
            ->groupBy('issue_date')
            ->orderByDesc('total_dia')
            ->first();

        $emitidasUltimos30 = (int) Invoice::whereIn('status', ['pagada', 'pendiente', 'vencida', 'en_progreso'])
            ->where('issue_date', '>=', $desde30Dias)
            ->count();
        $pagadasCountUltimos30 = (int) $pagadasUltimos30->clone()->count();

        return [
            'facturasVencidasCount' => (int) $vencidas->clone()->count(),
            'facturasVencidasMonto' => (float) $vencidas->clone()->sum('total'),
            'clienteTopNombre' => $clienteTop?->client_name,
            'clienteTopMonto' => (float) ($clienteTop?->total_facturado ?? 0),
            'promedioPorFactura' => $pagadasCount > 0 ? round($pagadasMonto / $pagadasCount, 2) : 0.0,
            'mejorDiaFecha' => $mejorDia?->issue_date,
            'mejorDiaMonto' => (float) ($mejorDia?->total_dia ?? 0),
            'tasaCobranza' => $emitidasUltimos30 > 0 ? round(($pagadasCountUltimos30 / $emitidasUltimos30) * 100, 1) : 0.0,
        ];
    }

    /**
     * Mismo concepto que `ingresosMesReferencia()` pero para la pestaña
     * Egresos (`egresoAnioFiltro`/`egresoMesFiltro`, independientes de los
     * de Ingresos).
     *
     * @return array{0: int, 1: int} [año, mes]
     */
    private function egresosMesReferencia(): array
    {
        return [
            $this->egresoAnioFiltro !== '' ? (int) $this->egresoAnioFiltro : now()->year,
            $this->egresoMesFiltro !== '' ? (int) $this->egresoMesFiltro : now()->month,
        ];
    }

    public function egresosMesReferenciaLabel(): string
    {
        [$anio, $mes] = $this->egresosMesReferencia();

        return $this->mesesDisponibles()[$mes].' '.$anio;
    }

    /**
     * @return array<string, string>
     */
    public function categoriasEgresoDisponibles(): array
    {
        return Expense::categorias();
    }

    /**
     * @return array<string, string>
     */
    public function metodosPagoEgresoDisponibles(): array
    {
        return Expense::metodosPagoLabels();
    }

    /**
     * @return array<string, string>
     */
    public function estadosEgresoDisponibles(): array
    {
        return Expense::estadosLabels();
    }

    /**
     * Query base de la tabla "Histórico de egresos" — año/mes de referencia
     * + los 4 filtros nuevos del mockup (categoría/proveedor/forma de pago/
     * estado). A propósito NO alimenta las tarjetas/gráficas de arriba (ver
     * docblock de `egresosSegundaFila()`): esos siempre representan el mes
     * de referencia completo, sin importar qué esté filtrando la tabla.
     *
     * @return Builder<Expense>
     */
    private function egresosQuery(): Builder
    {
        return Expense::query()
            ->when($this->egresoAnioFiltro !== '', fn ($q) => $q->whereYear('date', $this->egresoAnioFiltro))
            ->when($this->egresoMesFiltro !== '', fn ($q) => $q->whereMonth('date', $this->egresoMesFiltro))
            ->when($this->egresoCategoriaFiltro !== '', fn ($q) => $q->where('category', $this->egresoCategoriaFiltro))
            ->when($this->egresoProveedorFiltro !== '', fn ($q) => $q->where('provider', 'like', '%'.$this->egresoProveedorFiltro.'%'))
            ->when($this->egresoMetodoFiltro !== '', fn ($q) => $q->where('payment_method', $this->egresoMetodoFiltro))
            ->when($this->egresoEstadoFiltro !== '', fn ($q) => $q->where('status', $this->egresoEstadoFiltro));
    }

    /**
     * Mismo registro de gastos fijos diarios (Internet/Luz/Oficina) que usa
     * `App\Livewire\Calculadora\Index` y `App\Livewire\Facturas\CotizadorModal`
     * para el costo por hora/día — se reutiliza aquí solo para mostrar su
     * total mensual en la tarjeta de Egresos, nunca se edita desde este
     * componente (eso sigue viviendo en la Calculadora).
     */
    private function gastosFijosActuales(): OverheadExpense
    {
        return OverheadExpense::latestSetting() ?? new OverheadExpense([
            'internet' => 0,
            'luz' => 0,
            'oficina' => 0,
        ]);
    }

    /**
     * Segunda fila de métricas + gráficas de Egresos (brief: mockup con
     * "Gastos operativos/Promedio diario/Proyección fin de mes/Variación vs
     * mes anterior" + donut "Gasto por categoría" + "Top categorías" +
     * "Fijos vs Variables") — todo calculado sobre el MES DE REFERENCIA
     * completo (`egresosMesReferencia()`), sin los filtros de
     * categoría/proveedor/método/estado (esos solo acotan la tabla de abajo,
     * ver `egresosQuery()`).
     *
     * @param  array{0: Carbon, 1: Carbon}  $rangoMes
     * @return array{
     *     gastosOperativos: float, promedioDiario: float, proyeccionFinDeMes: float,
     *     variacionVsMesAnterior: float,
     *     categorias: array{labels: array<int, string>, values: array<int, float>, percentages: array<int, float>},
     *     fijos: float, variables: float, fijosPct: float, variablesPct: float,
     *     tendencia: array{labels: array<int, string>, values: array<int, float>},
     * }
     */
    private function egresosSegundaFila(array $rangoMes, float $egresosDelMes): array
    {
        [$anioRef, $mesRef] = $this->egresosMesReferencia();

        $porCategoria = Expense::query()
            ->whereBetween('date', $rangoMes)
            ->selectRaw('category, SUM(amount) as total')
            ->groupBy('category')
            ->orderByDesc('total')
            ->get();

        $categoriasLabels = Expense::categorias();
        $labels = $porCategoria->map(fn ($fila) => $categoriasLabels[$fila->category] ?? $fila->category)->all();
        $values = $porCategoria->map(fn ($fila) => (float) $fila->total)->all();
        $percentages = $porCategoria->map(fn ($fila) => $egresosDelMes > 0 ? round(((float) $fila->total / $egresosDelMes) * 100, 1) : 0.0)->all();

        $montoNominaCategoria = (float) ($porCategoria->firstWhere('category', 'nomina')?->total ?? 0);

        $fijos = 0.0;
        $variables = 0.0;
        foreach ($porCategoria as $fila) {
            if (Expense::categoriaEsFija($fila->category)) {
                $fijos += (float) $fila->total;
            } else {
                $variables += (float) $fila->total;
            }
        }

        // Proyección lineal simple: gasto diario promedio del mes de
        // referencia extrapolado a los días totales de ese mes — solo tiene
        // sentido para el mes EN CURSO (un mes ya cerrado no se "proyecta").
        $esMesEnCurso = $anioRef === now()->year && $mesRef === now()->month;
        $diasTranscurridos = $esMesEnCurso ? now()->day : Carbon::create($anioRef, $mesRef, 1)->daysInMonth;
        $diasEnMes = Carbon::create($anioRef, $mesRef, 1)->daysInMonth;
        $promedioDiario = $diasTranscurridos > 0 ? round($egresosDelMes / $diasTranscurridos, 2) : 0.0;
        $proyeccionFinDeMes = $esMesEnCurso ? round($promedioDiario * $diasEnMes, 2) : $egresosDelMes;

        $mesAnterior = Carbon::create($anioRef, $mesRef, 1)->subMonth();
        $egresosMesAnterior = (float) Expense::query()
            ->whereBetween('date', [$mesAnterior->copy()->startOfMonth(), $mesAnterior->copy()->endOfMonth()])
            ->sum('amount');
        $variacionVsMesAnterior = $egresosMesAnterior > 0
            ? round((($egresosDelMes - $egresosMesAnterior) / $egresosMesAnterior) * 100, 1)
            : ($egresosDelMes > 0 ? 100.0 : 0.0);

        $tendenciaLabels = [];
        $tendenciaValues = [];
        for ($i = 5; $i >= 0; $i--) {
            $mes = Carbon::create($anioRef, $mesRef, 1)->subMonths($i);
            $tendenciaLabels[] = $mes->locale('es')->translatedFormat('M Y');
            $tendenciaValues[] = (float) Expense::query()
                ->whereBetween('date', [$mes->copy()->startOfMonth(), $mes->copy()->endOfMonth()])
                ->sum('amount');
        }

        return [
            'gastosOperativos' => round($egresosDelMes - $montoNominaCategoria, 2),
            'promedioDiario' => $promedioDiario,
            'proyeccionFinDeMes' => $proyeccionFinDeMes,
            'variacionVsMesAnterior' => $variacionVsMesAnterior,
            'categorias' => ['labels' => $labels, 'values' => $values, 'percentages' => $percentages],
            'fijos' => round($fijos, 2),
            'variables' => round($variables, 2),
            'fijosPct' => $egresosDelMes > 0 ? round(($fijos / $egresosDelMes) * 100, 1) : 0.0,
            'variablesPct' => $egresosDelMes > 0 ? round(($variables / $egresosDelMes) * 100, 1) : 0.0,
            'tendencia' => ['labels' => $tendenciaLabels, 'values' => $tendenciaValues],
        ];
    }

    /**
     * @return Collection<int, RecurringIncome>
     */
    private function ingresosFijos(): Collection
    {
        return RecurringIncome::with('client')
            ->when($this->clientesFijosSearch !== '', fn ($q) => $q->whereHas(
                'client',
                fn ($q2) => $q2->where('name', 'like', '%'.$this->clientesFijosSearch.'%')
            ))
            ->orderBy('id')
            ->get();
    }

    /**
     * @return Collection<int, User>
     */
    private function empleadosNomina(): Collection
    {
        return User::where('status', 'activo')->where('is_bot', false)->orderBy('name')->get(['id', 'name', 'salary']);
    }

    /**
     * @return Collection<int, OutOfPocketExpense>
     */
    private function aportesPersonales(): Collection
    {
        return OutOfPocketExpense::where('user_id', auth()->id())->orderBy('id')->get();
    }

    /**
     * Estadísticas de la pestaña "Clientes fijos" (mockup: 6 tarjetas +
     * comparativa de cobertura + donut) — "Ingreso fijo mensual" es un
     * presupuesto mantenido a mano (`RecurringIncome`), NO lo ya facturado
     * (`Invoice`). "Gastos operativos" reutiliza EXACTAMENTE el mismo
     * cálculo que la pestaña Egresos para el mes calendario actual (ver
     * `egresosSegundaFila()`), para no mantener dos fuentes de verdad del
     * mismo número. "Aporte de {admin}" está scoped a `auth()->id()`: cada
     * admin ve/gestiona solo lo que ÉL cubrió de su bolsillo.
     *
     * @return array{
     *     ingresoFijoMensual: float, nominaActual: float, gastosOperativos: float, gastosVariables: float, aportePersonal: float,
     *     totalOperativo: float, totalReal: float, balanceOperativo: float, balanceReal: float, resultadoNeto: float,
     *     coberturaOperativa: float, coberturaReal: float,
     *     nominaPct: float, operativosPct: float, aportePct: float,
     * }
     */
    private function clientesFijosStats(): array
    {
        $ingresoFijoMensual = (float) RecurringIncome::sum('amount');
        $nominaActual = (float) User::where('status', 'activo')->where('is_bot', false)->sum('salary');

        $rangoMesActual = $this->rangoDelMes(now()->year, now()->month);
        $egresosDelMesActual = (float) Expense::whereBetween('date', $rangoMesActual)->sum('amount');
        $segundaFilaMesActual = $this->egresosSegundaFila($rangoMesActual, $egresosDelMesActual);
        $gastosOperativos = $segundaFilaMesActual['gastosOperativos'];
        $gastosVariables = $segundaFilaMesActual['variables'];

        $aportePersonal = (float) OutOfPocketExpense::where('user_id', auth()->id())->sum('amount');

        $totalOperativo = round($nominaActual + $gastosOperativos, 2);
        $totalReal = round($totalOperativo + $aportePersonal, 2);

        return [
            'ingresoFijoMensual' => $ingresoFijoMensual,
            'nominaActual' => $nominaActual,
            'gastosOperativos' => $gastosOperativos,
            'gastosVariables' => $gastosVariables,
            'aportePersonal' => $aportePersonal,
            'totalOperativo' => $totalOperativo,
            'totalReal' => $totalReal,
            'balanceOperativo' => round($ingresoFijoMensual - $totalOperativo, 2),
            'balanceReal' => round($ingresoFijoMensual - $totalReal, 2),
            // "Resultado neto" (brief: "Clientes fijos+variables-gastos
            // variables-nóminas") — `ingresoFijoMensual` YA suma clientes de
            // recurrencia 'mensual' Y 'variable' (RecurringIncome::recurrence),
            // así que ese único número cubre "fijos+variables" del lado de
            // ingresos; se le resta el gasto variable del mes y la nómina.
            'resultadoNeto' => round($ingresoFijoMensual - $gastosVariables - $nominaActual, 2),
            'coberturaOperativa' => $totalOperativo > 0 ? round(($ingresoFijoMensual / $totalOperativo) * 100, 1) : 0.0,
            'coberturaReal' => $totalReal > 0 ? round(($ingresoFijoMensual / $totalReal) * 100, 1) : 0.0,
            'nominaPct' => $totalReal > 0 ? round(($nominaActual / $totalReal) * 100, 1) : 0.0,
            'operativosPct' => $totalReal > 0 ? round(($gastosOperativos / $totalReal) * 100, 1) : 0.0,
            'aportePct' => $totalReal > 0 ? round(($aportePersonal / $totalReal) * 100, 1) : 0.0,
        ];
    }

    public function render()
    {
        $invoicesQuery = $this->baseQuery();

        match ($this->orden) {
            'cliente' => $invoicesQuery->orderBy('client_name'),
            'fecha' => $invoicesQuery->orderByDesc('issue_date'),
            'estado' => $invoicesQuery->orderBy('status'),
            'monto' => $invoicesQuery->orderByDesc('total'),
            default => $invoicesQuery->orderByDesc('id'),
        };

        $invoices = $invoicesQuery->paginate(10);

        $ingresosTotales = (float) $this->ingresosPagadasQuery()->sum('total');
        $ultimaFacturaPagada = Invoice::where('status', 'pagada')->latest('updated_at')->first();
        $ingresosActualizadoHace = $ultimaFacturaPagada
            ? $ultimaFacturaPagada->updated_at->locale('es')->diffForHumans()
            : 'sin pagos registrados aún';

        // "Del mes" = facturas pagadas cuya FECHA DE EMISIÓN (issue_date) cae
        // en el mes DE REFERENCIA (el filtrado en Año/Mes si hay uno, si no
        // el mes calendario real de hoy — ver ingresosMesReferencia()). No
        // `updated_at` (cuándo se guardó/marcó pagada), porque eso rompía el
        // conteo al cargar facturas atrasadas de meses anteriores: todas
        // quedaban con updated_at de hoy y se contaban como ingreso del mes
        // actual sin serlo.
        $ingresosDelMes = (float) $this->ingresosPagadasQuery()
            ->whereBetween('issue_date', $this->rangoDelMes(...$this->ingresosMesReferencia()))
            ->sum('total');

        $pendientePorCobrar = (float) $this->ingresosPendientesQuery()->sum('total');
        $pendienteCount = (int) $this->ingresosPendientesQuery()->count();
        $pagadasCount = (int) $this->ingresosPagadasQuery()->count();
        $segundaFilaIngresos = $this->ingresosSegundaFila();

        $rangoEgresosMes = $this->rangoDelMes(...$this->egresosMesReferencia());

        $egresosTotales = (float) Expense::sum('amount');

        $egresosDelMes = (float) Expense::query()
            ->whereBetween('date', $rangoEgresosMes)
            ->sum('amount');

        $segundaFilaEgresos = $this->egresosSegundaFila($rangoEgresosMes, $egresosDelMes);

        // Histórico completo de egresos (brief: "crea un listado de facturas
        // de egresos en la sección de egresos"), ahora filtrable por año/mes
        // + categoría/proveedor/forma de pago/estado (mockup de Egresos) —
        // tabla paginada, forma de ver/editar/eliminar egresos de cualquier
        // período. Nombre de página propio (`egresosPage`) porque este mismo
        // componente también pagina la tabla de facturas con el parámetro
        // `page` por defecto.
        $expenses = $this->egresosQuery()
            ->orderByDesc('date')
            ->orderByDesc('id')
            ->paginate(10, ['*'], 'egresosPage');

        // Pestaña "Clientes fijos" (mockup: dashboard de ingresos fijos vs
        // gastos fijos) — solo se calcula cuando esa pestaña está activa,
        // para no pagar el costo de las queries agregadas en cada render de
        // Ingresos/Egresos.
        $ingresosFijos = collect();
        $empleadosNomina = collect();
        $aportesPersonales = collect();
        $clientesFijosStats = null;

        if ($this->tab === 'clientes_fijos') {
            $ingresosFijos = $this->ingresosFijos();
            $empleadosNomina = $this->empleadosNomina();
            $aportesPersonales = $this->aportesPersonales();
            $clientesFijosStats = $this->clientesFijosStats();
        }

        // Resumen de nómina solo para admin (brief: "en egresos debe estar
        // el apartado de nómina" — pero la nómina sigue siendo admin-only,
        // ver Fase 3). Un empleado ve Gastos en Egresos pero no este resumen
        // ni el combinado de abajo.
        $nominaMensualEstimada = null;
        $nominaPagadaEsteMes = null;
        $totalCombinadoGastos = null;
        $gastosFijosEsbozoMensual = null;
        $gastosFijosEsbozo = null;

        if (auth()->user()->role === 'admin') {
            $nominaMensualEstimada = (float) User::where('status', 'activo')->where('is_bot', false)->sum('salary');
            $nominaPagadaEsteMes = (float) PayrollPayment::whereBetween('payment_date', $rangoEgresosMes)->sum('amount');

            // Resumen combinado Egresos + Nómina (brief: "sumar egresos y
            // nóminas en un apartado diferente dentro de egresos y que se
            // pueda filtrar por mes e histórico").
            $totalCombinadoGastos = $this->resumenGastosPeriodo === 'historico'
                ? $egresosTotales + (float) PayrollPayment::sum('amount')
                : $egresosDelMes + $nominaPagadaEsteMes;

            // Sección "Gastos fijos de Esbozo" (brief: "crea una tarjeta de
            // gastos fijos que paga Esbozo" / "crea sección de gastos
            // fijos") — Internet/Luz/Oficina configurados en la Calculadora
            // (App\Models\OverheadExpense), mismo dato que alimenta el costo
            // por hora/día ahí y en el Cotizador, pero acá se muestra su
            // desglose MENSUAL (día × 30) para que sea comparable con el
            // resto de tarjetas de Egresos. Distinto de "Gastos operativos"
            // (suma de Expense registrados a mano en esta misma pestaña):
            // esto es el overhead fijo de operar, no un gasto puntual — no
            // se edita desde aquí, sigue viviendo en la Calculadora (link
            // "Editar" de la sección de abajo).
            $overhead = $this->gastosFijosActuales();
            $gastosFijosEsbozo = [
                'internet' => round((float) $overhead->internet * 30, 2),
                'luz' => round((float) $overhead->luz * 30, 2),
                'oficina' => round((float) $overhead->oficina * 30, 2),
                'total' => round($overhead->totalDiario() * 30, 2),
            ];
            $gastosFijosEsbozoMensual = $gastosFijosEsbozo['total'];
        }

        return view('livewire.facturas.index', [
            'invoices' => $invoices,
            'ingresosTotales' => $ingresosTotales,
            'ingresosDelMes' => $ingresosDelMes,
            'ingresosActualizadoHace' => $ingresosActualizadoHace,
            'pendientePorCobrar' => $pendientePorCobrar,
            'pendienteCount' => $pendienteCount,
            'pagadasCount' => $pagadasCount,
            'segundaFilaIngresos' => $segundaFilaIngresos,
            'egresosTotales' => $egresosTotales,
            'egresosDelMes' => $egresosDelMes,
            'segundaFilaEgresos' => $segundaFilaEgresos,
            'expenses' => $expenses,
            'ingresosFijos' => $ingresosFijos,
            'empleadosNomina' => $empleadosNomina,
            'aportesPersonales' => $aportesPersonales,
            'clientesFijosStats' => $clientesFijosStats,
            'nominaMensualEstimada' => $nominaMensualEstimada,
            'nominaPagadaEsteMes' => $nominaPagadaEsteMes,
            'totalCombinadoGastos' => $totalCombinadoGastos,
            'gastosFijosEsbozoMensual' => $gastosFijosEsbozoMensual,
            'gastosFijosEsbozo' => $gastosFijosEsbozo,
            'tasaCambio' => ExchangeRate::latestRate(),
        ]);
    }
}
