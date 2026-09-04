{{--
    Modal Livewire anidado (hijo de App\Livewire\Creditos\Index) —
    crear/editar un crédito/deuda. Mismo footgun de siempre: quien abre este
    componente debe tenerlo DENTRO de su propio <div> raíz.
--}}
<div
    x-data
    x-on:keydown.escape.window="$wire.cerrar()"
    wire:click.self="cerrar"
    class="fixed inset-0 z-50 flex items-start justify-center overflow-y-auto bg-gray-900/40 backdrop-blur-sm px-4 py-10"
>
    <div class="w-full max-w-2xl rounded-3xl bg-white p-8 shadow-xl dark:bg-gray-800 dark:shadow-none dark:ring-1 dark:ring-white/10">
        <div class="flex items-start justify-between gap-4">
            <h2 class="text-xl font-bold text-gray-900 dark:text-gray-100">{{ $esNueva ? 'Nuevo registro' : 'Editar registro' }}</h2>
            <button type="button" wire:click="cerrar" class="shrink-0 text-primary-500 hover:text-primary-600 dark:text-primary-400 dark:hover:text-primary-300" aria-label="Cerrar">
                <x-icon name="x" class="h-6 w-6" />
            </button>
        </div>

        @if ($flashMessage)
            <div
                x-data
                x-init="setTimeout(() => $wire.set('flashMessage', null), 3000)"
                class="mt-4 rounded-2xl bg-emerald-50 px-4 py-2.5 text-sm font-semibold text-emerald-700 dark:bg-emerald-500/15 dark:text-emerald-300"
            >
                {{ $flashMessage }}
            </div>
        @endif

        <form wire:submit="guardar" class="mt-6 space-y-5">
            <div>
                <label class="block text-xs font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">Tipo</label>
                <div class="mt-1.5 grid grid-cols-2 gap-2">
                    <button type="button" wire:click="$set('type', 'deuda')" class="rounded-xl border px-3 py-2.5 text-sm font-semibold transition {{ $type === 'deuda' ? 'border-red-400 bg-red-50 text-red-600 dark:border-red-500 dark:bg-red-500/15 dark:text-red-300' : 'border-gray-200 text-gray-500 hover:border-gray-300 dark:border-gray-600 dark:text-gray-400' }}">
                        Deuda <span class="block font-normal text-xs opacity-70">Nosotros debemos</span>
                    </button>
                    <button type="button" wire:click="$set('type', 'credito')" class="rounded-xl border px-3 py-2.5 text-sm font-semibold transition {{ $type === 'credito' ? 'border-primary-400 bg-primary-50 text-primary-600 dark:border-primary-500 dark:bg-primary-500/15 dark:text-primary-300' : 'border-gray-200 text-gray-500 hover:border-gray-300 dark:border-gray-600 dark:text-gray-400' }}">
                        Crédito <span class="block font-normal text-xs opacity-70">Nos deben</span>
                    </button>
                </div>
                @error('type') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
            </div>

            <div>
                <label class="block text-xs font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">Nombre (persona o entidad)</label>
                <input type="text" wire:model="name" class="mt-1.5 w-full rounded-xl border-gray-200 text-sm focus:border-primary-400 focus:ring-primary-200 dark:bg-gray-900 dark:border-gray-600 dark:text-gray-100 dark:focus:border-primary-500 dark:focus:ring-primary-500">
                @error('name') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
            </div>

            <div>
                <label class="block text-xs font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">Descripción / concepto</label>
                <textarea wire:model="description" rows="2" class="mt-1.5 w-full rounded-xl border-gray-200 text-sm focus:border-primary-400 focus:ring-primary-200 dark:bg-gray-900 dark:border-gray-600 dark:text-gray-100 dark:focus:border-primary-500 dark:focus:ring-primary-500"></textarea>
                @error('description') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
            </div>

            <div class="grid grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">Monto total</label>
                    <input type="number" step="0.01" min="0" wire:model="totalAmount" class="mt-1.5 w-full rounded-xl border-gray-200 text-sm focus:border-primary-400 focus:ring-primary-200 dark:bg-gray-900 dark:border-gray-600 dark:text-gray-100 dark:focus:border-primary-500 dark:focus:ring-primary-500">
                    @error('totalAmount') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="block text-xs font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">Fecha límite (opcional)</label>
                    <input type="date" wire:model="dueDate" class="mt-1.5 w-full rounded-xl border-gray-200 text-sm focus:border-primary-400 focus:ring-primary-200 dark:bg-gray-900 dark:border-gray-600 dark:text-gray-100 dark:focus:border-primary-500 dark:focus:ring-primary-500">
                    @error('dueDate') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
                </div>
            </div>

            @if (! $esNueva)
                {{-- Abonos (brief: "un registro de cuanto se ha pagado de esa
                     deuda... hasta que llegue a 0") — solo disponible editando
                     un registro ya guardado (ver docblock de la clase). --}}
                <div wire:key="pagos-section" class="border-t border-gray-100 dark:border-gray-700 pt-5">
                    <div class="flex items-center justify-between">
                        <label class="block text-xs font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">Abonos registrados</label>
                        <span class="text-xs font-semibold text-gray-400 dark:text-gray-500">{{ $progresoPago }}%</span>
                    </div>
                    <div class="mt-1.5 h-1.5 w-full rounded-full bg-gray-100 dark:bg-gray-700 overflow-hidden">
                        <div class="h-full rounded-full bg-primary-500" style="width: {{ $progresoPago }}%"></div>
                    </div>
                    <div class="mt-2 flex items-center justify-between text-sm">
                        <span class="text-gray-500 dark:text-gray-400">Pagado: <span class="font-semibold text-gray-900 dark:text-gray-100">${{ number_format($totalPagado, 2) }}</span></span>
                        <span class="text-gray-500 dark:text-gray-400">Saldo: <span class="font-bold {{ $saldoPendiente <= 0 ? 'text-emerald-500' : 'text-gray-900 dark:text-gray-100' }}">${{ number_format($saldoPendiente, 2) }}</span></span>
                    </div>

                    <div class="mt-3 space-y-1.5">
                        @forelse ($pagos as $pago)
                            <div wire:key="pago-{{ $pago->id }}" class="flex items-center gap-2 rounded-lg border border-gray-100 dark:border-gray-700 px-3 py-2 text-sm">
                                <div class="flex-1">
                                    <span class="font-semibold text-gray-900 dark:text-gray-100">${{ number_format((float) $pago->amount, 2) }}</span>
                                    <span class="text-gray-400 dark:text-gray-500"> · {{ $pago->payment_date->format('d M, Y') }}</span>
                                    @if ($pago->notes)
                                        <span class="block text-xs text-gray-400 dark:text-gray-500">{{ $pago->notes }}</span>
                                    @endif
                                </div>
                                <button type="button" wire:click="eliminarPago({{ $pago->id }})" class="shrink-0 text-gray-400 hover:text-red-600 dark:hover:text-red-400" aria-label="Eliminar abono">
                                    <x-icon name="trash" class="h-3.5 w-3.5" />
                                </button>
                            </div>
                        @empty
                            <p class="text-xs text-gray-400">Sin abonos registrados todavía.</p>
                        @endforelse
                    </div>

                    <div class="mt-3 grid grid-cols-1 sm:grid-cols-3 gap-2">
                        <input type="number" step="0.01" min="0" wire:model="nuevoPagoMonto" placeholder="Monto" class="rounded-lg border-gray-200 text-xs focus:border-primary-400 focus:ring-primary-200 dark:bg-gray-900 dark:border-gray-600 dark:text-gray-100">
                        <input type="date" wire:model="nuevoPagoFecha" class="rounded-lg border-gray-200 text-xs focus:border-primary-400 focus:ring-primary-200 dark:bg-gray-900 dark:border-gray-600 dark:text-gray-100">
                        <button type="button" wire:click="agregarPago" class="rounded-lg bg-primary-500 px-3 py-1.5 text-xs font-semibold text-white hover:bg-primary-600">Registrar abono</button>
                    </div>
                    <input type="text" wire:model="nuevoPagoNotas" placeholder="Nota (opcional)" class="mt-2 w-full rounded-lg border-gray-200 text-xs focus:border-primary-400 focus:ring-primary-200 dark:bg-gray-900 dark:border-gray-600 dark:text-gray-100">
                    @error('nuevoPagoMonto') <p class="mt-1 text-xs text-red-600 dark:text-red-400">{{ $message }}</p> @enderror
                    @error('nuevoPagoFecha') <p class="mt-1 text-xs text-red-600 dark:text-red-400">{{ $message }}</p> @enderror
                </div>
            @endif

            <div class="flex items-center gap-3 pt-2 border-t border-gray-100 dark:border-gray-700 mt-2">
                <button type="button" wire:click="cerrar" class="flex-1 inline-flex items-center justify-center gap-2 rounded-full bg-gray-100 px-4 py-3 text-sm font-semibold text-primary-500 hover:bg-gray-200 dark:bg-gray-700 dark:hover:bg-gray-600">
                    Cancelar
                </button>
                <button type="submit" class="flex-1 inline-flex items-center justify-center gap-2 rounded-full bg-primary-500 px-4 py-3 text-sm font-semibold text-white hover:bg-primary-600">
                    Guardar
                </button>
            </div>
        </form>
    </div>
</div>
