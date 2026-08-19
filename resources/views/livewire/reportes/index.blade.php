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
         Facturas\Index (Ingresos/Egresos/Clientes fijos son estados de ese
         componente, Reportes es esta página independiente) — brief: "haz
         que clientes fijos se mantenga y no desaparezca al entrar en
         balance", esta pestaña faltaba aquí aunque sí vivía en
         resources/views/livewire/facturas/index.blade.php. --}}
    <div class="flex items-center gap-1 rounded-full bg-gray-100 dark:bg-gray-700/50 p-1 text-sm font-semibold w-fit">
        <a href="{{ route('facturas.index', ['tab' => 'ingresos']) }}" class="rounded-full px-4 py-1.5 text-gray-500 dark:text-gray-400 hover:text-gray-700 dark:hover:text-gray-200">
            Ingresos
        </a>
        <a href="{{ route('facturas.index', ['tab' => 'egresos']) }}" class="rounded-full px-4 py-1.5 text-gray-500 dark:text-gray-400 hover:text-gray-700 dark:hover:text-gray-200">
            Egresos
        </a>
        <a href="{{ route('facturas.index', ['tab' => 'clientes_fijos']) }}" class="rounded-full px-4 py-1.5 text-gray-500 dark:text-gray-400 hover:text-gray-700 dark:hover:text-gray-200">
            Clientes fijos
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
            hint="Incluye pagadas, pendientes, vencidas y en progreso — sin anuladas/borradores ni el cliente de mayor facturación."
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
            {{-- Las 4 tarjetas de categoría son clicables (brief: "poder
                 agregar los gastos fijos, variables dentro de la pestaña de
                 egresos y también dando click a las respectivas tarjetas")
                 — llevan directo a la pestaña donde se agrega ese tipo de
                 ingreso/egreso: "Clientes fijos" para ingresos (ahí vive
                 "+ Añadir ingreso fijo", con su recurrencia mensual/variable),
                 "Egresos" para egresos (ahí vive "+ Egreso", cuya categoría
                 decide fijo/variable, ver Expense::categoriaEsFija()). El
                 total ("Balance del mes") no lleva link: no corresponde a
                 una sola pestaña donde "agregar" algo. --}}
            <a href="{{ route('facturas.index', ['tab' => 'clientes_fijos']) }}" class="block rounded-2xl transition hover:-translate-y-0.5 hover:shadow-md">
                <x-metric-card
                    icon="wallet"
                    icon-class="bg-emerald-50 text-emerald-500 dark:bg-emerald-500/15 dark:text-emerald-300"
                    label="Ingresos fijos"
                    :value="'$'.number_format($balanceDelMes['ingresosFijos'], 2)"
                    hint="Clientes fijos, recurrencia mensual"
                />
            </a>
            <a href="{{ route('facturas.index', ['tab' => 'clientes_fijos']) }}" class="block rounded-2xl transition hover:-translate-y-0.5 hover:shadow-md">
                <x-metric-card
                    icon="chart"
                    icon-class="bg-blue-50 text-blue-500 dark:bg-blue-500/15 dark:text-blue-300"
                    label="Ingresos variables"
                    :value="'$'.number_format($balanceDelMes['ingresosVariables'], 2)"
                    hint="Clientes fijos, recurrencia variable"
                />
            </a>
            <a href="{{ route('facturas.index', ['tab' => 'egresos']) }}" class="block rounded-2xl transition hover:-translate-y-0.5 hover:shadow-md">
                <x-metric-card
                    icon="layers"
                    icon-class="bg-indigo-50 text-indigo-500 dark:bg-indigo-500/15 dark:text-indigo-300"
                    label="Egresos fijos"
                    :value="'$'.number_format($balanceDelMes['egresosFijos'], 2)"
                    hint="Categorías fijas del mes"
                />
            </a>
            <a href="{{ route('facturas.index', ['tab' => 'egresos']) }}" class="block rounded-2xl transition hover:-translate-y-0.5 hover:shadow-md">
                <x-metric-card
                    icon="refresh"
                    icon-class="bg-amber-50 text-amber-500 dark:bg-amber-500/15 dark:text-amber-300"
                    label="Egresos variables"
                    :value="'$'.number_format($balanceDelMes['egresosVariables'], 2)"
                    hint="Categorías variables del mes"
                />
            </a>
            <x-metric-card
                :icon="$balanceDelMes['total'] >= 0 ? 'arrow-up' : 'arrow-down'"
                :icon-class="$balanceDelMes['total'] >= 0 ? 'bg-emerald-50 text-emerald-500 dark:bg-emerald-500/15 dark:text-emerald-300' : 'bg-red-50 text-red-500 dark:bg-red-500/15 dark:text-red-300'"
                label="Balance del mes"
                :value="($balanceDelMes['total'] >= 0 ? '+' : '').'$'.number_format($balanceDelMes['total'], 2)"
                hint="Fijos + variables de ingresos menos egresos"
            />
        </div>
    </div>

    {{-- Tendencias de Balance (brief: "una tarjeta con gráficos como el de
         tendencia de egresos, para cada uno") — mismo patrón de 6 meses/bar
         chart que "Tendencia de egresos" en la pestaña Egresos de Finanzas.
         Cada tarjeta es clicable (mismo destino que su tarjeta de resumen de
         arriba) para poder agregar ese tipo de ingreso/egreso directo. --}}
    <div>
        <h2 class="text-lg font-bold text-gray-900 dark:text-gray-100">Tendencias de Balance</h2>
        <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">Últimos 6 meses — haz clic en una tarjeta para agregar ese tipo de ingreso/egreso.</p>

        <div class="mt-4 grid grid-cols-1 lg:grid-cols-2 gap-6">
            @php
                $tendenciaTarjetas = [
                    ['key' => 'ingresosFijos', 'titulo' => 'Ingresos fijos', 'color' => '#059669', 'tab' => 'clientes_fijos'],
                    ['key' => 'ingresosVariables', 'titulo' => 'Ingresos variables', 'color' => '#3B82F6', 'tab' => 'clientes_fijos'],
                    ['key' => 'egresosFijos', 'titulo' => 'Egresos fijos', 'color' => '#6366F1', 'tab' => 'egresos'],
                    ['key' => 'egresosVariables', 'titulo' => 'Egresos variables', 'color' => '#F59E0B', 'tab' => 'egresos'],
                ];
            @endphp
            @foreach ($tendenciaTarjetas as $tarjeta)
                <a
                    href="{{ route('facturas.index', ['tab' => $tarjeta['tab']]) }}"
                    class="block bg-white rounded-2xl shadow-sm dark:bg-gray-800 dark:shadow-none dark:ring-1 dark:ring-white/10 p-6 transition hover:-translate-y-0.5 hover:shadow-md"
                >
                    <h3 class="text-sm font-bold text-gray-900 dark:text-gray-100">{{ $tarjeta['titulo'] }}</h3>
                    <p class="text-xs text-gray-400 dark:text-gray-500">Últimos 6 meses</p>

                    <div
                        wire:ignore
                        class="mt-4 h-48 pointer-events-none"
                        x-data="{
                            init() {
                                Chart.getChart(this.$refs.canvas)?.destroy();
                                const theme = window.esbozoChartTheme();
                                new Chart(this.$refs.canvas, {
                                    type: 'bar',
                                    data: {
                                        labels: @js($balanceTendencias[$tarjeta['key']]['labels']),
                                        datasets: [{
                                            label: '{{ $tarjeta['titulo'] }}',
                                            data: @js($balanceTendencias[$tarjeta['key']]['values']),
                                            backgroundColor: '{{ $tarjeta['color'] }}',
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
                </a>
            @endforeach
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
