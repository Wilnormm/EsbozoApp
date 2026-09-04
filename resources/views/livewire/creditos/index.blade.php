{{--
    Full-page Livewire component: NO envolver con <x-app-layout> (ver footgun
    de Livewire full-page documentado en resources/views/livewire/facturas/index.blade.php).
    El layout se aplica vía #[Layout('layouts.app')] en App\Livewire\Creditos\Index.

    ⚠️ Todo el contenido reactivo, incluidos los modales anidados, debe vivir
    DENTRO del único <div> raíz de más abajo (mismo footgun que
    resources/views/livewire/cuentas/index.blade.php).
--}}
<div class="space-y-6">
    <x-page-header title="Créditos y Deudas" subtitle="Registra deudas y créditos pendientes y lleva el control de los abonos">
        <x-slot name="search">
            <div class="relative">
                <x-icon name="search" class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-gray-400 dark:text-gray-500" />
                <input
                    type="search"
                    wire:model.live.debounce.400ms="search"
                    placeholder="Buscar por nombre..."
                    class="w-full sm:w-72 rounded-full border border-gray-200 bg-gray-50 py-2 pl-9 pr-4 text-sm text-gray-700 placeholder:text-gray-400 focus:border-primary-400 focus:bg-white focus:outline-none focus:ring-2 focus:ring-primary-100 dark:border-gray-600 dark:bg-gray-900 dark:text-gray-100 dark:placeholder:text-gray-500 dark:focus:border-primary-500 dark:focus:bg-gray-900 dark:focus:ring-primary-500/30"
                >
            </div>
        </x-slot>

        <x-slot name="actions">
            <button type="button" wire:click="crear('deuda')" class="inline-flex items-center justify-center gap-2 rounded-full bg-red-500 px-4 py-2.5 text-sm font-semibold text-white hover:bg-red-600 transition">
                <x-icon name="plus" class="h-4 w-4" />
                Deuda
            </button>
            <button type="button" wire:click="crear('credito')" class="inline-flex items-center justify-center gap-2 rounded-full bg-primary-500 px-4 py-2.5 text-sm font-semibold text-white hover:bg-primary-600 transition">
                <x-icon name="plus" class="h-4 w-4" />
                Crédito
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

    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
        <x-metric-card
            icon="arrow-down"
            icon-class="bg-red-50 text-red-600 dark:bg-red-500/15 dark:text-red-400"
            label="Deuda pendiente (lo que debemos)"
            :value="'$'.number_format($totalDeudaPendiente, 2)"
        />
        <x-metric-card
            icon="arrow-up"
            icon-class="bg-emerald-50 text-emerald-600 dark:bg-emerald-500/15 dark:text-emerald-400"
            label="Crédito pendiente (lo que nos deben)"
            :value="'$'.number_format($totalCreditoPendiente, 2)"
        />
    </div>

    <div class="flex flex-wrap items-center gap-2">
        <div class="inline-flex items-center rounded-full bg-gray-100 dark:bg-gray-900 p-1 text-sm font-semibold">
            <button type="button" wire:click="$set('tipoFiltro', '')" class="rounded-full px-4 py-1.5 transition {{ $tipoFiltro === '' ? 'bg-white dark:bg-gray-800 text-gray-900 dark:text-gray-100 shadow-sm' : 'text-gray-500 dark:text-gray-400 hover:text-gray-700 dark:hover:text-gray-200' }}">Todos</button>
            <button type="button" wire:click="$set('tipoFiltro', 'deuda')" class="rounded-full px-4 py-1.5 transition {{ $tipoFiltro === 'deuda' ? 'bg-white dark:bg-gray-800 text-gray-900 dark:text-gray-100 shadow-sm' : 'text-gray-500 dark:text-gray-400 hover:text-gray-700 dark:hover:text-gray-200' }}">Deudas</button>
            <button type="button" wire:click="$set('tipoFiltro', 'credito')" class="rounded-full px-4 py-1.5 transition {{ $tipoFiltro === 'credito' ? 'bg-white dark:bg-gray-800 text-gray-900 dark:text-gray-100 shadow-sm' : 'text-gray-500 dark:text-gray-400 hover:text-gray-700 dark:hover:text-gray-200' }}">Créditos</button>
        </div>

        <select wire:model.live="estadoFiltro" class="rounded-full border-gray-200 text-sm focus:border-primary-400 focus:ring-primary-200 dark:bg-gray-900 dark:border-gray-600 dark:text-gray-100">
            <option value="">Todos los estados</option>
            <option value="activa">Activas</option>
            <option value="saldada">Saldadas</option>
        </select>
    </div>

    <div class="bg-white rounded-2xl shadow-sm dark:bg-gray-800 dark:shadow-none dark:ring-1 dark:ring-white/10 p-6 space-y-6">
        <div class="-mx-6 overflow-x-auto">
            <table class="min-w-full text-sm">
                <thead>
                    <tr class="text-left text-xs font-semibold uppercase tracking-wide text-gray-400 dark:text-gray-500 border-b border-gray-100 dark:border-gray-700">
                        <th class="px-6 py-3">Nombre</th>
                        <th class="px-6 py-3">Tipo</th>
                        <th class="px-6 py-3">Total</th>
                        <th class="px-6 py-3">Progreso</th>
                        <th class="px-6 py-3">Saldo</th>
                        <th class="px-6 py-3">Estado</th>
                        <th class="px-6 py-3 text-right">Acciones</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-50 dark:divide-gray-700">
                    @forelse ($debts as $debt)
                        <tr wire:key="debt-row-{{ $debt->id }}">
                            <td class="px-6 py-4">
                                <p class="font-semibold text-gray-900 dark:text-gray-100">{{ $debt->name }}</p>
                                @if ($debt->due_date)
                                    <p class="text-xs text-gray-400 dark:text-gray-500">Vence {{ $debt->due_date->format('d M, Y') }}</p>
                                @endif
                            </td>
                            <td class="px-6 py-4"><x-badge :status="$debt->type" /></td>
                            <td class="px-6 py-4 text-gray-700 dark:text-gray-200">${{ number_format((float) $debt->total_amount, 2) }}</td>
                            <td class="px-6 py-4">
                                <div class="flex items-center gap-2">
                                    <div class="h-1.5 w-24 rounded-full bg-gray-100 dark:bg-gray-700 overflow-hidden">
                                        <div class="h-full rounded-full bg-primary-500" style="width: {{ $debt->progresoPago() }}%"></div>
                                    </div>
                                    <span class="text-xs font-semibold text-gray-400 dark:text-gray-500">{{ $debt->progresoPago() }}%</span>
                                </div>
                            </td>
                            <td class="px-6 py-4 font-semibold text-gray-900 dark:text-gray-100">${{ number_format($debt->saldoPendiente(), 2) }}</td>
                            <td class="px-6 py-4"><x-badge :status="$debt->estaSaldada() ? 'saldada' : 'activa'" /></td>
                            <td class="px-6 py-4">
                                <div class="flex items-center justify-end gap-1">
                                    <button type="button" wire:click="editar({{ $debt->id }})" class="rounded-lg p-1.5 text-gray-400 hover:bg-gray-50 hover:text-gray-700 dark:hover:bg-gray-700/50 dark:hover:text-gray-200" aria-label="Editar registro">
                                        <x-icon name="pencil" class="h-4 w-4" />
                                    </button>
                                    <button type="button" wire:click="confirmarEliminar({{ $debt->id }})" class="rounded-lg p-1.5 text-gray-400 hover:bg-red-50 hover:text-red-600 dark:hover:bg-red-500/15 dark:hover:text-red-400" aria-label="Eliminar registro">
                                        <x-icon name="trash" class="h-4 w-4" />
                                    </button>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-6 py-10 text-center text-sm text-gray-500 dark:text-gray-400">
                                No se encontraron registros con este criterio.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($debts->total() > 0)
            @php
                $current = $debts->currentPage();
                $last = $debts->lastPage();
                $window = collect(range(max(1, $current - 2), min($last, $current + 2)));
            @endphp
            <div class="flex flex-col sm:flex-row items-center justify-between gap-3 border-t border-gray-100 dark:border-gray-700 pt-4">
                <p class="text-sm text-gray-500 dark:text-gray-400">Mostrando {{ $debts->count() }} de {{ $debts->total() }} registros</p>

                <div class="flex items-center gap-1">
                    <button
                        type="button"
                        wire:click="previousPage"
                        @if ($debts->onFirstPage()) disabled @endif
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
                        @if (! $debts->hasMorePages()) disabled @endif
                        class="rounded-full p-2 text-gray-400 hover:bg-gray-50 disabled:opacity-40 disabled:hover:bg-transparent dark:hover:bg-gray-700/50 dark:disabled:hover:bg-transparent"
                        aria-label="Página siguiente"
                    >
                        <x-icon name="chevron-right" class="h-4 w-4" />
                    </button>
                </div>
            </div>
        @endif
    </div>

    {{-- Modales anidados DENTRO del <div> raíz (ver footgun documentado arriba). --}}
    @if ($showFormModal)
        <livewire:creditos.deuda-modal
            :debt-id="$editingDebtId"
            :tipo-preseleccionado="$tipoPreseleccionado"
            :key="'deuda-modal-'.($editingDebtId ?? 'new-'.$formNonce)"
        />
    @endif

    @if ($showDeleteModal)
        <div
            x-data
            x-on:keydown.escape.window="$wire.cancelarEliminar()"
            wire:key="delete-modal-{{ $deletingDebtId }}"
            wire:click.self="cancelarEliminar"
            class="fixed inset-0 z-50 flex items-center justify-center bg-gray-900/40 backdrop-blur-sm px-4"
        >
            <div class="w-full max-w-md rounded-3xl bg-white p-8 shadow-xl dark:bg-gray-800 dark:shadow-none dark:ring-1 dark:ring-white/10">
                <div class="flex items-start justify-between gap-4">
                    <h2 class="text-xl font-bold text-gray-900 dark:text-gray-100">¿Eliminar este registro?</h2>
                    <button type="button" wire:click="cancelarEliminar" class="shrink-0 text-gray-400 hover:text-gray-600 dark:hover:text-gray-200" aria-label="Cerrar">
                        <x-icon name="x" class="h-5 w-5" />
                    </button>
                </div>
                <p class="mt-2 text-sm italic text-gray-500 dark:text-gray-400">
                    Esta acción no se puede deshacer. Se eliminarán también todos los abonos registrados.
                </p>

                <div class="mt-6 flex items-center gap-3">
                    <button type="button" wire:click="cancelarEliminar" class="flex-1 inline-flex items-center justify-center gap-2 rounded-full bg-gray-100 px-4 py-3 text-sm font-semibold text-primary-500 hover:bg-gray-200 dark:bg-gray-700 dark:hover:bg-gray-600">
                        Volver atrás
                    </button>
                    <button type="button" wire:click="eliminar" class="flex-1 inline-flex items-center justify-center gap-2 rounded-full bg-primary-500 px-4 py-3 text-sm font-semibold text-white hover:bg-primary-600">
                        Eliminar registro
                        <x-icon name="trash" class="h-4 w-4" />
                    </button>
                </div>
            </div>
        </div>
    @endif
</div>
