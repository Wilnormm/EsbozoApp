<?php

namespace App\Livewire\Reportes;

use App\Models\Client;
use App\Models\Expense;
use App\Models\Invoice;
use App\Models\RecurringIncome;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Livewire\Attributes\Layout;
use Livewire\Component;

/**
 * Reportes (versión simple, Fase 6b): reemplaza el placeholder de
 * `reportes.index`. 4 gráficas Chart.js + tarjetas de resumen, todo derivado
 * de queries sobre datos ya existentes — no se agrega ninguna tabla/columna
 * nueva (brief punto 4: "sin config nueva").
 *
 * Decisión de fecha para "ingresos por mes" (documentada, brief punto 21):
 * `Invoice` no tiene columna `paid_at` (ver migración) — se usa `issue_date`
 * como proxy de "fecha de pago", exactamente el mismo criterio que
 * `App\Livewire\Dashboard::ingresosDelMes()` ya documentó y aplicó en Fase 3
 * para "Ingresos Mensuales"/"Meta Semanal". Mismo criterio, no una decisión
 * nueva.
 */
#[Layout('layouts.app')]
class Index extends Component
{
    /**
     * Los 6 valores crudos de la columna `Invoice.status`, mismo criterio
     * ('borrador' agregada — ver `App\Models\Invoice::borradorDelMes()`).
     *
     * @var array<int, string>
     */
    private const INVOICE_STATUSES = ['pagada', 'pendiente', 'vencida', 'en_progreso', 'anulada', 'borrador'];

    /**
     * Colores hex por estado — deben mantenerse sincronizados manualmente con
     * `App\View\Components\Badge::MAP` (mismas clases Tailwind, ver brief
     * punto 22/23 "mismos colores que <x-badge>"). Chart.js necesita valores
     * de color reales (hex/rgba), no puede consumir clases Tailwind
     * directamente, así que no hay forma de reutilizar `Badge` en código, solo
     * en criterio de color.
     *
     * @var array<string, string>
     */
    private const STATUS_COLORS = [
        // Facturas (valores crudos de columna).
        'pagada' => '#059669',        // emerald-600
        'pendiente' => '#d97706',     // amber-600
        'vencida' => '#dc2626',       // red-600
        'en_progreso' => '#2563eb',   // blue-600 (mismo azul que "En progreso" de Project — mezcla de semántica ya anotada desde Fase 3)
        'anulada' => '#6b7280',       // gray-500
        'borrador' => '#7c3aed',      // violet-600 (mismo violeta que Badge::MAP para 'borrador')
    ];

    /**
     * Etiquetas legibles para los valores crudos de `Invoice.status` — mismo
     * mapeo que `App\Livewire\Facturas\Index` (no se reimporta esa clase solo
     * por esta constante para no acoplar módulos; es el mismo criterio ya
     * establecido en Fase 5).
     *
     * @var array<string, string>
     */
    private const INVOICE_STATUS_LABELS = [
        'pagada' => 'Pagada',
        'pendiente' => 'Pendiente',
        'vencida' => 'Vencida',
        'en_progreso' => 'En progreso',
        'anulada' => 'Anulada',
        'borrador' => 'Borrador',
    ];

    /**
     * Memoización de {@see topClientesOrdenados()} — `resumen()` y
     * `topClientes()` la necesitan en el mismo `render()` (hallazgo de
     * revisión Fase 6b: sin esto, el barrido completo de clientes + N
     * queries de suma por cliente se repetía dos veces por request). No es
     * una propiedad pública de Livewire: solo vive dentro del ciclo de vida
     * de un mismo request/instancia, nunca se hidrata entre requests.
     *
     * @var Collection<int, Client>|null
     */
    private ?Collection $topClientesOrdenadosCache = null;

    public function render()
    {
        return view('livewire.reportes.index', [
            'resumen' => $this->resumen(),
            'ingresosPorMes' => $this->ingresosPorMes(),
            'facturasPorEstado' => $this->facturasPorEstado(),
            'topClientes' => $this->topClientes(),
            'balanceDelMes' => $this->balanceDelMes(),
            'balanceTendencias' => $this->balanceTendencias(),
        ]);
    }

