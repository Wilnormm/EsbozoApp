{{--
    Full-page Livewire component: NO envolver con <x-app-layout> aquí. El
    layout (`layouts.app`) se aplica vía el atributo #[Layout(...)] en
    App\Livewire\Dashboard. El header (título/buscador/acciones) vive dentro
    de este mismo <div> raíz vía <x-page-header> — ver footgun documentado
    en resources/views/livewire/clientes/index.blade.php.
--}}
<div class="space-y-6">
    <x-page-header title="Vista general" subtitle="Bienvenido de nuevo, vamos a diseñar algo increíble hoy.">
        <x-slot name="search">
            {{-- El buscador global, en el contexto del dashboard, siempre busca en Proyectos (ver brief Fase 3, punto 6). --}}
            <form action="{{ route('proyectos.index') }}" method="GET" class="relative">
                <x-icon name="search" class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-gray-400 dark:text-gray-500" />
                <input
                    type="search"
                    name="q"
                    placeholder="Buscar proyectos..."
                    class="w-full sm:w-72 rounded-full border border-gray-200 bg-gray-50 py-2 pl-9 pr-4 text-sm text-gray-700 placeholder:text-gray-400 focus:border-primary-400 focus:bg-white focus:outline-none focus:ring-2 focus:ring-primary-100 dark:bg-gray-900 dark:border-gray-600 dark:text-gray-100 dark:placeholder-gray-500 dark:focus:border-primary-500 dark:focus:ring-primary-500 dark:focus:bg-gray-900"
                >
            </form>
        </x-slot>

        <x-slot name="actions">
            {{-- Placeholders de navegación: el formulario completo de creación de clientes/proyectos es Fase 4. --}}
            <a href="{{ route('clientes.index') }}" class="inline-flex items-center gap-2 rounded-full bg-gray-900 px-4 py-2.5 text-sm font-semibold text-white hover:bg-gray-800 transition dark:bg-gray-700 dark:hover:bg-gray-600">
                <x-icon name="plus" class="h-4 w-4" />
                Cliente
            </a>
            <a href="{{ route('proyectos.index') }}" class="inline-flex items-center gap-2 rounded-full bg-primary-500 px-4 py-2.5 text-sm font-semibold text-white hover:bg-primary-600 transition">
                <x-icon name="plus" class="h-4 w-4" />
                Proyecto
            </a>
        </x-slot>
    </x-page-header>

        {{--
            Tarjetas de métricas — "Pagos pendientes"/"Ingresos mensuales" son
            admin-only (brief: "los usuarios no deben tener acceso a
            finanzas"), así que un empleado ve solo 2 tarjetas.
        --}}
        <div class="grid grid-cols-1 sm:grid-cols-2 {{ auth()->user()->role === 'admin' ? 'lg:grid-cols-5' : '' }} gap-5">
            <x-metric-card
                icon="users"
                icon-class="bg-orange-50 text-orange-500 dark:bg-orange-500/15 dark:text-orange-300"
                label="Total clientes"
                :value="number_format($totalClientes)"
                :variacion="$clientesVariacion"
            />
            <x-metric-card
                icon="compass"
                icon-class="bg-blue-50 text-blue-500 dark:bg-blue-500/15 dark:text-blue-300"
                label="Proyectos activos"
                :value="number_format($proyectosActivosCount)"
            />
            @if (auth()->user()->role === 'admin')
                <x-metric-card
                    icon="wallet"
                    icon-class="bg-purple-50 text-purple-500 dark:bg-purple-500/15 dark:text-purple-300"
                    label="Pagos pendientes"
                    :value="'$'.number_format($pagosPendientes)"
                    hint="Sin clientes morosos"
                />
                <x-metric-card
                    icon="ban"
                    icon-class="bg-rose-50 text-rose-600 dark:bg-rose-500/15 dark:text-rose-300"
                    label="Deuda en mora"
                    :value="'$'.number_format($deudaEnMora)"
                    hint="Solo clientes morosos"
                />
                <x-metric-card
                    icon="chart"
                    icon-class="bg-emerald-50 text-emerald-500 dark:bg-emerald-500/15 dark:text-emerald-300"
                    label="Ingresos mensuales"
                    :value="'$'.number_format($ingresosMensuales)"
                    :variacion="$ingresosVariacion"
                />
            @endif
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            <div class="lg:col-span-2 space-y-6">
                {{-- Proyectos activos --}}
                <div class="bg-white rounded-2xl shadow-sm p-6 dark:bg-gray-800 dark:shadow-none dark:ring-1 dark:ring-white/10">
                    <div class="flex items-center justify-between mb-4">
                        <h2 class="text-lg font-bold text-gray-900 dark:text-gray-100">Proyectos activos</h2>
                        <a href="{{ route('proyectos.index') }}" class="text-sm font-semibold text-primary-500 hover:text-primary-600">Ver todos</a>
                    </div>

                    @if ($proyectosActivos->isEmpty())
                        <p class="py-8 text-center text-sm text-gray-500 dark:text-gray-400">No hay proyectos activos por ahora.</p>
                    @else
                        <div class="-mx-6 overflow-x-auto">
                            <table class="min-w-full text-sm">
                                <thead>
                                    <tr class="text-left text-xs font-semibold uppercase tracking-wide text-gray-400 dark:text-gray-500">
                                        <th class="px-6 py-2">Proyecto</th>
                                        <th class="px-6 py-2">Cliente</th>
                                        <th class="px-6 py-2">Progreso</th>
                                        <th class="px-6 py-2">Estado</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-gray-50 dark:divide-gray-700">
                                    @foreach ($proyectosActivos as $project)
                                        <tr>
                                            <td class="px-6 py-3 font-medium text-gray-900 dark:text-gray-100">{{ $project->name }}</td>
                                            <td class="px-6 py-3 text-gray-500 dark:text-gray-400">{{ $project->client?->name }}</td>
                                            <td class="px-6 py-3">
                                                <div class="flex w-40 items-center gap-2">
                                                    <div class="h-1.5 flex-1 rounded-full bg-gray-100 dark:bg-gray-700">
                                                        <div class="h-1.5 rounded-full bg-primary-500" style="width: {{ $project->progress }}%"></div>
                                                    </div>
                                                    <span class="w-8 text-right text-xs text-gray-500 dark:text-gray-400">{{ $project->progress }}%</span>
                                                </div>
                                            </td>
                                            <td class="px-6 py-3"><x-badge :status="$project->status" /></td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </div>

                {{-- Resumen de clientes --}}
                <div class="bg-white rounded-2xl shadow-sm p-6 dark:bg-gray-800 dark:shadow-none dark:ring-1 dark:ring-white/10">
                    <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
                        <h2 class="text-lg font-bold text-gray-900 dark:text-gray-100">Resumen de clientes</h2>
                        <div class="flex items-center gap-2">
                            <a href="{{ route('clientes.index') }}" class="rounded-full bg-gray-900 px-4 py-1.5 text-sm font-semibold text-white">Todos</a>
                            <a href="{{ route('clientes.index', ['filtro' => 'vip']) }}" class="rounded-full bg-gray-100 px-4 py-1.5 text-sm font-semibold text-gray-600 hover:bg-gray-200 dark:bg-gray-700 dark:text-gray-200 dark:hover:bg-gray-600">VIP</a>
                            <a href="{{ route('clientes.index', ['filtro' => 'nuevos']) }}" class="rounded-full bg-gray-100 px-4 py-1.5 text-sm font-semibold text-gray-600 hover:bg-gray-200 dark:bg-gray-700 dark:text-gray-200 dark:hover:bg-gray-600">Nuevos</a>
                        </div>
                    </div>

                    @if ($clientesResumen->isEmpty())
                        <p class="py-6 text-center text-sm text-gray-500 dark:text-gray-400">Aún no hay clientes registrados.</p>
                    @else
                        @php
                            $avatarPalette = [
                                'bg-orange-100 text-orange-700 dark:bg-orange-500/20 dark:text-orange-300',
                                'bg-blue-100 text-blue-700 dark:bg-blue-500/20 dark:text-blue-300',
                                'bg-purple-100 text-purple-700 dark:bg-purple-500/20 dark:text-purple-300',
                                'bg-gray-200 text-gray-700 dark:bg-gray-700 dark:text-gray-200',
                                'bg-emerald-100 text-emerald-700 dark:bg-emerald-500/20 dark:text-emerald-300',
                                'bg-amber-100 text-amber-700 dark:bg-amber-500/20 dark:text-amber-300',
                            ];
                        @endphp
                        <div class="grid gap-4 sm:grid-cols-2">
                            @foreach ($clientesResumen as $client)
                                @php
                                    $initials = collect(explode(' ', trim($client->name)))
                                        ->filter()
                                        ->map(fn ($word) => mb_strtoupper(mb_substr($word, 0, 1)))
                                        ->take(2)
                                        ->implode('');
                                    $avatarColor = $avatarPalette[$client->id % count($avatarPalette)];
                                @endphp
                                <div class="flex items-center justify-between rounded-2xl border border-gray-100 px-4 py-3 dark:border-gray-700">
                                    <div class="flex min-w-0 items-center gap-3">
                                        <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full text-sm font-semibold {{ $avatarColor }}">{{ $initials }}</span>
                                        <div class="min-w-0">
                                            <p class="truncate text-sm font-semibold text-gray-900 dark:text-gray-100">{{ $client->name }}</p>
                                            <p class="text-xs text-gray-500 dark:text-gray-400">{{ $client->projects_count }} Proyectos &bull; Desde {{ $client->created_at->format('Y') }}</p>
                                        </div>
                                    </div>
                                    <x-icon name="chevron-right" class="h-4 w-4 shrink-0 text-gray-300 dark:text-gray-600" />
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>
            </div>

            <div class="space-y-6">
                {{--
                    Facturas pendientes por cobrar (solo las 3 más recientes,
                    brief: "elimina facturas últimas cobradas y deja solo las
                    3 más recientes pendientes por cobrar") — admin-only
                    (brief previo: "los usuarios no deben tener acceso a
                    finanzas ni a ver las facturas... pendientes por cobrar").
                --}}
                @if (auth()->user()->role === 'admin')
                <div class="bg-white rounded-2xl shadow-sm p-6 dark:bg-gray-800 dark:shadow-none dark:ring-1 dark:ring-white/10">
                    <h2 class="mb-4 text-lg font-bold text-gray-900 dark:text-gray-100">Facturas pendientes por cobrar</h2>

                    <div class="divide-y divide-gray-50 dark:divide-gray-700">
                        @forelse ($facturasPendientesPorCobrar as $invoice)
                            <div class="flex items-center justify-between py-3">
                                <div class="min-w-0">
                                    <p class="text-sm font-medium text-gray-900 dark:text-gray-100">{{ $invoice->code }}</p>
                                    <p class="truncate text-xs text-gray-500 dark:text-gray-400">Enviada a {{ $invoice->client_name }}</p>
                                </div>
                                <div class="shrink-0 text-right">
                                    <p class="text-sm font-semibold text-gray-900 dark:text-gray-100">${{ number_format((float) $invoice->total, 2) }}</p>
                                    <div class="mt-0.5"><x-badge :status="$invoice->status" /></div>
                                </div>
                            </div>
                        @empty
                            <p class="py-4 text-center text-sm text-gray-500 dark:text-gray-400">No hay facturas pendientes por cobrar.</p>
                        @endforelse
                    </div>

                    {{-- Placeholder de navegación: el formulario completo de creación de facturas es Fase 5. --}}
                    <a href="{{ route('facturas.index') }}" class="mt-4 block rounded-full bg-primary-500 py-3 text-center text-sm font-semibold text-white transition hover:bg-primary-600">
                        + Factura
                    </a>
                </div>
                @endif

                {{-- Meta semanal --}}
                <div class="rounded-2xl bg-primary-500 p-6 text-white">
                    <h2 class="text-lg font-bold">Meta semanal</h2>
                    <p class="mt-1 text-sm text-white/90">
                        @if ($metaSemanal['goal'] > 0)
                            {{ $metaSemanal['total'] }} de {{ $metaSemanal['goal'] }} {{ Str::plural('tarea', $metaSemanal['goal']) }} completadas esta semana (lun–vie) — {{ $metaSemanal['percent'] }}% de tu objetivo.
                        @else
                            Configura una meta semanal para ver tu avance.
                        @endif
                    </p>

                    <div
                        wire:ignore
                        class="mt-6 h-28"
                        x-data="{
                            init() {
                                // Alpine/Livewire pueden procesar x-init más de una vez sobre
                                // el mismo nodo raíz durante el arranque (Livewire llama a
                                // Alpine.initTree además del propio bootstrap de Alpine).
                                // Destruir cualquier Chart previo del mismo canvas evita el
                                // warning/estado corrupto de Chart.js por doble inicialización.
                                const previo = Chart.getChart(this.$refs.canvas);
                                if (previo) {
                                    previo.destroy();
                                }

                                new Chart(this.$refs.canvas, {
                                    type: 'bar',
                                    data: {
                                        labels: @js($metaSemanal['chart']['labels']),
                                        datasets: [{
                                            data: @js($metaSemanal['chart']['values']),
                                            backgroundColor: @js($metaSemanal['chart']['colors']),
                                            borderRadius: 6,
                                            maxBarThickness: 28,
                                        }],
                                    },
                                    options: {
                                        responsive: true,
                                        maintainAspectRatio: false,
                                        plugins: { legend: { display: false }, tooltip: { enabled: false } },
                                        scales: {
                                            x: { display: false },
                                            y: { display: false, beginAtZero: true },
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
            </div>
        </div>
    </div>
