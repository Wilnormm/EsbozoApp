{{--
    Full-page Livewire component: NO envolver con <x-app-layout> (ver footgun
    de Livewire full-page documentado en
    resources/views/livewire/facturas/index.blade.php). El layout se aplica
    vía #[Layout('layouts.app')] en App\Livewire\Tablero\Index.

    Drag & drop vía SortableJS (window.Sortable, registrado en
    resources/js/app.js) inicializado con x-init por cada columna — todas
    comparten el mismo `group` (el id del dueño del tablero) para que las
    tarjetas puedan moverse entre columnas. El `onEnd` llama a
    `$wire.moverTarjeta(...)`, única fuente de verdad de en qué columna Y en
    qué posición quedó la tarjeta (si Livewire rechaza el movimiento, el
    próximo render revierte el DOM a la posición real) — `evt.newIndex` es
    el índice exacto donde SortableJS soltó la tarjeta dentro de la lista
    destino, así el usuario tiene libertad total de orden (brief: "si el
    usuario desea ponerlas arriba o abajo de otras, debe tener total
    libertad"), no solo la columna.

    Proyecto y Tarjeta están separados (ver docblock de
    App\Livewire\Tablero\Index): esta vista SOLO muestra tarjetas
    (App\Models\Card), nunca proyectos — esos se gestionan en /proyectos.
--}}
@php
    $totalTarjetas = $boardColumnas->flatMap->cards->count();
@endphp

<div class="space-y-6">
    @if ($usuarios)
        {{-- Brief: "debe haber un botón de regreso a los perfiles de
             tableros de los usuarios... debe estar del lado izquierdo de esa
             pantalla" — el admin entra a un tablero individual desde la
             galería (App\Livewire\Tablero\Galeria) y antes no tenía forma de
             volver ahí salvo por el sidebar de nuevo. Fuera de
             <x-page-header> (cuyo slot "actions" siempre queda a la derecha,
             junto al selector "Viendo el tablero de") para que quede
             alineado a la izquierda, sobre el título. Solo para admin
             (`$usuarios` solo llega poblado para ese rol, ver
             Index::render()) — un empleado nunca ve la galería, su
             "Tableros" del sidebar entra directo a este mismo componente. --}}
        <a href="{{ route('tablero.galeria') }}" class="inline-flex items-center gap-1.5 text-sm font-semibold text-gray-500 hover:text-primary-500 dark:text-gray-400 dark:hover:text-primary-400 transition">
            <x-icon name="chevron-right" class="h-4 w-4 rotate-180" />
            Volver a tableros
        </a>
    @endif

    <x-page-header title="Tablero" subtitle="Arrastra las tarjetas para actualizar el estado de tus tareas" :mostrar-archivo="true">
        <x-slot name="search">
            <div class="relative">
                <x-icon name="search" class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-gray-400 dark:text-gray-500" />
                <input
                    type="search"
                    wire:model.live.debounce.400ms="search"
                    placeholder="Buscar tarjetas..."
                    class="w-full sm:w-72 rounded-full border border-gray-200 bg-gray-50 py-2 pl-9 pr-4 text-sm text-gray-700 placeholder:text-gray-400 focus:border-primary-400 focus:bg-white focus:outline-none focus:ring-2 focus:ring-primary-100 dark:border-gray-600 dark:bg-gray-900 dark:text-gray-100 dark:placeholder:text-gray-500 dark:focus:border-primary-500 dark:focus:bg-gray-900 dark:focus:ring-primary-500"
                >
            </div>
        </x-slot>

        @if ($usuarios)
            <x-slot name="actions">
                <label class="text-xs font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">Viendo el tablero de</label>
                <select
                    onchange="window.location = this.value"
                    class="rounded-xl border-gray-200 text-sm focus:border-primary-400 focus:ring-primary-200 dark:bg-gray-900 dark:border-gray-600 dark:text-gray-100 dark:focus:border-primary-500 dark:focus:ring-primary-500"
                >
                    @foreach ($usuarios as $usuario)
                        <option value="{{ route('tablero.index', $usuario) }}" @selected($usuario->id === $boardOwner->id)>
                            {{ $usuario->name }}{{ $usuario->id === auth()->id() ? ' (tú)' : '' }}
                        </option>
                    @endforeach
                </select>
            </x-slot>
        @endif
    </x-page-header>

    <div class="flex items-center gap-3">
        {{-- Foto del dueño del tablero. --}}
        <span class="flex h-10 w-10 shrink-0 items-center justify-center overflow-hidden rounded-xl bg-primary-100 dark:bg-primary-500/20 text-primary-700 dark:text-primary-300 text-sm font-semibold">
            @if ($boardOwner->avatar_path)
                <img src="{{ \Illuminate\Support\Facades\Storage::url($boardOwner->avatar_path) }}" alt="{{ $boardOwner->name }}" class="h-full w-full object-cover">
            @else
                {{ \Illuminate\Support\Str::of($boardOwner->name)->substr(0, 1)->upper() }}
            @endif
        </span>
        <div>
            <p class="font-bold text-gray-900 dark:text-gray-100">
                {{ $boardOwner->id === auth()->id() ? 'Tu tablero' : "Tablero de {$boardOwner->name}" }}
            </p>
            <p class="text-xs text-gray-500 dark:text-gray-400">
                {{ $totalTarjetas }} {{ Str::plural('tarea', $totalTarjetas) }} asignada{{ $totalTarjetas === 1 ? '' : 's' }}
            </p>
        </div>
    </div>

    @if ($flashMessage)
        <div
            x-data
            x-init="setTimeout(() => $wire.set('flashMessage', null), 4000)"
            class="rounded-2xl bg-emerald-50 px-5 py-3 text-sm font-semibold text-emerald-700 dark:bg-emerald-500/15 dark:text-emerald-300"
        >
            {{ $flashMessage }}
        </div>
    @endif

    <div class="-mx-6 sm:mx-0 overflow-x-auto pb-4">
        <div class="flex gap-4 px-6 sm:px-0 items-start" style="min-width: max-content;">
            @foreach ($boardColumnas as $boardColumna)
                @php $meta = $boardColumna->meta(); @endphp
                <div class="w-80 shrink-0">
                    <div class="flex items-center justify-between px-1 pb-3 gap-2">
                        <div class="flex items-center gap-2 min-w-0">
                            <span class="h-2.5 w-2.5 shrink-0 rounded-full {{ $meta['dot'] }}" style="{{ $meta['dotStyle'] }}"></span>
                            <h3 class="truncate text-sm font-bold {{ $meta['header'] }}" style="{{ $meta['headerStyle'] }}">{{ $boardColumna->name }}</h3>
                        </div>
                        <div class="flex shrink-0 items-center gap-1.5">
                            <span class="rounded-full bg-gray-100 dark:bg-gray-700 px-2 py-0.5 text-xs font-semibold text-gray-500 dark:text-gray-400">{{ $boardColumna->cards->count() }}</span>
                            @if ($esAdmin)
                                <button type="button" wire:click="abrirAjustesColumna({{ $boardColumna->id }})" class="text-gray-400 hover:text-primary-500 dark:hover:text-primary-400" aria-label="Más opciones de la lista">
                                    <x-icon name="dots" class="h-4 w-4" />
                                </button>
                            @endif
                        </div>
                    </div>

                    <div
                        x-data
                        x-init="
                            new Sortable($el, {
                                group: 'tablero-{{ $boardOwner->id }}',
                                animation: 150,
                                ghostClass: 'opacity-40',
                                dragClass: 'rotate-1',
                                onEnd: (evt) => {
                                    const cardId = evt.item.dataset.cardId;
                                    const destino = evt.to.dataset.boardColumnId;
                                    $wire.moverTarjeta(parseInt(cardId), parseInt(destino), evt.newIndex);
                                },
                            })
                        "
                        data-board-column-id="{{ $boardColumna->id }}"
                        class="min-h-[160px] space-y-3 rounded-2xl border-t-4 {{ $meta['border'] }} bg-gray-50 dark:bg-gray-900/40 p-3"
                        style="{{ $meta['borderStyle'] }}"
                    >
                        @forelse ($boardColumna->cards as $card)
                            <div
                                wire:key="tablero-card-{{ $card->id }}"
                                wire:click="editarTarjeta({{ $card->id }})"
                                data-card-id="{{ $card->id }}"
                                class="group cursor-grab active:cursor-grabbing rounded-xl bg-white dark:bg-gray-800 dark:ring-1 dark:ring-white/10 p-4 shadow-sm hover:shadow-md transition-shadow"
                            >
                                @if ($card->client || $card->labels->isNotEmpty())
                                    <div class="flex flex-wrap gap-1">
                                        @if ($card->client)
                                            <span class="inline-flex items-center rounded-full bg-gray-100 dark:bg-gray-700 px-2 py-0.5 text-[10px] font-semibold text-gray-500 dark:text-gray-400">{{ $card->client->name }}</span>
                                        @endif
                                        @foreach ($card->labels as $label)
                                            <span wire:key="tablero-card-label-{{ $card->id }}-{{ $label->id }}" class="inline-flex items-center rounded-full px-2 py-0.5 text-[10px] font-semibold {{ $label->chipClasses() }}" style="{{ $label->chipStyle() }}">
                                                {{ $label->name }}
                                            </span>
                                        @endforeach
                                    </div>
                                @endif

                                <div class="mt-1.5 flex items-start justify-between gap-2">
                                    <p class="font-semibold text-sm text-gray-900 dark:text-gray-100">{{ $card->title }}</p>
                                    @if ($esAdmin)
                                        <div class="flex shrink-0 items-center gap-1">
                                            <button
                                                type="button"
                                                wire:click.stop="editarTarjeta({{ $card->id }})"
                                                class="opacity-0 group-hover:opacity-100 text-gray-300 hover:text-primary-500 dark:text-gray-600 dark:hover:text-primary-400 transition"
                                                aria-label="Editar tarjeta"
                                                title="Editar"
                                            >
                                                <x-icon name="pencil" class="h-3.5 w-3.5" />
                                            </button>
                                            @if ($card->client)
                                                <button
                                                    type="button"
                                                    wire:click.stop="marcarFacturable({{ $card->id }})"
                                                    wire:confirm="¿Agregar \"{{ $card->title }}\" a la factura borrador de {{ $card->client->name }} de este mes?"
                                                    class="opacity-0 group-hover:opacity-100 text-gray-300 hover:text-violet-500 dark:text-gray-600 dark:hover:text-violet-400 transition"
                                                    aria-label="Marcar como facturable"
                                                    title="Facturable"
                                                >
                                                    <x-icon name="wallet" class="h-3.5 w-3.5" />
                                                </button>
                                            @endif
                                            @if ($card->completed_at)
                                                <button
                                                    type="button"
                                                    wire:click.stop="archivarTarjeta({{ $card->id }})"
                                                    class="opacity-0 group-hover:opacity-100 text-gray-300 hover:text-primary-500 dark:text-gray-600 dark:hover:text-primary-400 transition"
                                                    aria-label="Archivar tarjeta"
                                                    title="Archivar"
                                                >
                                                    <x-icon name="archive" class="h-3.5 w-3.5" />
                                                </button>
                                            @endif
                                            <button
                                                type="button"
                                                wire:click.stop="confirmarEliminarTarjeta({{ $card->id }})"
                                                class="opacity-0 group-hover:opacity-100 text-gray-300 hover:text-red-500 dark:text-gray-600 dark:hover:text-red-400 transition"
                                                aria-label="Eliminar tarjeta"
                                            >
                                                <x-icon name="trash" class="h-3.5 w-3.5" />
                                            </button>
                                        </div>
                                    @endif
                                </div>

                                <div class="mt-3 flex items-center justify-between border-t border-gray-50 dark:border-gray-700 pt-3">
                                    <div class="flex items-center gap-3">
                                        <div class="flex -space-x-2">
                                            @foreach ($card->assignedUsers->take(3) as $asignado)
                                                <div
                                                    wire:key="tablero-card-avatar-{{ $card->id }}-{{ $asignado->id }}"
                                                    class="h-6 w-6 shrink-0 rounded-full bg-primary-100 dark:bg-primary-500/20 text-primary-700 dark:text-primary-300 ring-2 ring-white dark:ring-gray-800 flex items-center justify-center text-[10px] font-bold"
                                                    title="{{ $asignado->name }}"
                                                >
                                                    {{ Illuminate\Support\Str::of($asignado->name)->substr(0, 1)->upper() }}
                                                </div>
                                            @endforeach
                                        </div>
                                        @if ($card->attachments->isNotEmpty())
                                            <span class="flex items-center gap-1 text-xs text-gray-400 dark:text-gray-500">
                                                <x-icon name="paperclip" class="h-3.5 w-3.5" />
                                                {{ $card->attachments->count() }}
                                            </span>
                                        @endif
                                        @if ($card->tasks->isNotEmpty())
                                            <span class="flex items-center gap-1 text-xs text-gray-400 dark:text-gray-500">
                                                <x-icon name="check" class="h-3.5 w-3.5" />
                                                {{ $card->tasks->where('is_done', true)->count() }}/{{ $card->tasks->count() }}
                                            </span>
                                        @endif
                                    </div>
                                    @if ($card->delivery_date)
                                        <span class="flex items-center gap-1 text-xs text-gray-400 dark:text-gray-500">
                                            <x-icon name="calendar" class="h-3.5 w-3.5" />
                                            {{ $card->delivery_date->format('d M') }}
                                        </span>
                                    @endif
                                </div>
                            </div>
                        @empty
                            <p class="px-2 py-6 text-center text-xs text-gray-400 dark:text-gray-500">
                                Sin tarjetas aquí.
                            </p>
                        @endforelse

                        @if ($esAdmin)
                            <button
                                type="button"
                                wire:click="crearTarjeta({{ $boardColumna->id }})"
                                class="flex w-full items-center gap-1.5 rounded-lg px-2 py-2 text-xs font-semibold text-gray-400 hover:bg-white hover:text-primary-500 dark:hover:bg-gray-800 dark:hover:text-primary-400 transition"
                            >
                                <x-icon name="plus" class="h-3.5 w-3.5" />
                                Añadir tarjeta
                            </button>
                        @endif
                    </div>
                </div>
            @endforeach

            @if ($esAdmin)
                <div class="w-80 shrink-0">
                    @if ($showColumnaForm)
                        <form wire:submit.prevent="crearColumna" class="rounded-2xl border-2 border-dashed border-gray-200 dark:border-gray-700 p-3 space-y-2">
                            <input type="text" wire:model="nuevaColumnaNombre" placeholder="Nombre de la columna" class="w-full rounded-xl border-gray-200 text-sm focus:border-primary-400 focus:ring-primary-200 dark:bg-gray-900 dark:border-gray-600 dark:text-gray-100" autofocus>
                            @error('nuevaColumnaNombre') <p class="text-xs text-red-600 dark:text-red-400">{{ $message }}</p> @enderror
                            <div class="flex items-center gap-2">
                                <select wire:model="nuevaColumnaColor" class="flex-1 rounded-xl border-gray-200 text-sm focus:border-primary-400 focus:ring-primary-200 dark:bg-gray-900 dark:border-gray-600 dark:text-gray-100">
                                    @foreach (\App\Models\BoardColumn::colorOptions() as $key => $opcion)
                                        <option value="{{ $key }}">{{ $opcion['label'] }}</option>
                                    @endforeach
                                </select>
                                <input type="color" wire:model="nuevaColumnaHex" title="Color libre (opcional)" class="h-8 w-8 shrink-0 rounded-lg border border-gray-200 dark:border-gray-600 bg-transparent p-0.5">
                            </div>
                            @error('nuevaColumnaHex') <p class="text-xs text-red-600 dark:text-red-400">{{ $message }}</p> @enderror
                            <div class="flex items-center gap-2">
                                <button type="button" wire:click="$set('showColumnaForm', false)" class="flex-1 rounded-full bg-gray-100 dark:bg-gray-700 px-3 py-2 text-xs font-semibold text-gray-600 dark:text-gray-300">Cancelar</button>
                                <button type="submit" class="flex-1 inline-flex items-center justify-center gap-1 rounded-full bg-primary-500 px-3 py-2 text-xs font-semibold text-white hover:bg-primary-600">
                                    <x-icon name="plus" class="h-3.5 w-3.5" />
                                    Crear
                                </button>
                            </div>
                        </form>
                    @else
                        <button
                            type="button"
                            wire:click="$set('showColumnaForm', true)"
                            class="flex h-24 w-full items-center justify-center gap-2 rounded-2xl border-2 border-dashed border-gray-200 dark:border-gray-700 text-sm font-semibold text-gray-400 hover:border-primary-300 hover:text-primary-500 dark:hover:border-primary-500 dark:hover:text-primary-400"
                        >
                            <x-icon name="plus" class="h-4 w-4" />
                            Agregar columna
                        </button>
                    @endif
                </div>
            @endif
        </div>
    </div>

    @if ($showCardModal)
        <livewire:tablero.tarjeta-modal
            :card-id="$editingCardId"
            :board-column-id="$preselectedBoardColumnId"
            :board-owner-id="$boardOwner->id"
            :key="'card-modal-'.($editingCardId ?? 'new-'.$cardModalNonce)"
        />
    @endif

    @if ($showColumnaAjustesModal)
        @php $columnaAjustes = $boardColumnas->firstWhere('id', $ajustandoColumnaId); @endphp
        @if ($columnaAjustes)
            <div
                x-data
                x-on:keydown.escape.window="$wire.cerrarAjustesColumna()"
                wire:key="ajustes-columna-modal-{{ $columnaAjustes->id }}"
                wire:click.self="cerrarAjustesColumna"
                class="fixed inset-0 z-50 flex items-center justify-center bg-gray-900/40 backdrop-blur-sm px-4"
            >
                <div class="w-full max-w-sm rounded-3xl bg-white p-8 shadow-xl dark:bg-gray-800 dark:shadow-none dark:ring-1 dark:ring-white/10">
                    <div class="flex items-start justify-between gap-4">
                        <h2 class="text-xl font-bold text-gray-900 dark:text-gray-100">Ajustes de la columna</h2>
                        <button type="button" wire:click="cerrarAjustesColumna" class="shrink-0 text-gray-400 hover:text-gray-600 dark:hover:text-gray-200" aria-label="Cerrar">
                            <x-icon name="x" class="h-5 w-5" />
                        </button>
                    </div>

                    <div class="mt-6 space-y-5">
                        <div>
                            <label class="block text-xs font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">Nombre</label>
                            <input
                                type="text"
                                value="{{ $columnaAjustes->name }}"
                                x-on:change="$wire.renombrarColumna({{ $columnaAjustes->id }}, $event.target.value)"
                                class="mt-1.5 w-full rounded-xl border-gray-200 text-sm focus:border-primary-400 focus:ring-primary-200 dark:bg-gray-900 dark:border-gray-600 dark:text-gray-100"
                            >
                        </div>

                        <div>
                            <label class="block text-xs font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">Color</label>
                            <div class="mt-2 flex flex-wrap items-center gap-2">
                                @foreach (\App\Models\BoardColumn::colorOptions() as $key => $opcion)
                                    <button
                                        type="button"
                                        wire:click="cambiarColorColumna({{ $columnaAjustes->id }}, '{{ $key }}')"
                                        class="h-5 w-5 rounded-full {{ $opcion['dot'] }} {{ $columnaAjustes->color === $key && ! $columnaAjustes->hex_color ? 'ring-2 ring-offset-1 ring-gray-400 dark:ring-offset-gray-800' : '' }}"
                                        aria-label="{{ $opcion['label'] }}"
                                        title="{{ $opcion['label'] }}"
                                    ></button>
                                @endforeach
                                <input
                                    type="color"
                                    value="{{ $columnaAjustes->hex_color ?? '#94a3b8' }}"
                                    x-on:change="$wire.cambiarColorHexColumna({{ $columnaAjustes->id }}, $event.target.value)"
                                    title="Color libre"
                                    class="h-5 w-5 rounded-full border-0 bg-transparent p-0 {{ $columnaAjustes->hex_color ? 'ring-2 ring-offset-1 ring-gray-400 dark:ring-offset-gray-800' : '' }}"
                                >
                            </div>
                        </div>

                        <div class="space-y-1 border-t border-gray-100 dark:border-gray-700 pt-4">
                            <button type="button" wire:click="crearTarjeta({{ $columnaAjustes->id }})" class="flex w-full items-center gap-2 rounded-lg px-2 py-2 text-sm font-semibold text-gray-600 hover:bg-gray-50 dark:text-gray-300 dark:hover:bg-gray-700/50">
                                <x-icon name="plus" class="h-4 w-4" />
                                Añadir tarjeta
                            </button>
                            <button type="button" wire:click="duplicarColumna({{ $columnaAjustes->id }})" class="flex w-full items-center gap-2 rounded-lg px-2 py-2 text-sm font-semibold text-gray-600 hover:bg-gray-50 dark:text-gray-300 dark:hover:bg-gray-700/50">
                                <x-icon name="document" class="h-4 w-4" />
                                Duplicar lista
                            </button>
                            <button
                                type="button"
                                wire:click="archivarColumna({{ $columnaAjustes->id }})"
                                wire:confirm="¿Archivar la columna \"{{ $columnaAjustes->name }}\"? Se oculta del tablero, sus tarjetas no se borran."
                                class="flex w-full items-center gap-2 rounded-lg px-2 py-2 text-sm font-semibold text-gray-600 hover:bg-gray-50 dark:text-gray-300 dark:hover:bg-gray-700/50"
                            >
                                <x-icon name="archive" class="h-4 w-4" />
                                Archivar lista
                            </button>
                        </div>
                    </div>

                    <div class="mt-8 flex items-center gap-3">
                        <button type="button" wire:click="cerrarAjustesColumna" class="flex-1 inline-flex items-center justify-center gap-2 rounded-full bg-gray-100 px-4 py-3 text-sm font-semibold text-primary-500 hover:bg-gray-200 dark:bg-gray-700 dark:hover:bg-gray-600">
                            Cerrar
                        </button>
                        <button
                            type="button"
                            wire:click="eliminarColumna({{ $columnaAjustes->id }})"
                            wire:confirm="¿Eliminar la columna \"{{ $columnaAjustes->name }}\"? Sus tarjetas también se eliminarán."
                            class="flex-1 inline-flex items-center justify-center gap-2 whitespace-nowrap rounded-full bg-red-500 px-4 py-3 text-sm font-semibold text-white hover:bg-red-600"
                        >
                            <x-icon name="trash" class="h-4 w-4 shrink-0" />
                            Eliminar
                        </button>
                    </div>
                </div>
            </div>
        @endif
    @endif

    @if ($showDeleteCardModal)
        <div
            x-data
            x-on:keydown.escape.window="$wire.cancelarEliminarTarjeta()"
            wire:key="delete-card-modal-{{ $deletingCardId }}"
            wire:click.self="cancelarEliminarTarjeta"
            class="fixed inset-0 z-50 flex items-center justify-center bg-gray-900/40 backdrop-blur-sm px-4"
        >
            <div class="w-full max-w-md rounded-3xl bg-white p-8 shadow-xl dark:bg-gray-800 dark:shadow-none dark:ring-1 dark:ring-white/10">
                <div class="flex items-start justify-between gap-4">
                    <h2 class="text-xl font-bold text-gray-900 dark:text-gray-100">¿Eliminar esta tarjeta?</h2>
                    <button type="button" wire:click="cancelarEliminarTarjeta" class="shrink-0 text-gray-400 hover:text-gray-600 dark:hover:text-gray-200" aria-label="Cerrar">
                        <x-icon name="x" class="h-5 w-5" />
                    </button>
                </div>
                <p class="mt-2 text-sm italic text-gray-500 dark:text-gray-400">
                    Esta acción no se puede deshacer.
                </p>

                <div class="mt-6 flex items-center gap-3">
                    <button type="button" wire:click="cancelarEliminarTarjeta" class="flex-1 inline-flex items-center justify-center gap-2 rounded-full bg-gray-100 px-4 py-3 text-sm font-semibold text-primary-500 hover:bg-gray-200 dark:bg-gray-700 dark:hover:bg-gray-600">
                        Volver atrás
                    </button>
                    <button type="button" wire:click="eliminarTarjeta" class="flex-1 inline-flex items-center justify-center gap-2 rounded-full bg-primary-500 px-4 py-3 text-sm font-semibold text-white hover:bg-primary-600">
                        Eliminar tarjeta
                        <x-icon name="trash" class="h-4 w-4" />
                    </button>
                </div>
            </div>
        </div>
    @endif
</div>