    /**
     * 4 tendencias (últimos 6 meses) de las categorías de {@see balanceDelMes()}
     * — brief: "crees una tarjeta con gráficos como el de tendencia de
     * egresos, para cada uno" — mismo patrón de 6 meses que
     * `App\Livewire\Facturas\Index::egresosSegundaFila()['tendencia']`.
     *
     * Ingresos fijos/variables: usa `RecurringIncome` directo (misma fuente
     * que `balanceDelMes()`), NO facturas — brief explícito del usuario:
     * "los ingresos fijos deben venir de estos clientes [Ingresos mensuales
     * fijos]... aunque en la gráfica no se muestra nada" (con facturas, la
     * gráfica salía vacía porque ese presupuesto recurrente es independiente
     * de si ya se facturó o no, ver docblock de `App\Models\RecurringIncome`).
     * `RecurringIncome` no guarda historial mes a mes (es una tabla de
     * estado ACTUAL), así que cada punto de la serie es "cuánto de ese
     * presupuesto YA EXISTÍA a fin de ese mes" (filtrando por `created_at`
     * de las filas que hoy siguen existiendo) — el punto MÁS RECIENTE
     * siempre calza exacto con la tarjeta de `balanceDelMes()`, y los
     * anteriores son la mejor reconstrucción real posible sin inventar una
     * serie que no existe (una fila eliminada no puede reconstruirse: no
     * hay soft deletes en `recurring_incomes`).
     *
     * Egresos fijos/variables: mismo criterio que `egresosSegundaFila()`
     * (`Expense::categoriaEsFija()`), que sí tiene historial real por mes.
     *
     * @return array<string, array{labels: array<int, string>, values: array<int, float>}>
     */
    public function balanceTendencias(): array
    {
        $meses = [];
        for ($i = 5; $i >= 0; $i--) {
            $meses[] = now()->copy()->subMonthsNoOverflow($i);
        }

        $labels = array_map(fn (Carbon $mes) => $mes->locale('es')->translatedFormat('M Y'), $meses);

        $ingresosFijos = [];
        $ingresosVariables = [];
        $egresosFijos = [];
        $egresosVariables = [];

        foreach ($meses as $mes) {
            $rango = [$mes->copy()->startOfMonth(), $mes->copy()->endOfMonth()];
            $finDeMes = $rango[1];

            $ingresosFijos[] = (float) RecurringIncome::where('recurrence', 'mensual')
                ->where('created_at', '<=', $finDeMes)
                ->sum('amount');

            $ingresosVariables[] = (float) RecurringIncome::where('recurrence', 'variable')
                ->where('created_at', '<=', $finDeMes)
                ->sum('amount');

            $porCategoria = Expense::whereBetween('date', $rango)
                ->selectRaw('category, SUM(amount) as total')
                ->groupBy('category')
                ->get();

            $fijosMes = 0.0;
            $variablesMes = 0.0;
            foreach ($porCategoria as $fila) {
                if (Expense::categoriaEsFija($fila->category)) {
                    $fijosMes += (float) $fila->total;
                } else {
                    $variablesMes += (float) $fila->total;
                }
            }
            $egresosFijos[] = round($fijosMes, 2);
            $egresosVariables[] = round($variablesMes, 2);
        }

        return [
            'ingresosFijos' => ['labels' => $labels, 'values' => $ingresosFijos],
            'ingresosVariables' => ['labels' => $labels, 'values' => $ingresosVariables],
            'egresosFijos' => ['labels' => $labels, 'values' => $egresosFijos],
            'egresosVariables' => ['labels' => $labels, 'values' => $egresosVariables],
        ];
    }

    /**
     * Tarjetas de Balance (brief: "crear tarjetas de ingresos variables del
     * mes + ingresos fijos - egresos variables - egresos fijos") — reutiliza
     * las mismas 2 clasificaciones fijo/variable que YA existen en la app,
     * cada una en su propio dominio, en vez de inventar una tercera:
     *   - Ingresos: `RecurringIncome::recurrence` ('mensual'/'variable'),
     *     la misma que alimenta la pestaña "Clientes fijos" de
     *     `App\Livewire\Facturas\Index`.
     *   - Egresos: `Expense::categoriaEsFija()`, la misma que alimenta el
     *     donut "Fijos vs Variables" de la pestaña Egresos de ese mismo
     *     componente.
     * Balance = (ingresos fijos + variables) - (egresos fijos + variables).
     *
     * @return array{
     *     ingresosFijos: float, ingresosVariables: float,
     *     egresosFijos: float, egresosVariables: float,
     *     total: float,
     * }
     */
    public function balanceDelMes(): array
    {
        $ingresosFijos = (float) RecurringIncome::where('recurrence', 'mensual')->sum('amount');
        $ingresosVariables = (float) RecurringIncome::where('recurrence', 'variable')->sum('amount');

        $rangoMesActual = [now()->startOfMonth(), now()->endOfMonth()];

        $egresosFijos = 0.0;
        $egresosVariables = 0.0;

        Expense::query()
            ->whereBetween('date', $rangoMesActual)
            ->selectRaw('category, SUM(amount) as total')
            ->groupBy('category')
            ->get()
            ->each(function ($fila) use (&$egresosFijos, &$egresosVariables) {
                if (Expense::categoriaEsFija($fila->category)) {
                    $egresosFijos += (float) $fila->total;
                } else {
                    $egresosVariables += (float) $fila->total;
                }
            });

        return [
            'ingresosFijos' => $ingresosFijos,
            'ingresosVariables' => $ingresosVariables,
            'egresosFijos' => $egresosFijos,
            'egresosVariables' => $egresosVariables,
            'total' => round(($ingresosFijos + $ingresosVariables) - ($egresosFijos + $egresosVariables), 2),
        ];
    }

