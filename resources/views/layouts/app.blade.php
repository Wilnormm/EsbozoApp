<!DOCTYPE html>
<html lang="es" class="{{ auth()->user()?->theme === 'dark' ? 'dark' : '' }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ config('app.name', 'Esbozo App') }}</title>
        <link rel="icon" type="image/svg+xml" href="{{ asset('images/logo-icon.svg') }}">

        {{-- Autenticado, la DB manda: se resincroniza la cookie `theme` (la
             leen los layouts guest server-side) por si difiere — p. ej. login
             desde otro navegador. --}}
        <script>document.cookie = 'theme={{ auth()->user()?->theme ?? 'light' }};path=/;max-age=31536000;SameSite=Lax';</script>

        <!-- Scripts -->
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body
        class="font-sans antialiased bg-surface dark:bg-surface-dark"
        x-data="{ sidebarOpen: false }"
        x-on:sonido-notificacion.window="$refs.sonidoNotificacion.play().catch(() => {})"
    >
        {{--
            Sonido de notificación (brief: "agregar un sonido de notificación
            cuando llega una notificación o un nuevo mensaje en los chats").
            Un único <audio> global — tanto App\Livewire\Chat\Widget como
            App\Livewire\NotificationsDropdown disparan el mismo evento
            `sonido-notificacion` (Livewire dispatch() sube hasta `window`)
            solo cuando su conteo de no leídos efectivamente SUBE, nunca en
            cada poll. Beep corto embebido como data URI para no depender de
            un asset estático adicional ni de una CDN externa.

            Nota: los navegadores pueden bloquear audio no solicitado por el
            usuario (autoplay policy) — `.catch()` evita que ese bloqueo
            rompa el resto de la página; el sonido simplemente no suena en
            ese caso hasta la primera interacción del usuario con la página.
        --}}
        <audio x-ref="sonidoNotificacion" preload="auto" class="hidden">
            <source src="data:audio/wav;base64,UklGRsQFAABXQVZFZm10IBAAAAABAAEAQB8AAEAfAAABAAgAZGF0YaAFAACAgIGBgIB/fn6AgoODgn99fH1/g4WFg397eXp/hIeIhX95d3h+hIqKh394dHZ8hYuNiYB3cnN7hY2Qi4F2cHF5hI+SjYJ2bm52hJCVkIR2bGt0g5GXk4Z2amhxgpGZloh2aWZvgJKcmYt3Z2NsfpKdnI14ZmBpfJGfn5B6Zl5leZGhopN7Zltid5CipZZ+ZVlfdI+jqJqAZldccY2kqp2DZlZYbYukraGGZ1RVaomkr6WJaVNSZoaksqiMa1JPYoOjs6yQbVJMXoCitbCUb1FJWnyht7OYclJGVnmfuLecdVJEUnWdubqheFNCTnCbub2lfFRASmyYucCqgFY/RmeVucOuhFg+QmORuMWziVo9Pl6Nt8i3jl08O1mJtsq8kmA8N1SFtMvAmGQ9NE+AsczEnWg+Mkp7r83Iomw/L0V2rM7MqHFALUBwqM7QrXVDLDtrpM3TsntFKjdloMzWuIBIKTNfm8vZvYZLKS5al8nbwotPKStUkcfdyJFTKSdOjMXezZhYKiRIhsLf0Z5cKyFCgL7g1qRiLR48errg2qpnLxw3c7bg3rFtMhoybbHf4bdzNRksZqze5b15ORgoYKfc58OAPRgjWaHa6smHQRgfUpvX7M+ORhkbTJTU7dSVSxoXRY7Q7tqcURsUP4fM796jVx4SOIDI7+OqXSAPMnnD7uexZCMOLHK+7eu4aicMJ2q47O++cSsMImOy6vLFeTALHVyr5/TLgDQMGFSl5PbShzoMFE2e4fjXj0AOEEaX3fndl0YPDT+P2PninkwSCjiI1PnnplMVCDKAzvnsrVoYBix4yfjwtWEcBCZwwvbzvGkgBCBpvPT2w3AlAxthtfH5yngqBBZZru770IAwBRJSp+r91og2Bg5Kn+b+3JA8CAtDmOH+4ZhDCgg8kNz+5p9KDQU2iNf+66dREQMvgNH9769ZFQIpeMv787ZgGQEjcMT59r1oHgEeaL32+cRwIwEZYLbz+8t4KQIVWa/v/dGALwQRUafr/teINgUOSp/m/tyQPAgLQ5jh/uGYQwsIPZDc/uafSw4GNojW/OqnUhIFMIDQ++2uWRcEK3jJ+fG1YRsEJXDC9vO8aSEEIWm78/XCcSYFHGG07/fIeCwHGVqt6/jOgDIIFVOm5/jTiDkLE02e4vjYj0AOEEaW3PjclkYRDkCP1/fgnk0VDTqH0fXkpFUZDTWAy/Pnq1wdDDB5xPDpsWMiDSxyvu3rt2ooDShrt+rsvXItDyRksObtwnkzESFdqeLux4A5Ex9Xot3uy4c/Fh1Rm9jtz45GGRtMlNPs05RMHBpHjc7q1ppTIBpCh8jo2aBZJBk+gMLm26ZgKRo6erzj3KtnLhs2c7bg3rBtMxwzbbDc3rV0OB4xaKrY3rl6PiAuYqPU3r2AQyMtXZ3Q3cCGSSUsWJfL3MOMTykrVJHG28aRVSwrUIvB2ciWWjArTIa818mbYDQrSYC31MufZjksRnux0cujaz0uRHaszsyncUIvQnGnysyqdkcyQW2hxsute0s0P2icwsqwgFA3P2WXvsmyhVU6PmGSuse0iVo9P16NtsW1jV9AP1yIscO2kWREQFmErcG3lGhIQVeAqL63l21MQ1Z8pLu3mnFQRFV5oLi2nHVUR1R1m7S1nnlYSVRyl7G0oH1cS1Rwk62zoYBgTlRuj6qxooNjUVRsjKavooZnVFVqiKOtoohrV1dphZ+qoopuW1hog5yoooxyXlpngJiloY51YVxnfpWioI93ZF5nfJKfnpB6Z2Boeo+cnZB8a2NpeYyZm5B+bmZqeIqWmZCAcGhrd4eUl4+Bc2ttd4WRlI+Cdm5ud4OOko6DeHBwd4KLj4yEenNyeIGJjYuEfHZ1eYCHiomEfXh3en+FiIeDfnp5e3+DhYWCf318fX+Cg4OBgH9+f4CAgYA=" type="audio/wav">
        </audio>

        <div class="min-h-screen lg:pl-64">
            {{-- Barra superior solo en móvil: el sidebar fijo es la navegación principal en desktop --}}
            <div class="flex items-center justify-between px-4 py-3 border-b border-gray-100 dark:border-gray-800 bg-white dark:bg-gray-800 lg:hidden">
                <x-esbozo-logo size="sm" />
                <button type="button" @click="sidebarOpen = true" class="p-2 text-gray-500 hover:text-gray-700 dark:text-gray-400 dark:hover:text-gray-200" aria-label="Abrir menú">
                    <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                        <path d="M4 6h16M4 12h16M4 18h16" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" />
                    </svg>
                </button>
            </div>

            <div x-show="sidebarOpen" x-cloak class="fixed inset-0 z-40 bg-black/30 lg:hidden" @click="sidebarOpen = false"></div>

            <livewire:sidebar />

            {{--
                Cada componente full-page renderiza su propio
                <x-page-header> DENTRO de su <div> raíz (ver footgun
                documentado en resources/views/livewire/clientes/index.blade.php)
                — ya no se arma aquí un <x-app-header> con los <x-slot> de la
                página, porque eso lo dejaba fuera del wire:id del
                componente y cualquier wire:model/wire:click ahí adentro
                quedaba muerto.
            --}}
            <main class="px-6 sm:px-8 py-8">
                {{ $slot }}
            </main>
        </div>

        <livewire:chat.widget />
    </body>
</html>
