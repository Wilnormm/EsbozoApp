{{--
    Full-page Livewire component: NO envolver con <x-app-layout> (ver footgun
    de Fase 3 en .superpowers/sdd/progress.md). El layout se aplica vía
    #[Layout('layouts.app')] en App\Livewire\Reportes\Index.

    ⚠️ Footgun heredado de Fase 3 (Chart.js/Alpine): x-init puede ejecutarse
    dos veces sobre el mismo nodo en el arranque de Livewire. Las 4 gráficas
    de abajo aplican la misma guarda `Chart.getChart(canvas)?.destroy()` antes
    de crear la instancia nueva — ver `resources/views/livewire/dashboard.blade.php`
    para el patrón original.
--}}
<div class="space-y-6">
    <x-page-header title="Finanzas" subtitle="Métricas del negocio derivadas de clientes, proyectos y facturas.">
        <x-slot name="actions">
            <a href="{{ route('reportes.pdf') }}" class="inline-flex items-center gap-2 rounded-full border border-gray-200 px-4 py-2 text-sm font-semibold text-gray-600 hover:bg-gray-50 dark:border-gray-700 dark:text-gray-300 dark:hover:bg-gray-700/50 w-fit">
                <x-icon name="download" class="h-4 w-4" />
                Reporte PDF
            </a>
        </x-slot>
    </x-page-header>

    {{-- Reportes vive dentro de Finanzas — mismas "pestañas" que
         Facturas\Index (Ingresos/Egresos son estados de ese componente,
         Reportes es esta página independiente). --}}
    <div class="flex items-center gap-1 rounded-full bg-gray-100 dark:bg-gray-700/50 p-1 text-sm font-semibold w-fit">
        <a href="{{ route('facturas.index', ['tab' => 'ingresos']) }}" class="rounded-full px-4 py-1.5 text-gray-500 dark:text-gray-400 hover:text-gray-700 dark:hover:text-gray-200">
            Ingresos
        </a>
        <a href="{{ route('facturas.index', ['tab' => 'egresos']) }}" class="rounded-full px-4 py-1.5 text-gray-500 dark:text-gray-400 hover:text-gray-700 dark:hover:text-gray-200">
            Egresos
        </a>
        <span class="rounded-full bg-white dark:bg-gray-800 px-4 py-1.5 text-gray-900 dark:text-gray-100 shadow-sm">
            Balance
        </span>
    </div>

    {{-- Tarjetas de resumen --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5">
        <x-metric-card
            icon="wallet"
            icon-class="bg-emerald-50 text-emerald-500 dark:bg-emerald-500/15 dark:text-emerald-300"
            label="Ingresos totales (pagadas)"
            :value="'$'.number_format($resumen['ingresosTotales'], 2)"
        />
        <x-metric-card
            icon="chart"
            icon-class="bg-blue-50 text-blue-500 dark:bg-blue-500/15 dark:text-blue-300"
            label="Total facturado histórico"
            :value="'$'.number_format($resumen['totalFacturadoHistorico'], 2)"
            hint="Incluye pagadas, pendientes, vencidas y en progreso — no solo lo ya cobrado (excluye anuladas y borradores)."
        />
        <x-metric-card
            icon="users"
            icon-class="bg-orange-50 text-orange-500 dark:bg-orange-500/15 dark:text-orange-300"
            label="Cliente con mayor facturación"
            :value="$resumen['clienteTopNombre'] ? $resumen['clienteTopNombre'].' ($'.number_format($resumen['clienteTopMonto'], 2).')' : 'Sin datos'"
        />
        <x-metric-card
            icon="folder"
            icon-class="bg-purple-50 text-purple-500 dark:bg-purple-500/15 dark:text-purple-300"
            label="Egresos"
            :value="'$'.number_format($resumen['egresosTotales'], 2)"
        />
    </div>

    {{-- Balance del mes (brief: "tarjetas de ingresos variables del mes +
         ingresos fijos - egresos variables - egresos fijos"): reutiliza las
         2 clasificaciones fijo/variable que ya existen en la app —
         RecurringIncome::recurrence del lado de ingresos (misma que
         "Clientes fijos"), Expense::categoriaEsFija() del lado de egresos
         (misma que el donut "Fijos vs Variables" de la pestaña Egresos). --}}
    <div>
        <h2 class="text-lg font-bold text-gray-900 dark:text-gray-100">Balance del mes</h2>
        <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">Ingresos fijos y variables menos egresos fijos y variables — mes en curso.</p>

        <div class="mt-4 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-5">
            <x-metric-card
                icon="wallet"
                icon-class="bg-emerald-50 text-emerald-500 dark:bg-emerald-500/15 dark:text-emerald-300"
                label="Ingresos fijos"
                :value="'$'.number_format($balanceDelMes['ingresosFijos'], 2)"
                hint="Clientes fijos, recurrencia mensual"
            />
            <x-metric-card
                icon="chart"
                icon-class="bg-blue-50 text-blue-500 dark:bg-blue-500/15 dark:text-blue-300"
                label="Ingresos variables"
                :value="'$'.number_format($balanceDelMes['ingresosVariables'], 2)"
                hint="Clientes fijos, recurrencia variable"
            />
            <x-metric-card
                icon="layers"
                icon-class="bg-indigo-50 text-indigo-500 dark:bg-indigo-500/15 dark:text-indigo-300"
                label="Egresos fijos"
                :value="'$'.number_format($balanceDelMes['egresosFijos'], 2)"
                hint="Categorías fijas del mes"
            />
            <x-metric-card
                icon="refresh"
                icon-class="bg-amber-50 text-amber-500 dark:bg-amber-500/15 dark:text-amber-300"
                label="Egresos variables"
                :value="'$'.number_format($balanceDelMes['egresosVariables'], 2)"
                hint="Categorías variables del mes"
            />
            <x-metric-card
                :icon="$balanceDelMes['total'] >= 0 ? 'arrow-up' : 'arrow-down'"
                :icon-class="$balanceDelMes['total'] >= 0 ? 'bg-emerald-50 text-emerald-500 dark:bg-emerald-500/15 dark:text-emerald-300' : 'bg-red-50 text-red-500 dark:bg-red-500/15 dark:text-red-300'"
                label="Balance del mes"
                :value="($balanceDelMes['total'] >= 0 ? '+' : '').'$'.number_format($balanceDelMes['total'], 2)"
                hint="Fijos + variables de ingresos menos egresos"
            />
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        {{-- Ingresos por mes (últimos 12 meses) --}}
        <div class="bg-white rounded-2xl shadow-sm p-6 dark:bg-gray-800 dark:shadow-none dark:ring-1 dark:ring-white/10">
            <h2 class="text-lg font-bold text-gray-900 dark:text-gray-100">Ingresos por mes</h2>
            <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">Últimos 12 meses, facturas pagadas.</p>

            <div
                wire:ignore
                class="mt-6 h-72"
                x-data="{
                    init() {
                        const previo = Chart.getChart(this.$refs.canvas);
                        if (previo) {
                            previo.destroy();
                        }

                        const theme = window.esbozoChartTheme();

                        new Chart(this.$refs.canvas, {
                            type: 'bar',
                            data: {
                                labels: @js($ingresosPorMes['labels']),
                                datasets: [{
                                    label: 'Ingresos',
                                    data: @js($ingresosPorMes['values']),
                                    backgroundColor: '#FD4F3F',
                                    borderRadius: 6,
                                    maxBarThickness: 28,
                                }],
                            },
                            options: {
                                responsive: true,
                                maintainAspectRatio: false,
                                plugins: { legend: { display: false } },
                                scales: {
                                    x: { ticks: { color: theme.ticks }, grid: { color: theme.grid } },
                                    y: { beginAtZero: true, ticks: { callback: (v) => '$' + v, color: theme.ticks }, grid: { color: theme.grid } },
                                },
                            },
                        });
                    },
                }"
                x-init="init()"
                @theme-changed.window="init()"
            >
                <canvas x-ref="canvas"></canvas>
            </div>
        </div>

        {{-- Top 5 clientes por facturación --}}
        <div class="bg-white rounded-2xl shadow-sm p-6 dark:bg-gray-800 dark:shadow-none dark:ring-1 dark:ring-white/10">
            <h2 class="text-lg font-bold text-gray-900 dark:text-gray-100">Top 5 clientes por facturación</h2>
            <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">Suma de facturas no anuladas (Client::total_facturado).</p>

            <div
                wire:ignore
                class="mt-6 h-72"
                x-data="{
                    init() {
                        const previo = Chart.getChart(this.$refs.canvas);
                        if (previo) {
                            previo.destroy();
                        }

                        const theme = window.esbozoChartTheme();

                        new Chart(this.$refs.canvas, {
                            type: 'bar',
                            data: {
                                labels: @js($topClientes['labels']),
                                datasets: [{
                                    label: 'Total facturado',
                                    data: @js($topClientes['values']),
                                    backgroundColor: '#AC362B',
                                    borderRadius: 6,
                                    maxBarThickness: 28,
                                }],
                            },
                            options: {
                                indexAxis: 'y',
                                responsive: true,
                                maintainAspectRatio: false,
                                plugins: { legend: { display: false } },
                                scales: {
                                    x: { beginAtZero: true, ticks: { callback: (v) => '$' + v, color: theme.ticks }, grid: { color: theme.grid } },
                                    y: { ticks: { color: theme.ticks }, grid: { color: theme.grid } },
                                },
                            },
                        });
                    },
                }"
                x-init="init()"
                @theme-changed.window="init()"
            >
                <canvas x-ref="canvas"></canvas>
            </div>
        </div>

        {{-- Facturas por estado --}}
        <div class="bg-white rounded-2xl shadow-sm p-6 dark:bg-gray-800 dark:shadow-none dark:ring-1 dark:ring-white/10">
            <h2 class="text-lg font-bold text-gray-900 dark:text-gray-100">Facturas por estado</h2>
            <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">Distribución según Invoice.status.</p>

            <div
                wire:ignore
                class="mt-6 h-72"
                x-data="{
                    init() {
                        const previo = Chart.getChart(this.$refs.canvas);
                        if (previo) {
                            previo.destroy();
                        }

                        const theme = window.esbozoChartTheme();

                        new Chart(this.$refs.canvas, {
                            type: 'doughnut',
                            data: {
                                labels: @js($facturasPorEstado['labels']),
                                datasets: [{
                                    data: @js($facturasPorEstado['values']),
                                    backgroundColor: @js($facturasPorEstado['colors']),
                                    borderWidth: 0,
                                }],
                            },
                            options: {
                                responsive: true,
                                maintainAspectRatio: false,
                                plugins: { legend: { position: 'bottom', labels: { color: theme.legend } } },
                            },
                        });
                    },
                }"
                x-init="init()"
                @theme-changed.window="init()"
            >
                <canvas x-ref="canvas"></canvas>
            </div>
        </div>
    </div>
</div>
