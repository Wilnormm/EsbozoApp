{{--
    Full-page Livewire component: NO envolver con <x-app-layout> (ver footgun
    de Livewire full-page documentado en
    resources/views/livewire/facturas/index.blade.php).
--}}
<div class="space-y-6">
    <x-page-header title="Archivo" subtitle="Tareas completadas y archivadas, organizadas por cliente">
        <x-slot name="search">
            <div class="relative">
                <x-icon name="search" class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-gray-400 dark:text-gray-500" />
                <input
                    type="search"
                    wire:model.live.debounce.400ms="search"
                    placeholder="Buscar tarea archivada..."
                    class="w-full sm:w-72 rounded-full border border-gray-200 bg-gray-50 py-2 pl-9 pr-4 text-sm text-gray-700 placeholder:text-gray-400 focus:border-primary-400 focus:bg-white focus:outline-none focus:ring-2 focus:ring-primary-100 dark:border-gray-600 dark:bg-gray-900 dark:text-gray-100 dark:placeholder:text-gray-500 dark:focus:border-primary-500 dark:focus:bg-gray-900 dark:focus:ring-primary-500"
                >
            </div>
        </x-slot>

        <x-slot name="actions">
            <select wire:model.live="clienteId" class="rounded-xl border-gray-200 text-sm focus:border-primary-400 focus:ring-primary-200 dark:bg-gray-900 dark:border-gray-600 dark:text-gray-100 dark:focus:border-primary-500 dark:focus:ring-primary-500">
                <option value="">Todos los clientes</option>
                @foreach ($clientes as $cliente)
                    <option value="{{ $cliente->id }}">{{ $cliente->name }}</option>
                @endforeach
            </select>
            <span class="rounded-full bg-gray-100 dark:bg-gray-700 px-3 py-1.5 text-xs font-semibold text-gray-500 dark:text-gray-400">{{ $totalArchivadas }} {{ Str::plural('tarea', $totalArchivadas) }}</span>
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

    @if ($porCliente->isEmpty())
        <div class="bg-white rounded-2xl shadow-sm dark:bg-gray-800 dark:shadow-none dark:ring-1 dark:ring-white/10 p-10 text-center">
            <x-icon name="archive" class="mx-auto h-8 w-8 text-gray-300 dark:text-gray-600" />
            <p class="mt-3 text-sm text-gray-500 dark:text-gray-400">
                @if ($search !== '' || $clienteId !== '')
                    No se encontraron tareas archivadas con estos filtros.
                @else
                    Aún no hay tareas archivadas. Marca una tarjeta completada como "Archivar" desde el tablero.
                @endif
            </p>
        </div>
    @else
        <div class="space-y-4">
            @foreach ($porCliente as $clienteNombre => $tareas)
                <div wire:key="archivo-cliente-{{ Str::slug($clienteNombre) }}" class="bg-white rounded-2xl shadow-sm dark:bg-gray-800 dark:shadow-none dark:ring-1 dark:ring-white/10 overflow-hidden">
                    <div class="px-6 py-3 border-b border-gray-100 dark:border-gray-700 flex items-center justify-between">
                        <h2 class="text-sm font-bold text-gray-900 dark:text-gray-100">{{ $clienteNombre }}</h2>
                        <span class="text-xs font-semibold text-gray-400 dark:text-gray-500">{{ $tareas->count() }} {{ Str::plural('tarea', $tareas->count()) }}</span>
                    </div>
                    <div class="divide-y divide-gray-50 dark:divide-gray-700">
                        @foreach ($tareas as $tarea)
                            <div wire:key="archivo-tarea-{{ $tarea['tipo'] }}-{{ $tarea['id'] }}" class="px-6 py-3 flex items-center justify-between gap-3">
                                <div class="min-w-0">
                                    <div class="flex items-center gap-2">
                                        <span class="inline-flex items-center rounded-full px-2 py-0.5 text-[10px] font-semibold {{ $tarea['tipo'] === 'proyecto' ? 'bg-blue-50 text-blue-600 dark:bg-blue-500/15 dark:text-blue-300' : 'bg-gray-100 text-gray-500 dark:bg-gray-700 dark:text-gray-300' }}">
                                            {{ $tarea['tipo'] === 'proyecto' ? 'Proyecto' : 'Tarjeta' }}
                                        </span>
                                        <p class="truncate text-sm font-semibold text-gray-900 dark:text-gray-100">{{ $tarea['titulo'] }}</p>
                                    </div>
                                    <p class="mt-0.5 text-xs text-gray-400 dark:text-gray-500">
                                        Completada {{ $tarea['completedAt']?->locale('es')->diffForHumans() }} · Archivada {{ $tarea['archivedAt']->locale('es')->diffForHumans() }}
                                    </p>
                                </div>
                                <button
                                    type="button"
                                    wire:click="desarchivar('{{ $tarea['tipo'] }}', {{ $tarea['id'] }})"
                                    class="inline-flex shrink-0 items-center gap-1 rounded-full border border-gray-200 px-3 py-1.5 text-xs font-semibold text-gray-600 hover:bg-gray-50 dark:border-gray-700 dark:text-gray-300 dark:hover:bg-gray-700/50"
                                >
                                    <x-icon name="refresh" class="h-3.5 w-3.5" />
                                    Desarchivar
                                </button>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endforeach
        </div>
    @endif
</div>
