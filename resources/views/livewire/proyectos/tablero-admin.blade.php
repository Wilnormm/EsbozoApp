{{--
    Full-page Livewire component: NO envolver con <x-app-layout> (ver footgun
    de Livewire full-page documentado en
    resources/views/livewire/facturas/index.blade.php).
--}}
<div class="space-y-6">
    <x-page-header title="Tablero de proyectos" subtitle="Vista general de todos los proyectos, sin importar quién esté asignado" />
    <a href="{{ route('proyectos.index') }}" class="inline-flex items-center gap-2 text-sm font-semibold text-gray-500 hover:text-gray-700 dark:text-gray-400 dark:hover:text-gray-200">
        <x-icon name="chevron-right" class="h-4 w-4 rotate-180" />
        Volver a proyectos
    </a>

    {{--
        Proyectos por estado (dona, admin-only): mismo bloque que
        resources/views/livewire/proyectos/index.blade.php — se repite aquí
        para que el admin la vea también si entra directo por "Tablero" en
        vez de por "Gestión de proyectos" (ver Project::estadisticasPorEstado()).
        Mismo footgun de Chart.js/Alpine ya documentado ahí: la guarda
        `Chart.getChart(canvas)?.destroy()` evita instancias duplicadas.
    --}}
    <div class="bg-white rounded-2xl shadow-sm p-6 dark:bg-gray-800 dark:shadow-none dark:ring-1 dark:ring-white/10">
        <h2 class="text-lg font-bold text-gray-900 dark:text-gray-100">Proyectos por estado</h2>
        <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">Distribución según Project::status (todos los proyectos, sin filtros).</p>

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
                            labels: @js($proyectosPorEstado['labels']),
                            datasets: [{
                                data: @js($proyectosPorEstado['values']),
                                backgroundColor: @js($proyectosPorEstado['colors']),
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

    <div class="flex flex-col lg:flex-row lg:items-start justify-between gap-4">
        {{-- Filtro + gestión de tableros nombrados --}}
        <div class="bg-white rounded-2xl shadow-sm dark:bg-gray-800 dark:shadow-none dark:ring-1 dark:ring-white/10 p-4 flex-1">
            <div class="flex items-center gap-2">
                <label class="text-xs font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400 shrink-0">Tablero</label>
                <select wire:model.live="boardIdFiltro" class="w-full rounded-xl border-gray-200 text-sm focus:border-primary-400 focus:ring-primary-200 dark:bg-gray-900 dark:border-gray-600 dark:text-gray-100 dark:focus:border-primary-500 dark:focus:ring-primary-500">
                    <option value="">Todos los tableros</option>
                    @foreach ($tableros as $tablero)
                        <option value="{{ $tablero->id }}">{{ $tablero->name }}</option>
                    @endforeach
                </select>
            </div>

            <div class="mt-3 flex flex-wrap items-center gap-2">
                @foreach ($tableros as $tablero)
                    <div wire:key="tablero-chip-{{ $tablero->id }}" class="flex items-center gap-1 rounded-full bg-gray-100 dark:bg-gray-700/50 px-2 py-1">
                        <input
                            type="text"
                            value="{{ $tablero->name }}"
                            x-on:change="$wire.renombrarTablero({{ $tablero->id }}, $event.target.value)"
                            class="w-28 rounded-full border-0 bg-transparent text-xs font-semibold text-gray-700 dark:text-gray-200 focus:ring-1 focus:ring-primary-400"
                        >
                    </div>
                @endforeach
            </div>

            <form wire:submit.prevent="crearTablero" class="mt-3 flex items-center gap-2">
                <input type="text" wire:model="nuevoTableroNombre" placeholder="Nombre del nuevo tablero" class="flex-1 rounded-xl border-gray-200 text-sm focus:border-primary-400 focus:ring-primary-200 dark:bg-gray-900 dark:border-gray-600 dark:text-gray-100">
                <button type="submit" class="inline-flex items-center gap-1 rounded-full bg-primary-500 px-4 py-2 text-xs font-semibold text-white hover:bg-primary-600">
                    <x-icon name="plus" class="h-3.5 w-3.5" />
                    Tablero
                </button>
            </form>
            @error('nuevoTableroNombre') <p class="mt-1 text-xs text-red-600 dark:text-red-400">{{ $message }}</p> @enderror
        </div>

        {{-- Tableros personales de cada empleado --}}
        <div class="bg-white rounded-2xl shadow-sm dark:bg-gray-800 dark:shadow-none dark:ring-1 dark:ring-white/10 p-4 w-full lg:w-72">
            <label class="text-xs font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">Tableros por empleado</label>
            <div class="mt-2 max-h-32 overflow-y-auto space-y-1">
                @foreach ($empleados as $empleado)
                    <a href="{{ route('tablero.index', $empleado) }}" class="flex items-center justify-between rounded-lg px-2 py-1.5 text-sm text-gray-600 dark:text-gray-300 hover:bg-gray-50 dark:hover:bg-gray-700/50">
                        {{ $empleado->name }}
                        <x-icon name="chevron-right" class="h-3.5 w-3.5 text-gray-400" />
                    </a>
                @endforeach
            </div>
        </div>
    </div>

    {{--
        Lista simple de proyectos (según el filtro de tablero de arriba) —
        ya NO es un drag & drop de tarjetas: las tarjetas del Trello viven
        exclusivamente en "Mi tablero" (App\Livewire\Tablero\Index), ver
        docblock de App\Livewire\Proyectos\TableroAdmin.
    --}}
    <div class="bg-white rounded-2xl shadow-sm dark:bg-gray-800 dark:shadow-none dark:ring-1 dark:ring-white/10 overflow-hidden">
        <div class="px-6 py-4 border-b border-gray-100 dark:border-gray-700">
            <h2 class="text-base font-bold text-gray-900 dark:text-gray-100">Proyectos{{ $boardIdFiltro !== '' ? ' — '.($tableros->firstWhere('id', (int) $boardIdFiltro)?->name) : '' }}</h2>
        </div>
        <div class="overflow-x-auto">
            <table class="min-w-full text-sm">
                <thead>
                    <tr class="text-left text-xs font-semibold uppercase tracking-wide text-gray-400 dark:text-gray-500 border-b border-gray-100 dark:border-gray-700">
                        <th class="px-6 py-3">Proyecto</th>
                        <th class="px-6 py-3">Cliente</th>
                        <th class="px-6 py-3">Tablero</th>
                        <th class="px-6 py-3">Estado</th>
                        <th class="px-6 py-3 text-right">Acciones</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-50 dark:divide-gray-700">
                    @forelse ($proyectos as $proyecto)
                        <tr wire:key="proyecto-row-{{ $proyecto->id }}">
                            <td class="px-6 py-3 font-semibold text-gray-900 dark:text-gray-100">{{ $proyecto->name }}</td>
                            <td class="px-6 py-3 text-gray-500 dark:text-gray-400">{{ $proyecto->client?->name }}</td>
                            <td class="px-6 py-3 text-gray-500 dark:text-gray-400">{{ $proyecto->board?->name }}</td>
                            <td class="px-6 py-3"><x-badge :status="$proyecto->status" /></td>
                            <td class="px-6 py-3">
                                <div class="flex items-center justify-end">
                                    <a href="{{ route('proyectos.show', $proyecto) }}" class="rounded-lg p-1.5 text-gray-400 hover:bg-gray-50 hover:text-gray-700 dark:hover:bg-gray-700/50 dark:hover:text-gray-200" aria-label="Ver ficha de proyecto">
                                        <x-icon name="chevron-right" class="h-4 w-4" />
                                    </a>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-6 py-10 text-center text-sm text-gray-500 dark:text-gray-400">
                                No se encontraron proyectos para este tablero.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
