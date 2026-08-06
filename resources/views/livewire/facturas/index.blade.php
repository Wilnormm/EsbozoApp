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

    {{-- Tarjeta de Ingresos --}}
    <div class="bg-white rounded-2xl shadow-sm dark:bg-gray-800 dark:shadow-none dark:ring-1 dark:ring-white/10 p-6 max-w-md">
        <div class="flex items-start justify-between">
            <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-primary-500 text-white">
                <x-icon name="wallet" class="h-5 w-5" />
            </span>
        </div>
        <p class="mt-4 text-xs font-bold uppercase tracking-wide text-primary-500">
            {{ $this->ingresosFiltroActivo() ? 'Total facturado (filtrado)' : 'Ingresos totales' }}
        </p>
        <p class="mt-1 text-3xl font-bold text-gray-900 dark:text-gray-100">{{ $this->mostrarOMascara($this->formatearMonto($ingresosTotales)) }}</p>
        <p class="mt-1 text-xs font-semibold uppercase tracking-wide text-gray-400 dark:text-gray-500">Actualizado {{ $ingresosActualizadoHace }}</p>
        <div class="mt-3 flex items-center justify-between border-t border-gray-100 dark:border-gray-700 pt-3">
            <span class="text-xs font-semibold text-gray-500 dark:text-gray-400">Ingresos de {{ $this->ingresosMesReferenciaLabel() }}</span>
            <span class="text-sm font-bold text-gray-900 dark:text-gray-100">{{ $this->mostrarOMascara($this->formatearMonto($ingresosDelMes)) }}</span>
        </div>
    </div>

    <div class="bg-white rounded-2xl shadow-sm dark:bg-gray-800 dark:shadow-none dark:ring-1 dark:ring-white/10 p-6 space-y-6">
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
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
                                    <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full text-xs font-semibold {{ $avatarColor }}">{{ $initials }}</span>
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
    {{-- Filtro por año/mes de Egresos/Nómina (brief: "crear un filtro por
         mes en egresos y nóminas") — independiente del filtro Año/Mes de
         Ingresos, cambia las tarjetas resumen de abajo y la tabla histórica. --}}
    <div class="bg-white rounded-2xl shadow-sm dark:bg-gray-800 dark:shadow-none dark:ring-1 dark:ring-white/10 p-6">
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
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

            <div class="flex items-end">
                <button type="button" wire:click="limpiarFiltrosEgresos" class="inline-flex items-center gap-2 rounded-full border border-gray-200 px-4 py-2 text-sm font-semibold text-gray-600 hover:bg-gray-50 dark:border-gray-700 dark:text-gray-300 dark:hover:bg-gray-700/50">
                    <x-icon name="x" class="h-4 w-4" />
                    Limpiar filtros
                </button>
            </div>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <div class="bg-white rounded-2xl shadow-sm dark:bg-gray-800 dark:shadow-none dark:ring-1 dark:ring-white/10 p-6">
            <div class="flex items-start justify-between">
                <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-primary-500 text-white">
                    <x-icon name="wallet" class="h-5 w-5" />
                </span>
                <button type="button" wire:click="crearEgreso" class="inline-flex items-center gap-1 rounded-full border border-gray-200 px-3 py-1.5 text-xs font-semibold text-gray-600 hover:bg-gray-50 dark:border-gray-700 dark:text-gray-300 dark:hover:bg-gray-700/50">
                    <x-icon name="plus" class="h-3.5 w-3.5" />
                    Registrar egreso
                </button>
            </div>
            <p class="mt-4 text-xs font-bold uppercase tracking-wide text-primary-500">Gastos de {{ $this->egresosMesReferenciaLabel() }}</p>
            <p class="mt-1 text-3xl font-bold text-gray-900 dark:text-gray-100">{{ $this->mostrarOMascara('$'.number_format($egresosDelMes, 2)) }}</p>
            <p class="mt-1 text-xs font-semibold uppercase tracking-wide text-gray-400 dark:text-gray-500">Proyectado para fin de mes</p>
            <div class="mt-3 flex items-center justify-between border-t border-gray-100 dark:border-gray-700 pt-3">
                <span class="text-xs font-semibold text-gray-500 dark:text-gray-400">Gastos totales (histórico)</span>
                <span class="text-sm font-bold text-gray-900 dark:text-gray-100">{{ $this->mostrarOMascara('$'.number_format($egresosTotales, 2)) }}</span>
            </div>

            @if ($egresosRecientes->isNotEmpty())
                <div class="mt-4 max-h-32 space-y-1 overflow-y-auto divide-y divide-gray-50 dark:divide-gray-700 border-t border-gray-100 dark:border-gray-700 pt-2">
                    @foreach ($egresosRecientes as $expense)
                        <div wire:key="expense-row-{{ $expense->id }}" class="flex items-center justify-between gap-2 py-1.5 text-sm">
                            <span class="truncate text-gray-600 dark:text-gray-300">{{ $expense->concept }} · {{ $expense->date->format('d M') }}</span>
                            <span class="flex shrink-0 items-center gap-2">
                                <span class="font-semibold text-gray-900 dark:text-gray-100">{{ $this->mostrarOMascara('$'.number_format((float) $expense->amount, 2)) }}</span>
                                <button type="button" wire:click="editarEgreso({{ $expense->id }})" class="text-gray-400 hover:text-gray-700 dark:hover:text-gray-200" aria-label="Editar egreso">
                                    <x-icon name="pencil" class="h-3.5 w-3.5" />
                                </button>
                                <button type="button" wire:click="confirmarEliminarEgreso({{ $expense->id }})" class="text-gray-400 hover:text-red-600 dark:hover:text-red-400" aria-label="Eliminar egreso">
                                    <x-icon name="trash" class="h-3.5 w-3.5" />
                                </button>
                            </span>
                        </div>
                    @endforeach
                </div>
            @else
                <p class="mt-4 text-xs text-gray-400 border-t border-gray-100 dark:border-gray-700 pt-3">Sin egresos registrados en {{ $this->egresosMesReferenciaLabel() }}.</p>
            @endif
        </div>

        {{-- La nómina sigue siendo admin-only (Fase 3): un empleado ve
             Gastos arriba, pero no este resumen ni el link a /nomina. --}}
        @if (auth()->user()->role === 'admin')
            <div class="bg-white rounded-2xl shadow-sm dark:bg-gray-800 dark:shadow-none dark:ring-1 dark:ring-white/10 p-6">
                <div class="flex items-start justify-between">
                    <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-primary-500 text-white">
                        <x-icon name="wallet" class="h-5 w-5" />
                    </span>
                    <a href="{{ route('nomina.index') }}" class="inline-flex items-center gap-1 rounded-full border border-gray-200 px-3 py-1.5 text-xs font-semibold text-gray-600 hover:bg-gray-50 dark:border-gray-700 dark:text-gray-300 dark:hover:bg-gray-700/50">
                        Ver nómina completa
                        <x-icon name="arrow-right" class="h-3.5 w-3.5" />
                    </a>
                </div>
                <p class="mt-4 text-xs font-bold uppercase tracking-wide text-primary-500">Nómina mensual estimada</p>
                <p class="mt-1 text-3xl font-bold text-gray-900 dark:text-gray-100">{{ $this->mostrarOMascara('$'.number_format($nominaMensualEstimada, 2)) }}</p>
                <div class="mt-3 flex items-center justify-between border-t border-gray-100 dark:border-gray-700 pt-3">
                    <span class="text-xs font-semibold text-gray-500 dark:text-gray-400">Pagado en {{ $this->egresosMesReferenciaLabel() }}</span>
                    <span class="text-sm font-bold text-gray-900 dark:text-gray-100">{{ $this->mostrarOMascara('$'.number_format($nominaPagadaEsteMes, 2)) }}</span>
                </div>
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

    {{--
        Histórico completo de egresos (todos los meses, no solo el actual —
        ver App\Livewire\Facturas\Index::render()). Paginación con nombre
        propio (`egresosPage`) para no chocar con la de la tabla de facturas.
    --}}
    <div class="mt-6 bg-white rounded-2xl shadow-sm dark:bg-gray-800 dark:shadow-none dark:ring-1 dark:ring-white/10 overflow-hidden">
        <div class="px-6 py-4 border-b border-gray-100 dark:border-gray-700">
            <h3 class="text-sm font-bold text-gray-900 dark:text-gray-100">Histórico de egresos</h3>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead>
                    <tr class="text-left text-xs font-semibold uppercase tracking-wide text-gray-400 dark:text-gray-500">
                        <th class="px-6 py-3">Concepto</th>
                        <th class="px-6 py-3">Fecha</th>
                        <th class="px-6 py-3">Monto</th>
                        <th class="px-6 py-3"></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-50 dark:divide-gray-700">
                    @forelse ($expenses as $expense)
                        <tr wire:key="expense-historico-{{ $expense->id }}">
                            <td class="px-6 py-3 text-gray-700 dark:text-gray-200">{{ $expense->concept }}</td>
                            <td class="px-6 py-3 text-gray-500 dark:text-gray-400">{{ $expense->date->format('d M Y') }}</td>
                            <td class="px-6 py-3 font-semibold text-gray-900 dark:text-gray-100">{{ $this->mostrarOMascara('$'.number_format((float) $expense->amount, 2)) }}</td>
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
                            <td colspan="4" class="px-6 py-8 text-center text-sm text-gray-400">Sin egresos registrados todavía.</td>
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
    @endif{{-- fin @if ($tab === 'egresos') --}}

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
</div>
