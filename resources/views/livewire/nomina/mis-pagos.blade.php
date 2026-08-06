<div class="space-y-6">
    <x-page-header title="Mis pagos" subtitle="Historial de tus pagos de nómina" />
    <div class="bg-white rounded-2xl shadow-sm dark:bg-gray-800 dark:shadow-none dark:ring-1 dark:ring-white/10 overflow-hidden">
        <div class="px-6 py-4 border-b border-gray-100 dark:border-gray-700">
            <h2 class="text-base font-bold text-gray-900 dark:text-gray-100">Historial de pagos</h2>
        </div>

        <div class="-mx-0 overflow-x-auto">
            <table class="min-w-full text-sm">
                <thead>
                    <tr class="text-left text-xs font-semibold uppercase tracking-wide text-gray-400 border-b border-gray-100 dark:text-gray-500 dark:border-gray-700">
                        <th class="px-6 py-3">Concepto</th>
                        <th class="px-6 py-3">Fecha</th>
                        <th class="px-6 py-3">Monto</th>
                        <th class="px-6 py-3 text-right">Comprobante</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-50 dark:divide-gray-700">
                    @forelse ($pagos as $pago)
                        <tr wire:key="mi-pago-row-{{ $pago->id }}">
                            <td class="px-6 py-4 font-semibold text-gray-900 dark:text-gray-100">{{ $pago->concept }}</td>
                            <td class="px-6 py-4 text-gray-500 dark:text-gray-400">{{ $pago->payment_date->format('d M Y') }}</td>
                            <td class="px-6 py-4 font-semibold text-gray-900 dark:text-gray-100">${{ number_format((float) $pago->amount, 2) }}</td>
                            <td class="px-6 py-4">
                                <div class="flex items-center justify-end">
                                    <a href="{{ route('nomina.pagos.pdf', $pago) }}" class="inline-flex items-center gap-1 rounded-full border border-gray-200 px-3 py-1.5 text-xs font-semibold text-gray-600 hover:bg-gray-50 dark:border-gray-700 dark:text-gray-300 dark:hover:bg-gray-700/50">
                                        <x-icon name="download" class="h-3.5 w-3.5" />
                                        Descargar PDF
                                    </a>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="px-6 py-10 text-center text-sm text-gray-500 dark:text-gray-400">
                                Aún no tienes pagos de nómina registrados.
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
</div>
