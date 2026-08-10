{{--
    Full-page Livewire component: NO envolver con <x-app-layout> (ver footgun
    de Livewire full-page documentado en
    resources/views/livewire/facturas/index.blade.php).
--}}
@php
    $subtituloContratos = $carpeta ? 'Carpeta: '.$carpeta->name : 'Carpetas de contratos — solo administración';
@endphp

<div class="space-y-6">
    <x-page-header title="Contratos" :subtitle="$subtituloContratos">
        @if (! $carpeta)
            <x-slot name="search">
                <div class="relative">
                    <x-icon name="search" class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-gray-400 dark:text-gray-500" />
                    <input
                        type="search"
                        wire:model.live.debounce.400ms="search"
                        placeholder="Buscar carpeta..."
                        class="w-full sm:w-72 rounded-full border border-gray-200 bg-gray-50 py-2 pl-9 pr-4 text-sm text-gray-700 placeholder:text-gray-400 focus:border-primary-400 focus:bg-white focus:outline-none focus:ring-2 focus:ring-primary-100 dark:border-gray-600 dark:bg-gray-900 dark:text-gray-100 dark:placeholder:text-gray-500 dark:focus:border-primary-500 dark:focus:bg-gray-900 dark:focus:ring-primary-500"
                    >
                </div>
            </x-slot>

            <x-slot name="actions">
                <button type="button" wire:click="$set('showCarpetaForm', true)" class="inline-flex items-center justify-center gap-2 rounded-full bg-primary-500 px-4 py-2.5 text-sm font-semibold text-white hover:bg-primary-600 transition">
                    <x-icon name="plus" class="h-4 w-4" />
                    Nueva carpeta
                </button>
            </x-slot>
        @endif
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

    @if (! $carpeta)
        {{-- Barra de estadísticas globales (mockup: "12 carpetas · 38
             contratos · 5 caducados este mes · 2 por vencer") — siempre
             sobre el total real, ver App\Livewire\Contratos\Index::estadisticas(). --}}
        <div class="flex flex-wrap items-center gap-x-6 gap-y-2 text-sm text-gray-500 dark:text-gray-400">
            <span class="flex items-center gap-1.5">
                <x-icon name="folder" class="h-4 w-4 text-gray-400" />
                {{ $estadisticas['carpetas'] }} {{ Str::plural('carpeta', $estadisticas['carpetas']) }}
            </span>
            <span class="flex items-center gap-1.5">
                <x-icon name="document" class="h-4 w-4 text-gray-400" />
                {{ $estadisticas['contratos'] }} {{ Str::plural('contrato', $estadisticas['contratos']) }}
            </span>
            <span class="flex items-center gap-1.5">
                <x-icon name="clock" class="h-4 w-4 text-red-400" />
                {{ $estadisticas['caducadosEsteMes'] }} caducados este mes
            </span>
            <span class="flex items-center gap-1.5">
                <x-icon name="clock" class="h-4 w-4 text-amber-400" />
                {{ $estadisticas['porVencer'] }} por vencer
            </span>
        </div>

        {{-- Grilla de carpetas creadas a mano por el admin --}}
        @if ($showCarpetaForm)
            <div class="bg-white rounded-2xl shadow-sm dark:bg-gray-800 dark:shadow-none dark:ring-1 dark:ring-white/10 p-4">
                <form wire:submit.prevent="crearCarpeta" class="flex items-center gap-2">
                    <input type="text" wire:model="nuevaCarpetaNombre" placeholder="Nombre de la carpeta" class="flex-1 rounded-xl border-gray-200 text-sm focus:border-primary-400 focus:ring-primary-200 dark:bg-gray-900 dark:border-gray-600 dark:text-gray-100" autofocus>
                    <button type="button" wire:click="$set('showCarpetaForm', false)" class="rounded-full bg-gray-100 dark:bg-gray-700 px-4 py-2 text-xs font-semibold text-gray-600 dark:text-gray-300">Cancelar</button>
                    <button type="submit" class="inline-flex items-center gap-1 rounded-full bg-primary-500 px-4 py-2 text-xs font-semibold text-white hover:bg-primary-600">
                        <x-icon name="plus" class="h-3.5 w-3.5" />
                        Crear
                    </button>
                </form>
                @error('nuevaCarpetaNombre') <p class="mt-1 text-xs text-red-600 dark:text-red-400">{{ $message }}</p> @enderror
            </div>
        @endif

        {{-- Pestañas + orden + vista grid/lista --}}
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div class="flex items-center gap-1 rounded-full bg-gray-100 dark:bg-gray-700/50 p-1 text-sm font-semibold w-fit">
                @foreach (['todos' => 'Todos', 'recientes' => 'Recientes', 'con_contratos' => 'Con contratos', 'vacios' => 'Vacíos'] as $value => $label)
                    <button type="button" wire:click="verTab('{{ $value }}')" class="rounded-full px-4 py-1.5 transition {{ $filtroTab === $value ? 'bg-white dark:bg-gray-800 text-gray-900 dark:text-gray-100 shadow-sm' : 'text-gray-500 dark:text-gray-400 hover:text-gray-700 dark:hover:text-gray-200' }}">
                        {{ $label }}
                    </button>
                @endforeach
            </div>

            <div class="flex items-center gap-2">
                <select wire:model.live="ordenarPor" class="rounded-xl border-gray-200 text-sm focus:border-primary-400 focus:ring-primary-200 dark:bg-gray-900 dark:border-gray-600 dark:text-gray-100 dark:focus:border-primary-500 dark:focus:ring-primary-500">
                    <option value="recientes">Ordenar por: Más recientes</option>
                    <option value="nombre">Ordenar por: Nombre</option>
                    <option value="mas_contratos">Ordenar por: Más contratos</option>
                </select>
                <div class="flex items-center gap-1 rounded-full border border-gray-200 dark:border-gray-700 p-1">
                    <button type="button" wire:click="verGrid" class="rounded-full p-1.5 {{ $vistaCarpetas === 'grid' ? 'bg-primary-500 text-white' : 'text-gray-400 hover:text-gray-600 dark:hover:text-gray-200' }}" aria-label="Vista de cuadrícula">
                        <x-icon name="grid" class="h-4 w-4" />
                    </button>
                    <button type="button" wire:click="verLista" class="rounded-full p-1.5 {{ $vistaCarpetas === 'lista' ? 'bg-primary-500 text-white' : 'text-gray-400 hover:text-gray-600 dark:hover:text-gray-200' }}" aria-label="Vista de lista">
                        <x-icon name="document" class="h-4 w-4" />
                    </button>
                </div>
            </div>
        </div>

        @if ($carpetas->isEmpty())
            <div class="bg-white rounded-2xl shadow-sm dark:bg-gray-800 dark:shadow-none dark:ring-1 dark:ring-white/10 p-10 text-center">
                <p class="text-sm text-gray-500 dark:text-gray-400">
                    @if ($search !== '')
                        No se encontraron carpetas con ese nombre.
                    @else
                        Aún no hay carpetas. Crea la primera con "Nueva carpeta".
                    @endif
                </p>
            </div>
        @elseif ($vistaCarpetas === 'grid')
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                @foreach ($carpetas as $item)
                    <div wire:key="carpeta-{{ $item->id }}" class="group relative flex flex-col gap-3 rounded-2xl bg-white dark:bg-gray-800 dark:shadow-none dark:ring-1 dark:ring-white/10 shadow-sm p-4 text-left hover:shadow-md transition-shadow">
                        <div x-data="{ open: false }" class="absolute right-3 top-3">
                            <button type="button" x-on:click="open = ! open" class="opacity-0 group-hover:opacity-100 text-gray-300 hover:text-gray-600 dark:text-gray-600 dark:hover:text-gray-300 transition" :class="open && 'opacity-100'" aria-label="Más opciones de la carpeta">
                                <x-icon name="dots" class="h-4 w-4" />
                            </button>
                            <div x-show="open" x-on:click.outside="open = false" x-cloak class="absolute right-0 z-10 mt-2 w-40 rounded-xl bg-white dark:bg-gray-900 shadow-lg ring-1 ring-black/5 dark:ring-white/10 py-1 text-sm">
                                <button type="button" wire:click="abrirRenombrarCarpeta({{ $item->id }})" x-on:click="open = false" class="block w-full px-4 py-2 text-left text-gray-600 hover:bg-gray-50 dark:text-gray-300 dark:hover:bg-gray-800">Editar carpeta</button>
                                <button
                                    type="button"
                                    wire:click="eliminarCarpeta({{ $item->id }})"
                                    wire:confirm="¿Eliminar la carpeta \"{{ $item->name }}\" y todos sus contratos?"
                                    x-on:click="open = false"
                                    class="block w-full px-4 py-2 text-left text-red-600 hover:bg-red-50 dark:text-red-400 dark:hover:bg-red-500/10"
                                >
                                    Eliminar
                                </button>
                            </div>
                        </div>
                        <button type="button" wire:click="abrirCarpeta({{ $item->id }})" class="flex items-start gap-3 w-full min-w-0">
                            <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-primary-100 dark:bg-primary-500/20 text-primary-600 dark:text-primary-300">
                                <x-icon name="folder" class="h-5 w-5" />
                            </span>
                            <div class="min-w-0 flex-1 pt-0.5">
                                <p class="truncate text-sm font-semibold text-gray-900 dark:text-gray-100">{{ $item->name }}</p>
                                <p class="text-xs text-gray-400 dark:text-gray-500">{{ $item->contracts_count }} {{ Str::plural('contrato', $item->contracts_count) }}</p>
                            </div>
                        </button>
                        <div class="flex items-center justify-between border-t border-gray-50 dark:border-gray-700 pt-3">
                            <span class="text-xs text-gray-400 dark:text-gray-500">Actualizado {{ $item->ultimaActividad->format('d M Y') }}</span>
                            <x-badge :status="$item->vigencia" />
                        </div>
                    </div>
                @endforeach
            </div>
        @else
            {{-- Vista de lista compacta --}}
            <div class="bg-white rounded-2xl shadow-sm dark:bg-gray-800 dark:shadow-none dark:ring-1 dark:ring-white/10 overflow-hidden">
                <table class="w-full text-sm">
                    <thead>
                        <tr class="text-left text-xs font-semibold uppercase tracking-wide text-gray-400 dark:text-gray-500">
                            <th class="px-6 py-3">Carpeta</th>
                            <th class="px-6 py-3">Contratos</th>
                            <th class="px-6 py-3">Actualizado</th>
                            <th class="px-6 py-3">Estado</th>
                            <th class="px-6 py-3 text-right">Acciones</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-50 dark:divide-gray-700">
                        @foreach ($carpetas as $item)
                            <tr wire:key="carpeta-lista-{{ $item->id }}">
                                <td class="px-6 py-3">
                                    <button type="button" wire:click="abrirCarpeta({{ $item->id }})" class="flex items-center gap-2.5 text-left font-semibold text-gray-900 dark:text-gray-100 hover:text-primary-600 dark:hover:text-primary-400">
                                        <x-icon name="folder" class="h-4 w-4 text-primary-500" />
                                        {{ $item->name }}
                                    </button>
                                </td>
                                <td class="px-6 py-3 text-gray-500 dark:text-gray-400">{{ $item->contracts_count }}</td>
                                <td class="px-6 py-3 text-gray-500 dark:text-gray-400">{{ $item->ultimaActividad->format('d M Y') }}</td>
                                <td class="px-6 py-3"><x-badge :status="$item->vigencia" /></td>
                                <td class="px-6 py-3">
                                    <div class="flex items-center justify-end gap-3">
                                        <button type="button" wire:click="abrirRenombrarCarpeta({{ $item->id }})" class="text-gray-400 hover:text-gray-700 dark:hover:text-gray-200" aria-label="Editar carpeta">
                                            <x-icon name="pencil" class="h-4 w-4" />
                                        </button>
                                        <button
                                            type="button"
                                            wire:click="eliminarCarpeta({{ $item->id }})"
                                            wire:confirm="¿Eliminar la carpeta \"{{ $item->name }}\" y todos sus contratos?"
                                            class="text-gray-400 hover:text-red-600 dark:hover:text-red-400"
                                            aria-label="Eliminar carpeta"
                                        >
                                            <x-icon name="trash" class="h-4 w-4" />
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    @else
        {{-- Contenido de la carpeta seleccionada --}}
        <button type="button" wire:click="volverACarpetas" class="inline-flex items-center gap-2 text-sm font-semibold text-gray-500 hover:text-gray-700 dark:text-gray-400 dark:hover:text-gray-200">
            <x-icon name="chevron-right" class="h-4 w-4 rotate-180" />
            Volver a todas las carpetas
        </button>

        <div class="bg-white rounded-2xl shadow-sm dark:bg-gray-800 dark:shadow-none dark:ring-1 dark:ring-white/10 p-6">
            <form wire:submit.prevent="subirContrato" class="flex flex-col sm:flex-row sm:items-center gap-3">
                <input type="file" wire:model="nuevoContrato" class="flex-1 text-sm text-gray-600 dark:text-gray-300 file:mr-3 file:rounded-full file:border-0 file:bg-primary-50 file:px-4 file:py-2 file:text-xs file:font-semibold file:text-primary-600 dark:file:bg-primary-500/15 dark:file:text-primary-300">
                <div class="flex items-center gap-2">
                    <label for="nuevoContratoVence" class="shrink-0 text-xs font-semibold text-gray-500 dark:text-gray-400">Vence</label>
                    <input id="nuevoContratoVence" type="date" wire:model="nuevoContratoVence" class="rounded-xl border-gray-200 text-sm focus:border-primary-400 focus:ring-primary-200 dark:bg-gray-900 dark:border-gray-600 dark:text-gray-100 dark:focus:border-primary-500 dark:focus:ring-primary-500">
                </div>
                <button type="submit" class="inline-flex items-center justify-center gap-2 rounded-full bg-primary-500 px-4 py-2.5 text-sm font-semibold text-white hover:bg-primary-600 transition">
                    <x-icon name="plus" class="h-4 w-4" />
                    Subir contrato
                </button>
            </form>
            @error('nuevoContrato') <p class="mt-2 text-xs text-red-600 dark:text-red-400">{{ $message }}</p> @enderror
            @error('nuevoContratoVence') <p class="mt-2 text-xs text-red-600 dark:text-red-400">{{ $message }}</p> @enderror
            <div wire:loading wire:target="nuevoContrato" class="mt-2 text-xs text-gray-400">Subiendo...</div>

            <div class="mt-6 space-y-1.5">
                @forelse ($contratos as $contrato)
                    <div wire:key="contrato-{{ $contrato->id }}" class="flex items-center gap-2 rounded-lg border border-gray-100 dark:border-gray-700 px-3 py-2 text-sm">
                        <x-icon :name="match ($contrato->tipoArchivo()) { 'pdf' => 'file-pdf', 'word' => 'file-word', 'excel' => 'file-excel', default => 'document' }" class="h-4 w-4 shrink-0 text-gray-400" />
                        <span class="flex-1 min-w-0 truncate text-gray-700 dark:text-gray-200">{{ $contrato->original_name }}</span>
                        @if ($contrato->expires_at)
                            <x-badge :status="$contrato->estaVencido() ? 'vencido' : ($contrato->estaPorVencer() ? 'por_vencer' : 'vigente')" />
                            <span class="shrink-0 text-xs text-gray-400">Vence: {{ $contrato->expires_at->format('d M Y') }}</span>
                        @endif
                        <span class="shrink-0 text-xs text-gray-400">Añadido: {{ $contrato->created_at->locale('es')->translatedFormat('d M Y, g:i a') }}</span>
                        <a href="{{ route('contratos.descargar', $contrato) }}" class="shrink-0 text-gray-400 hover:text-primary-600 dark:hover:text-primary-400" aria-label="Descargar contrato">
                            <x-icon name="download" class="h-4 w-4" />
                        </a>
                        <button type="button" wire:click="eliminarContrato({{ $contrato->id }})" wire:confirm="¿Eliminar este contrato?" class="shrink-0 text-gray-400 hover:text-red-600 dark:hover:text-red-400" aria-label="Eliminar contrato">
                            <x-icon name="trash" class="h-4 w-4" />
                        </button>
                    </div>
                @empty
                    <p class="text-sm text-gray-400 dark:text-gray-500">Sin contratos todavía.</p>
                @endforelse
            </div>
        </div>
    @endif

    {{-- Modal: renombrar carpeta --}}
    @if ($renombrandoCarpetaId)
        <div
            x-data
            x-on:keydown.escape.window="$wire.cerrarRenombrarCarpeta()"
            wire:click.self="cerrarRenombrarCarpeta"
            class="fixed inset-0 z-50 flex items-center justify-center bg-gray-900/40 backdrop-blur-sm px-4"
        >
            <div class="w-full max-w-sm rounded-3xl bg-white p-8 shadow-xl dark:bg-gray-800 dark:shadow-none dark:ring-1 dark:ring-white/10">
                <div class="flex items-start justify-between gap-4">
                    <h2 class="text-xl font-bold text-gray-900 dark:text-gray-100">Editar carpeta</h2>
                    <button type="button" wire:click="cerrarRenombrarCarpeta" class="shrink-0 text-gray-400 hover:text-gray-600 dark:hover:text-gray-200" aria-label="Cerrar">
                        <x-icon name="x" class="h-5 w-5" />
                    </button>
                </div>

                <div class="mt-4">
                    <label class="block text-xs font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">Nombre de la carpeta</label>
                    <input type="text" wire:model="nuevoNombreCarpeta" class="mt-1.5 w-full rounded-xl border-gray-200 text-sm focus:border-primary-400 focus:ring-primary-200 dark:bg-gray-900 dark:border-gray-600 dark:text-gray-100 dark:focus:border-primary-500 dark:focus:ring-primary-500">
                    @error('nuevoNombreCarpeta') <p class="mt-1 text-xs text-red-600 dark:text-red-400">{{ $message }}</p> @enderror
                </div>

                <div class="mt-6 flex items-center gap-3">
                    <button type="button" wire:click="cerrarRenombrarCarpeta" class="flex-1 inline-flex items-center justify-center gap-2 rounded-full bg-gray-100 px-4 py-3 text-sm font-semibold text-primary-500 hover:bg-gray-200 dark:bg-gray-700 dark:hover:bg-gray-600">
                        Cancelar
                    </button>
                    <button type="button" wire:click="renombrarCarpeta" class="flex-1 inline-flex items-center justify-center gap-2 rounded-full bg-primary-500 px-4 py-3 text-sm font-semibold text-white hover:bg-primary-600">
                        Guardar
                    </button>
                </div>
            </div>
        </div>
    @endif
</div>
