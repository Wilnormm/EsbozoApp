{{--
    Full-page Livewire component: NO envolver con <x-app-layout> (ver footgun
    de Livewire full-page documentado en
    resources/views/livewire/facturas/index.blade.php). El layout se aplica
    vía #[Layout('layouts.app')] en App\Livewire\Nomina\Index.

    Mismo footgun aquí: el modal de pago (PagoModal) y el de confirmar
    eliminación deben vivir DENTRO del único <div> raíz de abajo.
--}}
<div class="space-y-6">
    <x-page-header title="Nómina" subtitle="Nómina de empleados">
        <x-slot name="actions">
            <button type="button" wire:click="toggleMontosOcultos" class="inline-flex items-center gap-2 rounded-full border border-gray-200 px-4 py-2 text-xs font-semibold text-gray-600 hover:bg-gray-50 dark:border-gray-700 dark:text-gray-300 dark:hover:bg-gray-700/50">
                <x-icon :name="$montosOcultos ? 'eye-off' : 'eye'" class="h-4 w-4" />
                {{ $montosOcultos ? 'Mostrar montos' : 'Ocultar montos' }}
            </button>
        </x-slot>
    </x-page-header>

    {{-- Nómina ya no es una pestaña hermana de Finanzas — se llega aquí
         desde Finanzas → Egresos → "Ver nómina completa". --}}
    <a href="{{ route('facturas.index', ['tab' => 'egresos']) }}" class="inline-flex items-center gap-2 text-sm font-semibold text-gray-500 hover:text-gray-700 dark:text-gray-400 dark:hover:text-gray-200">
        <x-icon name="chevron-right" class="h-4 w-4 rotate-180" />
        Volver a Finanzas
    </a>

    @if ($flashMessage)
        <div
            x-data
            x-init="setTimeout(() => $wire.set('flashMessage', null), 4000)"
            class="rounded-2xl bg-emerald-50 px-5 py-3 text-sm font-semibold text-emerald-700 dark:bg-emerald-500/15 dark:text-emerald-300"
        >
            {{ $flashMessage }}
        </div>
    @endif

    {{-- Tarjetas resumen --}}
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-6">
        <div class="bg-white rounded-2xl shadow-sm dark:bg-gray-800 dark:shadow-none dark:ring-1 dark:ring-white/10 p-6">
            <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-primary-500 text-white">
                <x-icon name="wallet" class="h-5 w-5" />
            </span>
            <p class="mt-4 text-xs font-bold uppercase tracking-wide text-primary-500">Nómina mensual estimada</p>
            <p class="mt-1 text-3xl font-bold text-gray-900 dark:text-gray-100">{{ $this->mostrarOMascara('$'.number_format($nominaMensualEstimada, 2)) }}</p>
            <p class="mt-1 text-xs font-semibold uppercase tracking-wide text-gray-400 dark:text-gray-500">Suma de salarios de empleados activos</p>
        </div>

        <div class="bg-white rounded-2xl shadow-sm dark:bg-gray-800 dark:shadow-none dark:ring-1 dark:ring-white/10 p-6">
            <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-primary-500 text-white">
                <x-icon name="wallet" class="h-5 w-5" />
            </span>
            <p class="mt-4 text-xs font-bold uppercase tracking-wide text-primary-500">Pagado este mes</p>
            <p class="mt-1 text-3xl font-bold text-gray-900 dark:text-gray-100">{{ $this->mostrarOMascara('$'.number_format($pagadoEsteMes, 2)) }}</p>
        </div>

        <div class="bg-white rounded-2xl shadow-sm dark:bg-gray-800 dark:shadow-none dark:ring-1 dark:ring-white/10 p-6">
            <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-primary-500 text-white">
                <x-icon name="wallet" class="h-5 w-5" />
            </span>
            <p class="mt-4 text-xs font-bold uppercase tracking-wide text-primary-500">Pagado histórico</p>
            <p class="mt-1 text-3xl font-bold text-gray-900 dark:text-gray-100">{{ $this->mostrarOMascara('$'.number_format($pagadoHistorico, 2)) }}</p>
        </div>
    </div>

    {{-- Directorio de empleados --}}
    <div class="bg-white rounded-2xl shadow-sm dark:bg-gray-800 dark:shadow-none dark:ring-1 dark:ring-white/10 overflow-hidden">
        <div class="px-6 py-4 border-b border-gray-100 dark:border-gray-700">
            <h2 class="text-base font-bold text-gray-900 dark:text-gray-100">Empleados</h2>
        </div>

        <div class="-mx-0 overflow-x-auto">
            <table class="min-w-full text-sm">
                <thead>
                    <tr class="text-left text-xs font-semibold uppercase tracking-wide text-gray-400 border-b border-gray-100 dark:text-gray-500 dark:border-gray-700">
                        <th class="px-6 py-3">Nombre</th>
                        <th class="px-6 py-3">Rol</th>
                        <th class="px-6 py-3">Estado</th>
                        <th class="px-6 py-3">Salario</th>
                        <th class="px-6 py-3 text-right">Acciones</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-50 dark:divide-gray-700">
                    @foreach ($empleados as $empleado)
                        <tr wire:key="empleado-row-{{ $empleado->id }}">
                            <td class="px-6 py-4 font-semibold text-gray-900 dark:text-gray-100">{{ $empleado->name }}</td>
                            <td class="px-6 py-4 text-gray-500 dark:text-gray-400">{{ $empleado->role === 'admin' ? 'Administrador' : 'Empleado' }}</td>
                            <td class="px-6 py-4 text-gray-500 dark:text-gray-400 capitalize">{{ $empleado->status }}</td>
                            <td class="px-6 py-4">
                                @if ($montosOcultos)
                                    <span class="text-gray-900 dark:text-gray-100">••••••</span>
                                @else
                                    <div class="relative w-32">
                                        <span class="pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-gray-400 dark:text-gray-500">$</span>
                                        <input
                                            type="number"
                                            step="0.01"
                                            min="0"
                                            value="{{ $empleado->salary }}"
                                            x-on:change="$wire.actualizarSalario({{ $empleado->id }}, $event.target.value)"
                                            class="w-full rounded-xl border-gray-200 pl-6 text-sm focus:border-primary-400 focus:ring-primary-200 dark:bg-gray-900 dark:border-gray-600 dark:text-gray-100 dark:focus:border-primary-500 dark:focus:ring-primary-500"
                                        >
                                    </div>
                                @endif
                            </td>
                            <td class="px-6 py-4">
                                <div class="flex items-center justify-end">
                                    <button type="button" wire:click="registrarPago({{ $empleado->id }})" class="inline-flex items-center gap-1 rounded-full border border-gray-200 px-3 py-1.5 text-xs font-semibold text-gray-600 hover:bg-gray-50 dark:border-gray-700 dark:text-gray-300 dark:hover:bg-gray-700/50">
                                        <x-icon name="plus" class="h-3.5 w-3.5" />
                                        Registrar pago
                                    </button>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    {{-- Historial de pagos --}}
    <div class="bg-white rounded-2xl shadow-sm dark:bg-gray-800 dark:shadow-none dark:ring-1 dark:ring-white/10 overflow-hidden">
        <div class="px-6 py-4 border-b border-gray-100 dark:border-gray-700 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <h2 class="text-base font-bold text-gray-900 dark:text-gray-100">Historial de pagos</h2>

            <div class="flex items-center gap-2">
                <select wire:model.live="anioFiltro" class="rounded-xl border-gray-200 text-sm focus:border-primary-400 focus:ring-primary-200 dark:bg-gray-900 dark:border-gray-600 dark:text-gray-100 dark:focus:border-primary-500 dark:focus:ring-primary-500">
                    <option value="">Todos los años</option>
                    @foreach ($this->aniosDisponibles() as $anio)
                        <option value="{{ $anio }}">{{ $anio }}</option>
                    @endforeach
                </select>
                <select wire:model.live="mesFiltro" class="rounded-xl border-gray-200 text-sm focus:border-primary-400 focus:ring-primary-200 dark:bg-gray-900 dark:border-gray-600 dark:text-gray-100 dark:focus:border-primary-500 dark:focus:ring-primary-500">
                    <option value="">Todos los meses</option>
                    @foreach ($this->mesesDisponibles() as $numero => $nombre)
                        <option value="{{ $numero }}">{{ $nombre }}</option>
                    @endforeach
                </select>
                @if ($anioFiltro !== '' || $mesFiltro !== '')
                    <button type="button" wire:click="limpiarFiltros" class="inline-flex items-center gap-1 rounded-full border border-gray-200 px-3 py-1.5 text-xs font-semibold text-gray-600 hover:bg-gray-50 dark:border-gray-700 dark:text-gray-300 dark:hover:bg-gray-700/50">
                        <x-icon name="x" class="h-3.5 w-3.5" />
                        Limpiar
                    </button>
                @endif
            </div>
        </div>

        <div class="-mx-0 overflow-x-auto">
            <table class="min-w-full text-sm">
                <thead>
                    <tr class="text-left text-xs font-semibold uppercase tracking-wide text-gray-400 border-b border-gray-100 dark:text-gray-500 dark:border-gray-700">
                        <th class="px-6 py-3">Empleado</th>
                        <th class="px-6 py-3">Concepto</th>
                        <th class="px-6 py-3">Fecha</th>
                        <th class="px-6 py-3">Monto</th>
                        <th class="px-6 py-3 text-right">Acciones</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-50 dark:divide-gray-700">
                    @forelse ($pagos as $pago)
                        <tr wire:key="pago-row-{{ $pago->id }}">
                            {{-- $pago->user puede ser null: PayrollPayment.user_id apunta a un
                                 User que usa SoftDeletes (App\Models\User), así que un empleado
                                 eliminado desaparece de la relación aunque su historial de pagos
                                 se conserve — ver mismo caso en resources/views/pdf/nomina-pago.blade.php. --}}
                            <td class="px-6 py-4 font-semibold text-gray-900 dark:text-gray-100">{{ $pago->user?->name ?? 'Empleado eliminado' }}</td>
                            <td class="px-6 py-4 text-gray-500 dark:text-gray-400">{{ $pago->concept }}</td>
                            <td class="px-6 py-4 text-gray-500 dark:text-gray-400">{{ $pago->payment_date->format('d M Y') }}</td>
                            <td class="px-6 py-4 font-semibold text-gray-900 dark:text-gray-100">{{ $this->mostrarOMascara('$'.number_format((float) $pago->amount, 2)) }}</td>
                            <td class="px-6 py-4">
                                <div class="flex items-center justify-end gap-1">
                                    <a href="{{ route('nomina.pagos.pdf', $pago) }}" class="rounded-lg p-1.5 text-gray-400 hover:bg-gray-50 hover:text-gray-700 dark:hover:bg-gray-700/50 dark:hover:text-gray-200" aria-label="Descargar comprobante PDF">
                                        <x-icon name="download" class="h-4 w-4" />
                                    </a>
                                    <button type="button" wire:click="editarPago({{ $pago->id }})" class="rounded-lg p-1.5 text-gray-400 hover:bg-gray-50 hover:text-gray-700 dark:hover:bg-gray-700/50 dark:hover:text-gray-200" aria-label="Editar pago">
                                        <x-icon name="pencil" class="h-4 w-4" />
                                    </button>
                                    <button type="button" wire:click="confirmarEliminarPago({{ $pago->id }})" class="rounded-lg p-1.5 text-gray-400 hover:bg-gray-50 hover:text-red-600 dark:hover:bg-gray-700/50 dark:hover:text-red-400" aria-label="Eliminar pago">
                                        <x-icon name="trash" class="h-4 w-4" />
                                    </button>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-6 py-10 text-center text-sm text-gray-500 dark:text-gray-400">
                                Aún no hay pagos de nómina registrados.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($pagos->total() > 0)
            <div class="flex flex-col sm:flex-row items-center justify-between gap-3 border-t border-gray-100 dark:border-gray-700 px-6 py-4">
                <p class="text-sm text-gray-500 dark:text-gray-400">Mostrando {{ $pagos->count() }} de {{ $pagos->total() }} pagos</p>
                <div class="flex items-center gap-1">
                    <button type="button" wire:click="previousPage" @if ($pagos->onFirstPage()) disabled @endif class="rounded-full p-2 text-gray-400 hover:bg-gray-50 disabled:opacity-40 disabled:hover:bg-transparent dark:hover:bg-gray-700/50 dark:disabled:hover:bg-transparent" aria-label="Página anterior">
                        <x-icon name="chevron-right" class="h-4 w-4 rotate-180" />
                    </button>
                    <button type="button" wire:click="nextPage" @if (! $pagos->hasMorePages()) disabled @endif class="rounded-full p-2 text-gray-400 hover:bg-gray-50 disabled:opacity-40 disabled:hover:bg-transparent dark:hover:bg-gray-700/50 dark:disabled:hover:bg-transparent" aria-label="Página siguiente">
                        <x-icon name="chevron-right" class="h-4 w-4" />
                    </button>
                </div>
            </div>
        @endif
    </div>

    @if ($showPagoModal)
        <livewire:nomina.pago-modal
            :payment-id="$editingPaymentId"
            :preselected-user-id="$preselectedUserId"
            :key="'pago-modal-'.($editingPaymentId ?? 'new-'.$pagoModalNonce)"
        />
    @endif

    @if ($showDeleteModal)
        <div
            x-data
            x-on:keydown.escape.window="$wire.cancelarEliminarPago()"
            wire:click.self="cancelarEliminarPago"
            class="fixed inset-0 z-50 flex items-center justify-center bg-gray-900/40 backdrop-blur-sm px-4"
        >
            <div class="w-full max-w-md rounded-3xl bg-white p-8 shadow-xl dark:bg-gray-800 dark:shadow-none dark:ring-1 dark:ring-white/10">
                <div class="flex items-start justify-between gap-4">
                    <div>
                        <h2 class="text-lg font-bold text-gray-900 dark:text-gray-100">Eliminar pago</h2>
                        <p class="mt-2 text-sm text-gray-500 dark:text-gray-400">¿Seguro que quieres eliminar este pago de nómina? Esta acción no se puede deshacer.</p>
                    </div>
                </div>
                <div class="mt-6 flex items-center justify-end gap-3">
                    <button type="button" wire:click="cancelarEliminarPago" class="rounded-full px-5 py-3 text-sm font-semibold text-gray-500 hover:bg-gray-100 dark:text-gray-400 dark:hover:bg-gray-700">
                        Cancelar
                    </button>
                    <button type="button" wire:click="eliminarPago" class="rounded-full bg-red-600 px-6 py-3 text-sm font-semibold text-white hover:bg-red-500">
                        Sí, eliminar
                    </button>
                </div>
            </div>
        </div>
    @endif
</div>
