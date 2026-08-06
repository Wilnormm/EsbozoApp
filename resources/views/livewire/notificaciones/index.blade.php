{{--
    Full-page Livewire component: NO envolver con <x-app-layout> (ver footgun
    de Fase 3 en .superpowers/sdd/progress.md). El layout se aplica vía
    #[Layout('layouts.app')] en App\Livewire\Notificaciones\Index.

    Mockup de referencia: docs/referencia/Pantallas imagenes/Todas las
    notificaciones.png ("Resumen de alertas" / "Tareas y alertas").
--}}
<div class="space-y-6">
    <x-page-header title="Resumen de alertas" subtitle="Tienes nuevas notificaciones" />
    <div class="bg-white rounded-2xl shadow-sm dark:bg-gray-800 dark:shadow-none dark:ring-1 dark:ring-white/10 overflow-hidden">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 px-6 py-4 border-b border-gray-100 dark:border-gray-700">
            <div class="flex items-center gap-4">
                <h2 class="text-base font-bold text-gray-900 dark:text-gray-100">Tareas y alertas</h2>

                <div class="flex items-center gap-1 rounded-full bg-gray-100 dark:bg-gray-700/50 p-1 text-xs font-semibold">
                    <button type="button" wire:click="verNoLeidas" class="rounded-full px-3 py-1.5 transition {{ ! $mostrarTodas ? 'bg-white dark:bg-gray-800 text-gray-900 dark:text-gray-100 shadow-sm' : 'text-gray-500 dark:text-gray-400' }}">
                        No leídas
                    </button>
                    <button type="button" wire:click="verTodas" class="rounded-full px-3 py-1.5 transition {{ $mostrarTodas ? 'bg-white dark:bg-gray-800 text-gray-900 dark:text-gray-100 shadow-sm' : 'text-gray-500 dark:text-gray-400' }}">
                        Todas
                    </button>
                </div>
            </div>

            @if (! $mostrarTodas && $alerts->total() > 0)
                <button type="button" wire:click="marcarTodasLeidas" class="text-xs font-semibold text-primary-500 hover:text-primary-600 dark:text-primary-400 dark:hover:text-primary-300 self-start sm:self-auto">
                    Marcar todas como leídas
                </button>
            @endif
        </div>

        <div class="divide-y divide-gray-50 dark:divide-gray-700">
            @forelse ($alerts as $alert)
                @php
                    $meta = \App\Models\Alert::typeMeta()[$alert->type] ?? ['label' => $alert->type, 'icon' => 'info', 'classes' => 'bg-gray-100 text-gray-500 dark:bg-gray-700 dark:text-gray-400'];
                    $isUnread = $alert->read_at === null;
                    $tieneRecurso = $alert->related_type !== null;
                @endphp
                <div
                    wire:key="alert-row-{{ $alert->id }}"
                    class="flex items-start gap-2 px-6 py-4 transition {{ $isUnread ? 'bg-primary-50/40 dark:bg-primary-500/10' : 'bg-white dark:bg-gray-800' }}"
                >
                    <button
                        type="button"
                        wire:click="abrir({{ $alert->id }})"
                        @if (! $tieneRecurso) disabled @endif
                        class="flex flex-1 min-w-0 items-start gap-4 text-left {{ $tieneRecurso ? 'hover:opacity-80 cursor-pointer' : 'cursor-default' }}"
                    >
                        <span class="mt-0.5 flex h-9 w-9 shrink-0 items-center justify-center rounded-full {{ $meta['classes'] }}">
                            <x-icon name="{{ $meta['icon'] }}" class="h-4.5 w-4.5" />
                        </span>

                        <div class="min-w-0 flex-1">
                            <div class="flex items-center gap-2">
                                <p class="font-semibold text-gray-900 dark:text-gray-100">{{ $alert->title }}</p>
                                @if ($isUnread)
                                    <span class="h-2 w-2 shrink-0 rounded-full bg-primary-500"></span>
                                @endif
                            </div>
                            <p class="mt-0.5 text-sm text-gray-500 dark:text-gray-400">{{ $alert->body }}</p>
                        </div>

                        <span class="shrink-0 text-xs text-gray-400 whitespace-nowrap">
                            {{ $alert->created_at->locale('es')->diffForHumans() }}
                        </span>
                    </button>

                    <button
                        type="button"
                        wire:click="eliminar({{ $alert->id }})"
                        wire:confirm="¿Eliminar esta notificación?"
                        class="shrink-0 rounded-full p-2 text-gray-300 hover:bg-gray-50 hover:text-red-500 dark:text-gray-500 dark:hover:bg-gray-700/50 dark:hover:text-red-400"
                        aria-label="Eliminar notificación"
                    >
                        <x-icon name="trash" class="h-4 w-4" />
                    </button>
                </div>
            @empty
                <p class="px-6 py-10 text-center text-sm text-gray-500 dark:text-gray-400">
                    {{ $mostrarTodas ? 'No tienes notificaciones por ahora.' : 'No tienes notificaciones sin leer.' }}
                </p>
            @endforelse
        </div>

        @if ($alerts->total() > 0)
            <div class="flex flex-col sm:flex-row items-center justify-between gap-3 border-t border-gray-100 dark:border-gray-700 px-6 py-4">
                <p class="text-sm text-gray-500 dark:text-gray-400">Mostrando {{ $alerts->count() }} de {{ $alerts->total() }} alertas</p>

                <div class="flex items-center gap-1">
                    <button
                        type="button"
                        wire:click="previousPage"
                        @if ($alerts->onFirstPage()) disabled @endif
                        class="rounded-full p-2 text-gray-400 hover:bg-gray-50 disabled:opacity-40 disabled:hover:bg-transparent dark:hover:bg-gray-700/50 dark:disabled:hover:bg-transparent"
                        aria-label="Página anterior"
                    >
                        <x-icon name="chevron-right" class="h-4 w-4 rotate-180" />
                    </button>

                    <button
                        type="button"
                        wire:click="nextPage"
                        @if (! $alerts->hasMorePages()) disabled @endif
                        class="rounded-full p-2 text-gray-400 hover:bg-gray-50 disabled:opacity-40 disabled:hover:bg-transparent dark:hover:bg-gray-700/50 dark:disabled:hover:bg-transparent"
                        aria-label="Página siguiente"
                    >
                        <x-icon name="chevron-right" class="h-4 w-4" />
                    </button>
                </div>
            </div>
        @endif
    </div>
</div>
