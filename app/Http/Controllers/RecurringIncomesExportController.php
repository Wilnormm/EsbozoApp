<?php

namespace App\Http\Controllers;

use App\Models\RecurringIncome;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Exporta "Ingresos mensuales fijos" a CSV (botón "Exportar" del mockup de
 * Clientes fijos). Admin-only vía middleware de ruta (mismo criterio que
 * `facturas.reporte.pdf`) — sin re-chequeo aquí porque no expone nada que la
 * pestaña Clientes fijos (ya admin-only) no muestre.
 */
class RecurringIncomesExportController extends Controller
{
    public function __invoke(): StreamedResponse
    {
        $ingresos = RecurringIncome::with('client')->orderBy('client_id')->get();

        return response()->streamDownload(function () use ($ingresos) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['Cliente', 'Servicio', 'Monto (USD)', 'Recurrencia']);

            foreach ($ingresos as $ingreso) {
                fputcsv($out, [
                    $ingreso->client?->name,
                    $ingreso->service,
                    number_format((float) $ingreso->amount, 2, '.', ''),
                    RecurringIncome::recurrenceLabels()[$ingreso->recurrence] ?? $ingreso->recurrence,
                ]);
            }

            fclose($out);
        }, 'ingresos-fijos-'.now()->format('Y-m-d').'.csv', ['Content-Type' => 'text/csv']);
    }
}
