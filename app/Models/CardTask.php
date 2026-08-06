<?php

namespace App\Models;

use Database\Factories\CardTaskFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Ítem del checklist "Tareas" de una tarjeta (brief: mockup de detalle de
 * tarjeta — subtareas con checkbox y barra de progreso). Ver
 * `App\Models\Card::tasks()`/`progresoTareas()`.
 */
#[Fillable(['card_id', 'description', 'is_done', 'position'])]
class CardTask extends Model
{
    /** @use HasFactory<CardTaskFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_done' => 'boolean',
            'position' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<Card, $this>
     */
    public function card(): BelongsTo
    {
        return $this->belongsTo(Card::class);
    }
}
