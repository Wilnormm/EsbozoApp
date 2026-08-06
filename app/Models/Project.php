<?php

namespace App\Models;

use Carbon\Carbon;
use Database\Factories\ProjectFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable([
    'name', 'client_id', 'board_id', 'estimated_cost', 'service', 'order_date', 'due_date',
    'description', 'card_notes', 'in_review', 'progress', 'completed_at', 'archived_at',
])]
class Project extends Model
{
    /** @use HasFactory<ProjectFactory> */
    use HasFactory, SoftDeletes;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'estimated_cost' => 'decimal:2',
            'order_date' => 'date',
            'due_date' => 'date',
            'completed_at' => 'datetime',
            'archived_at' => 'datetime',
            'in_review' => 'boolean',
            'progress' => 'integer',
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
     * Tablero nombrado al que pertenece esta tarjeta — ver `App\Models\Board`.
     * Independiente de {@see assignedUsers()}: el tablero es una agrupación
     * administrativa, la asignación decide visibilidad personal.
     *
     * @return BelongsTo<Board, $this>
     */
    public function board(): BelongsTo
    {
        return $this->belongsTo(Board::class);
    }

    /**
     * @return HasMany<Milestone, $this>
     */
    public function milestones(): HasMany
    {
        return $this->hasMany(Milestone::class)->orderBy('position');
    }

    /**
     * @return HasMany<ProjectActivityLog, $this>
     */
    public function activityLogs(): HasMany
    {
        return $this->hasMany(ProjectActivityLog::class)->latest();
    }

    /**
     * @return HasMany<ProjectAttachment, $this>
     */
    public function attachments(): HasMany
    {
        return $this->hasMany(ProjectAttachment::class)->latest();
    }

    /**
     * @return BelongsToMany<Label, $this>
     */
    public function labels(): BelongsToMany
    {
        return $this->belongsToMany(Label::class);
    }

    /**
     * Registra una entrada en el historial de modificaciones del proyecto —
     * único punto de esta lógica (lo usa `Proyectos\Ficha`), para no
     * duplicar el formato de la entrada.
     */
    public function registrarActividad(string $descripcion, ?int $userId = null): void
    {
        $this->activityLogs()->create([
            'user_id' => $userId ?? auth()->id(),
            'description' => $descripcion,
        ]);
    }

    /**
     * Empleados responsables asignados a este proyecto (varios por proyecto).
     * Determina tanto la visibilidad (un usuario no-admin solo ve los
     * proyectos donde aparece aquí) como qué tableros "Trello" personales
     * muestran este proyecto como tarjeta.
     *
     * @return BelongsToMany<User, $this>
     */
    public function assignedUsers(): BelongsToMany
    {
        return $this->belongsToMany(User::class)->withTimestamps();
    }

    /**
     * Mapeo slug de `service` => nombre editable, leído del catálogo
     * `App\Models\Service` (Fase de gestión de servicios). Único lugar donde
     * debe vivir esta resolución — lo reutilizan el dropdown de
     * filtro/formulario de Proyectos y la ficha de proyecto. `Project.service`
     * sigue siendo una columna string plana (sin FK) precisamente para que
     * este sea el único punto de acoplamiento con el catálogo.
     *
     * @return array<string, string>
     */
    public static function serviceLabels(): array
    {
        return Service::labels();
    }

    /**
     * Etiqueta en español del servicio de este proyecto (derivado, no es
     * columna).
     */
    protected function serviceLabel(): Attribute
    {
        return Attribute::make(
            get: fn (): string => self::serviceLabels()[$this->service] ?? $this->service,
        );
    }

