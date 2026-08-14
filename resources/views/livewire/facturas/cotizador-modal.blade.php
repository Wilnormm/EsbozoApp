{{--
    Modal Livewire anidado (hijo de App\Livewire\Facturas\Index) — cotizador
    de precios, no persiste nada (ver docblock de CotizadorModal). Mismo
    footgun de siempre: TODO este componente vive dentro de un único <div>
    raíz, quien lo abre debe anidarlo dentro del suyo.
--}}
<div
    x-data
    x-on:keydown.escape.window="$wire.cerrar()"
    wire:click.self="cerrar"
    class="fixed inset-0 z-50 flex items-start justify-center overflow-y-auto bg-gray-900/40 backdrop-blur-sm px-4 py-10"
>
    <div class="w-full max-w-3xl rounded-3xl bg-white p-8 shadow-xl dark:bg-gray-800 dark:shadow-none dark:ring-1 dark:ring-white/10">
        <div class="flex items-center justify-between">
            <div>
                <h2 class="text-2xl font-bold text-gray-900 dark:text-gray-100">Cotizador de precios</h2>
                <p class="mt-1 text-sm italic text-gray-500 dark:text-gray-400">Calcula el costo real y la ganancia de cada servicio antes de facturar — nada aquí se guarda.</p>
            </div>
            <button type="button" wire:click="cerrar" class="text-primary-500 hover:text-primary-600 dark:hover:text-primary-400" aria-label="Cerrar">
                <x-icon name="x" class="h-6 w-6" />
            </button>
        </div>

        <div class="mt-6 space-y-6">
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">Cliente (opcional)</label>
                    <select wire:model="clienteId" class="mt-1.5 w-full rounded-xl border-gray-200 text-sm focus:border-primary-400 focus:ring-primary-200 dark:bg-gray-900 dark:border-gray-600 dark:text-gray-100 dark:focus:border-primary-500 dark:focus:ring-primary-500">
                        <option value="">Sin cliente</option>
                        @foreach ($this->clientesDisponibles() as $cliente)
                            <option value="{{ $cliente->id }}">{{ $cliente->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">Moneda</label>
                    <select wire:model.live="currency" class="mt-1.5 w-full rounded-xl border-gray-200 text-sm focus:border-primary-400 focus:ring-primary-200 dark:bg-gray-900 dark:border-gray-600 dark:text-gray-100 dark:focus:border-primary-500 dark:focus:ring-primary-500">
                        @foreach ($this->monedas() as $value => $label)
                            <option value="{{ $value }}">{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div>
                <div class="flex items-center justify-between">
                    <h3 class="flex items-center gap-2 text-sm font-bold text-gray-900 dark:text-gray-100">
                        <x-icon name="invoice" class="h-4 w-4 text-primary-500" />
                        Servicios a cotizar
                    </h3>
                    <button type="button" wire:click="agregarItem" class="inline-flex items-center gap-1 text-xs font-semibold text-primary-500 hover:text-primary-600 dark:hover:text-primary-400">
                        <x-icon name="plus" class="h-3.5 w-3.5" />
                        Agregar servicio
                    </button>
                </div>

                <div class="mt-3 space-y-3">
                    @foreach ($items as $index => $item)
                        <div wire:key="cotizador-item-{{ $index }}" class="rounded-2xl border border-gray-100 dark:border-gray-700 p-4 space-y-3">
                            <div class="flex items-start justify-between gap-2">
                                <input
                                    type="text"
                                    wire:model.live="items.{{ $index }}.description"
                                    placeholder="Servicio (p. ej. Video promocional)"
                                    class="flex-1 rounded-xl border-gray-200 text-sm focus:border-primary-400 focus:ring-primary-200 dark:bg-gray-900 dark:border-gray-600 dark:text-gray-100 dark:placeholder:text-gray-500 dark:focus:border-primary-500 dark:focus:ring-primary-500"
                                >
                                @if (count($items) > 1)
                                    <button type="button" wire:click="quitarItem({{ $index }})" class="shrink-0 text-gray-400 hover:text-red-600 dark:hover:text-red-400 mt-2" aria-label="Quitar servicio">
                                        <x-icon name="x" class="h-4 w-4" />
                                    </button>
                                @endif
                            </div>

                            <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
                                <div class="col-span-2 sm:col-span-1">
                                    <label class="block text-xs font-semibold uppercase tracking-wide text-gray-400 dark:text-gray-500">Empleado</label>
                                    <select wire:model.live="items.{{ $index }}.empleadoId" class="mt-1 w-full rounded-xl border-gray-200 text-xs focus:border-primary-400 focus:ring-primary-200 dark:bg-gray-900 dark:border-gray-600 dark:text-gray-100">
                                        <option value="">Sin asignar</option>
                                        @foreach ($this->empleadosDisponibles() as $empleado)
                                            <option value="{{ $empleado->id }}">{{ $empleado->name }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div>
                                    <label class="block text-xs font-semibold uppercase tracking-wide text-gray-400 dark:text-gray-500">Tiempo</label>
                                    <input type="number" step="0.5" min="0" wire:model.live="items.{{ $index }}.cantidad" class="mt-1 w-full rounded-xl border-gray-200 text-xs focus:border-primary-400 focus:ring-primary-200 dark:bg-gray-900 dark:border-gray-600 dark:text-gray-100">
                                </div>
                                <div>
                                    <label class="block text-xs font-semibold uppercase tracking-wide text-gray-400 dark:text-gray-500">Unidad</label>
                                    <select wire:model.live="items.{{ $index }}.unidad" class="mt-1 w-full rounded-xl border-gray-200 text-xs focus:border-primary-400 focus:ring-primary-200 dark:bg-gray-900 dark:border-gray-600 dark:text-gray-100">
                                        <option value="horas">Horas</option>
                                        <option value="dias">Días</option>
                                    </select>
                                </div>
                                <div>
                                    <label class="block text-xs font-semibold uppercase tracking-wide text-gray-400 dark:text-gray-500">Precio a cobrar</label>
                                    <input type="number" step="0.01" min="0" wire:model.live="items.{{ $index }}.precio" class="mt-1 w-full rounded-xl border-gray-200 text-xs focus:border-primary-400 focus:ring-primary-200 dark:bg-gray-900 dark:border-gray-600 dark:text-gray-100">
                                </div>
                            </div>

                            <div class="flex flex-wrap items-center justify-between gap-2 rounded-xl bg-gray-50 dark:bg-gray-900 px-4 py-2.5 text-xs font-semibold">
                                <span class="text-gray-500 dark:text-gray-400">Costo real: ${{ number_format($this->costoItem($item), 2) }}</span>
                                @php $ganancia = $this->gananciaItem($item); @endphp
                                <span class="{{ $ganancia >= 0 ? 'text-emerald-600 dark:text-emerald-400' : 'text-red-600 dark:text-red-400' }}">
                                    {{ $ganancia >= 0 ? 'Ganancia' : 'Pérdida' }}: {{ $ganancia >= 0 ? '+' : '−' }}${{ number_format(abs($ganancia), 2) }}
                                </span>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>

            <div class="grid grid-cols-3 gap-3 border-t border-gray-100 dark:border-gray-700 pt-4">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-wide text-gray-400 dark:text-gray-500">Costo total</p>
                    <p class="mt-1 text-lg font-bold text-gray-900 dark:text-gray-100">${{ number_format($this->costoTotal(), 2) }}</p>
                </div>
                <div>
                    <p class="text-xs font-semibold uppercase tracking-wide text-gray-400 dark:text-gray-500">Precio total</p>
                    <p class="mt-1 text-lg font-bold text-gray-900 dark:text-gray-100">${{ number_format($this->precioTotal(), 2) }}</p>
                </div>
                @php $gananciaTotal = $this->gananciaTotal(); @endphp
                <div>
                    <p class="text-xs font-semibold uppercase tracking-wide text-primary-500">Ganancia total</p>
                    <p class="mt-1 text-lg font-bold {{ $gananciaTotal >= 0 ? 'text-emerald-600 dark:text-emerald-400' : 'text-red-600 dark:text-red-400' }}">
                        {{ $gananciaTotal >= 0 ? '+' : '−' }}${{ number_format(abs($gananciaTotal), 2) }}
                    </p>
                </div>
            </div>

            <div class="flex items-center justify-end gap-3 pt-2">
                <button type="button" wire:click="cerrar" class="inline-flex items-center justify-center gap-2 rounded-full bg-gray-100 px-5 py-3 text-sm font-semibold text-primary-500 hover:bg-gray-200 dark:bg-gray-700 dark:hover:bg-gray-600">
                    Cerrar
                </button>
                <button type="button" wire:click="descargarPdf" class="inline-flex items-center justify-center gap-2 rounded-full bg-primary-500 px-5 py-3 text-sm font-semibold text-white hover:bg-primary-600">
                    <x-icon name="download" class="h-4 w-4" />
                    Descargar PDF
                </button>
            </div>
        </div>
    </div>
</div>
