@props(['title', 'subtitle' => null, 'mostrarArchivo' => false])

{{--
    Header de página, pensado para vivir DENTRO del <div> raíz de cada
    componente Livewire full-page (a diferencia de <x-app-header>, que vive
    en layouts/app.blade.php, FUERA del wire:id del componente — ver footgun
    documentado en resources/views/livewire/clientes/index.blade.php: nada
    reactivo -wire:model/wire:click- funciona ahí). Al anidar este
    componente dentro del propio árbol de cada página, el buscador y los
    botones de acción sí quedan dentro del árbol que Livewire rastrea y
    reaccionan de verdad — así el buscador y las acciones ya no necesitan
    vivir en una fila aparte más abajo: todo cabe en una sola fila junto al
    título, igual que el resto del header (tema + notificaciones).
--}}
<div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between mb-6">
    <div>
        <h1 class="text-xl sm:text-2xl font-bold text-gray-900 dark:text-gray-100">{{ $title }}</h1>
        @if ($subtitle)
            <p class="text-sm text-gray-500 dark:text-gray-400">{{ $subtitle }}</p>
        @endif
    </div>

    {{--
        Responsive: en mobile el buscador ocupa su propia fila (ancho
        completo) y debajo va una fila con [tema + campana] a la izquierda y
        las acciones agrupadas y envueltas juntas a la derecha — evita que un
        botón individual termine solo en su propia línea, chocando con la
        campana. Mismo criterio que <x-app-header> (que este componente
        reemplaza para contenido reactivo).
    --}}
    <div class="flex flex-col gap-3 sm:flex-row sm:items-center">
        @isset($search)
            <div class="w-full sm:w-auto">{{ $search }}</div>
        @endisset

        <div class="flex items-center justify-between gap-3 sm:justify-end">
            <div class="flex items-center gap-2 shrink-0">
                {{--
                    Prop explícito en vez de request()->routeIs('tablero.*'):
                    las peticiones AJAX de Livewire (wire:click/wire:submit)
                    se resuelven contra el endpoint interno de Livewire, no
                    contra la ruta de la página — routeIs() daba `true` solo
                    en el primer render y `false` en cualquier re-render
                    posterior, haciendo "desaparecer" el botón tras la
                    primera interacción.
                --}}
                @if ($mostrarArchivo)
                    <a
                        href="{{ route('archivo.index') }}"
                        class="flex h-10 w-10 items-center justify-center rounded-full text-gray-500 hover:bg-gray-100 hover:text-gray-700 dark:text-gray-400 dark:hover:bg-gray-700/50 dark:hover:text-gray-200 transition"
                        aria-label="Archivo"
                    >
                        <x-icon name="archive" class="h-5 w-5" />
                    </a>
                @endif
                <livewire:theme-toggle />
                <livewire:notifications-dropdown wire:poll.30s />
            </div>

            @isset($actions)
                <div class="flex flex-wrap items-center justify-end gap-2">
                    {{ $actions }}
                </div>
            @endisset
        </div>
    </div>
</div>