    /**
     * Status calculado (no es columna), con precedencia exacta de 5 niveles:
     *   1. due_date pasada y progreso < 100 => Atrasado
     *   2. in_review => Revisión
     *   3. progreso = 0 => Pendiente
     *   4. progreso 1-99 => En progreso
     *   5. progreso = 100 => Completado
     */
    protected function status(): Attribute
    {
        return Attribute::make(
            get: function (): string {
                $isOverdue = $this->due_date !== null
                    && $this->due_date->lt(Carbon::today())
                    && $this->progress < 100;

                return match (true) {
                    $isOverdue => 'Atrasado',
                    (bool) $this->in_review => 'Revisión',
                    $this->progress === 0 => 'Pendiente',
                    $this->progress < 100 => 'En progreso',
                    default => 'Completado',
                };
            },
        );
    }

    /**
     * Distribución global de proyectos por estado (dona) — fuente única
     * reutilizada por `Proyectos\Index`, `Proyectos\TableroAdmin` y
     * `Tablero\Index` para que la gráfica sea idéntica sin importar desde
     * qué pantalla entre el administrador (brief: "corrige eso para que
     * aparezca siempre desde el administrador"). Colores hex sincronizados
     * a mano con `App\View\Components\Badge::MAP` (Chart.js no puede
     * consumir clases Tailwind directamente).
     *
     * @return array{labels: array<int, string>, values: array<int, int>, colors: array<int, string>}
     */
    public static function estadisticasPorEstado(): array
    {
        $estados = ['Atrasado', 'Revisión', 'Pendiente', 'En progreso', 'Completado'];

        $colores = [
            'Atrasado' => '#dc2626',      // red-600
            'Revisión' => '#d97706',      // amber-600
            'Pendiente' => '#d97706',     // amber-600 (Badge ya comparte este color con "Revisión")
            'En progreso' => '#2563eb',   // blue-600
            'Completado' => '#059669',    // emerald-600
        ];

        $conteos = self::all()->countBy(fn (Project $project): string => $project->status);

        return [
            'labels' => $estados,
            'values' => array_map(fn (string $estado): int => (int) ($conteos[$estado] ?? 0), $estados),
            'colors' => array_map(fn (string $estado): string => $colores[$estado], $estados),
        ];
    }

    /**
     * Color de acento Tailwind por `Project::status` — usado por las 5
     * tarjetas de "Proyectos por estado" en `Proyectos\Index` (antes vivía
     * en `Tablero\Index::columnaMeta()`, reutilizado ahí solo porque el
     * tablero Trello mostraba proyectos; ya no es el caso desde que se
     * separó Proyecto de Tarjeta, así que el dueño natural de esta paleta es
     * el propio `Project`). Revisión tiene violeta propio (no ámbar, como en
     * `Badge::MAP`) porque aquí aparece ADYACENTE a Pendiente — mismo
     * criterio que el tablero ya aplicaba.
     *
     * @return array<string, array{dot: string, header: string, border: string}>
     */
    public static function statusMeta(): array
    {
        return [
            'Pendiente' => ['dot' => 'bg-amber-400', 'header' => 'text-amber-600 dark:text-amber-400', 'border' => 'border-t-amber-400'],
            'En progreso' => ['dot' => 'bg-blue-500', 'header' => 'text-blue-600 dark:text-blue-400', 'border' => 'border-t-blue-500'],
            'Revisión' => ['dot' => 'bg-violet-500', 'header' => 'text-violet-600 dark:text-violet-400', 'border' => 'border-t-violet-500'],
            'Completado' => ['dot' => 'bg-emerald-500', 'header' => 'text-emerald-600 dark:text-emerald-400', 'border' => 'border-t-emerald-500'],
            'Atrasado' => ['dot' => 'bg-red-500', 'header' => 'text-red-600 dark:text-red-400', 'border' => 'border-t-red-500'],
        ];
    }

    /**
     * Recalcula `progress` a partir de los hitos actuales del proyecto:
     * hitos completados / total hitos * 100 (0 hitos => 0%).
     */
    public function recalculateProgress(): void
    {
        $total = $this->milestones()->count();
        $completed = $this->milestones()->where('is_completed', true)->count();

        $progress = $total > 0 ? (int) round(($completed / $total) * 100) : 0;

        if ($progress !== $this->progress) {
            $this->progress = $progress;
            $this->saveQuietly();
        }
    }
}
