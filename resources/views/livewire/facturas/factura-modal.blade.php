{{--
    Modal Livewire anidado (hijo de App\Livewire\Facturas\Index). Sigue el
    sistema de diseño de "Crear nueva factura.jpg" / "Editar factura.jpg"
    (3 secciones: Datos del cliente / Detalles de facturación / Servicio a
    facturar).

    ⚠️ Footgun CRÍTICO de Livewire heredado de Fase 4 (ver brief Fase 5 y
    resources/views/livewire/proyectos/proyecto-modal.blade.php): TODO este
    modal — las 3 secciones Y las filas dinámicas de items (agregar/quitar)
    — vive dentro del único <div class="fixed inset-0 ..."> de más abajo, que
    es la raíz que Livewire rastrea (wire:id) para este componente. Nada de
    este árbol puede quedar como hermano después del </div> de cierre: el
    morph real del navegador nunca lo aplicaría (aunque Livewire::test(...)
    ->html() sí lo incluya). Verificado visualmente en /browse que
    agregar/quitar fila y el total en vivo (cantidad × valor unitario)
    reaccionan de verdad en el DOM.

    Mismo footgun aplica al bloque @if ($showClienteModal) <livewire:clientes.
    cliente-modal ... /> de más abajo (patrón calcado de ProyectoModal): DEBE
    quedar anidado dentro de este mismo <div> raíz, nunca como hermano.
--}}
<div
    x-data
    x-on:keydown.escape.window="$wire.cerrar()"
    wire:click.self="cerrar"
    class="fixed inset-0 z-50 flex items-start justify-center overflow-y-auto bg-gray-900/40 backdrop-blur-sm px-4 py-10"
