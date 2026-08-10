<?php

namespace App\Models;

use Database\Factories\RecurringIncomeFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Línea de "ingreso mensual fijo" (mockup de Clientes fijos) — presupuesto
 * recurrente mantenido a mano por el admin, independiente de las facturas
 * (`Invoice`) realmente emitidas. Ver docblock de la migración
 * `create_recurring_incomes_table`.
 */
#[Fillable(['client_id', 'service', 'amount', 'recurrence'])]
class RecurringIncome extends Model
{
    /** @use HasFactory<RecurringIncomeFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
        ];
    }

    /**
     * @return BelongsTo<Client, $this>
     */
    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    /**
     * @return array<string, string>
     */
    public static function recurrenceLabels(): array
    {
        return [
            'mensual' => 'Mensual',
            'variable' => 'Variable',
        ];
    }
}
