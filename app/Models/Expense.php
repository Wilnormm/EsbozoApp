<?php

namespace App\Models;

use Database\Factories\ExpenseFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable(['concept', 'category', 'amount', 'provider', 'payment_method', 'status', 'date'])]
class Expense extends Model
{
    /** @use HasFactory<ExpenseFactory> */
    use HasFactory, SoftDeletes;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'date' => 'date',
        ];
    }

    /**
     * Catálogo de categorías de egreso (slug => etiqueta) — mismo patrón que
     * `App\Models\Service::labels()`: string libre en la columna, sin FK, el
     * conjunto válido vive solo aquí y en `ExpenseModal::rules()`.
     *
     * @return array<string, string>
     */
    public static function categorias(): array
    {
        return [
            // Categoría explícita para gastos fijos generales de la agencia
            // (renta, suscripciones, etc.) — brief: "los gastos fijos deben
            // registrarse en una categoría de gastos fijos", NO mediante la
            // Calculadora (App\Models\OverheadExpense es un dato distinto:
            // costo por hora/día de un empleado, no un egreso real).
            'gastos_fijos' => 'Gastos fijos',
            'hosting_servidores' => 'Hosting & Servidores',
            'servicios' => 'Servicios',
            'nomina' => 'Nómina',
            'herramientas' => 'Herramientas',
            'marketing' => 'Marketing',
            'otros' => 'Otros',
        ];
    }

    /**
     * Clasificación Fijo/Variable automática por categoría (brief: "Fijos vs
     * Variables" del mockup de Egresos) — decisión explícita del usuario de
     * NO pedir este dato a mano en cada egreso, derivarlo siempre de la
     * categoría elegida.
     */
    public static function categoriaEsFija(string $categoria): bool
    {
        return in_array($categoria, ['gastos_fijos', 'hosting_servidores', 'servicios', 'nomina'], true);
    }

    /**
     * @return array<string, string>
     */
    public static function metodosPagoLabels(): array
    {
        return [
            'transferencia' => 'Transferencia',
            'tarjeta' => 'Tarjeta de crédito',
            'efectivo' => 'Efectivo',
            'otro' => 'Otro',
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function estadosLabels(): array
    {
        return [
            'pagado' => 'Pagado',
            'pendiente' => 'Pendiente',
        ];
    }
}
