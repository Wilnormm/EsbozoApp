<?php

namespace App\Models;

use Database\Factories\DebtFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Registro de "Créditos/Deudas" (admin-only, ver App\Livewire\Creditos\Index)
 * — `type` = 'deuda' cuando la empresa le debe a alguien, 'credito' cuando
 * alguien le debe a la empresa. Sin columna de estado propia: siempre se
 * deriva de `total_amount` contra la suma de `payments()` (ver
 * `saldoPendiente()`), así que no puede desincronizarse de los abonos
 * reales.
 *
 * @property float $total_amount
 */
#[Fillable(['type', 'name', 'description', 'total_amount', 'due_date', 'created_by'])]
class Debt extends Model
{
    /** @use HasFactory<DebtFactory> */
    use HasFactory, SoftDeletes;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'total_amount' => 'decimal:2',
            'due_date' => 'date',
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function tipoLabels(): array
    {
        return [
            'deuda' => 'Deuda',
            'credito' => 'Crédito',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function creador(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * Abonos registrados contra este crédito/deuda (brief: "un registro de
     * cuanto se ha pagado... hasta que llegue a 0").
     *
     * @return HasMany<DebtPayment, $this>
     */
    public function payments(): HasMany
    {
        return $this->hasMany(DebtPayment::class)->orderByDesc('payment_date')->orderByDesc('id');
    }

    /**
     * Suma de abonos ya registrados — sobre la relación ya cargada cuando el
     * caller hizo `with('payments')` (mismo criterio que
     * `App\Models\Card::progresoTareas()`), o vía lazy-load si no.
     */
    public function totalPagado(): float
    {
        return (float) $this->payments->sum('amount');
    }

    /**
     * Cuánto falta por saldar. Nunca negativo: un abono que exceda el total
     * (corrección/redondeo) deja el saldo en 0, no en negativo.
     */
    public function saldoPendiente(): float
    {
        return max(0.0, round((float) $this->total_amount - $this->totalPagado(), 2));
    }

    public function estaSaldada(): bool
    {
        return $this->saldoPendiente() <= 0.0;
    }

    /**
     * Porcentaje 0-100 ya pagado, para la barra de progreso — mismo cálculo
     * que `App\Models\Card::progresoTareas()` pero sobre monto en vez de
     * conteo de tareas.
     */
    public function progresoPago(): int
    {
        $total = (float) $this->total_amount;

        if ($total <= 0.0) {
            return 100;
        }

        return (int) round(min(100, ($this->totalPagado() / $total) * 100));
    }
}
