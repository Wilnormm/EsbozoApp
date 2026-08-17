{{--
    Full-page Livewire component: NO envolver con <x-app-layout> (ver footgun
    de Fase 3 en .superpowers/sdd/progress.md). El layout se aplica vía
    #[Layout('layouts.app')] en App\Livewire\Facturas\Index.

    ⚠️ Footgun CRÍTICO heredado de Fase 4a/4b (ver
    resources/views/livewire/proyectos/index.blade.php para el comentario
    original): Livewire full-page solo rastrea (wire:id) el HTML que ESTA
    vista devuelve directamente, no el layout completo:

    1. El buscador y "Factura" (además de moneda/Reporte PDF/Cotizador, solo
       en la pestaña Ingresos) viven dentro de <x-page-header>, que a su vez
       vive DENTRO del <div> raíz de abajo — ver
       resources/views/components/page-header.blade.php.
    2. Los bloques @if de los modales (FacturaModal, ExpenseModal, y los dos
       de confirmar eliminación) deben vivir DENTRO del único <div> raíz.

    El modal de factura (FacturaModal) es la parte de más riesgo de esta fase
    (3 secciones + filas de items dinámicas con wire:model.live) — verificado
    visualmente en /browse que agregar/quitar fila y el total en vivo
    reaccionan de verdad en el DOM, no solo en Livewire::test(...)->html().
--}}
<div class="space-y-6">
    <x-page-header title="Finanzas" subtitle="Ingresos, egresos y reportes de Esbozo">
        @if ($tab === 'ingresos')
            <x-slot name="search">
                <div class="relative">
                    <x-icon name="search" class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-gray-400 dark:text-gray-500" />
                    <input
                        type="search"
                        wire:model.live.debounce.400ms="search"
                        placeholder="Buscar facturas..."
                        class="w-full sm:w-72 rounded-full border border-gray-200 bg-gray-50 py-2 pl-9 pr-4 text-sm text-gray-700 placeholder:text-gray-400 focus:border-primary-400 focus:bg-white focus:outline-none focus:ring-2 focus:ring-primary-100 dark:border-gray-600 dark:bg-gray-900 dark:text-gray-100 dark:placeholder:text-gray-500 dark:focus:border-primary-500 dark:focus:bg-gray-900 dark:focus:ring-primary-500/30"
                    >
                </div>
            </x-slot>

            <x-slot name="actions">
                {{-- Toggle de divisa: USD/COP, solo de presentación (los montos
                     se guardan siempre en USD). --}}
                <div class="flex items-center gap-1 rounded-full border border-gray-200 dark:border-gray-700 p-1 text-xs font-semibold">
                    <button type="button" wire:click="usarUsd" class="rounded-full px-3 py-1.5 {{ $moneda === 'USD' ? 'bg-primary-500 text-white' : 'text-gray-500 dark:text-gray-400' }}">USD</button>
                    <button type="button" wire:click="usarCop" class="rounded-full px-3 py-1.5 {{ $moneda === 'COP' ? 'bg-primary-500 text-white' : 'text-gray-500 dark:text-gray-400' }}">COP</button>
                </div>
                <a href="{{ route('facturas.reporte.pdf') }}" class="inline-flex items-center gap-1 rounded-full border border-gray-200 px-3 py-2 text-xs font-semibold text-gray-600 hover:bg-gray-50 dark:border-gray-700 dark:text-gray-300 dark:hover:bg-gray-700/50">
                    <x-icon name="download" class="h-3.5 w-3.5" />
                    Reporte PDF
                </a>
                <button type="button" wire:click="abrirCotizador" class="inline-flex items-center gap-1 rounded-full border border-gray-200 px-3 py-2 text-xs font-semibold text-gray-600 hover:bg-gray-50 dark:border-gray-700 dark:text-gray-300 dark:hover:bg-gray-700/50">
                    <x-icon name="calculator" class="h-3.5 w-3.5" />
                    Cotizador
                </button>
                <button type="button" wire:click="crear" class="inline-flex items-center justify-center gap-2 rounded-full bg-primary-500 px-4 py-2.5 text-sm font-semibold text-white hover:bg-primary-600 transition">
                    <x-icon name="plus" class="h-4 w-4" />
                    Factura
                </button>
            </x-slot>
        @elseif ($tab === 'egresos')
            <x-slot name="actions">
                @if (auth()->user()->role === 'admin')
                    <a href="{{ route('nomina.index') }}" class="inline-flex items-center gap-2 rounded-full border border-gray-200 px-4 py-2.5 text-sm font-semibold text-gray-600 hover:bg-gray-50 dark:border-gray-700 dark:text-gray-300 dark:hover:bg-gray-700/50">
                        <x-icon name="users" class="h-4 w-4" />
                        Nómina
                    </a>
                @endif
                <button type="button" wire:click="crearEgreso" class="inline-flex items-center justify-center gap-2 rounded-full bg-primary-500 px-4 py-2.5 text-sm font-semibold text-white hover:bg-primary-600 transition">
                    <x-icon name="plus" class="h-4 w-4" />
                    Egreso
                </button>
            </x-slot>
        @elseif ($tab === 'clientes_fijos')
            <x-slot name="search">
                <div class="relative">
                    <x-icon name="search" class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-gray-400 dark:text-gray-500" />
                    <input
                        type="search"
                        wire:model.live.debounce.400ms="clientesFijosSearch"
                        placeholder="Buscar..."
                        class="w-full sm:w-72 rounded-full border border-gray-200 bg-gray-50 py-2 pl-9 pr-4 text-sm text-gray-700 placeholder:text-gray-400 focus:border-primary-400 focus:bg-white focus:outline-none focus:ring-2 focus:ring-primary-100 dark:border-gray-600 dark:bg-gray-900 dark:text-gray-100 dark:placeholder:text-gray-500 dark:focus:border-primary-500 dark:focus:bg-gray-900 dark:focus:ring-primary-500"
                    >
                </div>
            </x-slot>

            <x-slot name="actions">
                <a href="{{ route('facturas.clientes-fijos.exportar') }}" class="inline-flex items-center gap-2 rounded-full border border-gray-200 px-4 py-2.5 text-sm font-semibold text-gray-600 hover:bg-gray-50 dark:border-gray-700 dark:text-gray-300 dark:hover:bg-gray-700/50">
                    <x-icon name="download" class="h-4 w-4" />
                    Exportar
                </a>
                <button type="button" wire:click="crearIngresoFijo" class="inline-flex items-center justify-center gap-2 rounded-full bg-primary-500 px-4 py-2.5 text-sm font-semibold text-white hover:bg-primary-600 transition">
                    <x-icon name="plus" class="h-4 w-4" />
                    Añadir ingreso fijo
                </button>
            </x-slot>
        @endif
    </x-page-header>

    {{-- Ingresos / Egresos / Reportes — Reportes es un link a su propia
         página (gráficas Chart.js independientes); Ingresos/Egresos son
         estados del mismo componente ($tab), ver docblock de la clase. --}}
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div class="flex items-center gap-1 rounded-full bg-gray-100 dark:bg-gray-700/50 p-1 text-sm font-semibold w-fit">
            <button type="button" wire:click="verIngresos" class="rounded-full px-4 py-1.5 transition {{ $tab === 'ingresos' ? 'bg-white dark:bg-gray-800 text-gray-900 dark:text-gray-100 shadow-sm' : 'text-gray-500 dark:text-gray-400 hover:text-gray-700 dark:hover:text-gray-200' }}">
                Ingresos
            </button>
            <button type="button" wire:click="verEgresos" class="rounded-full px-4 py-1.5 transition {{ $tab === 'egresos' ? 'bg-white dark:bg-gray-800 text-gray-900 dark:text-gray-100 shadow-sm' : 'text-gray-500 dark:text-gray-400 hover:text-gray-700 dark:hover:text-gray-200' }}">
                Egresos
            </button>
            <button type="button" wire:click="verClientesFijos" class="rounded-full px-4 py-1.5 transition {{ $tab === 'clientes_fijos' ? 'bg-white dark:bg-gray-800 text-gray-900 dark:text-gray-100 shadow-sm' : 'text-gray-500 dark:text-gray-400 hover:text-gray-700 dark:hover:text-gray-200' }}">
                Clientes fijos
            </button>
            <a href="{{ route('reportes.index') }}" class="rounded-full px-4 py-1.5 text-gray-500 dark:text-gray-400 hover:text-gray-700 dark:hover:text-gray-200">
                Balance
            </a>
        </div>

        <button type="button" wire:click="toggleMontosOcultos" class="inline-flex items-center gap-2 rounded-full border border-gray-200 px-4 py-2 text-xs font-semibold text-gray-600 hover:bg-gray-50 dark:border-gray-700 dark:text-gray-300 dark:hover:bg-gray-700/50">
            <x-icon :name="$montosOcultos ? 'eye-off' : 'eye'" class="h-4 w-4" />
            {{ $montosOcultos ? 'Mostrar montos' : 'Ocultar montos' }}
        </button>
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

    @if ($tab === 'ingresos')
    @if ($moneda === 'COP' && ! $tasaCambio)
        <p class="text-xs italic text-gray-400">Aún no hay un tipo de cambio sincronizado — mostrando USD mientras tanto.</p>
    @elseif ($moneda === 'COP')
        <p class="text-xs text-gray-400">Tipo de cambio: 1 USD ≈ {{ number_format((float) $tasaCambio->usd_to_cop, 2) }} COP (actualizado {{ $tasaCambio->created_at->locale('es')->diffForHumans() }}).</p>
    @endif

    {{-- Fila 1: KPIs principales de Ingresos --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5">
        <x-metric-card
            icon="wallet"
            icon-class="bg-red-50 text-red-500 dark:bg-red-500/15 dark:text-red-300"
            :label="$this->ingresosFiltroActivo() ? 'Total facturado (filtrado)' : 'Ingresos totales'"
            :value="$this->mostrarOMascara($this->formatearMonto($ingresosTotales))"
            :hint="'Actualizado '.$ingresosActualizadoHace"
        />
        <x-metric-card
            icon="chart"
            icon-class="bg-emerald-50 text-emerald-500 dark:bg-emerald-500/15 dark:text-emerald-300"
            :label="'Ingresos de '.$this->ingresosMesReferenciaLabel()"
            :value="$this->mostrarOMascara($this->formatearMonto($ingresosDelMes))"
        />
        <x-metric-card
            icon="clock"
            icon-class="bg-amber-50 text-amber-500 dark:bg-amber-500/15 dark:text-amber-300"
            label="Pendiente por cobrar"
            :value="$this->mostrarOMascara($this->formatearMonto($pendientePorCobrar))"
            :hint="$pendienteCount.' '.Str::plural('factura pendiente', $pendienteCount)"
        />
        <x-metric-card
            icon="folder"
            icon-class="bg-purple-50 text-purple-500 dark:bg-purple-500/15 dark:text-purple-300"
            label="Pagadas / Ticket promedio"
            :value="$pagadasCount.' — '.$this->mostrarOMascara($this->formatearMonto($segundaFilaIngresos['promedioPorFactura']))"
            hint="Facturas pagadas / promedio por factura"
        />
    </div>

    {{-- Fila 2: pulso de los últimos 30 días (no reacciona a los filtros de
         abajo — ver App\Livewire\Facturas\Index::ingresosSegundaFila()). --}}
    <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-5 gap-4">
        <div class="bg-white rounded-2xl shadow-sm dark:bg-gray-800 dark:shadow-none dark:ring-1 dark:ring-white/10 p-4">
            <p class="flex items-center gap-1.5 text-xs font-semibold uppercase tracking-wide text-gray-400 dark:text-gray-500">
                <x-icon name="clock" class="h-3.5 w-3.5 text-red-400" />
                Facturas vencidas
            </p>
            <p class="mt-2 text-lg font-bold text-gray-900 dark:text-gray-100">{{ $segundaFilaIngresos['facturasVencidasCount'] }} {{ Str::plural('factura', $segundaFilaIngresos['facturasVencidasCount']) }}</p>
            <p class="text-xs text-gray-400 dark:text-gray-500">{{ $this->mostrarOMascara($this->formatearMonto($segundaFilaIngresos['facturasVencidasMonto'])) }}</p>
        </div>
        <div class="bg-white rounded-2xl shadow-sm dark:bg-gray-800 dark:shadow-none dark:ring-1 dark:ring-white/10 p-4">
            <p class="flex items-center gap-1.5 text-xs font-semibold uppercase tracking-wide text-gray-400 dark:text-gray-500">
                <x-icon name="users" class="h-3.5 w-3.5 text-orange-400" />
                Cliente con mayor facturación
            </p>
            <p class="mt-2 text-lg font-bold text-gray-900 dark:text-gray-100 truncate">{{ $segundaFilaIngresos['clienteTopNombre'] ?? 'Sin datos' }}</p>
            <p class="text-xs text-gray-400 dark:text-gray-500">{{ $this->mostrarOMascara($this->formatearMonto($segundaFilaIngresos['clienteTopMonto'])) }}</p>
        </div>
        <div class="bg-white rounded-2xl shadow-sm dark:bg-gray-800 dark:shadow-none dark:ring-1 dark:ring-white/10 p-4">
            <p class="flex items-center gap-1.5 text-xs font-semibold uppercase tracking-wide text-gray-400 dark:text-gray-500">
                <x-icon name="download" class="h-3.5 w-3.5 text-amber-400" />
                Promedio por factura
            </p>
            <p class="mt-2 text-lg font-bold text-gray-900 dark:text-gray-100">{{ $this->mostrarOMascara($this->formatearMonto($segundaFilaIngresos['promedioPorFactura'])) }}</p>
            <p class="text-xs text-gray-400 dark:text-gray-500">Últimos 30 días</p>
        </div>
        <div class="bg-white rounded-2xl shadow-sm dark:bg-gray-800 dark:shadow-none dark:ring-1 dark:ring-white/10 p-4">
            <p class="flex items-center gap-1.5 text-xs font-semibold uppercase tracking-wide text-gray-400 dark:text-gray-500">
                <x-icon name="chart" class="h-3.5 w-3.5 text-emerald-400" />
                Mejor día de facturación
            </p>
            <p class="mt-2 text-lg font-bold text-gray-900 dark:text-gray-100">{{ $segundaFilaIngresos['mejorDiaFecha']?->format('d M Y') ?? 'Sin datos' }}</p>
            <p class="text-xs text-gray-400 dark:text-gray-500">{{ $this->mostrarOMascara($this->formatearMonto($segundaFilaIngresos['mejorDiaMonto'])) }}</p>
        </div>
        <div class="bg-white rounded-2xl shadow-sm dark:bg-gray-800 dark:shadow-none dark:ring-1 dark:ring-white/10 p-4">
            <p class="flex items-center gap-1.5 text-xs font-semibold uppercase tracking-wide text-gray-400 dark:text-gray-500">
                <x-icon name="refresh" class="h-3.5 w-3.5 text-blue-400" />
                Tasa de cobranza
            </p>
            <p class="mt-2 text-lg font-bold text-gray-900 dark:text-gray-100">{{ number_format($segundaFilaIngresos['tasaCobranza'], 1) }}%</p>
            <p class="text-xs text-gray-400 dark:text-gray-500">Últimos 30 días</p>
        </div>
    </div>

    <div class="bg-white rounded-2xl shadow-sm dark:bg-gray-800 dark:shadow-none dark:ring-1 dark:ring-white/10 p-6 space-y-6">
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 xl:grid-cols-7 gap-4">
            <div>
                <label class="block text-xs font-semibold uppercase tracking-wide text-gray-400 dark:text-gray-500">Estado</label>
                <select wire:model.live="estado" class="mt-1.5 w-full rounded-xl border-gray-200 text-sm focus:border-primary-400 focus:ring-primary-200 dark:bg-gray-900 dark:border-gray-600 dark:text-gray-100 dark:placeholder:text-gray-500 dark:focus:border-primary-500 dark:focus:ring-primary-500">
                    <option value="">Cualquier estado</option>
                    @foreach ($this->estadosDisponibles() as $value => $label)
                        <option value="{{ $value }}">{{ $label }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="block text-xs font-semibold uppercase tracking-wide text-gray-400 dark:text-gray-500">Cliente</label>
                <select wire:model.live="clienteId" class="mt-1.5 w-full rounded-xl border-gray-200 text-sm focus:border-primary-400 focus:ring-primary-200 dark:bg-gray-900 dark:border-gray-600 dark:text-gray-100 dark:placeholder:text-gray-500 dark:focus:border-primary-500 dark:focus:ring-primary-500">
                    <option value="">Todos los clientes</option>
                    @foreach ($this->clientesDisponibles() as $cliente)
                        <option value="{{ $cliente->id }}">{{ $cliente->name }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="block text-xs font-semibold uppercase tracking-wide text-gray-400 dark:text-gray-500">Fecha</label>
                <div class="mt-1.5 flex items-center gap-2">
                    <input type="date" wire:model.live="fechaDesde" aria-label="Fecha desde" class="w-full rounded-xl border-gray-200 text-sm focus:border-primary-400 focus:ring-primary-200 dark:bg-gray-900 dark:border-gray-600 dark:text-gray-100 dark:placeholder:text-gray-500 dark:focus:border-primary-500 dark:focus:ring-primary-500">
                    <span class="text-gray-400 dark:text-gray-500">–</span>
                    <input type="date" wire:model.live="fechaHasta" aria-label="Fecha hasta" class="w-full rounded-xl border-gray-200 text-sm focus:border-primary-400 focus:ring-primary-200 dark:bg-gray-900 dark:border-gray-600 dark:text-gray-100 dark:placeholder:text-gray-500 dark:focus:border-primary-500 dark:focus:ring-primary-500">
                </div>
            </div>

            <div>
                <label class="block text-xs font-semibold uppercase tracking-wide text-gray-400 dark:text-gray-500">Ordenar por</label>
                <select wire:model.live="orden" class="mt-1.5 w-full rounded-xl border-gray-200 text-sm focus:border-primary-400 focus:ring-primary-200 dark:bg-gray-900 dark:border-gray-600 dark:text-gray-100 dark:placeholder:text-gray-500 dark:focus:border-primary-500 dark:focus:ring-primary-500">
                    <option value="id">Factura ID</option>
                    <option value="cliente">Cliente</option>
                    <option value="fecha">Fecha</option>
                    <option value="estado">Estado</option>
                    <option value="monto">Monto</option>
                </select>
            </div>

            <div>
                <label class="block text-xs font-semibold uppercase tracking-wide text-gray-400 dark:text-gray-500">Año</label>
                <select wire:model.live="anioFiltro" class="mt-1.5 w-full rounded-xl border-gray-200 text-sm focus:border-primary-400 focus:ring-primary-200 dark:bg-gray-900 dark:border-gray-600 dark:text-gray-100 dark:placeholder:text-gray-500 dark:focus:border-primary-500 dark:focus:ring-primary-500">
                    <option value="">Todos los años</option>
                    @foreach ($this->aniosDisponibles() as $anio)
                        <option value="{{ $anio }}">{{ $anio }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="block text-xs font-semibold uppercase tracking-wide text-gray-400 dark:text-gray-500">Mes</label>
                <select wire:model.live="mesFiltro" class="mt-1.5 w-full rounded-xl border-gray-200 text-sm focus:border-primary-400 focus:ring-primary-200 dark:bg-gray-900 dark:border-gray-600 dark:text-gray-100 dark:placeholder:text-gray-500 dark:focus:border-primary-500 dark:focus:ring-primary-500">
                    <option value="">Todos los meses</option>
                    @foreach ($this->mesesDisponibles() as $numero => $nombre)
                        <option value="{{ $numero }}">{{ $nombre }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="block text-xs font-semibold uppercase tracking-wide text-gray-400 dark:text-gray-500">Moneda</label>
                <select wire:model.live="monedaFiltro" class="mt-1.5 w-full rounded-xl border-gray-200 text-sm focus:border-primary-400 focus:ring-primary-200 dark:bg-gray-900 dark:border-gray-600 dark:text-gray-100 dark:placeholder:text-gray-500 dark:focus:border-primary-500 dark:focus:ring-primary-500">
                    <option value="">Todas las monedas</option>
                    @foreach ($this->monedasDisponibles() as $value => $label)
                        <option value="{{ $value }}">{{ $label }}</option>
                    @endforeach
                </select>
            </div>
        </div>

        <div>
            <button type="button" wire:click="limpiarFiltros" class="inline-flex items-center gap-2 rounded-full border border-gray-200 px-4 py-2 text-sm font-semibold text-gray-600 hover:bg-gray-50 dark:border-gray-700 dark:text-gray-300 dark:hover:bg-gray-700/50">
                <x-icon name="x" class="h-4 w-4" />
                Limpiar filtros
            </button>
        </div>

        <div class="-mx-6 overflow-x-auto">
            <table class="min-w-full text-sm">
                <thead>
                    <tr class="text-left text-xs font-semibold uppercase tracking-wide text-gray-400 dark:text-gray-500 border-b border-gray-100 dark:border-gray-700">
                        <th class="px-6 py-3">Factura ID</th>
                        <th class="px-6 py-3">Cliente</th>
                        <th class="px-6 py-3">Fecha</th>
                        <th class="px-6 py-3">Estado</th>
                        <th class="px-6 py-3">Monto</th>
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
                    @forelse ($invoices as $invoice)
                        @php
                            $initials = collect(explode(' ', trim($invoice->client_name)))
                                ->filter()
                                ->map(fn ($word) => mb_strtoupper(mb_substr($word, 0, 1)))
                                ->take(2)
                                ->implode('');
                            $avatarColor = $avatarPalette[$invoice->id % count($avatarPalette)];
                        @endphp
                        <tr wire:key="invoice-row-{{ $invoice->id }}">
                            <td class="px-6 py-4 font-semibold text-gray-900 dark:text-gray-100">#{{ $invoice->code }}</td>
                            <td class="px-6 py-4">
                                <div class="flex items-center gap-3">
                                    @if ($invoice->client?->photo_path)
                                        <img src="{{ \Illuminate\Support\Facades\Storage::url($invoice->client->photo_path) }}" alt="{{ $invoice->client_name }}" class="h-8 w-8 shrink-0 rounded-full object-cover">
                                    @else
                                        <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full text-xs font-semibold {{ $avatarColor }}">{{ $initials }}</span>
                                    @endif
                                    <span class="text-gray-700 dark:text-gray-200">{{ $invoice->client_name }}</span>
                                </div>
                            </td>
                            <td class="px-6 py-4 text-gray-500 dark:text-gray-400">{{ $invoice->issue_date->format('d M Y') }}</td>
                            <td class="px-6 py-4"><x-badge :status="$invoice->status" /></td>
                            <td class="px-6 py-4 font-semibold text-gray-900 dark:text-gray-100">{{ $this->mostrarOMascara($this->formatearMonto((float) $invoice->total)) }}</td>
                            <td class="px-6 py-4">
                                <div class="flex items-center justify-end gap-1">
                                    @if ($invoice->status === 'borrador')
                                        <button
                                            type="button"
                                            wire:click="emitirBorrador({{ $invoice->id }})"
                                            wire:confirm="¿Emitir la factura #{{ $invoice->code }}? Revísala antes de emitirla."
                                            class="rounded-lg p-1.5 text-gray-400 hover:bg-violet-50 hover:text-violet-600 dark:hover:bg-violet-500/15 dark:hover:text-violet-400"
                                            aria-label="Emitir factura"
                                        >
                                            <x-icon name="arrow-up" class="h-4 w-4" />
                                        </button>
                                    @endif
                                    @if (in_array($invoice->status, ['pendiente', 'vencida', 'en_progreso'], true))
                                        <button
                                            type="button"
                                            wire:click="marcarPagada({{ $invoice->id }})"
                                            wire:confirm="¿Marcar la factura #{{ $invoice->code }} como pagada?"
                                            class="rounded-lg p-1.5 text-gray-400 hover:bg-emerald-50 hover:text-emerald-600 dark:hover:bg-emerald-500/15 dark:hover:text-emerald-400"
                                            aria-label="Marcar factura como pagada"
                                        >
                                            <x-icon name="check" class="h-4 w-4" />
                                        </button>
                                    @endif
                                    <a href="{{ route('facturas.pdf', $invoice) }}" class="rounded-lg p-1.5 text-gray-400 hover:bg-gray-50 hover:text-gray-700 dark:hover:bg-gray-700/50 dark:hover:text-gray-200" aria-label="Descargar PDF">
                                        <x-icon name="download" class="h-4 w-4" />
                                    </a>
                                    <button type="button" wire:click="editar({{ $invoice->id }})" class="rounded-lg p-1.5 text-gray-400 hover:bg-gray-50 hover:text-gray-700 dark:hover:bg-gray-700/50 dark:hover:text-gray-200" aria-label="Editar factura">
                                        <x-icon name="pencil" class="h-4 w-4" />
                                    </button>
                                    @if ($invoice->status !== 'anulada')
                                        <button
                                            type="button"
                                            wire:click="confirmarAnular({{ $invoice->id }})"
                                            class="rounded-lg p-1.5 text-gray-400 hover:bg-amber-50 hover:text-amber-600 dark:hover:bg-amber-500/15 dark:hover:text-amber-400"
                                            aria-label="Anular factura"
                                        >
                                            <x-icon name="ban" class="h-4 w-4" />
                                        </button>
                                    @endif
                                    <button type="button" wire:click="confirmarEliminar({{ $invoice->id }})" class="rounded-lg p-1.5 text-gray-400 hover:bg-red-50 hover:text-red-600 dark:hover:bg-red-500/15 dark:hover:text-red-400" aria-label="Eliminar factura">
                                        <x-icon name="trash" class="h-4 w-4" />
                                    </button>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-6 py-10 text-center text-sm text-gray-500 dark:text-gray-400">
                                No se encontraron facturas con estos filtros.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($invoices->total() > 0)
            @php
                $current = $invoices->currentPage();
                $last = $invoices->lastPage();
                $window = collect(range(max(1, $current - 2), min($last, $current + 2)));
            @endphp
            <div class="flex flex-col sm:flex-row items-center justify-between gap-3 border-t border-gray-100 dark:border-gray-700 pt-4">
                <p class="text-sm text-gray-500 dark:text-gray-400">Mostrando {{ $invoices->count() }} de {{ $invoices->total() }} facturas</p>

                <div class="flex items-center gap-1">
                    <button
                        type="button"
                        wire:click="previousPage"
                        @if ($invoices->onFirstPage()) disabled @endif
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
                        @if (! $invoices->hasMorePages()) disabled @endif
                        class="rounded-full p-2 text-gray-400 hover:bg-gray-50 disabled:opacity-40 disabled:hover:bg-transparent dark:hover:bg-gray-700/50 dark:disabled:hover:bg-transparent"
                        aria-label="Página siguiente"
                    >
                        <x-icon name="chevron-right" class="h-4 w-4" />
                    </button>
                </div>
            </div>
        @endif
    </div>
    @endif{{-- fin @if ($tab === 'ingresos') --}}

    @if ($tab === 'egresos')
    {{-- Fila de KPIs de Egresos — 7 para admin (incluye Nómina y Gastos fijos
         de Esbozo), 5 para un empleado (ambas siguen siendo admin-only,
         Fase 3: exponen salarios/overhead de la agencia). --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-{{ auth()->user()->role === 'admin' ? '7' : '5' }} gap-5">
        <x-metric-card
            icon="wallet"
            icon-class="bg-red-50 text-red-500 dark:bg-red-500/15 dark:text-red-300"
            :label="'Egresos de '.$this->egresosMesReferenciaLabel()"
            :value="$this->mostrarOMascara('$'.number_format($egresosDelMes, 2))"
        />
        @if (auth()->user()->role === 'admin')
            <x-metric-card
                icon="users"
                icon-class="bg-purple-50 text-purple-500 dark:bg-purple-500/15 dark:text-purple-300"
                label="Nómina pagada/estimada"
                :value="$this->mostrarOMascara('$'.number_format($nominaMensualEstimada, 2))"
                :hint="'vs '.$this->egresosMesReferenciaLabel().': '.$this->mostrarOMascara('$'.number_format($nominaPagadaEsteMes, 2))"
            />
            <x-metric-card
                icon="layers"
                icon-class="bg-indigo-50 text-indigo-500 dark:bg-indigo-500/15 dark:text-indigo-300"
                label="Gastos fijos de Esbozo"
                :value="$this->mostrarOMascara('$'.number_format($gastosFijosEsbozoMensual, 2))"
                hint="Internet + Luz + Oficina, por mes"
            />
        @endif
        <x-metric-card
            icon="chart"
            icon-class="bg-blue-50 text-blue-500 dark:bg-blue-500/15 dark:text-blue-300"
            label="Gastos operativos"
            :value="$this->mostrarOMascara('$'.number_format($segundaFilaEgresos['gastosOperativos'], 2))"
        />
        <x-metric-card
            icon="clock"
            icon-class="bg-amber-50 text-amber-500 dark:bg-amber-500/15 dark:text-amber-300"
            label="Promedio diario"
            :value="$this->mostrarOMascara('$'.number_format($segundaFilaEgresos['promedioDiario'], 2))"
        />
        <x-metric-card
            icon="chart"
            icon-class="bg-emerald-50 text-emerald-500 dark:bg-emerald-500/15 dark:text-emerald-300"
            label="Proyección fin de mes"
            :value="$this->mostrarOMascara('$'.number_format($segundaFilaEgresos['proyeccionFinDeMes'], 2))"
        />
        <x-metric-card
            icon="refresh"
            icon-class="{{ $segundaFilaEgresos['variacionVsMesAnterior'] > 0 ? 'bg-red-50 text-red-500 dark:bg-red-500/15 dark:text-red-300' : 'bg-emerald-50 text-emerald-500 dark:bg-emerald-500/15 dark:text-emerald-300' }}"
            label="Variación vs mes anterior"
            :value="($segundaFilaEgresos['variacionVsMesAnterior'] >= 0 ? '+' : '').number_format($segundaFilaEgresos['variacionVsMesAnterior'], 1).'%'"
        />
    </div>

    {{-- Gráficas (Chart.js, mismo patrón que resources/views/livewire/reportes/index.blade.php) --}}
    <div class="grid grid-cols-1 lg:grid-cols-4 gap-6">
        <div class="lg:col-span-2 bg-white rounded-2xl shadow-sm dark:bg-gray-800 dark:shadow-none dark:ring-1 dark:ring-white/10 p-6">
            <h3 class="text-sm font-bold text-gray-900 dark:text-gray-100">Tendencia de egresos (últimos 6 meses)</h3>
            <div
                wire:ignore
                class="mt-4 h-56"
                x-data="{
                    init() {
                        Chart.getChart(this.$refs.canvas)?.destroy();
                        const theme = window.esbozoChartTheme();
                        new Chart(this.$refs.canvas, {
                            type: 'bar',
                            data: {
                                labels: @js($segundaFilaEgresos['tendencia']['labels']),
                                datasets: [{
                                    label: 'Egresos',
                                    data: @js($segundaFilaEgresos['tendencia']['values']),
                                    backgroundColor: '#FD4F3F',
                                    borderRadius: 6,
                                    maxBarThickness: 28,
                                }],
                            },
                            options: {
                                responsive: true,
                                maintainAspectRatio: false,
                                plugins: { legend: { display: false } },
                                scales: {
                                    x: { ticks: { color: theme.ticks }, grid: { color: theme.grid } },
                                    y: { beginAtZero: true, ticks: { callback: (v) => '$' + v, color: theme.ticks }, grid: { color: theme.grid } },
                                },
                            },
                        });
                    },
                }"
                x-init="init()"
                @theme-changed.window="init()"
            >
                <canvas x-ref="canvas"></canvas>
            </div>
        </div>

        <div class="bg-white rounded-2xl shadow-sm dark:bg-gray-800 dark:shadow-none dark:ring-1 dark:ring-white/10 p-6">
            <h3 class="text-sm font-bold text-gray-900 dark:text-gray-100">Gasto por categoría</h3>
            <p class="text-xs text-gray-400 dark:text-gray-500">{{ $this->egresosMesReferenciaLabel() }}</p>
            <div
                wire:ignore
                class="mt-4 h-48"
                x-data="{
                    init() {
                        Chart.getChart(this.$refs.canvas)?.destroy();
                        const theme = window.esbozoChartTheme();
                        new Chart(this.$refs.canvas, {
                            type: 'doughnut',
                            data: {
                                labels: @js($segundaFilaEgresos['categorias']['labels']),
                                datasets: [{
                                    data: @js($segundaFilaEgresos['categorias']['values']),
                                    backgroundColor: ['#FD4F3F', '#AC362B', '#F59E0B', '#8B5CF6', '#3B82F6', '#9CA3AF'],
                                    borderWidth: 0,
                                }],
                            },
                            options: {
                                responsive: true,
                                maintainAspectRatio: false,
                                plugins: { legend: { display: false } },
                            },
                        });
                    },
                }"
                x-init="init()"
                @theme-changed.window="init()"
            >
                <canvas x-ref="canvas"></canvas>
            </div>
            <p class="mt-3 text-center text-xs font-semibold uppercase tracking-wide text-gray-400 dark:text-gray-500">Total</p>
            <p class="text-center text-lg font-bold text-gray-900 dark:text-gray-100">{{ $this->mostrarOMascara('$'.number_format($egresosDelMes, 2)) }}</p>
        </div>

        <div class="bg-white rounded-2xl shadow-sm dark:bg-gray-800 dark:shadow-none dark:ring-1 dark:ring-white/10 p-6">
            <h3 class="text-sm font-bold text-gray-900 dark:text-gray-100">Top categorías</h3>
            <p class="text-xs text-gray-400 dark:text-gray-500">{{ $this->egresosMesReferenciaLabel() }}</p>
            <div class="mt-4 space-y-3">
                @forelse (array_slice($segundaFilaEgresos['categorias']['labels'], 0, 5) as $i => $etiqueta)
                    <div class="flex items-center justify-between gap-2 text-sm">
                        <span class="flex items-center gap-2 min-w-0">
                            <span class="flex h-5 w-5 shrink-0 items-center justify-center rounded-full bg-gray-100 dark:bg-gray-700 text-[11px] font-bold text-gray-500 dark:text-gray-300">{{ $i + 1 }}</span>
                            <span class="truncate text-gray-700 dark:text-gray-200">{{ $etiqueta }}</span>
                        </span>
                        <span class="shrink-0 text-right">
                            <span class="font-semibold text-gray-900 dark:text-gray-100">{{ $this->mostrarOMascara('$'.number_format($segundaFilaEgresos['categorias']['values'][$i], 2)) }}</span>
                            <span class="ml-1 text-xs text-gray-400 dark:text-gray-500">{{ $segundaFilaEgresos['categorias']['percentages'][$i] }}%</span>
                        </span>
                    </div>
                @empty
                    <p class="text-xs text-gray-400 dark:text-gray-500">Sin egresos en {{ $this->egresosMesReferenciaLabel() }}.</p>
                @endforelse
            </div>
        </div>

        {{-- lg:col-span-4: la fila de arriba ya suma 2+1+1=4 columnas, así
             que esta tarjeta cae sola en su propia fila — a ancho completo
             en vez de ocupar solo 1/4 y dejar 3/4 de espacio vacío al lado
             (mismo criterio pedido para los filtros: nunca dejar huecos). --}}
        <div class="lg:col-span-4 bg-white rounded-2xl shadow-sm dark:bg-gray-800 dark:shadow-none dark:ring-1 dark:ring-white/10 p-6">
            <div class="flex flex-col sm:flex-row sm:items-center gap-6">
                <div class="sm:w-48 shrink-0">
                    <h3 class="text-sm font-bold text-gray-900 dark:text-gray-100">Fijos vs Variables</h3>
                    <p class="text-xs text-gray-400 dark:text-gray-500">{{ $this->egresosMesReferenciaLabel() }}</p>
                </div>

                <div class="flex-1 flex h-3 overflow-hidden rounded-full bg-gray-100 dark:bg-gray-700">
                    <div class="bg-primary-500" style="width: {{ $segundaFilaEgresos['fijosPct'] }}%"></div>
                    <div class="bg-gray-300 dark:bg-gray-500" style="width: {{ $segundaFilaEgresos['variablesPct'] }}%"></div>
                </div>

                <div class="flex items-center gap-6 text-sm shrink-0">
                    <span class="flex items-center gap-2">
                        <span class="h-2.5 w-2.5 rounded-full bg-primary-500"></span>
                        <span class="text-gray-600 dark:text-gray-300">Fijos</span>
                        <span class="font-semibold text-gray-900 dark:text-gray-100">{{ $this->mostrarOMascara('$'.number_format($segundaFilaEgresos['fijos'], 2)) }}</span>
                    </span>
                    <span class="flex items-center gap-2">
                        <span class="h-2.5 w-2.5 rounded-full bg-gray-300 dark:bg-gray-500"></span>
                        <span class="text-gray-600 dark:text-gray-300">Variables</span>
                        <span class="font-semibold text-gray-900 dark:text-gray-100">{{ $this->mostrarOMascara('$'.number_format($segundaFilaEgresos['variables'], 2)) }}</span>
                    </span>
                    <span class="flex items-center gap-2 border-l border-gray-100 dark:border-gray-700 pl-6">
                        <span class="text-gray-500 dark:text-gray-400">Total</span>
                        <span class="font-bold text-gray-900 dark:text-gray-100">{{ $this->mostrarOMascara('$'.number_format($egresosDelMes, 2)) }}</span>
                    </span>
                </div>
            </div>
        </div>
    </div>

    @if (auth()->user()->role === 'admin' && $gastosFijosEsbozo)
        {{-- Sección "Gastos fijos de Esbozo" (brief: "crea una sección de
             gastos fijos que paga Esbozo") — desglose de Internet/Luz/Oficina
             (App\Models\OverheadExpense), mismo overhead que alimenta el
             costo por hora/día en la Calculadora y el Cotizador. Se edita
             solo desde la Calculadora (fuente única de este dato, brief
             original la definió ahí) — este bloque es de solo lectura, con
             un link directo para no duplicar el form de edición aquí. --}}
        <div class="bg-white rounded-2xl shadow-sm dark:bg-gray-800 dark:shadow-none dark:ring-1 dark:ring-white/10 p-6">
            <div class="flex items-center justify-between">
                <div>
                    <h3 class="flex items-center gap-2 text-sm font-bold text-gray-900 dark:text-gray-100">
                        <x-icon name="layers" class="h-4 w-4 text-gray-400" />
                        Gastos fijos de Esbozo
                    </h3>
                    <p class="mt-1 text-xs text-gray-400 dark:text-gray-500">Overhead mensual de operar la agencia — Internet, Luz y Oficina.</p>
                </div>
                <a href="{{ route('calculadora.index') }}" class="inline-flex items-center gap-1 rounded-full border border-gray-200 px-3 py-1.5 text-xs font-semibold text-gray-600 hover:bg-gray-50 dark:border-gray-700 dark:text-gray-300 dark:hover:bg-gray-700/50">
                    <x-icon name="pencil" class="h-3.5 w-3.5" />
                    Editar en Calculadora
                </a>
            </div>

            <div class="mt-4 grid grid-cols-1 sm:grid-cols-3 gap-3">
                <div class="flex items-center gap-3 rounded-xl bg-gray-50 dark:bg-gray-900/40 px-4 py-3">
                    <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-blue-50 text-blue-500 dark:bg-blue-500/15 dark:text-blue-300">
                        <x-icon name="wifi" class="h-4 w-4" />
                    </span>
                    <div class="min-w-0">
                        <p class="text-xs text-gray-500 dark:text-gray-400">Internet</p>
                        <p class="font-semibold text-gray-900 dark:text-gray-100">{{ $this->mostrarOMascara('$'.number_format($gastosFijosEsbozo['internet'], 2)) }}</p>
                    </div>
                </div>
                <div class="flex items-center gap-3 rounded-xl bg-gray-50 dark:bg-gray-900/40 px-4 py-3">
                    <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-amber-50 text-amber-500 dark:bg-amber-500/15 dark:text-amber-300">
                        <x-icon name="bolt" class="h-4 w-4" />
                    </span>
                    <div class="min-w-0">
                        <p class="text-xs text-gray-500 dark:text-gray-400">Luz</p>
                        <p class="font-semibold text-gray-900 dark:text-gray-100">{{ $this->mostrarOMascara('$'.number_format($gastosFijosEsbozo['luz'], 2)) }}</p>
                    </div>
                </div>
                <div class="flex items-center gap-3 rounded-xl bg-gray-50 dark:bg-gray-900/40 px-4 py-3">
                    <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-purple-50 text-purple-500 dark:bg-purple-500/15 dark:text-purple-300">
                        <x-icon name="folder" class="h-4 w-4" />
                    </span>
                    <div class="min-w-0">
                        <p class="text-xs text-gray-500 dark:text-gray-400">Oficina</p>
                        <p class="font-semibold text-gray-900 dark:text-gray-100">{{ $this->mostrarOMascara('$'.number_format($gastosFijosEsbozo['oficina'], 2)) }}</p>
                    </div>
                </div>
            </div>

            <div class="mt-4 flex items-center justify-between border-t border-gray-100 dark:border-gray-700 pt-3">
                <span class="text-sm text-gray-500 dark:text-gray-400">Total mensual:</span>
                <span class="text-sm font-bold text-gray-900 dark:text-gray-100">{{ $this->mostrarOMascara('$'.number_format($gastosFijosEsbozo['total'], 2)) }}</span>
            </div>
        </div>
    @endif

    {{-- Filtros de la tabla histórica (brief: mockup de Egresos —
         categoría/proveedor/forma de pago + año/mes/estado ya existentes). --}}
    <div class="bg-white rounded-2xl shadow-sm dark:bg-gray-800 dark:shadow-none dark:ring-1 dark:ring-white/10 p-6">
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-6 gap-4">
            <div>
                <label class="block text-xs font-semibold uppercase tracking-wide text-gray-400 dark:text-gray-500">Año</label>
                <select wire:model.live="egresoAnioFiltro" class="mt-1.5 w-full rounded-xl border-gray-200 text-sm focus:border-primary-400 focus:ring-primary-200 dark:bg-gray-900 dark:border-gray-600 dark:text-gray-100 dark:placeholder:text-gray-500 dark:focus:border-primary-500 dark:focus:ring-primary-500">
                    <option value="">Todos los años</option>
                    @foreach ($this->aniosDisponibles() as $anio)
                        <option value="{{ $anio }}">{{ $anio }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="block text-xs font-semibold uppercase tracking-wide text-gray-400 dark:text-gray-500">Mes</label>
                <select wire:model.live="egresoMesFiltro" class="mt-1.5 w-full rounded-xl border-gray-200 text-sm focus:border-primary-400 focus:ring-primary-200 dark:bg-gray-900 dark:border-gray-600 dark:text-gray-100 dark:placeholder:text-gray-500 dark:focus:border-primary-500 dark:focus:ring-primary-500">
                    <option value="">Todos los meses</option>
                    @foreach ($this->mesesDisponibles() as $numero => $nombre)
                        <option value="{{ $numero }}">{{ $nombre }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="block text-xs font-semibold uppercase tracking-wide text-gray-400 dark:text-gray-500">Categoría</label>
                <select wire:model.live="egresoCategoriaFiltro" class="mt-1.5 w-full rounded-xl border-gray-200 text-sm focus:border-primary-400 focus:ring-primary-200 dark:bg-gray-900 dark:border-gray-600 dark:text-gray-100 dark:focus:border-primary-500 dark:focus:ring-primary-500">
                    <option value="">Todas las categorías</option>
                    @foreach ($this->categoriasEgresoDisponibles() as $value => $label)
                        <option value="{{ $value }}">{{ $label }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="block text-xs font-semibold uppercase tracking-wide text-gray-400 dark:text-gray-500">Responsable / Proveedor</label>
                <input type="text" wire:model.live.debounce.400ms="egresoProveedorFiltro" placeholder="Buscar proveedor..." class="mt-1.5 w-full rounded-xl border-gray-200 text-sm focus:border-primary-400 focus:ring-primary-200 dark:bg-gray-900 dark:border-gray-600 dark:text-gray-100 dark:placeholder:text-gray-500 dark:focus:border-primary-500 dark:focus:ring-primary-500">
            </div>

            <div>
                <label class="block text-xs font-semibold uppercase tracking-wide text-gray-400 dark:text-gray-500">Forma de pago</label>
                <select wire:model.live="egresoMetodoFiltro" class="mt-1.5 w-full rounded-xl border-gray-200 text-sm focus:border-primary-400 focus:ring-primary-200 dark:bg-gray-900 dark:border-gray-600 dark:text-gray-100 dark:focus:border-primary-500 dark:focus:ring-primary-500">
                    <option value="">Todas</option>
                    @foreach ($this->metodosPagoEgresoDisponibles() as $value => $label)
                        <option value="{{ $value }}">{{ $label }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="block text-xs font-semibold uppercase tracking-wide text-gray-400 dark:text-gray-500">Estado</label>
                <select wire:model.live="egresoEstadoFiltro" class="mt-1.5 w-full rounded-xl border-gray-200 text-sm focus:border-primary-400 focus:ring-primary-200 dark:bg-gray-900 dark:border-gray-600 dark:text-gray-100 dark:focus:border-primary-500 dark:focus:ring-primary-500">
                    <option value="">Todos</option>
                    @foreach ($this->estadosEgresoDisponibles() as $value => $label)
                        <option value="{{ $value }}">{{ $label }}</option>
                    @endforeach
                </select>
            </div>
        </div>

        <div class="mt-4">
            <button type="button" wire:click="limpiarFiltrosEgresos" class="inline-flex items-center gap-2 rounded-full border border-gray-200 px-4 py-2 text-sm font-semibold text-gray-600 hover:bg-gray-50 dark:border-gray-700 dark:text-gray-300 dark:hover:bg-gray-700/50">
                <x-icon name="x" class="h-4 w-4" />
                Limpiar filtros
            </button>
        </div>
    </div>

    {{--
        Histórico completo de egresos (todos los meses, no solo el actual —
        ver App\Livewire\Facturas\Index::render()). Paginación con nombre
        propio (`egresosPage`) para no chocar con la de la tabla de facturas.
    --}}
    <div class="bg-white rounded-2xl shadow-sm dark:bg-gray-800 dark:shadow-none dark:ring-1 dark:ring-white/10 overflow-hidden">
        <div class="px-6 py-4 border-b border-gray-100 dark:border-gray-700 flex items-center justify-between">
            <h3 class="text-sm font-bold text-gray-900 dark:text-gray-100">Histórico de egresos</h3>
            <span class="text-xs text-gray-400 dark:text-gray-500">Gastos totales (histórico): {{ $this->mostrarOMascara('$'.number_format($egresosTotales, 2)) }}</span>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead>
                    <tr class="text-left text-xs font-semibold uppercase tracking-wide text-gray-400 dark:text-gray-500">
                        <th class="px-6 py-3">Concepto</th>
                        <th class="px-6 py-3">Categoría</th>
                        <th class="px-6 py-3">Fecha</th>
                        <th class="px-6 py-3">Responsable / Proveedor</th>
                        <th class="px-6 py-3">Método</th>
                        <th class="px-6 py-3">Monto</th>
                        <th class="px-6 py-3">Estado</th>
                        <th class="px-6 py-3 text-right">Acciones</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-50 dark:divide-gray-700">
                    @forelse ($expenses as $expense)
                        <tr wire:key="expense-historico-{{ $expense->id }}">
                            <td class="px-6 py-3 text-gray-700 dark:text-gray-200">{{ $expense->concept }}</td>
                            <td class="px-6 py-3"><x-badge :status="$expense->category" /></td>
                            <td class="px-6 py-3 text-gray-500 dark:text-gray-400">{{ $expense->date->format('d M Y') }}</td>
                            <td class="px-6 py-3 text-gray-500 dark:text-gray-400">{{ $expense->provider ?? '—' }}</td>
                            <td class="px-6 py-3 text-gray-500 dark:text-gray-400">{{ $this->metodosPagoEgresoDisponibles()[$expense->payment_method] ?? $expense->payment_method }}</td>
                            <td class="px-6 py-3 font-semibold text-gray-900 dark:text-gray-100">{{ $this->mostrarOMascara('$'.number_format((float) $expense->amount, 2)) }}</td>
                            <td class="px-6 py-3"><x-badge :status="$expense->status" /></td>
                            <td class="px-6 py-3">
                                <div class="flex items-center justify-end gap-2">
                                    <button type="button" wire:click="editarEgreso({{ $expense->id }})" class="text-gray-400 hover:text-gray-700 dark:hover:text-gray-200" aria-label="Editar egreso">
                                        <x-icon name="pencil" class="h-4 w-4" />
                                    </button>
                                    <button type="button" wire:click="confirmarEliminarEgreso({{ $expense->id }})" class="text-gray-400 hover:text-red-600 dark:hover:text-red-400" aria-label="Eliminar egreso">
                                        <x-icon name="trash" class="h-4 w-4" />
                                    </button>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="px-6 py-8 text-center text-sm text-gray-400">No se encontraron egresos con estos filtros.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($expenses->hasPages())
            <div class="px-6 py-4 border-t border-gray-100 dark:border-gray-700">
                {{ $expenses->links() }}
            </div>
        @endif
    </div>

    {{-- Resumen combinado Egresos + Nómina (brief: "sumar egresos y nóminas
         en un apartado diferente dentro de egresos y que se pueda filtrar
         por mes e histórico") — admin-only porque incluye cifras de nómina. --}}
    @if (auth()->user()->role === 'admin')
        <div class="bg-white rounded-2xl shadow-sm dark:bg-gray-800 dark:shadow-none dark:ring-1 dark:ring-white/10 p-6">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <p class="text-xs font-bold uppercase tracking-wide text-primary-500">Total combinado: Egresos + Nómina</p>
                <div class="flex items-center gap-1 rounded-full border border-gray-200 dark:border-gray-700 p-1 text-xs font-semibold">
                    <button type="button" wire:click="verResumenGastosMes" class="rounded-full px-3 py-1.5 {{ $resumenGastosPeriodo === 'mes' ? 'bg-primary-500 text-white' : 'text-gray-500 dark:text-gray-400' }}">
                        {{ $this->egresosMesReferenciaLabel() }}
                    </button>
                    <button type="button" wire:click="verResumenGastosHistorico" class="rounded-full px-3 py-1.5 {{ $resumenGastosPeriodo === 'historico' ? 'bg-primary-500 text-white' : 'text-gray-500 dark:text-gray-400' }}">
                        Histórico
                    </button>
                </div>
            </div>
            <p class="mt-3 text-3xl font-bold text-gray-900 dark:text-gray-100">{{ $this->mostrarOMascara('$'.number_format($totalCombinadoGastos, 2)) }}</p>
            <p class="mt-1 text-xs text-gray-400 dark:text-gray-500">
                Suma de gastos operativos y nómina pagada
                {{ $resumenGastosPeriodo === 'historico' ? 'de todo el histórico.' : 'en '.$this->egresosMesReferenciaLabel().'.' }}
            </p>
        </div>
    @endif
    @endif{{-- fin @if ($tab === 'egresos') --}}

    @if ($tab === 'clientes_fijos')
    @php
        $cf = $clientesFijosStats;
        $aporteLabel = 'Aporte de '.explode(' ', auth()->user()->name)[0];
        $coberturaMaxOperativo = max($cf['ingresoFijoMensual'], $cf['totalOperativo'], 1);
        $coberturaMaxReal = max($cf['ingresoFijoMensual'], $cf['totalReal'], 1);
    @endphp

    {{-- Fila de KPIs (mockup: Ingreso fijo mensual / Nómina actual / Gastos
         operativos / Aporte de {admin} / Balance operativo / Balance real). --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 xl:grid-cols-7 gap-5">
        <x-metric-card
            icon="wallet"
            icon-class="bg-red-50 text-red-500 dark:bg-red-500/15 dark:text-red-300"
            label="Ingreso fijo mensual"
            :value="$this->mostrarOMascara('$'.number_format($cf['ingresoFijoMensual'], 2).' USD')"
            hint="Proyectado"
        />
        <x-metric-card
            icon="users"
            icon-class="bg-red-50 text-red-500 dark:bg-red-500/15 dark:text-red-300"
            label="Nómina actual"
            :value="$this->mostrarOMascara('$'.number_format($cf['nominaActual'], 2).' USD')"
            hint="Mensual"
        />
        <x-metric-card
            icon="chart"
            icon-class="bg-red-50 text-red-500 dark:bg-red-500/15 dark:text-red-300"
            label="Gastos operativos"
            :value="$this->mostrarOMascara('$'.number_format($cf['gastosOperativos'], 2).' USD')"
            hint="Mensual"
        />
        <x-metric-card
            icon="user"
            icon-class="bg-red-50 text-red-500 dark:bg-red-500/15 dark:text-red-300"
            :label="$aporteLabel"
            :value="$this->mostrarOMascara('$'.number_format($cf['aportePersonal'], 2).' USD')"
            hint="De su bolsillo"
        />
        <x-metric-card
            :icon="$cf['balanceOperativo'] >= 0 ? 'arrow-up' : 'arrow-down'"
            :icon-class="$cf['balanceOperativo'] >= 0 ? 'bg-emerald-50 text-emerald-500 dark:bg-emerald-500/15 dark:text-emerald-300' : 'bg-red-50 text-red-500 dark:bg-red-500/15 dark:text-red-300'"
            label="Balance operativo"
            :value="$this->mostrarOMascara(($cf['balanceOperativo'] >= 0 ? '+' : '').'$'.number_format($cf['balanceOperativo'], 2).' USD')"
            :hint="number_format($cf['coberturaOperativa'], 1).'% cobertura'"
        />
        <x-metric-card
            :icon="$cf['balanceReal'] >= 0 ? 'arrow-up' : 'arrow-down'"
            :icon-class="$cf['balanceReal'] >= 0 ? 'bg-emerald-50 text-emerald-500 dark:bg-emerald-500/15 dark:text-emerald-300' : 'bg-red-50 text-red-500 dark:bg-red-500/15 dark:text-red-300'"
            label="Balance real"
            :value="$this->mostrarOMascara(($cf['balanceReal'] >= 0 ? '+' : '').'$'.number_format($cf['balanceReal'], 2).' USD')"
            :hint="number_format($cf['coberturaReal'], 1).'% cobertura'"
        />
        <x-metric-card
            :icon="$cf['resultadoNeto'] >= 0 ? 'arrow-up' : 'arrow-down'"
            :icon-class="$cf['resultadoNeto'] >= 0 ? 'bg-emerald-50 text-emerald-500 dark:bg-emerald-500/15 dark:text-emerald-300' : 'bg-red-50 text-red-500 dark:bg-red-500/15 dark:text-red-300'"
            label="Resultado neto"
            :value="$this->mostrarOMascara(($cf['resultadoNeto'] >= 0 ? '+' : '').'$'.number_format($cf['resultadoNeto'], 2).' USD')"
            hint="Clientes fijos + variables − gastos variables − nómina"
        />
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        {{-- Ingresos mensuales fijos --}}
        <div class="bg-white rounded-2xl shadow-sm dark:bg-gray-800 dark:shadow-none dark:ring-1 dark:ring-white/10 overflow-hidden">
            <div class="px-6 py-4 border-b border-gray-100 dark:border-gray-700">
                <h3 class="text-sm font-bold text-gray-900 dark:text-gray-100">Ingresos mensuales fijos</h3>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead>
                        <tr class="text-left text-xs font-semibold uppercase tracking-wide text-gray-400 dark:text-gray-500">
                            <th class="px-6 py-3">Cliente</th>
                            <th class="px-6 py-3">Servicio</th>
                            <th class="px-6 py-3">Monto</th>
                            <th class="px-6 py-3">Recurrencia</th>
                            <th class="px-6 py-3 text-right">Acciones</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-50 dark:divide-gray-700">
                        @forelse ($ingresosFijos as $ingreso)
                            <tr wire:key="ingreso-fijo-{{ $ingreso->id }}">
                                <td class="px-6 py-3 font-semibold text-gray-900 dark:text-gray-100">
                                    <div class="flex items-center gap-2.5">
                                        @if ($ingreso->client?->photo_path)
                                            <img src="{{ \Illuminate\Support\Facades\Storage::url($ingreso->client->photo_path) }}" alt="{{ $ingreso->client->name }}" class="h-7 w-7 shrink-0 rounded-full object-cover">
                                        @else
                                            <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-full bg-gray-100 dark:bg-gray-700 text-gray-400 dark:text-gray-500">
                                                <x-icon name="user" class="h-3.5 w-3.5" />
                                            </span>
                                        @endif
                                        {{ $ingreso->client?->name }}
                                    </div>
                                </td>
                                <td class="px-6 py-3 text-gray-500 dark:text-gray-400">{{ $ingreso->service }}</td>
                                <td class="px-6 py-3 text-gray-700 dark:text-gray-200">{{ $this->mostrarOMascara(number_format((float) $ingreso->amount, 0).' USD') }}</td>
                                <td class="px-6 py-3"><x-badge :status="$ingreso->recurrence" /></td>
                                <td class="px-6 py-3">
                                    <div class="flex items-center justify-end gap-2">
                                        <button type="button" wire:click="editarIngresoFijo({{ $ingreso->id }})" class="text-gray-400 hover:text-gray-700 dark:hover:text-gray-200" aria-label="Editar ingreso fijo">
                                            <x-icon name="pencil" class="h-4 w-4" />
                                        </button>
                                        <button type="button" wire:click="confirmarEliminarIngresoFijo({{ $ingreso->id }})" class="text-gray-400 hover:text-red-600 dark:hover:text-red-400" aria-label="Eliminar ingreso fijo">
                                            <x-icon name="trash" class="h-4 w-4" />
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-6 py-10 text-center text-sm text-gray-500 dark:text-gray-400">
                                    Aún no hay ingresos fijos. Añade el primero con "Añadir ingreso fijo".
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                    @if ($ingresosFijos->isNotEmpty())
                        <tfoot>
                            <tr class="border-t border-gray-100 dark:border-gray-700">
                                <td colspan="2" class="px-6 py-3 font-semibold text-gray-900 dark:text-gray-100">Total proyectado:</td>
                                <td colspan="3" class="px-6 py-3 text-right font-bold text-gray-900 dark:text-gray-100">{{ $this->mostrarOMascara('$'.number_format($cf['ingresoFijoMensual'], 2).' USD') }}</td>
                            </tr>
                        </tfoot>
                    @endif
                </table>
            </div>
        </div>

        {{-- Cobertura de gastos --}}
        <div class="bg-white rounded-2xl shadow-sm dark:bg-gray-800 dark:shadow-none dark:ring-1 dark:ring-white/10 p-6">
            <h3 class="text-sm font-bold text-gray-900 dark:text-gray-100">Cobertura de gastos</h3>

            <div class="mt-5">
                <p class="text-xs font-semibold text-gray-500 dark:text-gray-400">Ingresos vs gastos operativos</p>
                <div class="mt-2 flex items-center gap-3">
                    <div class="flex h-8 flex-1 overflow-hidden rounded-lg bg-gray-100 dark:bg-gray-700">
                        <div class="flex items-center justify-start bg-primary-500 px-2 text-xs font-semibold text-white" style="width: {{ $cf['ingresoFijoMensual'] / $coberturaMaxOperativo * 100 }}%">
                            {{ $this->mostrarOMascara('$'.number_format($cf['ingresoFijoMensual'], 0)) }}
                        </div>
                        <div class="flex items-center justify-start bg-gray-300 dark:bg-gray-500 px-2 text-xs font-semibold text-white" style="width: {{ $cf['totalOperativo'] / $coberturaMaxOperativo * 100 }}%">
                            {{ $this->mostrarOMascara('$'.number_format($cf['totalOperativo'], 0)) }}
                        </div>
                    </div>
                    <div class="shrink-0 text-right">
                        <p class="text-sm font-bold {{ $cf['balanceOperativo'] >= 0 ? 'text-emerald-500' : 'text-red-500' }}">{{ $cf['balanceOperativo'] >= 0 ? '+' : '' }}{{ $this->mostrarOMascara('$'.number_format($cf['balanceOperativo'], 0)) }}</p>
                        <p class="text-xs text-gray-400 dark:text-gray-500">{{ number_format($cf['coberturaOperativa'], 1) }}% cobertura</p>
                    </div>
                </div>
            </div>

            <div class="mt-5">
                <p class="text-xs font-semibold text-gray-500 dark:text-gray-400">Ingresos vs total real</p>
                <div class="mt-2 flex items-center gap-3">
                    <div class="flex h-8 flex-1 overflow-hidden rounded-lg bg-gray-100 dark:bg-gray-700">
                        <div class="flex items-center justify-start bg-primary-500 px-2 text-xs font-semibold text-white" style="width: {{ $cf['ingresoFijoMensual'] / $coberturaMaxReal * 100 }}%">
                            {{ $this->mostrarOMascara('$'.number_format($cf['ingresoFijoMensual'], 0)) }}
                        </div>
                        <div class="flex items-center justify-start bg-gray-300 dark:bg-gray-500 px-2 text-xs font-semibold text-white" style="width: {{ $cf['totalReal'] / $coberturaMaxReal * 100 }}%">
                            {{ $this->mostrarOMascara('$'.number_format($cf['totalReal'], 0)) }}
                        </div>
                    </div>
                    <div class="shrink-0 text-right">
                        <p class="text-sm font-bold {{ $cf['balanceReal'] >= 0 ? 'text-emerald-500' : 'text-red-500' }}">{{ $cf['balanceReal'] >= 0 ? '+' : '' }}{{ $this->mostrarOMascara('$'.number_format($cf['balanceReal'], 0)) }}</p>
                        <p class="text-xs text-gray-400 dark:text-gray-500">{{ number_format($cf['coberturaReal'], 1) }}% cobertura</p>
                    </div>
                </div>
            </div>

            <div class="mt-6 flex items-center gap-6">
                <div class="flex-1 space-y-2 text-sm">
                    <div class="flex items-center justify-between">
                        <span class="flex items-center gap-2 text-gray-600 dark:text-gray-300"><span class="h-2.5 w-2.5 rounded-full bg-red-500"></span> Nómina</span>
                        <span class="font-semibold text-gray-900 dark:text-gray-100">{{ $this->mostrarOMascara('$'.number_format($cf['nominaActual'], 0)) }}</span>
                    </div>
                    <div class="flex items-center justify-between">
                        <span class="flex items-center gap-2 text-gray-600 dark:text-gray-300"><span class="h-2.5 w-2.5 rounded-full bg-amber-500"></span> Operativos</span>
                        <span class="font-semibold text-gray-900 dark:text-gray-100">{{ $this->mostrarOMascara('$'.number_format($cf['gastosOperativos'], 0)) }}</span>
                    </div>
                    <div class="flex items-center justify-between">
                        <span class="flex items-center gap-2 text-gray-600 dark:text-gray-300"><span class="h-2.5 w-2.5 rounded-full bg-blue-500"></span> {{ $aporteLabel }}</span>
                        <span class="font-semibold text-gray-900 dark:text-gray-100">{{ $this->mostrarOMascara('$'.number_format($cf['aportePersonal'], 0)) }}</span>
                    </div>
                </div>

                <div
                    wire:ignore
                    class="h-32 w-32 shrink-0"
                    x-data="{
                        init() {
                            Chart.getChart(this.$refs.canvas)?.destroy();
                            new Chart(this.$refs.canvas, {
                                type: 'doughnut',
                                data: {
                                    labels: ['Nómina', 'Operativos', '{{ $aporteLabel }}'],
                                    datasets: [{
                                        data: @js([$cf['nominaActual'], $cf['gastosOperativos'], $cf['aportePersonal']]),
                                        backgroundColor: ['#ef4444', '#f59e0b', '#3b82f6'],
                                        borderWidth: 0,
                                    }],
                                },
                                options: {
                                    responsive: true,
                                    maintainAspectRatio: false,
                                    plugins: { legend: { display: false } },
                                },
                            });
                        },
                    }"
                    x-init="init()"
                    @theme-changed.window="init()"
                >
                    <canvas x-ref="canvas"></canvas>
                </div>
            </div>

            <div class="mt-4 flex items-center justify-between border-t border-gray-100 dark:border-gray-700 pt-3">
                <span class="text-sm font-bold text-gray-900 dark:text-gray-100">Total real</span>
                <span class="text-lg font-bold text-gray-900 dark:text-gray-100">{{ $this->mostrarOMascara('$'.number_format($cf['totalReal'], 2).' USD') }}</span>
            </div>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        {{-- Detalle de gastos base: Equipo / Nómina --}}
        <div class="bg-white rounded-2xl shadow-sm dark:bg-gray-800 dark:shadow-none dark:ring-1 dark:ring-white/10 p-6">
            <h3 class="flex items-center gap-2 text-sm font-bold text-gray-900 dark:text-gray-100">
                <x-icon name="users" class="h-4 w-4 text-gray-400" />
                Detalle de gastos base
            </h3>
            <p class="mt-4 text-xs font-semibold uppercase tracking-wide text-gray-400 dark:text-gray-500">Equipo / Nómina</p>

            @php
                $avatarPalette = [
                    'bg-red-100 text-red-700 dark:bg-red-500/20 dark:text-red-300',
                    'bg-orange-100 text-orange-700 dark:bg-orange-500/20 dark:text-orange-300',
                    'bg-purple-100 text-purple-700 dark:bg-purple-500/20 dark:text-purple-300',
                    'bg-emerald-100 text-emerald-700 dark:bg-emerald-500/20 dark:text-emerald-300',
                    'bg-blue-100 text-blue-700 dark:bg-blue-500/20 dark:text-blue-300',
                    'bg-teal-100 text-teal-700 dark:bg-teal-500/20 dark:text-teal-300',
                    'bg-amber-100 text-amber-700 dark:bg-amber-500/20 dark:text-amber-300',
                    'bg-pink-100 text-pink-700 dark:bg-pink-500/20 dark:text-pink-300',
                ];
            @endphp
            <div class="mt-3 grid grid-cols-2 sm:grid-cols-4 gap-3">
                @forelse ($empleadosNomina as $empleado)
                    @php
                        $initials = collect(explode(' ', trim($empleado->name)))->filter()->map(fn ($w) => mb_strtoupper(mb_substr($w, 0, 1)))->take(2)->implode('');
                        $avatarColor = $avatarPalette[$empleado->id % count($avatarPalette)];
                    @endphp
                    <div wire:key="empleado-nomina-{{ $empleado->id }}" class="flex items-center gap-2">
                        <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full text-xs font-bold {{ $avatarColor }}">{{ $initials }}</span>
                        <div class="min-w-0">
                            <p class="truncate text-xs font-semibold text-gray-900 dark:text-gray-100">{{ $empleado->name }}</p>
                            <p class="text-xs text-gray-400 dark:text-gray-500">{{ $this->mostrarOMascara('$'.number_format((float) $empleado->salary, 0).' USD') }}</p>
                        </div>
                    </div>
                @empty
                    <p class="col-span-full text-xs text-gray-400 dark:text-gray-500">Sin empleados activos.</p>
                @endforelse
            </div>

            <div class="mt-5 flex items-center justify-between border-t border-gray-100 dark:border-gray-700 pt-3">
                <span class="text-sm text-gray-500 dark:text-gray-400">Total nómina:</span>
                <span class="text-sm font-bold text-gray-900 dark:text-gray-100">{{ $this->mostrarOMascara('$'.number_format($cf['nominaActual'], 2).' USD') }}</span>
            </div>
        </div>

        {{-- Gastos cubiertos de su bolsillo --}}
        <div class="bg-white rounded-2xl shadow-sm dark:bg-gray-800 dark:shadow-none dark:ring-1 dark:ring-white/10 p-6">
            <div class="flex items-center justify-between">
                <h3 class="text-sm font-bold text-gray-900 dark:text-gray-100">{{ $aporteLabel }} (de su bolsillo)</h3>
                <button type="button" wire:click="crearAportePersonal" class="inline-flex items-center gap-1 rounded-full border border-gray-200 px-3 py-1.5 text-xs font-semibold text-gray-600 hover:bg-gray-50 dark:border-gray-700 dark:text-gray-300 dark:hover:bg-gray-700/50">
                    <x-icon name="plus" class="h-3.5 w-3.5" />
                    Añadir
                </button>
            </div>

            <div class="mt-4 grid grid-cols-1 sm:grid-cols-2 gap-x-8 gap-y-2">
                @forelse ($aportesPersonales as $aporte)
                    <div wire:key="aporte-personal-{{ $aporte->id }}" class="group flex items-center justify-between gap-2 py-1 text-sm">
                        <span class="flex min-w-0 items-center gap-2 text-gray-600 dark:text-gray-300">
                            <x-icon :name="\App\Models\OutOfPocketExpense::categoriaIcono($aporte->category)" class="h-4 w-4 shrink-0 text-gray-400" />
                            <span class="truncate">{{ $aporte->concept }}</span>
                        </span>
                        <span class="flex shrink-0 items-center gap-2">
                            <span class="font-semibold text-gray-900 dark:text-gray-100">{{ $this->mostrarOMascara('$'.number_format((float) $aporte->amount, 0).' USD') }}</span>
                            <button type="button" wire:click="editarAportePersonal({{ $aporte->id }})" class="text-gray-300 opacity-0 group-hover:opacity-100 hover:text-gray-700 dark:hover:text-gray-200" aria-label="Editar aporte">
                                <x-icon name="pencil" class="h-3.5 w-3.5" />
                            </button>
                            <button type="button" wire:click="confirmarEliminarAportePersonal({{ $aporte->id }})" class="text-gray-300 opacity-0 group-hover:opacity-100 hover:text-red-600 dark:hover:text-red-400" aria-label="Eliminar aporte">
                                <x-icon name="trash" class="h-3.5 w-3.5" />
                            </button>
                        </span>
                    </div>
                @empty
                    <p class="col-span-full text-xs text-gray-400 dark:text-gray-500">Sin gastos cubiertos todavía.</p>
                @endforelse
            </div>

            <div class="mt-5 flex items-center justify-between border-t border-gray-100 dark:border-gray-700 pt-3">
                <span class="text-sm text-gray-500 dark:text-gray-400">Total cubierto por {{ explode(' ', auth()->user()->name)[0] }}:</span>
                <span class="text-sm font-bold text-gray-900 dark:text-gray-100">{{ $this->mostrarOMascara('$'.number_format($cf['aportePersonal'], 2).' USD') }}</span>
            </div>
        </div>
    </div>
    @endif{{-- fin @if ($tab === 'clientes_fijos') --}}

    {{--
        Todos los modales anidados dentro del único <div> raíz que Livewire
        rastrea (ver comentario del encabezado de este archivo).
    --}}
    @if ($showFormModal)
        <livewire:facturas.factura-modal
            :invoice-id="$editingInvoiceId"
            :key="'factura-modal-'.($editingInvoiceId ?? 'new-'.$formNonce)"
        />
    @endif

    @if ($showCotizadorModal)
        <livewire:facturas.cotizador-modal :key="'cotizador-modal-'.$cotizadorModalNonce" />
    @endif

    @if ($showExpenseModal)
        <livewire:facturas.expense-modal
            :expense-id="$editingExpenseId"
            :key="'expense-modal-'.($editingExpenseId ?? 'new-'.$expenseFormNonce)"
        />
    @endif

    @if ($showDeleteModal)
        <div
            x-data
            x-on:keydown.escape.window="$wire.cancelarEliminar()"
            wire:key="delete-modal-{{ $deletingInvoiceId }}"
            wire:click.self="cancelarEliminar"
            class="fixed inset-0 z-50 flex items-center justify-center bg-gray-900/40 backdrop-blur-sm px-4"
        >
            <div class="w-full max-w-md rounded-3xl bg-white p-8 shadow-xl dark:bg-gray-800 dark:shadow-none dark:ring-1 dark:ring-white/10">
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
                    <button type="button" wire:click="cancelarEliminar" class="flex-1 inline-flex items-center justify-center gap-2 rounded-full bg-gray-100 px-4 py-3 text-sm font-semibold text-primary-500 hover:bg-gray-200 dark:bg-gray-700 dark:hover:bg-gray-600">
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

    @if ($showAnularModal)
        {{--
            Deviation conocida #2 del brief de fidelidad de diseño: "Anular"
            usaba wire:confirm nativo del navegador; ahora reutiliza el mismo
            patrón visual del modal de confirmación de eliminación (marca
            Esbozo), con texto que deja explícito que ANULA (cambia el
            estado), no elimina el registro.
        --}}
        <div
            x-data
            x-on:keydown.escape.window="$wire.cancelarAnular()"
            wire:key="anular-modal-{{ $anulandoInvoiceId }}"
            wire:click.self="cancelarAnular"
            class="fixed inset-0 z-50 flex items-center justify-center bg-gray-900/40 backdrop-blur-sm px-4"
        >
            <div class="w-full max-w-md rounded-3xl bg-white p-8 shadow-xl dark:bg-gray-800 dark:shadow-none dark:ring-1 dark:ring-white/10">
                <div class="flex items-start justify-between gap-4">
                    <h2 class="text-xl font-bold text-gray-900 dark:text-gray-100">¿Anular esta factura?</h2>
                    <button type="button" wire:click="cancelarAnular" class="shrink-0 text-gray-400 hover:text-gray-600 dark:hover:text-gray-200" aria-label="Cerrar">
                        <x-icon name="x" class="h-5 w-5" />
                    </button>
                </div>
                <p class="mt-2 text-sm italic text-gray-500 dark:text-gray-400">
                    Al anular esta factura, su estado cambiará a "Anulada". El registro NO se elimina y sigue disponible en el historial.
                </p>

                <div class="mt-6 flex items-center gap-3">
                    <button type="button" wire:click="cancelarAnular" class="flex-1 inline-flex items-center justify-center gap-2 rounded-full bg-gray-100 px-4 py-3 text-sm font-semibold text-primary-500 hover:bg-gray-200 dark:bg-gray-700 dark:hover:bg-gray-600">
                        Volver atrás
                    </button>
                    <button type="button" wire:click="anular" class="flex-1 inline-flex items-center justify-center gap-2 rounded-full bg-primary-500 px-4 py-3 text-sm font-semibold text-white hover:bg-primary-600">
                        Anular factura
                        <x-icon name="ban" class="h-4 w-4" />
                    </button>
                </div>
            </div>
        </div>
    @endif

    @if ($showExpenseDeleteModal)
        <div
            x-data
            x-on:keydown.escape.window="$wire.cancelarEliminarEgreso()"
            wire:key="delete-expense-modal-{{ $deletingExpenseId }}"
            wire:click.self="cancelarEliminarEgreso"
            class="fixed inset-0 z-50 flex items-center justify-center bg-gray-900/40 backdrop-blur-sm px-4"
        >
            <div class="w-full max-w-md rounded-3xl bg-white p-8 shadow-xl dark:bg-gray-800 dark:shadow-none dark:ring-1 dark:ring-white/10">
                <div class="flex items-start justify-between gap-4">
                    <h2 class="text-xl font-bold text-gray-900 dark:text-gray-100">¿Estás seguro de eliminar este egreso?</h2>
                    <button type="button" wire:click="cancelarEliminarEgreso" class="shrink-0 text-gray-400 hover:text-gray-600 dark:hover:text-gray-200" aria-label="Cerrar">
                        <x-icon name="x" class="h-5 w-5" />
                    </button>
                </div>
                <p class="mt-2 text-sm italic text-gray-500 dark:text-gray-400">
                    Al eliminar este egreso se borrará todo registro de esta información en la app.
                </p>

                <div class="mt-6 flex items-center gap-3">
                    <button type="button" wire:click="cancelarEliminarEgreso" class="flex-1 inline-flex items-center justify-center gap-2 rounded-full bg-gray-100 px-4 py-3 text-sm font-semibold text-primary-500 hover:bg-gray-200 dark:bg-gray-700 dark:hover:bg-gray-600">
                        Volver atrás
                    </button>
                    <button type="button" wire:click="eliminarEgreso" class="flex-1 inline-flex items-center justify-center gap-2 rounded-full bg-primary-500 px-4 py-3 text-sm font-semibold text-white hover:bg-primary-600">
                        Eliminar contenido
                        <x-icon name="trash" class="h-4 w-4" />
                    </button>
                </div>
            </div>
        </div>
    @endif

    {{-- Pestaña "Clientes fijos": modales de ingreso fijo / aporte personal --}}
    @if ($showRecurringIncomeModal)
        <livewire:facturas.recurring-income-modal
            :recurring-income-id="$editingRecurringIncomeId"
            :key="'recurring-income-modal-'.($editingRecurringIncomeId ?? 'new-'.$recurringIncomeFormNonce)"
        />
    @endif

    @if ($showOutOfPocketModal)
        <livewire:facturas.out-of-pocket-expense-modal
            :out-of-pocket-expense-id="$editingOutOfPocketId"
            :key="'out-of-pocket-modal-'.($editingOutOfPocketId ?? 'new-'.$outOfPocketFormNonce)"
        />
    @endif

    @if ($showRecurringIncomeDeleteModal)
        <div
            x-data
            x-on:keydown.escape.window="$wire.cancelarEliminarIngresoFijo()"
            wire:key="delete-recurring-income-modal-{{ $deletingRecurringIncomeId }}"
            wire:click.self="cancelarEliminarIngresoFijo"
            class="fixed inset-0 z-50 flex items-center justify-center bg-gray-900/40 backdrop-blur-sm px-4"
        >
            <div class="w-full max-w-md rounded-3xl bg-white p-8 shadow-xl dark:bg-gray-800 dark:shadow-none dark:ring-1 dark:ring-white/10">
                <div class="flex items-start justify-between gap-4">
                    <h2 class="text-xl font-bold text-gray-900 dark:text-gray-100">¿Eliminar este ingreso fijo?</h2>
                    <button type="button" wire:click="cancelarEliminarIngresoFijo" class="shrink-0 text-gray-400 hover:text-gray-600 dark:hover:text-gray-200" aria-label="Cerrar">
                        <x-icon name="x" class="h-5 w-5" />
                    </button>
                </div>
                <p class="mt-2 text-sm italic text-gray-500 dark:text-gray-400">
                    Al eliminarlo se borrará todo registro de esta información en la app.
                </p>

                <div class="mt-6 flex items-center gap-3">
                    <button type="button" wire:click="cancelarEliminarIngresoFijo" class="flex-1 inline-flex items-center justify-center gap-2 rounded-full bg-gray-100 px-4 py-3 text-sm font-semibold text-primary-500 hover:bg-gray-200 dark:bg-gray-700 dark:hover:bg-gray-600">
                        Volver atrás
                    </button>
                    <button type="button" wire:click="eliminarIngresoFijo" class="flex-1 inline-flex items-center justify-center gap-2 rounded-full bg-primary-500 px-4 py-3 text-sm font-semibold text-white hover:bg-primary-600">
                        Eliminar contenido
                        <x-icon name="trash" class="h-4 w-4" />
                    </button>
                </div>
            </div>
        </div>
    @endif

    @if ($showOutOfPocketDeleteModal)
        <div
            x-data
            x-on:keydown.escape.window="$wire.cancelarEliminarAportePersonal()"
            wire:key="delete-out-of-pocket-modal-{{ $deletingOutOfPocketId }}"
            wire:click.self="cancelarEliminarAportePersonal"
            class="fixed inset-0 z-50 flex items-center justify-center bg-gray-900/40 backdrop-blur-sm px-4"
        >
            <div class="w-full max-w-md rounded-3xl bg-white p-8 shadow-xl dark:bg-gray-800 dark:shadow-none dark:ring-1 dark:ring-white/10">
                <div class="flex items-start justify-between gap-4">
                    <h2 class="text-xl font-bold text-gray-900 dark:text-gray-100">¿Eliminar este aporte?</h2>
                    <button type="button" wire:click="cancelarEliminarAportePersonal" class="shrink-0 text-gray-400 hover:text-gray-600 dark:hover:text-gray-200" aria-label="Cerrar">
                        <x-icon name="x" class="h-5 w-5" />
                    </button>
                </div>
                <p class="mt-2 text-sm italic text-gray-500 dark:text-gray-400">
                    Al eliminarlo se borrará todo registro de esta información en la app.
                </p>

                <div class="mt-6 flex items-center gap-3">
                    <button type="button" wire:click="cancelarEliminarAportePersonal" class="flex-1 inline-flex items-center justify-center gap-2 rounded-full bg-gray-100 px-4 py-3 text-sm font-semibold text-primary-500 hover:bg-gray-200 dark:bg-gray-700 dark:hover:bg-gray-600">
                        Volver atrás
                    </button>
                    <button type="button" wire:click="eliminarAportePersonal" class="flex-1 inline-flex items-center justify-center gap-2 rounded-full bg-primary-500 px-4 py-3 text-sm font-semibold text-white hover:bg-primary-600">
                        Eliminar contenido
                        <x-icon name="trash" class="h-4 w-4" />
                    </button>
                </div>
            </div>
        </div>
    @endif
</div>
