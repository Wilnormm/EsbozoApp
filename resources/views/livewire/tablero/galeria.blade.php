{{--
    Full-page Livewire component: NO envolver con <x-app-layout> (mismo
    footgun documentado en resources/views/livewire/facturas/index.blade.php).
--}}
<div class="space-y-6">
    <x-page-header title="Tableros" subtitle="Selecciona un empleado para ver su tablero de tareas" :mostrar-archivo="true" />

    <div class="flex flex-wrap justify-center gap-4">
        @foreach ($empleados as $empleado)
            <div wire:key="empleado-tablero-{{ $empleado->id }}" class="w-36 sm:w-40 lg:w-44 rounded-2xl bg-white dark:bg-gray-800 dark:shadow-none dark:ring-1 dark:ring-white/10 shadow-sm overflow-hidden">
                <a href="{{ route('tablero.index', ['user' => $empleado->id]) }}" class="flex flex-col items-center gap-3 p-6 hover:bg-gray-50 dark:hover:bg-gray-700/40 transition">
                    <span class="flex h-16 w-16 items-center justify-center overflow-hidden rounded-full bg-gray-100 dark:bg-gray-700 text-gray-400 dark:text-gray-500">
                        @if ($empleado->avatar_path)
                            <img src="{{ \Illuminate\Support\Facades\Storage::url($empleado->avatar_path) }}" alt="{{ $empleado->boardDisplayName() }}" class="h-full w-full object-cover">
                        @else
                            <x-icon name="user" class="h-8 w-8" />
                        @endif
                    </span>
                    <span class="text-sm font-semibold text-gray-900 dark:text-gray-100 text-center truncate w-full">{{ $empleado->boardDisplayName() }}</span>
                </a>
                <div class="flex items-center justify-between border-t border-gray-100 dark:border-gray-700 px-4 py-2.5">
                    <button type="button" wire:click="abrirRenombrar({{ $empleado->id }})" class="inline-flex items-center gap-1.5 text-xs font-semibold text-gray-500 hover:text-primary-600 dark:text-gray-400 dark:hover:text-primary-400">
                        Editar
                        <x-icon name="pencil" class="h-3.5 w-3.5" />
                    </button>
                    <button
                        type="button"
                        wire:click="archivar({{ $empleado->id }})"
                        wire:confirm="¿Ocultar a {{ $empleado->boardDisplayName() }} de esta galería? Su tablero no se borra — puedes volver a mostrarlo desde \"Añadir tablero\"."
                        class="text-gray-400 hover:text-red-600 dark:hover:text-red-400"
                        aria-label="Ocultar tablero de {{ $empleado->boardDisplayName() }}"
                    >
                        <x-icon name="trash" class="h-4 w-4" />
                    </button>
                </div>
            </div>
        @endforeach

        <button
            type="button"
            wire:click="toggleAnadirModal"
            class="w-36 sm:w-40 lg:w-44 flex flex-col items-center justify-center gap-2 rounded-2xl border-2 border-dashed border-gray-200 dark:border-gray-700 p-6 text-gray-400 hover:border-primary-300 hover:text-primary-500 dark:hover:border-primary-500 dark:hover:text-primary-400 transition min-h-[152px]"
        >
            <x-icon name="plus" class="h-6 w-6" />
            <span class="text-sm font-semibold">Añadir tablero</span>
        </button>
    </div>

    @if ($empleados->isEmpty())
        <div class="bg-white rounded-2xl shadow-sm dark:bg-gray-800 dark:shadow-none dark:ring-1 dark:ring-white/10 p-10 text-center">
            <p class="text-sm text-gray-500 dark:text-gray-400">No hay tableros visibles todavía.</p>
        </div>
    @endif

    {{-- Modal: renombrar (alias) el tablero de un empleado --}}
    @if ($showRenombrarModal)
        <div
            x-data
            x-on:keydown.escape.window="$wire.cerrarRenombrar()"
            wire:click.self="cerrarRenombrar"
            class="fixed inset-0 z-50 flex items-center justify-center bg-gray-900/40 backdrop-blur-sm px-4"
        >
            <div class="w-full max-w-sm rounded-3xl bg-white p-8 shadow-xl dark:bg-gray-800 dark:shadow-none dark:ring-1 dark:ring-white/10">
                <div class="flex items-start justify-between gap-4">
                    <h2 class="text-xl font-bold text-gray-900 dark:text-gray-100">Editar tablero</h2>
                    <button type="button" wire:click="cerrarRenombrar" class="shrink-0 text-gray-400 hover:text-gray-600 dark:hover:text-gray-200" aria-label="Cerrar">
                        <x-icon name="x" class="h-5 w-5" />
                    </button>
                </div>

                <div class="mt-4">
                    <label class="block text-xs font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">Nombre a mostrar (opcional)</label>
                    <input type="text" wire:model="nuevoAlias" placeholder="Deja vacío para usar el nombre real" class="mt-1.5 w-full rounded-xl border-gray-200 text-sm focus:border-primary-400 focus:ring-primary-200 dark:bg-gray-900 dark:border-gray-600 dark:text-gray-100 dark:placeholder:text-gray-500 dark:focus:border-primary-500 dark:focus:ring-primary-500">
                    @error('nuevoAlias') <p class="mt-1 text-xs text-red-600 dark:text-red-400">{{ $message }}</p> @enderror
                </div>

                <div class="mt-6 flex items-center gap-3">
                    <button type="button" wire:click="cerrarRenombrar" class="flex-1 inline-flex items-center justify-center gap-2 rounded-full bg-gray-100 px-4 py-3 text-sm font-semibold text-primary-500 hover:bg-gray-200 dark:bg-gray-700 dark:hover:bg-gray-600">
                        Cancelar
                    </button>
                    <button type="button" wire:click="guardarAlias" class="flex-1 inline-flex items-center justify-center gap-2 rounded-full bg-primary-500 px-4 py-3 text-sm font-semibold text-white hover:bg-primary-600">
                        Guardar
                    </button>
                </div>
            </div>
        </div>
    @endif

    {{-- Modal: añadir de vuelta un tablero archivado --}}
    @if ($showAnadirModal)
        <div
            x-data
            x-on:keydown.escape.window="$wire.toggleAnadirModal()"
            wire:click.self="toggleAnadirModal"
            class="fixed inset-0 z-50 flex items-center justify-center bg-gray-900/40 backdrop-blur-sm px-4"
        >
            <div class="w-full max-w-sm rounded-3xl bg-white p-8 shadow-xl dark:bg-gray-800 dark:shadow-none dark:ring-1 dark:ring-white/10">
                <div class="flex items-start justify-between gap-4">
                    <h2 class="text-xl font-bold text-gray-900 dark:text-gray-100">Añadir tablero</h2>
                    <button type="button" wire:click="toggleAnadirModal" class="shrink-0 text-gray-400 hover:text-gray-600 dark:hover:text-gray-200" aria-label="Cerrar">
                        <x-icon name="x" class="h-5 w-5" />
                    </button>
                </div>

                @if ($empleadosArchivados->isEmpty())
                    <p class="mt-4 text-sm text-gray-500 dark:text-gray-400">No hay tableros ocultos por mostrar.</p>
                @else
                    <div class="mt-4 space-y-1.5">
                        @foreach ($empleadosArchivados as $archivado)
                            <div wire:key="archivado-{{ $archivado->id }}" class="flex items-center justify-between gap-2 rounded-lg border border-gray-100 dark:border-gray-700 px-3 py-2 text-sm">
                                <span class="text-gray-700 dark:text-gray-200">{{ $archivado->boardDisplayName() }}</span>
                                <button type="button" wire:click="desarchivar({{ $archivado->id }})" class="inline-flex items-center gap-1 text-xs font-semibold text-primary-500 hover:text-primary-600 dark:text-primary-400 dark:hover:text-primary-300">
                                    <x-icon name="plus" class="h-3.5 w-3.5" />
                                    Añadir
                                </button>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>
        </div>
    @endif
</div>
