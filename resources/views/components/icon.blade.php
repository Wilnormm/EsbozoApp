@props(['name'])

<svg viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg" {{ $attributes->merge(['class' => 'h-5 w-5']) }}>
    @switch($name)
        @case('grid')
            <path d="M4 4h7v7H4V4zM13 4h7v7h-7V4zM4 13h7v7H4v-7zM13 13h7v7h-7v-7z" stroke="currentColor" stroke-width="1.6" stroke-linejoin="round" />
            @break
        @case('users')
            <path d="M16 11a4 4 0 10-8 0" stroke="currentColor" stroke-width="1.6" />
            <path d="M6 20a6 6 0 0112 0" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" />
            @break
        @case('folder')
            <path d="M3 7a2 2 0 012-2h4l2 2h8a2 2 0 012 2v8a2 2 0 01-2 2H5a2 2 0 01-2-2V7z" stroke="currentColor" stroke-width="1.6" stroke-linejoin="round" />
            @break
        @case('invoice')
            <path d="M6 3h9l3 3v15H6V3z" stroke="currentColor" stroke-width="1.6" stroke-linejoin="round" />
            <path d="M9 9h6M9 13h6M9 17h3" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" />
            @break
        @case('chart')
            <path d="M4 20V10M11 20V4M18 20v-7" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" />
            @break
        @case('user-group')
            <path d="M9 11a3 3 0 100-6 3 3 0 000 6zM17 11a3 3 0 100-6 3 3 0 000 6z" stroke="currentColor" stroke-width="1.6" />
            <path d="M3 20a5 5 0 0110 0M14 20a5 5 0 017-4.5" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" />
            @break
        @case('gear')
            <path d="M12 15a3 3 0 100-6 3 3 0 000 6z" stroke="currentColor" stroke-width="1.6" />
            <path d="M19 12a7 7 0 00-.1-1.2l2-1.5-2-3.4-2.3.9a7 7 0 00-2-1.2L14 3h-4l-.4 2.4a7 7 0 00-2 1.2l-2.3-.9-2 3.4 2 1.5A7 7 0 005 12c0 .4 0 .8.1 1.2l-2 1.5 2 3.4 2.3-.9c.6.5 1.3.9 2 1.2L10 21h4l.4-2.4c.7-.3 1.4-.7 2-1.2l2.3.9 2-3.4-2-1.5c.1-.4.1-.8.1-1.2z" stroke="currentColor" stroke-width="1.3" stroke-linejoin="round" />
            @break
        @case('bell')
            <path d="M15 17H5l1.4-1.4A2 2 0 007 14.2V11a5 5 0 0110 0v3.2c0 .5.2 1 .6 1.4L19 17h-4zM9 17a3 3 0 006 0" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" />
            @break
        @case('search')
            <circle cx="11" cy="11" r="7" stroke="currentColor" stroke-width="1.6" />
            <path d="M20 20l-3.5-3.5" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" />
            @break
        @case('logout')
            <path d="M9 21H5a2 2 0 01-2-2V5a2 2 0 012-2h4M16 17l5-5-5-5M21 12H9" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" />
            @break
        @case('whatsapp')
            <path d="M20 12a8 8 0 11-11.6-7.1L3 6l1.2-4.4L12 3.2A8 8 0 0120 12z" stroke="currentColor" stroke-width="1.5" stroke-linejoin="round" />
            <path d="M8.5 8.8c.3 2.6 2.6 4.9 5.2 5.2" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" />
            @break
        @case('info')
            <circle cx="12" cy="12" r="9" stroke="currentColor" stroke-width="1.6" />
            <path d="M12 11v5M12 8v.1" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" />
            @break
        @case('wallet')
            <path d="M3 7a2 2 0 012-2h12a2 2 0 012 2v10a2 2 0 01-2 2H5a2 2 0 01-2-2V7z" stroke="currentColor" stroke-width="1.6" stroke-linejoin="round" />
            <path d="M15 12h3" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" />
            @break
        @case('plus')
            <path d="M12 5v14M5 12h14" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" />
            @break
        @case('chevron-right')
            <path d="M9 6l6 6-6 6" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" />
            @break
        @case('arrow-right')
            {{-- Flecha recta de "Crear Nuevo Proyecto"/"Crear nueva factura" en los mockups (distinta del chevron de navegación) --}}
            <path d="M5 12h14M13 6l6 6-6 6" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" />
            @break
        @case('refresh')
            {{-- Ícono de "actualizar" en los botones de edición (Editar cliente/proyecto/factura) --}}
            <path d="M4 12a8 8 0 0113.66-5.66M20 12a8 8 0 01-13.66 5.66" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" />
            <path d="M17 3v4h-4M7 21v-4h4" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" />
            @break
        @case('user-plus')
            {{-- Persona + "+" del botón "Crear nuevo cliente" del mockup --}}
            <circle cx="9" cy="8" r="3" stroke="currentColor" stroke-width="1.6" />
            <path d="M3.5 19a5.5 5.5 0 0111 0" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" />
            <path d="M17.5 6.5v6M14.5 9.5h6" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" />
            @break
        @case('arrow-up')
            <path d="M12 19V5M6 11l6-6 6 6" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" />
            @break
        @case('arrow-down')
            <path d="M12 5v14M18 13l-6 6-6-6" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" />
            @break
        @case('pencil')
            <path d="M4 20l.9-4L16.4 4.5a1.8 1.8 0 012.6 0l.5.5a1.8 1.8 0 010 2.6L8 19.1 4 20z" stroke="currentColor" stroke-width="1.6" stroke-linejoin="round" />
            @break
        @case('trash')
            <path d="M5 7h14M10 11v6M14 11v6M6 7l1 12a2 2 0 002 2h6a2 2 0 002-2l1-12M9 7V4a1 1 0 011-1h4a1 1 0 011 1v3" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" />
            @break
        @case('x')
            <path d="M6 6l12 12M18 6L6 18" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" />
            @break
        @case('user')
            <circle cx="12" cy="8" r="3.4" stroke="currentColor" stroke-width="1.6" />
            <path d="M5 20a7 7 0 0114 0" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" />
            @break
        @case('calendar')
            <rect x="4" y="5" width="16" height="15" rx="2" stroke="currentColor" stroke-width="1.6" />
            <path d="M4 9.5h16M8 3v4M16 3v4" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" />
            @break
        @case('clock')
            <circle cx="12" cy="12" r="8.5" stroke="currentColor" stroke-width="1.6" />
            <path d="M12 7.5V12l3 2" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" />
            @break
        @case('credit-card')
            <rect x="3" y="5.5" width="18" height="13" rx="2" stroke="currentColor" stroke-width="1.6" />
            <path d="M3 9.5h18" stroke="currentColor" stroke-width="1.6" />
            <path d="M6 14.5h4" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" />
            @break
        @case('bolt')
            <path d="M13 3L5 13.5h5.5L11 21l8-10.5h-5.5L13 3z" stroke="currentColor" stroke-width="1.5" stroke-linejoin="round" />
            @break
        @case('wifi')
            <path d="M4 9.5a13 13 0 0116 0M7 13a8.5 8.5 0 0110 0M10 16.5a4 4 0 014 0" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" />
            <circle cx="12" cy="19.5" r="1.1" fill="currentColor" />
            @break
        @case('droplet')
            <path d="M12 3s6.5 7.2 6.5 11.5a6.5 6.5 0 01-13 0C5.5 10.2 12 3 12 3z" stroke="currentColor" stroke-width="1.6" stroke-linejoin="round" />
            @break
        @case('layers')
            <path d="M12 3l8.5 4.5L12 12 3.5 7.5 12 3z" stroke="currentColor" stroke-width="1.5" stroke-linejoin="round" />
            <path d="M3.5 12L12 16.5 20.5 12M3.5 16.5L12 21l8.5-4.5" stroke="currentColor" stroke-width="1.5" stroke-linejoin="round" />
            @break
        @case('download')
            <path d="M12 4v11m0 0l-4-4m4 4l4-4" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" />
            <path d="M5 19h14" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" />
            @break
        @case('ban')
            <circle cx="12" cy="12" r="9" stroke="currentColor" stroke-width="1.6" />
            <path d="M6 6l12 12" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" />
            @break
        @case('check')
            <path d="M5 13l4 4L19 7" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" />
            @break
        @case('mail')
            <path d="M4 6h16v12H4V6z" stroke="currentColor" stroke-width="1.6" stroke-linejoin="round" />
            <path d="M4 7l8 6 8-6" stroke="currentColor" stroke-width="1.6" stroke-linejoin="round" />
            @break
        @case('lock')
            <rect x="5" y="10" width="14" height="9" rx="2" stroke="currentColor" stroke-width="1.6" />
            <path d="M8 10V7a4 4 0 118 0v3" stroke="currentColor" stroke-width="1.6" />
            @break
        @case('camera')
            <path d="M4 8h3l1.5-2h7L17 8h3a1 1 0 011 1v9a1 1 0 01-1 1H4a1 1 0 01-1-1V9a1 1 0 011-1z" stroke="currentColor" stroke-width="1.6" stroke-linejoin="round" />
            <circle cx="12" cy="13" r="3.2" stroke="currentColor" stroke-width="1.6" />
            @break
        @case('compass')
            {{-- Compás de dibujo/diseño, glifo de la pill "Esbozo Web" del mockup de landing --}}
            <path d="M12 4.2v2.1M9.3 19.8L12 8.4l2.7 11.4" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" />
            <circle cx="12" cy="6.3" r="1.1" fill="currentColor" stroke="none" />
            @break
        @case('login')
            <path d="M15 4h3a1 1 0 011 1v14a1 1 0 01-1 1h-3" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" />
            <path d="M3 12h12M11 8l4 4-4 4" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" />
            @break
        @case('chat')
            <path d="M4 5h16a1 1 0 011 1v9a1 1 0 01-1 1H9l-4 4v-4H4a1 1 0 01-1-1V6a1 1 0 011-1z" stroke="currentColor" stroke-width="1.6" stroke-linejoin="round" />
            @break
        @case('paperclip')
            <path d="M8 12.5l6.5-6.5a3 3 0 114.2 4.2L11 18a5 5 0 01-7-7l7.8-7.8" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" />
            @break
        @case('document')
            <path d="M7 3h7l4 4v13a1 1 0 01-1 1H7a1 1 0 01-1-1V4a1 1 0 011-1z" stroke="currentColor" stroke-width="1.6" stroke-linejoin="round" />
            <path d="M13 3v5h5" stroke="currentColor" stroke-width="1.6" stroke-linejoin="round" />
            @break
        @case('file-pdf')
            {{-- Adjuntos: variante del ícono "document" con la etiqueta del
                 tipo de archivo (brief: mockup de detalle de tarjeta —
                 "debe tener el logo de PDF, Word, Excel..."). --}}
            <path d="M7 3h7l4 4v13a1 1 0 01-1 1H7a1 1 0 01-1-1V4a1 1 0 011-1z" stroke="currentColor" stroke-width="1.6" stroke-linejoin="round" />
            <path d="M13 3v5h5" stroke="currentColor" stroke-width="1.6" stroke-linejoin="round" />
            <text x="12" y="18.5" text-anchor="middle" font-size="6.5" font-weight="700" fill="currentColor" stroke="none">PDF</text>
            @break
        @case('file-word')
            <path d="M7 3h7l4 4v13a1 1 0 01-1 1H7a1 1 0 01-1-1V4a1 1 0 011-1z" stroke="currentColor" stroke-width="1.6" stroke-linejoin="round" />
            <path d="M13 3v5h5" stroke="currentColor" stroke-width="1.6" stroke-linejoin="round" />
            <text x="12" y="18.5" text-anchor="middle" font-size="6.5" font-weight="700" fill="currentColor" stroke="none">DOC</text>
            @break
        @case('file-excel')
            <path d="M7 3h7l4 4v13a1 1 0 01-1 1H7a1 1 0 01-1-1V4a1 1 0 011-1z" stroke="currentColor" stroke-width="1.6" stroke-linejoin="round" />
            <path d="M13 3v5h5" stroke="currentColor" stroke-width="1.6" stroke-linejoin="round" />
            <text x="12" y="18.5" text-anchor="middle" font-size="6.5" font-weight="700" fill="currentColor" stroke="none">XLS</text>
            @break
        @case('eye')
            <path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7-10-7-10-7z" stroke="currentColor" stroke-width="1.6" stroke-linejoin="round" />
            <circle cx="12" cy="12" r="3" stroke="currentColor" stroke-width="1.6" />
            @break
        @case('eye-off')
            <path d="M2 12s3.6-7 10-7c1.6 0 3 .3 4.2.8M22 12s-1.5 2.9-4.4 4.9M9.9 9.9a3 3 0 004.2 4.2" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" />
            <path d="M3 3l18 18" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" />
            @break
        @case('archive')
            <rect x="3" y="4" width="18" height="4" rx="1" stroke="currentColor" stroke-width="1.6" stroke-linejoin="round" />
            <path d="M5 8v10a2 2 0 002 2h10a2 2 0 002-2V8M10 12h4" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" />
            @break
        @case('sparkle')
            {{-- Glifo del Asistente IA (burbuja de acceso rápido en Chat\Widget) --}}
            <path d="M12 3l1.8 5.2L19 10l-5.2 1.8L12 17l-1.8-5.2L5 10l5.2-1.8L12 3z" stroke="currentColor" stroke-width="1.4" stroke-linejoin="round" />
            <path d="M19 15.5l.7 1.8 1.8.7-1.8.7-.7 1.8-.7-1.8-1.8-.7 1.8-.7.7-1.8z" stroke="currentColor" stroke-width="1.1" stroke-linejoin="round" />
            @break
        @case('calculator')
            <rect x="5" y="3" width="14" height="18" rx="2" stroke="currentColor" stroke-width="1.6" stroke-linejoin="round" />
            <path d="M8 7h8" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" />
            <path d="M8 11h.01M12 11h.01M16 11h.01M8 15h.01M12 15h.01M16 15h.01M8 18h.01M12 18h.01M16 18h.01" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" />
            @break
        @case('dots')
            {{-- Menú "..." (más opciones) de tarjetas/columnas del tablero --}}
            <path d="M6 12h.01M12 12h.01M18 12h.01" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" />
            @break
        @case('tag')
            {{-- "Editar o crear etiqueta" en la cara de una tarjeta del tablero --}}
            <path d="M12.6 3H5a1 1 0 00-1 1v7.6a1 1 0 00.3.7l8.8 8.8a1 1 0 001.4 0l6.6-6.6a1 1 0 000-1.4l-8.8-8.8a1 1 0 00-.7-.3z" stroke="currentColor" stroke-width="1.6" stroke-linejoin="round" />
            <circle cx="8.5" cy="8.5" r="1.4" stroke="currentColor" stroke-width="1.6" />
            @break
    @endswitch
</svg>
