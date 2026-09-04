{{--
    Full-page Livewire component: NO envolver con <x-app-layout> (ver footgun
    de Fase 3 en .superpowers/sdd/progress.md). El layout se aplica vía
    #[Layout('layouts.app')] en App\Livewire\Proyectos\Index.

    ⚠️ Footgun CRÍTICO heredado de Fase 4a (ver
    resources/views/livewire/clientes/index.blade.php para el comentario
    original) — Livewire full-page solo rastrea (wire:id) el HTML que ESTA
    vista devuelve directamente, no el layout completo:

    1. El buscador y "Proyecto" van dentro de <x-page-header> (que vive
       DENTRO del <div> raíz de abajo, no en layouts/app.blade.php) — ver
       footgun documentado en resources/views/components/page-header.blade.php.
    2. Los bloques @if de los modales (ProyectoModal y el de confirmar
       eliminación) deben vivir DENTRO del único <div> raíz — como hermanos
       después de su </div> de cierre se renderizan en el HTML crudo pero
       jamás se aplican al DOM vivo.

    Esta pantalla tiene MÁS riesgo que Clientes porque ProyectoModal anida a
    su vez ClienteModal (3 niveles). Verificado visualmente en navegador real
    que el modal anidado de cliente aparece y funciona.
--}}
<div class="space-y-6">
    <x-page-header title="Gestión de proyectos" subtitle="Tabla de proyectos con seguimiento de progreso, estado y entrega.">
        <x-slot name="search">
            <div class="relative">
                <x-icon name="search" class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-gray-400 dark:text-gray-500" />
                <input
                    type="search"
                    wire:model.live.debounce.400ms="search"
                    placeholder="Buscar proyectos..."
                    class="w-full sm:w-72 rounded-full border border-gray-200 bg-gray-50 py-2 pl-9 pr-4 text-sm text-gray-700 placeholder:text-gray-400 focus:border-primary-400 focus:bg-white focus:outline-none focus:ring-2 focus:ring-primary-100 dark:border-gray-600 dark:bg-gray-900 dark:text-gray-100 dark:placeholder:text-gray-500 dark:focus:border-primary-500 dark:focus:bg-gray-900 dark:focus:ring-primary-500"
                >
            </div>
        </x-slot>

        <x-slot name="actions">
            @if (auth()->user()->role === 'admin')
                <a href="{{ route('proyectos.tablero') }}" class="inline-flex items-center justify-center gap-2 rounded-full border border-gray-200 px-4 py-2.5 text-sm font-semibold text-gray-600 hover:bg-gray-50 dark:border-gray-700 dark:text-gray-300 dark:hover:bg-gray-700/50 transition">
                    <x-icon name="compass" class="h-4 w-4" />
                    Tablero
                </a>
            @endif
            <button type="button" wire:click="crear" class="inline-flex items-center justify-center gap-2 rounded-full bg-primary-500 px-4 py-2.5 text-sm font-semibold text-white hover:bg-primary-600 transition">
                <x-icon name="plus" class="h-4 w-4" />
                Proyecto
            </button>
        </x-slot>
    </x-page-header>

    @if ($flashMessage)
        <div
            x-data
            x-init="setTimeout(() => $wire.set('flashMessage', null), 4000)"
            class="rounded-2xl bg-emerald-50 px-5 py-3 text-sm font-semibold text-emerald-700 dark:bg-emerald-500/15 dark:text-emerald-300"
        >
            {{ $flashMessage }}
        </div>
    @endif

    {{-- Una sola tabla combinando Proyectos (App\Models\Project) y Tarjetas
         (App\Models\Card, creadas desde "Mi tablero") — brief: "los proyectos
         no son lo mismo que la tarjeta, pero al crear una tarjeta esto es lo
         que debe visualizarse en la sección de proyectos". Los filtros de
         abajo aplican a ambas fuentes por igual, ver
         App\Livewire\Proyectos\Index::render(). --}}
    <div class="bg-white rounded-2xl shadow-sm p-6 space-y-6 dark:bg-gray-800 dark:shadow-none dark:ring-1 dark:ring-white/10">
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            <div>
                <label class="block text-xs font-semibold uppercase tracking-wide text-gray-400 dark:text-gray-500">Tipo de servicio</label>
                <select wire:model.live="servicio" class="mt-1.5 w-full rounded-xl border-gray-200 text-sm focus:border-primary-400 focus:ring-primary-200 dark:border-gray-600 dark:bg-gray-900 dark:text-gray-100 dark:placeholder-gray-500 dark:focus:border-primary-500 dark:focus:ring-primary-500">
                    <option value="">Todos los servicios</option>
                    @foreach ($this->serviciosDisponibles() as $value => $label)
                        <option value="{{ $value }}">{{ $label }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="block text-xs font-semibold uppercase tracking-wide text-gray-400 dark:text-gray-500">Estado</label>
                <select wire:model.live="estado" class="mt-1.5 w-full rounded-xl border-gray-200 text-sm focus:border-primary-400 focus:ring-primary-200 dark:border-gray-600 dark:bg-gray-900 dark:text-gray-100 dark:placeholder-gray-500 dark:focus:border-primary-500 dark:focus:ring-primary-500">
                    <option value="">Cualquier estado</option>
                    @foreach ($this->estadosDisponibles() as $estadoOption)
                        <option value="{{ $estadoOption }}">{{ $estadoOption }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="block text-xs font-semibold uppercase tracking-wide text-gray-400 dark:text-gray-500">Cliente</label>
                <select wire:model.live="clienteId" class="mt-1.5 w-full rounded-xl border-gray-200 text-sm focus:border-primary-400 focus:ring-primary-200 dark:border-gray-600 dark:bg-gray-900 dark:text-gray-100 dark:placeholder-gray-500 dark:focus:border-primary-500 dark:focus:ring-primary-500">
                    <option value="">Todos los clientes</option>
                    @foreach ($this->clientesDisponibles() as $cliente)
                        <option value="{{ $cliente->id }}">{{ $cliente->name }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="block text-xs font-semibold uppercase tracking-wide text-gray-400 dark:text-gray-500">Fecha de entrega</label>
                <div class="mt-1.5 flex items-center gap-2">
                    <input type="date" wire:model.live="fechaDesde" aria-label="Fecha de entrega desde" class="w-full rounded-xl border-gray-200 text-sm focus:border-primary-400 focus:ring-primary-200 dark:border-gray-600 dark:bg-gray-900 dark:text-gray-100 dark:placeholder-gray-500 dark:focus:border-primary-500 dark:focus:ring-primary-500">
                    <span class="text-gray-400 dark:text-gray-500">–</span>
                    <input type="date" wire:model.live="fechaHasta" aria-label="Fecha de entrega hasta" class="w-full rounded-xl border-gray-200 text-sm focus:border-primary-400 focus:ring-primary-200 dark:border-gray-600 dark:bg-gray-900 dark:text-gray-100 dark:placeholder-gray-500 dark:focus:border-primary-500 dark:focus:ring-primary-500">
                </div>
            </div>
        </div>

        <div>
            <button type="button" wire:click="limpiarFiltros" class="inline-flex items-center gap-2 rounded-full border border-gray-200 px-4 py-2 text-sm font-semibold text-gray-600 hover:bg-gray-50 dark:border-gray-700 dark:text-gray-300 dark:hover:bg-gray-700/50">
                <x-icon name="x" class="h-4 w-4" />
                Limpiar filtros
            </button>
        </div>

        <div class="-mx-6 overflow-x-auto">
            <table class="min-w-full text-sm">
                <thead>
                    <tr class="text-left text-xs font-semibold uppercase tracking-wide text-gray-400 border-b border-gray-100 dark:text-gray-500 dark:border-gray-700">
                        <th class="px-6 py-3">Nombre</th>
                        <th class="px-6 py-3">Cliente</th>
                        <th class="px-6 py-3">Responsables</th>
                        <th class="px-6 py-3">Progreso</th>
                        <th class="px-6 py-3">Estado</th>
                        <th class="px-6 py-3">Entrega</th>
                        <th class="px-6 py-3 text-right">Acciones</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-50 dark:divide-gray-700">
                    @forelse ($projects as $item)
                        <tr wire:key="{{ $item->tipo }}-row-{{ $item->id }}">
                            <td class="px-6 py-4 font-semibold text-gray-900 dark:text-gray-100">
                                {{ $item->titulo }}
                                @if ($item->tipo === 'card')
                                    <span class="ml-1.5 inline-flex items-center rounded-full bg-gray-100 dark:bg-gray-700 px-2 py-0.5 text-[10px] font-semibold uppercase tracking-wide text-gray-400 dark:text-gray-500" title="Tarjeta creada desde Mi tablero">Tarjeta</span>
                                @endif
                            </td>
                            <td class="px-6 py-4 text-gray-500 dark:text-gray-400">{{ $item->cliente?->name ?? '—' }}</td>
                            <td class="px-6 py-4 text-gray-500 dark:text-gray-400">
                                @if ($item->responsables->isEmpty())
                                    <span class="text-xs italic text-gray-400">Sin asignar</span>
                                @else
                                    {{ $item->responsables->take(2)->pluck('name')->join(', ') }}
                                    @if ($item->responsables->count() > 2)
                                        <span class="text-xs text-gray-400">+{{ $item->responsables->count() - 2 }}</span>
                                    @endif
                                @endif
                            </td>
                            <td class="px-6 py-4">
                                <div class="flex items-center gap-2">
                                    <div class="h-1.5 w-24 rounded-full bg-gray-100 dark:bg-gray-700">
                                        <div class="h-1.5 rounded-full bg-primary-500" style="width: {{ $item->progreso }}%"></div>
                                    </div>
                                    <span class="text-xs font-semibold text-gray-500 dark:text-gray-400">{{ $item->progreso }}%</span>
                                </div>
                            </td>
                            <td class="px-6 py-4"><x-badge :status="$item->estado" /></td>
                            <td class="px-6 py-4 font-semibold {{ $item->estado === 'Atrasado' ? 'text-red-600 dark:text-red-400' : 'text-gray-900 dark:text-gray-100' }}">
                                {{ $item->fecha?->format('d M Y') ?? '—' }}
                            </td>
                            <td class="px-6 py-4">
                                <div class="flex items-center justify-end gap-1">
                                    @if ($item->tipo === 'project')
                                        <a href="{{ route('proyectos.show', $item->modelo) }}" class="rounded-lg p-1.5 text-gray-400 hover:bg-gray-50 hover:text-gray-700 dark:hover:bg-gray-700/50 dark:hover:text-gray-200" aria-label="Ver ficha de proyecto">
                                            <x-icon name="chart" class="h-4 w-4" />
                                        </a>
                                        <button type="button" wire:click="editar({{ $item->id }})" class="rounded-lg p-1.5 text-gray-400 hover:bg-gray-50 hover:text-gray-700 dark:hover:bg-gray-700/50 dark:hover:text-gray-200" aria-label="Editar proyecto">
                                            <x-icon name="pencil" class="h-4 w-4" />
                                        </button>
                                        <button type="button" wire:click="confirmarEliminar({{ $item->id }})" class="rounded-lg p-1.5 text-gray-400 hover:bg-red-50 hover:text-red-600 dark:hover:bg-red-500/15 dark:hover:text-red-400" aria-label="Eliminar proyecto">
                                            <x-icon name="trash" class="h-4 w-4" />
                                        </button>
                                    @else
                                        <a href="{{ route('tablero.index', ['user' => $item->responsables->first()?->id]) }}" class="rounded-lg p-1.5 text-gray-400 hover:bg-gray-50 hover:text-gray-700 dark:hover:bg-gray-700/50 dark:hover:text-gray-200" aria-label="Ver en Mi tablero">
                                            <x-icon name="compass" class="h-4 w-4" />
                                        </a>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-6 py-10 text-center text-sm text-gray-500 dark:text-gray-400">
                                No se encontraron proyectos ni tarjetas con estos filtros.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($projects->total() > 0)
            @php
                $current = $projects->currentPage();
                $last = $projects->lastPage();
                $window = collect(range(max(1, $current - 2), min($last, $current + 2)));
            @endphp
            <div class="flex flex-col sm:flex-row items-center justify-between gap-3 border-t border-gray-100 pt-4 dark:border-gray-700">
                <p class="text-sm text-gray-500 dark:text-gray-400">Mostrando {{ $projects->count() }} de {{ $projects->total() }} resultados</p>

                <div class="flex items-center gap-1">
                    <button
                        type="button"
                        wire:click="previousPage"
                        @if ($projects->onFirstPage()) disabled @endif
                        class="rounded-full p-2 text-gray-400 hover:bg-gray-50 disabled:opacity-40 disabled:hover:bg-transparent dark:hover:bg-gray-700/50 dark:disabled:hover:bg-transparent"
                        aria-label="Página anterior"
                    >
                        <x-icon name="chevron-right" class="h-4 w-4 rotate-180" />
                    </button>

                    @if ($window->first() > 1)
                        <button type="button" wire:click="gotoPage(1)" class="h-8 w-8 rounded-full text-sm font-semibold text-gray-500 hover:bg-gray-50 dark:text-gray-400 dark:hover:bg-gray-700/50">1</button>
                        <span class="px-1 text-gray-300 dark:text-gray-600">&hellip;</span>
                    @endif

                    @foreach ($window as $page)
                        <button
                            type="button"
                            wire:click="gotoPage({{ $page }})"
                            class="h-8 w-8 rounded-full text-sm font-semibold {{ $current === $page ? 'bg-primary-500 text-white' : 'text-gray-500 hover:bg-gray-50 dark:text-gray-400 dark:hover:bg-gray-700/50' }}"
                        >
                            {{ $page }}
                        </button>
                    @endforeach

                    @if ($window->last() < $last)
                        <span class="px-1 text-gray-300 dark:text-gray-600">&hellip;</span>
                        <button type="button" wire:click="gotoPage({{ $last }})" class="h-8 w-8 rounded-full text-sm font-semibold text-gray-500 hover:bg-gray-50 dark:text-gray-400 dark:hover:bg-gray-700/50">{{ $last }}</button>
                    @endif

                    <button
                        type="button"
                        wire:click="nextPage"
                        @if (! $projects->hasMorePages()) disabled @endif
                        class="rounded-full p-2 text-gray-400 hover:bg-gray-50 disabled:opacity-40 disabled:hover:bg-transparent dark:hover:bg-gray-700/50 dark:disabled:hover:bg-transparent"
                        aria-label="Página siguiente"
                    >
                        <x-icon name="chevron-right" class="h-4 w-4" />
                    </button>
                </div>
            </div>
        @endif
    </div>

    {{--
        Ambos modales anidados dentro del único <div> raíz que Livewire
        rastrea (ver comentario del encabezado de este archivo). ProyectoModal
        a su vez anida ClienteModal en su propia vista — ver el comentario
        extenso en proyecto-modal.blade.php.
    --}}
    @if ($showFormModal)
        <livewire:proyectos.proyecto-modal
            :project-id="$editingProjectId"
            :key="'proyecto-modal-'.($editingProjectId ?? 'new-'.$formNonce)"
        />
    @endif

    @if ($showDeleteModal)
        <div
            x-data
            x-on:keydown.escape.window="$wire.cancelarEliminar()"
            wire:key="delete-modal-{{ $deletingProjectId }}"
            wire:click.self="cancelarEliminar"
            class="fixed inset-0 z-50 flex items-center justify-center bg-gray-900/40 backdrop-blur-sm px-4"
        >
            <div class="w-full max-w-md rounded-3xl bg-white p-8 shadow-xl dark:bg-gray-800 dark:ring-1 dark:ring-white/10">
                <div class="flex items-start justify-between gap-4">
                    <h2 class="text-xl font-bold text-gray-900 dark:text-gray-100">¿Estás seguro de eliminar este contenido?</h2>
                    <button type="button" wire:click="cancelarEliminar" class="shrink-0 text-gray-400 hover:text-gray-600 dark:hover:text-gray-200" aria-label="Cerrar">
                        <x-icon name="x" class="h-5 w-5" />
                    </button>
                </div>
                <p class="mt-2 text-sm italic text-gray-500 dark:text-gray-400">
                    Al eliminar este contenido se borrará todo registro de esta información en la app.
                </p>

                <div class="mt-6 flex items-center gap-3">
                    <button type="button" wire:click="cancelarEliminar" class="flex-1 inline-flex items-center justify-center gap-2 rounded-full bg-gray-100 px-4 py-3 text-sm font-semibold text-primary-500 hover:bg-gray-200 dark:bg-gray-700 dark:text-primary-400 dark:hover:bg-gray-600">
                        Volver atrás
                    </button>
                    <button type="button" wire:click="eliminar" class="flex-1 inline-flex items-center justify-center gap-2 rounded-full bg-primary-500 px-4 py-3 text-sm font-semibold text-white hover:bg-primary-600">
                        Eliminar contenido
                        <x-icon name="trash" class="h-4 w-4" />
                    </button>
                </div>
            </div>
        </div>
    @endif
</div>
