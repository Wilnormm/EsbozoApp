<?php

namespace App\Models;

use Database\Factories\OutOfPocketExpenseFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Gasto de empresa cubierto de su bolsillo por un admin puntual (mockup de
 * Clientes fijos, tarjeta "Aporte de {nombre}") — ver docblock de la
 * migración `create_out_of_pocket_expenses_table`.
 */
#[Fillable(['user_id', 'concept', 'amount', 'category'])]
class OutOfPocketExpense extends Model
{
    /** @use HasFactory<OutOfPocketExpenseFactory> */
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
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return array<string, string>
     */
    public static function categorias(): array
    {
        return [
            'tarjeta' => 'Tarjeta de crédito',
            'luz' => 'Servicio de luz',
            'internet' => 'Servicio de internet',
            'agua' => 'Servicio de agua',
            'software' => 'Software',
            'otro' => 'Otro',
        ];
    }

    /**
     * Ícono por categoría (ver resources/views/components/icon.blade.php).
     */
    public static function categoriaIcono(string $categoria): string
    {
        return match ($categoria) {
            'tarjeta' => 'credit-card',
            'luz' => 'bolt',
            'internet' => 'wifi',
            'agua' => 'droplet',
            'software' => 'layers',
            default => 'dots',
        };
    }
}