    /**
     * Tarjetas de resumen (brief: "3-4 métricas coherentes... prioriza
     * reutilizar accessors/queries ya existentes").
     *
     * Público (no solo por Livewire): `App\Http\Controllers\ReportesPdfController`
     * instancia este componente directamente para reutilizar la misma fuente
     * de datos en el PDF, sin duplicar las queries.
     *
     * @return array<string, mixed>
     */
    public function resumen(): array
    {
        $topClientes = $this->topClientesOrdenados();
        $clienteTop = $topClientes->first();

        // Misma regla de negocio que Client::total_facturado (excluye
        // anuladas y borradores), pero a nivel global — no existe un
        // accessor global equivalente, así que se agrega directo en vez de
        // sumar el accessor por-cliente en un loop (misma fórmula, sin loop
        // N+1).
        $totalFacturadoHistoricoConTodos = (float) Invoice::whereNotIn('status', ['anulada', 'borrador'])->sum('total');

        // Brief: "el total del cliente con mayor facturación no debe
        // sumarse al total facturado histórico de la sección de balance" —
        // se resta el `total_facturado` del cliente top (misma fórmula de
        // exclusión que el total global, así que restar es exacto, no una
        // aproximación) para que ese número refleje el resto de la cartera
        // sin el outlier de mayor concentración.
        $totalFacturadoHistorico = round($totalFacturadoHistoricoConTodos - ($clienteTop?->total_facturado ?? 0.0), 2);

        return [
            'ingresosTotales' => (float) Invoice::where('status', 'pagada')->sum('total'),
            'totalFacturadoHistorico' => $totalFacturadoHistorico,
            'clienteTopNombre' => $clienteTop?->name,
            'clienteTopMonto' => $clienteTop?->total_facturado ?? 0.0,
            'egresosTotales' => (float) Expense::sum('amount'),
        ];
    }

    /**
     * Ingresos por mes (últimos 12 meses, incluido el actual): suma de
     * `Invoice.total` con `status = 'pagada'`, agrupada por mes de
     * `issue_date` (ver decisión de fecha documentada en la clase). Se
     * inicializan los 12 meses en 0 primero para que el eje X siempre tenga
     * 12 puntos aunque algún mes no tenga facturas pagadas.
     *
     * @return array{labels: array<int, string>, values: array<int, float>}
     */
    public function ingresosPorMes(): array
    {
        $start = now()->startOfMonth()->subMonths(11);
        $end = now()->endOfMonth();

        $porMes = Invoice::where('status', 'pagada')
            ->whereBetween('issue_date', [$start, $end])
            ->get()
            ->groupBy(fn (Invoice $invoice) => $invoice->issue_date->format('Y-m'))
            ->map(fn (Collection $invoices) => (float) $invoices->sum('total'));

        $labels = [];
        $values = [];

        for ($i = 0; $i < 12; $i++) {
            $mes = $start->copy()->addMonths($i);
            $clave = $mes->format('Y-m');

            $labels[] = $mes->locale('es')->translatedFormat('M Y');
            $values[] = (float) ($porMes[$clave] ?? 0);
        }

        return ['labels' => $labels, 'values' => $values];
    }

    /**
     * Facturas por estado (dona): distribución de `Invoice.status` (columna
     * real, a diferencia de `Project::status`) — sí se puede agrupar en SQL
     * directamente sin reimplementar ningún cálculo.
     *
     * @return array{labels: array<int, string>, values: array<int, int>, colors: array<int, string>}
     */
    public function facturasPorEstado(): array
    {
        $conteos = Invoice::query()
            ->selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $labels = array_map(fn (string $estado): string => self::INVOICE_STATUS_LABELS[$estado], self::INVOICE_STATUSES);
        $values = array_map(fn (string $estado): int => (int) ($conteos[$estado] ?? 0), self::INVOICE_STATUSES);
        $colors = array_map(fn (string $estado): string => self::STATUS_COLORS[$estado], self::INVOICE_STATUSES);

        return ['labels' => $labels, 'values' => $values, 'colors' => $colors];
    }

    /**
     * Top 5 clientes por facturación (barras): usa directamente el accessor
     * `Client::total_facturado` (Fase 1) — no se reimplementa el cálculo. El
     * accessor no es una columna (suma facturas no anuladas por cliente), así
     * que no se puede ordenar en SQL: se trae la colección completa (a esta
     * escala, decenas de clientes, es aceptable — mismo criterio que
     * `Dashboard`/`ScanNotifications` ya documentaron para otros accessors).
     *
     * @return array{labels: array<int, string>, values: array<int, float>}
     */
    public function topClientes(): array
    {
        $top5 = $this->topClientesOrdenados()->take(5);

        return [
            'labels' => $top5->pluck('name')->all(),
            'values' => $top5->map(fn (Client $client): float => (float) $client->total_facturado)->all(),
        ];
    }

    /**
     * @return Collection<int, Client>
     */
    private function topClientesOrdenados(): Collection
    {
        return $this->topClientesOrdenadosCache ??= Client::all()
            ->sortByDesc(fn (Client $client): float => (float) $client->total_facturado)
            ->values();
    }
}