>
    <div class="w-full max-w-2xl rounded-3xl bg-white p-8 shadow-xl dark:bg-gray-800 dark:shadow-none dark:ring-1 dark:ring-white/10">
        <div class="flex items-center justify-between">
            <div>
                <h2 class="text-2xl font-bold text-gray-900 dark:text-gray-100">
                    {{ $invoiceId ? 'Edición de factura' : 'Crear nueva factura' }}
                </h2>
                <p class="mt-1 text-sm italic text-gray-500 dark:text-gray-400">
                    {{ $invoiceId ? 'Edita los detalles para emitir el comprobante fiscal.' : 'Completa los detalles para emitir el nuevo comprobante fiscal.' }}
                </p>
            </div>
            <button type="button" wire:click="cerrar" class="text-primary-500 hover:text-primary-600 dark:hover:text-primary-400" aria-label="Cerrar">
                <x-icon name="x" class="h-6 w-6" />
            </button>
        </div>

        <form wire:submit.prevent="guardar" class="mt-6 space-y-6">
            {{-- Sección 1: Datos del cliente --}}
            <div>
                <h3 class="flex items-center gap-2 text-sm font-bold text-gray-900 dark:text-gray-100">
                    <x-icon name="user" class="h-4 w-4 text-primary-500" />
                    Datos del cliente
                </h3>

                <div class="mt-3">
                    <div class="flex items-center justify-between">
                        <label class="block text-xs font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">Cliente existente</label>
                        <button type="button" wire:click="crearNuevoCliente" class="inline-flex items-center gap-1 text-xs font-semibold text-primary-500 hover:text-primary-600 dark:text-primary-400 dark:hover:text-primary-300">
                            <x-icon name="plus" class="h-3.5 w-3.5" />
                            Crear nuevo cliente
                        </button>
                    </div>
                    <select wire:model.live="clientId" class="mt-1.5 w-full rounded-xl border-gray-200 text-sm focus:border-primary-400 focus:ring-primary-200 dark:bg-gray-900 dark:border-gray-600 dark:text-gray-100 dark:placeholder:text-gray-500 dark:focus:border-primary-500 dark:focus:ring-primary-500">
                        <option value="">Seleccionar cliente existente</option>
                        @foreach ($clientes as $cliente)
                            <option value="{{ $cliente->id }}">{{ $cliente->name }}</option>
                        @endforeach
                    </select>
                    @error('clientId') <p class="mt-1 text-xs text-red-600 dark:text-red-400">{{ $message }}</p> @enderror
                </div>

                <div class="mt-4 grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">Nombre completo / Razón social</label>
                        <input type="text" wire:model="clientName" placeholder="Pablo Pérez" class="mt-1.5 w-full rounded-xl border-gray-200 text-sm focus:border-primary-400 focus:ring-primary-200 dark:bg-gray-900 dark:border-gray-600 dark:text-gray-100 dark:placeholder:text-gray-500 dark:focus:border-primary-500 dark:focus:ring-primary-500">
                        @error('clientName') <p class="mt-1 text-xs text-red-600 dark:text-red-400">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="block text-xs font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">Nro identificación</label>
                        <input type="text" wire:model="clientTaxId" placeholder="900.123.456-1" class="mt-1.5 w-full rounded-xl border-gray-200 text-sm focus:border-primary-400 focus:ring-primary-200 dark:bg-gray-900 dark:border-gray-600 dark:text-gray-100 dark:placeholder:text-gray-500 dark:focus:border-primary-500 dark:focus:ring-primary-500">
                        @error('clientTaxId') <p class="mt-1 text-xs text-red-600 dark:text-red-400">{{ $message }}</p> @enderror
                    </div>
                    {{--
                        Ciudad sigue sin pedirse aquí — se toma de
                        Client::city al guardar. Dirección sí se pide y se
                        precarga sola al elegir cliente (updatedClientId()).
                    --}}
                    <div class="sm:col-span-2">
                        <label class="block text-xs font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">Dirección</label>
                        <input type="text" wire:model="clientAddress" placeholder="Calle 9 #80F - 14" class="mt-1.5 w-full rounded-xl border-gray-200 text-sm focus:border-primary-400 focus:ring-primary-200 dark:bg-gray-900 dark:border-gray-600 dark:text-gray-100 dark:placeholder:text-gray-500 dark:focus:border-primary-500 dark:focus:ring-primary-500">
                        @error('clientAddress') <p class="mt-1 text-xs text-red-600 dark:text-red-400">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="block text-xs font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">País</label>
                        <input type="text" wire:model="clientCountry" placeholder="Colombia" class="mt-1.5 w-full rounded-xl border-gray-200 text-sm focus:border-primary-400 focus:ring-primary-200 dark:bg-gray-900 dark:border-gray-600 dark:text-gray-100 dark:placeholder:text-gray-500 dark:focus:border-primary-500 dark:focus:ring-primary-500">
                        @error('clientCountry') <p class="mt-1 text-xs text-red-600 dark:text-red-400">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="block text-xs font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">Teléfono</label>
                        <input type="text" wire:model="clientPhone" placeholder="+00 000 000 0000" class="mt-1.5 w-full rounded-xl border-gray-200 text-sm focus:border-primary-400 focus:ring-primary-200 dark:bg-gray-900 dark:border-gray-600 dark:text-gray-100 dark:placeholder:text-gray-500 dark:focus:border-primary-500 dark:focus:ring-primary-500">
                        @error('clientPhone') <p class="mt-1 text-xs text-red-600 dark:text-red-400">{{ $message }}</p> @enderror
                    </div>
                    <div class="sm:col-span-2">
                        <label class="block text-xs font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">Correo electrónico</label>
                        <input type="email" wire:model="clientEmail" placeholder="cliente@tucorreo.com" class="mt-1.5 w-full rounded-xl border-gray-200 text-sm focus:border-primary-400 focus:ring-primary-200 dark:bg-gray-900 dark:border-gray-600 dark:text-gray-100 dark:placeholder:text-gray-500 dark:focus:border-primary-500 dark:focus:ring-primary-500">
                        @error('clientEmail') <p class="mt-1 text-xs text-red-600 dark:text-red-400">{{ $message }}</p> @enderror
                    </div>
                </div>
            </div>

            {{-- Sección 2: Detalles de facturación --}}
            <div class="rounded-2xl bg-gray-50 dark:bg-gray-900/40 p-4">
                <h3 class="flex items-center gap-2 text-sm font-bold text-gray-900 dark:text-gray-100">
                    <x-icon name="calendar" class="h-4 w-4 text-primary-500" />
                    Detalles de facturación
                </h3>

                <div class="mt-3 grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">Fecha de pedido</label>
                        <input type="date" wire:model="issueDate" class="mt-1.5 w-full rounded-xl border-gray-200 text-sm focus:border-primary-400 focus:ring-primary-200 dark:bg-gray-900 dark:border-gray-600 dark:text-gray-100 dark:placeholder:text-gray-500 dark:focus:border-primary-500 dark:focus:ring-primary-500">
                        @error('issueDate') <p class="mt-1 text-xs text-red-600 dark:text-red-400">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="block text-xs font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">Fecha de vencimiento</label>
                        <input type="date" wire:model="dueDate" class="mt-1.5 w-full rounded-xl border-gray-200 text-sm focus:border-primary-400 focus:ring-primary-200 dark:bg-gray-900 dark:border-gray-600 dark:text-gray-100 dark:placeholder:text-gray-500 dark:focus:border-primary-500 dark:focus:ring-primary-500">
                        @error('dueDate') <p class="mt-1 text-xs text-red-600 dark:text-red-400">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="block text-xs font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">Fecha de cobro programada</label>
                        <input type="date" wire:model="scheduledCollectionDate" class="mt-1.5 w-full rounded-xl border-gray-200 text-sm focus:border-primary-400 focus:ring-primary-200 dark:bg-gray-900 dark:border-gray-600 dark:text-gray-100 dark:placeholder:text-gray-500 dark:focus:border-primary-500 dark:focus:ring-primary-500">
                        @error('scheduledCollectionDate') <p class="mt-1 text-xs text-red-600 dark:text-red-400">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="block text-xs font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">Formato de pago</label>
                        <select wire:model="paymentMethod" class="mt-1.5 w-full rounded-xl border-gray-200 text-sm focus:border-primary-400 focus:ring-primary-200 dark:bg-gray-900 dark:border-gray-600 dark:text-gray-100 dark:placeholder:text-gray-500 dark:focus:border-primary-500 dark:focus:ring-primary-500">
                            @foreach ($this->metodosPago() as $value => $label)
                                <option value="{{ $value }}">{{ $label }}</option>
                            @endforeach
                        </select>
                        @error('paymentMethod') <p class="mt-1 text-xs text-red-600 dark:text-red-400">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="block text-xs font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">Tipo de moneda</label>
                        <select wire:model="currency" class="mt-1.5 w-full rounded-xl border-gray-200 text-sm focus:border-primary-400 focus:ring-primary-200 dark:bg-gray-900 dark:border-gray-600 dark:text-gray-100 dark:placeholder:text-gray-500 dark:focus:border-primary-500 dark:focus:ring-primary-500">
                            @foreach ($this->monedas() as $value => $label)
                                <option value="{{ $value }}">{{ $label }}</option>
                            @endforeach
                        </select>
                        @error('currency') <p class="mt-1 text-xs text-red-600 dark:text-red-400">{{ $message }}</p> @enderror
                    </div>
                </div>
            </div>

            {{-- Sección 3: Servicio a facturar (items dinámicos) --}}
            <div>
                <div class="flex items-center justify-between">
                    <h3 class="flex items-center gap-2 text-sm font-bold text-gray-900 dark:text-gray-100">
                        <x-icon name="invoice" class="h-4 w-4 text-primary-500" />
                        Servicio a facturar
                    </h3>
                    <button type="button" wire:click="agregarItem" class="inline-flex items-center gap-1 text-xs font-semibold text-primary-500 hover:text-primary-600 dark:hover:text-primary-400">
                        <x-icon name="plus" class="h-3.5 w-3.5" />
                        Agregar servicio
                    </button>
                </div>

                <div class="mt-3 space-y-3">
                    <div class="hidden sm:grid grid-cols-12 gap-2 px-1 text-xs font-semibold uppercase tracking-wide text-gray-400 dark:text-gray-500">
                        <span class="col-span-5">Descripción del servicio</span>
                        <span class="col-span-2">Cantidad</span>
                        <span class="col-span-2">Valor unitario</span>
                        <span class="col-span-2">Valor total</span>
                    </div>

                    @foreach ($items as $index => $item)
                        <div wire:key="factura-item-{{ $index }}" class="grid grid-cols-12 gap-2 items-start">
                            <div class="col-span-12 sm:col-span-5 space-y-1.5">
                                <input
                                    type="text"
                                    wire:model.live="items.{{ $index }}.description"
                                    placeholder="Servicio"
                                    class="w-full rounded-xl border-gray-200 text-sm focus:border-primary-400 focus:ring-primary-200 dark:bg-gray-900 dark:border-gray-600 dark:text-gray-100 dark:placeholder:text-gray-500 dark:focus:border-primary-500 dark:focus:ring-primary-500"
                                >
                                @error("items.{$index}.description") <p class="mt-1 text-xs text-red-600 dark:text-red-400">{{ $message }}</p> @enderror

                                <textarea
                                    wire:model.live="items.{{ $index }}.notes"
                                    placeholder="Notas o detalles adicionales (opcional)"
                                    rows="2"
                                    class="w-full rounded-xl border-gray-200 text-xs focus:border-primary-400 focus:ring-primary-200 dark:bg-gray-900 dark:border-gray-600 dark:text-gray-100 dark:placeholder:text-gray-500 dark:focus:border-primary-500 dark:focus:ring-primary-500"
                                ></textarea>
                                @error("items.{$index}.notes") <p class="mt-1 text-xs text-red-600 dark:text-red-400">{{ $message }}</p> @enderror
                            </div>
                            <div class="col-span-4 sm:col-span-2">
                                <input
                                    type="number"
                                    step="0.01"
                                    min="0"
                                    wire:model.live="items.{{ $index }}.quantity"
                                    class="w-full rounded-xl border-gray-200 text-sm focus:border-primary-400 focus:ring-primary-200 dark:bg-gray-900 dark:border-gray-600 dark:text-gray-100 dark:placeholder:text-gray-500 dark:focus:border-primary-500 dark:focus:ring-primary-500"
                                >
                                @error("items.{$index}.quantity") <p class="mt-1 text-xs text-red-600 dark:text-red-400">{{ $message }}</p> @enderror
                            </div>
                            <div class="col-span-4 sm:col-span-2">
                                <input
                                    type="number"
                                    step="0.01"
                                    min="0"
                                    wire:model.live="items.{{ $index }}.unit_price"
                                    class="w-full rounded-xl border-gray-200 text-sm focus:border-primary-400 focus:ring-primary-200 dark:bg-gray-900 dark:border-gray-600 dark:text-gray-100 dark:placeholder:text-gray-500 dark:focus:border-primary-500 dark:focus:ring-primary-500"
                                >
                                @error("items.{$index}.unit_price") <p class="mt-1 text-xs text-red-600 dark:text-red-400">{{ $message }}</p> @enderror
                            </div>
                            <div class="col-span-3 sm:col-span-2 flex items-center rounded-xl bg-red-50 px-3 py-2.5 text-sm font-bold text-primary-600 dark:bg-red-500/15 dark:text-primary-400" data-testid="item-total-{{ $index }}">
                                ${{ number_format($this->lineTotal($item), 2) }}
                            </div>
                            <div class="col-span-1 flex items-start justify-end pt-2">
                                @if (count($items) > 1)
                                    <button type="button" wire:click="quitarItem({{ $index }})" class="text-gray-400 hover:text-red-600 dark:hover:text-red-400" aria-label="Quitar servicio">
                                        <x-icon name="x" class="h-4 w-4" />
                                    </button>
                                @endif
                            </div>
                        </div>
                    @endforeach

                    @error('items') <p class="text-xs text-red-600 dark:text-red-400">{{ $message }}</p> @enderror
                </div>

                <div class="mt-4 flex items-center justify-end gap-3 border-t border-gray-100 dark:border-gray-700 pt-4">
                    <span class="text-sm font-semibold text-gray-500 dark:text-gray-400">Total de la factura</span>
                    <span class="text-xl font-bold text-gray-900 dark:text-gray-100" data-testid="factura-total">${{ number_format($this->granTotal(), 2) }}</span>
                </div>
            </div>

            <div class="flex items-center justify-end gap-3 pt-2">
                <button type="button" wire:click="cerrar" class="rounded-full px-5 py-3 text-sm font-semibold text-gray-500 hover:bg-gray-100 dark:text-gray-400 dark:hover:bg-gray-700">
                    Cancelar
                </button>
                <button type="submit" class="inline-flex items-center gap-2 rounded-full bg-primary-500 px-6 py-3 text-sm font-semibold text-white hover:bg-primary-600">
                    {{ $invoiceId ? 'Actualizar factura' : 'Crear nueva factura' }}
                    <x-icon name="{{ $invoiceId ? 'refresh' : 'arrow-right' }}" class="h-4 w-4" />
                </button>
            </div>
        </form>
    </div>

    @if ($showClienteModal)
        <livewire:clientes.cliente-modal :key="'cliente-modal-en-factura-'.$clienteModalNonce" />
    @endif
</div>
