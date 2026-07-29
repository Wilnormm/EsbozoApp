<?php

namespace App\Models;

use Database\Factories\OverheadExpenseFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Gastos fijos diarios de la agencia (Internet/Luz/Oficina) — alimenta la
 * Calculadora de costo de producción (`App\Livewire\Calculadora\Index`).
 * Mismo patrón que `App\Models\ExchangeRate`: historial append-only, siempre
 * se usa el más reciente vía {@see latestSetting()}.
 */
#[Fillable(['internet', 'luz', 'oficina', 'created_by'])]
class OverheadExpense extends Model
{
    /** @use HasFactory<OverheadExpenseFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'internet' => 'decimal:2',
            'luz' => 'decimal:2',
            'oficina' => 'decimal:2',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * Más reciente por `id` (no `created_at`): dos filas creadas dentro del
     * mismo segundo (p. ej. la semilla de la migración y un guardado
     * inmediato después en el mismo request/test) tendrían el mismo
     * `created_at` y `latest()` por fecha desempataría de forma no
     * determinística.
     */
    public static function latestSetting(): ?self
    {
        return static::latest('id')->first();
    }

    /**
     * Gasto fijo total del día (Internet + Luz + Oficina) — se suma COMPLETO
     * al costo de cada empleado en la calculadora, no se reparte entre
     * ellos: representa lo que le cuesta a la empresa operar ese día sin
     * importar cuántos empleados estén trabajando en él.
     */
    public function totalDiario(): float
    {
        return (float) $this->internet + (float) $this->luz + (float) $this->oficina;
    }

    /**
     * Mismo total pero prorrateado a una jornada de 8 horas — mismo criterio
     * que la columna "Hora + Gastos" de la tabla de costos de la agencia.
     */
    public function totalHorario(): float
    {
        return round($this->totalDiario() / 8, 2);
    }
}
