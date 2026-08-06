<?php

namespace App\Models;

use Database\Factories\CardFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Tarjeta suelta del tablero (sin proyecto asociado obligatorio) — ver
 * docblock de la migración `create_cards_table` para el alcance elegido.
 * Sí tiene adjuntos e historial de actividad (mismo patrón que `Project`,
 * ver `App\Models\CardAttachment`/`CardActivityLog`) — solo hitos quedan
 * exclusivos de la gestión formal de proyectos.
 *
 * `delivery_date` (antes `due_date`) y `order_date` separan "para cuándo
 * debe estar lista" de "cuándo se pidió" (brief: mockup de detalle de
 * tarjeta — "Fecha de pedido" + "Fecha de entrega"). `service` es un string
 * suelto (slug del catálogo `App\Models\Service`, SIN foreign key) —
 * mismo criterio ya establecido en `Project::service`/`serviceLabels()`,
 * opcional aquí a diferencia de Project.
 */
#[Fillable(['board_column_id', 'client_id', 'service', 'title', 'description', 'order_date', 'delivery_date', 'completed_at', 'archived_at', 'position'])]
class Card extends Model
{
    /** @use HasFactory<CardFactory> */
    use HasFactory, SoftDeletes;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'order_date' => 'date',
            'delivery_date' => 'date',
            'completed_at' => 'datetime',
            'archived_at' => 'datetime',
            'position' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<BoardColumn, $this>
     */
    public function boardColumn(): BelongsTo
    {
        return $this->belongsTo(BoardColumn::class);
    }

    /**
     * @return BelongsTo<Client, $this>
     */
    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    /**
     * Nombre en español del servicio de esta tarjeta (derivado, no es
     * columna) — mismo patrón que `Project::serviceLabel()`. Vacío si la
     * tarjeta no tiene servicio asignado (a diferencia de Project, aquí es
     * opcional).
     */
    protected function serviceLabel(): Attribute
    {
        return Attribute::make(
            get: fn (): string => $this->service ? (Service::labels()[$this->service] ?? $this->service) : '',
        );
    }

    /**
     * @return BelongsToMany<User, $this>
     */
    public function assignedUsers(): BelongsToMany
    {
        return $this->belongsToMany(User::class)->withTimestamps();
    }

    /**
     * @return BelongsToMany<Label, $this>
     */
    public function labels(): BelongsToMany
    {
        return $this->belongsToMany(Label::class);
    }

    /**
     * Checklist "Tareas" (subtareas) — brief: mockup de detalle de tarjeta,
     * sección "Tareas" con checkbox por ítem y barra de progreso.
     *
     * @return HasMany<CardTask, $this>
     */
    public function tasks(): HasMany
    {
        return $this->hasMany(CardTask::class)->orderBy('position');
    }

    /**
     * Porcentaje 0-100 de subtareas marcadas como hechas — 0 si no hay
     * ninguna (evita división por cero), redondeado al entero más cercano
     * para la barra de progreso.
     */
    public function progresoTareas(): int
    {
        $total = $this->tasks->count();

        if ($total === 0) {
            return 0;
        }

        return (int) round(($this->tasks->where('is_done', true)->count() / $total) * 100);
    }

    /**
     * @return HasMany<CardAttachment, $this>
     */
    public function attachments(): HasMany
    {
        return $this->hasMany(CardAttachment::class)->latest();
    }

    /**
     * @return HasMany<CardActivityLog, $this>
     */
    public function activityLogs(): HasMany
    {
        return $this->hasMany(CardActivityLog::class)->latest();
    }

    /**
     * Registra una entrada en el historial de modificaciones de la tarjeta —
     * mismo patrón que `Project::registrarActividad()`.
     */
    public function registrarActividad(string $descripcion, ?int $userId = null): void
    {
        $this->activityLogs()->create([
            'user_id' => $userId ?? auth()->id(),
            'description' => $descripcion,
        ]);
    }
}
