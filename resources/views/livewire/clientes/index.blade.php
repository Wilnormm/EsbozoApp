{{--
    Full-page Livewire component: NO envolver con <x-app-layout> aquí (ver
    footgun de Fase 3 en .superpowers/sdd/progress.md). El layout se aplica
    vía #[Layout('layouts.app')] en App\Livewire\Clientes\Index.

    ⚠️ Footgun nuevo (Fase 4a): el buscador y "Cliente" viven dentro de
    <x-page-header>, que a su vez vive DENTRO del <div> raíz de este mismo
    archivo — nunca en un <x-slot name="search">/<x-slot name="actions">
    reenviado directo a layouts/app.blade.php, porque eso terminaba fuera
    del `wire:id` que Livewire le asigna a este componente full-page y
    cualquier `wire:model`/`wire:click` ahí adentro quedaba muerto (se
    comprobó en el navegador: 0 requests al escribir en el buscador,
    wire:click de "crear" sin efecto aunque dispare una request). Ver
    docblock de resources/views/components/page-header.blade.php.
--}}
<div class="space-y-6">
    <x-page-header title="Clientes" subtitle="Tabla de clientes con: Activo, Deuda y inactivos">
        <x-slot name="search">
            <div class="relative">
                <x-icon name="search" class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-gray-400 dark:text-gray-500" />
                <input
                    type="search"
                    wire:model.live.debounce.400ms="search"
                    placeholder="Buscar cliente..."
                    class="w-full sm:w-72 rounded-full border border-gray-200 bg-gray-50 py-2 pl-9 pr-4 text-sm text-gray-700 placeholder:text-gray-400 focus:border-primary-400 focus:bg-white focus:outline-none focus:ring-2 focus:ring-primary-100 dark:border-gray-600 dark:bg-gray-900 dark:text-gray-100 dark:placeholder:text-gray-500 dark:focus:border-primary-500 dark:focus:bg-gray-900 dark:focus:ring-primary-500"
                >
            </div>
        </x-slot>

        <x-slot name="actions">
            <button type="button" wire:click="crear" class="inline-flex items-center justify-center gap-2 rounded-full bg-primary-500 px-4 py-2.5 text-sm font-semibold text-white hover:bg-primary-600 transition">
                <x-icon name="plus" class="h-4 w-4" />
                Cliente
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

    <div class="bg-white rounded-2xl shadow-sm p-6 space-y-6 dark:bg-gray-800 dark:shadow-none dark:ring-1 dark:ring-white/10">
        <div class="flex flex-wrap items-center gap-2">
            @foreach ($this->chips() as $chip)
                <button
                    type="button"
                    wire:click="$set('filtro', '{{ $chip['value'] }}')"
                    class="inline-flex items-center gap-1.5 rounded-full px-4 py-2 text-sm font-semibold transition {{ $filtro === $chip['value'] ? 'bg-primary-500 text-white' : 'bg-white text-gray-600 border border-gray-200 hover:bg-gray-50 dark:bg-gray-800 dark:text-gray-300 dark:border-gray-700 dark:hover:bg-gray-700/50' }}"
                >
                    {{ $chip['label'] }}
                    @if (array_key_exists($chip['value'], $conteos))
                        <span class="rounded-full px-1.5 py-0.5 text-xs font-bold {{ $filtro === $chip['value'] ? 'bg-white/20' : 'bg-gray-100 dark:bg-gray-700' }}">{{ $conteos[$chip['value']] }}</span>
                    @endif
                </button>
            @endforeach

            @if ($selectedClientIds !== [])
                {{-- Barra de acción masiva (brief: "poder seleccionarlos e
                     incluirlos en los morosos") — "Quitar de morosos" solo
                     tiene sentido viendo ese chip; en cualquier otro filtro
                     la acción es siempre "marcar". --}}
                <span class="inline-flex items-center gap-3 rounded-full border border-primary-200 bg-primary-50 pl-4 pr-2 py-1.5 text-sm font-semibold text-primary-700 dark:border-primary-500/30 dark:bg-primary-500/10 dark:text-primary-300">
                    {{ count($selectedClientIds) }} {{ Str::plural('seleccionado', count($selectedClientIds)) }}
                    @if ($filtro === 'moroso')
                        <button type="button" wire:click="quitarDeMorosos" class="rounded-full bg-white px-3 py-1 text-xs font-semibold text-primary-600 hover:bg-primary-100 dark:bg-gray-800 dark:hover:bg-gray-700">
                            Quitar de morosos
                        </button>
                    @else
                        <button type="button" wire:click="marcarComoMorosos" class="rounded-full bg-white px-3 py-1 text-xs font-semibold text-primary-600 hover:bg-primary-100 dark:bg-gray-800 dark:hover:bg-gray-700">
                            Marcar como moroso
                        </button>
                    @endif
                    <button type="button" wire:click="$set('selectedClientIds', [])" class="text-primary-400 hover:text-primary-600 dark:hover:text-primary-300" aria-label="Quitar selección">
                        <x-icon name="x" class="h-3.5 w-3.5" />
                    </button>
                </span>
            @endif

            @if (in_array($filtro, ['vip', 'nuevos'], true))
                {{-- Mismo lenguaje visual que los chips de arriba (pill), pero en
                     tono primary para distinguirlo como un filtro activo derivado
                     (viene de los accesos VIP/Nuevos del Dashboard), no un chip más. --}}
                <span class="inline-flex items-center gap-2 rounded-full border border-primary-200 bg-primary-50 px-4 py-2 text-sm font-semibold text-primary-700 dark:border-primary-500/30 dark:bg-primary-500/10 dark:text-primary-300">
                    Filtrando por: {{ $filtro === 'vip' ? 'VIP' : 'Nuevos' }}
                    <button type="button" wire:click="limpiarFiltroEspecial" class="text-primary-400 hover:text-primary-600 dark:hover:text-primary-300" aria-label="Quitar filtro">
                        <x-icon name="x" class="h-3.5 w-3.5" />
                    </button>
                </span>
            @endif
        </div>

        <div class="-mx-6 overflow-x-auto">
            <table class="min-w-full text-sm">
                <thead>
                    <tr class="text-left text-xs font-semibold uppercase tracking-wide text-gray-400 border-b border-gray-100 dark:text-gray-500 dark:border-gray-700">
                        <th class="w-10 px-6 py-3">
                            <input
                                type="checkbox"
                                wire:click="toggleSeleccionarTodos"
                                @checked($clients->isNotEmpty() && count(array_diff($clients->pluck('id')->all(), $selectedClientIds)) === 0)
                                class="rounded border-gray-300 text-primary-500 focus:ring-primary-400 dark:border-gray-600 dark:bg-gray-900"
                                aria-label="Seleccionar todos los clientes de esta página"
                            >
                        </th>
                        <th class="px-6 py-3">Cliente</th>
                        <th class="px-6 py-3">Proyectos</th>
                        <th class="px-6 py-3">Estado</th>
                        <th class="px-6 py-3">Total facturado</th>
                        <th class="px-6 py-3 text-right">Acciones</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-50 dark:divide-gray-700">
                    @php
                        $avatarPalette = [
                            'bg-orange-100 text-orange-700 dark:bg-orange-500/20 dark:text-orange-300',
                            'bg-blue-100 text-blue-700 dark:bg-blue-500/20 dark:text-blue-300',
                            'bg-purple-100 text-purple-700 dark:bg-purple-500/20 dark:text-purple-300',
                            'bg-gray-200 text-gray-700 dark:bg-gray-500/20 dark:text-gray-300',
                            'bg-emerald-100 text-emerald-700 dark:bg-emerald-500/20 dark:text-emerald-300',
                            'bg-amber-100 text-amber-700 dark:bg-amber-500/20 dark:text-amber-300',
                        ];
                    @endphp
                    @forelse ($clients as $client)
                        @php
                            $initials = collect(explode(' ', trim((string) $client->name)))
                                ->filter()
                                ->map(fn ($word) => mb_strtoupper(mb_substr($word, 0, 1)))
                                ->take(2)
                                ->implode('');
                            $avatarColor = $avatarPalette[$client->id % count($avatarPalette)];
                        @endphp
                        <tr wire:key="client-row-{{ $client->id }}">
                            <td class="px-6 py-4">
                                <input
                                    type="checkbox"
                                    wire:click="toggleSeleccion({{ $client->id }})"
                                    @checked(in_array($client->id, $selectedClientIds, true))
                                    class="rounded border-gray-300 text-primary-500 focus:ring-primary-400 dark:border-gray-600 dark:bg-gray-900"
                                    aria-label="Seleccionar a {{ $client->name ?: 'este cliente' }}"
                                >
                            </td>
                            <td class="px-6 py-4">
                                <div class="flex items-center gap-3">
                                    @if ($client->photo_path)
                                        <img src="{{ Illuminate\Support\Facades\Storage::url($client->photo_path) }}" alt="{{ $client->name }}" class="h-9 w-9 shrink-0 rounded-full object-cover">
                                    @else
                                        <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full text-sm font-semibold {{ $avatarColor }}">{{ $initials ?: '?' }}</span>
                                    @endif
                                    <div class="min-w-0">
                                        <p class="truncate font-semibold text-gray-900 dark:text-gray-100">{{ $client->name ?: 'Sin nombre' }}</p>
                                        <div class="flex items-center gap-1.5">
                                            @if ($client->is_vip)
                                                <span class="text-xs font-semibold text-primary-500 dark:text-primary-400">VIP</span>
                                            @endif
                                            @if ($client->is_recurrente)
                                                <span class="text-xs font-semibold text-emerald-500 dark:text-emerald-400">Recurrente</span>
                                            @endif
                                            @if ($client->is_moroso)
                                                <span class="text-xs font-semibold text-rose-600 dark:text-rose-400">Moroso</span>
                                            @endif
                                        </div>
                                    </div>
                                </div>
                            </td>
                            <td class="px-6 py-4 font-semibold text-gray-900 dark:text-gray-100">{{ $client->projects_count }}</td>
                            <td class="px-6 py-4"><x-badge :status="$client->status" /></td>
                            <td class="px-6 py-4 font-semibold {{ $client->status === 'con_deuda' ? 'text-red-600 dark:text-red-400' : 'text-gray-900 dark:text-gray-100' }}">
                                ${{ number_format($client->total_facturado, 2) }}
                            </td>
                            <td class="px-6 py-4">
                                <div class="flex items-center justify-end gap-1">
                                    <button type="button" wire:click="editar({{ $client->id }})" class="rounded-lg p-1.5 text-gray-400 hover:bg-gray-50 hover:text-gray-700 dark:hover:bg-gray-700/50 dark:hover:text-gray-200" aria-label="Editar cliente">
                                        <x-icon name="pencil" class="h-4 w-4" />
                                    </button>
                                    <button type="button" wire:click="confirmarEliminar({{ $client->id }})" class="rounded-lg p-1.5 text-gray-400 hover:bg-red-50 hover:text-red-600 dark:hover:bg-red-500/15 dark:hover:text-red-400" aria-label="Eliminar cliente">
                                        <x-icon name="trash" class="h-4 w-4" />
                                    </button>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-6 py-10 text-center text-sm text-gray-500 dark:text-gray-400">
                                No se encontraron clientes con estos filtros.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($clients->total() > 0)
            @php
                $current = $clients->currentPage();
                $last = $clients->lastPage();
                $window = collect(range(max(1, $current - 2), min($last, $current + 2)));
            @endphp
            <div class="flex flex-col sm:flex-row items-center justify-between gap-3 border-t border-gray-100 pt-4 dark:border-gray-700">
                <p class="text-sm text-gray-500 dark:text-gray-400">Mostrando {{ $clients->count() }} de {{ $clients->total() }} clientes</p>

                <div class="flex items-center gap-1">
                    <button
                        type="button"
                        wire:click="previousPage"
                        @if ($clients->onFirstPage()) disabled @endif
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
                        @if (! $clients->hasMorePages()) disabled @endif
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
        ⚠️ Footgun nuevo (Fase 4a): Livewire full-page components solo
        rastrean UN root element (el primero que encuentra en el HTML
        devuelto por esta vista). Si estos bloques @if de los modales se
        colocan como HERMANOS después del </div> que cierra el root (en vez
        de anidados dentro), el morph del cliente los renderiza en el HTML
        crudo (confirmado con Livewire::test(...)->html()) pero JAMÁS los
        aplica al DOM vivo — no hay error, simplemente no aparecen. Por eso
        van aquí DENTRO del único <div> raíz de este componente.
    --}}
    @if ($showFormModal)
        <livewire:clientes.cliente-modal
            :client-id="$editingClientId"
            :key="'cliente-modal-'.($editingClientId ?? 'new-'.$formNonce)"
        />
    @endif

    @if ($showDeleteModal)
        <div
            x-data
            x-on:keydown.escape.window="$wire.cancelarEliminar()"
            wire:key="delete-modal-{{ $deletingClientId }}"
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
