<?php

namespace App\Livewire\Facturas;

use App\Models\Alert;
use App\Models\Client;
use App\Models\ExchangeRate;
use App\Models\Expense;
use App\Models\Invoice;
use App\Models\PayrollPayment;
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

    public function limpiarFiltrosEgresos(): void
    {
        $this->reset(['egresoAnioFiltro', 'egresoMesFiltro']);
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

    /**
     * @return Builder<Invoice>
     */
    private function baseQuery()
    {
        $query = Invoice::query();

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

        $rangoEgresosMes = $this->rangoDelMes(...$this->egresosMesReferencia());

        $egresosTotales = (float) Expense::sum('amount');

        $egresosDelMes = (float) Expense::query()
            ->whereBetween('date', $rangoEgresosMes)
            ->sum('amount');

        $egresosRecientes = Expense::query()
            ->whereBetween('date', $rangoEgresosMes)
            ->orderByDesc('date')
            ->get();

        // Histórico completo de egresos (brief: "crea un listado de facturas
        // de egresos en la sección de egresos"), ahora filtrable por año/mes
        // (brief: "crear un filtro por mes en egresos y nóminas") —
        // $egresosRecientes de arriba solo muestra el mes de referencia; esta
        // tabla paginada es la forma de ver/editar/eliminar egresos de
        // cualquier período. Nombre de página propio (`egresosPage`) porque
        // este mismo componente también pagina la tabla de facturas con el
        // parámetro `page` por defecto.
        $expenses = Expense::query()
            ->when($this->egresoAnioFiltro !== '', fn ($q) => $q->whereYear('date', $this->egresoAnioFiltro))
            ->when($this->egresoMesFiltro !== '', fn ($q) => $q->whereMonth('date', $this->egresoMesFiltro))
            ->orderByDesc('date')
            ->orderByDesc('id')
            ->paginate(10, ['*'], 'egresosPage');

        // Resumen de nómina solo para admin (brief: "en egresos debe estar
        // el apartado de nómina" — pero la nómina sigue siendo admin-only,
        // ver Fase 3). Un empleado ve Gastos en Egresos pero no este resumen
        // ni el combinado de abajo.
        $nominaMensualEstimada = null;
        $nominaPagadaEsteMes = null;
        $totalCombinadoGastos = null;

        if (auth()->user()->role === 'admin') {
            $nominaMensualEstimada = (float) User::where('status', 'activo')->where('is_bot', false)->sum('salary');
            $nominaPagadaEsteMes = (float) PayrollPayment::whereBetween('payment_date', $rangoEgresosMes)->sum('amount');

            // Resumen combinado Egresos + Nómina (brief: "sumar egresos y
            // nóminas en un apartado diferente dentro de egresos y que se
            // pueda filtrar por mes e histórico").
            $totalCombinadoGastos = $this->resumenGastosPeriodo === 'historico'
                ? $egresosTotales + (float) PayrollPayment::sum('amount')
                : $egresosDelMes + $nominaPagadaEsteMes;
        }

        return view('livewire.facturas.index', [
            'invoices' => $invoices,
            'ingresosTotales' => $ingresosTotales,
            'ingresosDelMes' => $ingresosDelMes,
            'ingresosActualizadoHace' => $ingresosActualizadoHace,
            'egresosTotales' => $egresosTotales,
            'egresosDelMes' => $egresosDelMes,
            'egresosRecientes' => $egresosRecientes,
            'expenses' => $expenses,
            'nominaMensualEstimada' => $nominaMensualEstimada,
            'nominaPagadaEsteMes' => $nominaPagadaEsteMes,
            'totalCombinadoGastos' => $totalCombinadoGastos,
            'tasaCambio' => ExchangeRate::latestRate(),
        ]);
    }
}
