<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable(['name', 'board_alias', 'board_archived_at', 'email', 'password', 'role', 'status', 'is_bot', 'salary', 'avatar_path', 'notify_email', 'notify_app', 'theme'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable, SoftDeletes;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'notify_email' => 'boolean',
            'notify_app' => 'boolean',
            'is_bot' => 'boolean',
            'salary' => 'decimal:2',
            'board_archived_at' => 'datetime',
        ];
    }

    /**
     * Nombre a mostrar en la tarjeta de la galería "Tableros" — el alias
     * personalizado si el admin le puso uno (ver
     * `App\Livewire\Tablero\Galeria::guardarAlias()`), si no el nombre real.
     */
    public function boardDisplayName(): string
    {
        return $this->board_alias ?: $this->name;
    }

    /**
     * Alertas dirigidas específicamente a este usuario.
     *
     * @return HasMany<Alert, $this>
     */
    public function alerts(): HasMany
    {
        return $this->hasMany(Alert::class);
    }

    /**
     * Proyectos donde este usuario aparece como responsable asignado — ver
     * `Project::assignedUsers()` (misma tabla pivote `project_user`).
     *
     * @return BelongsToMany<Project, $this>
     */
    public function assignedProjects(): BelongsToMany
    {
        return $this->belongsToMany(Project::class)->withTimestamps();
    }

    /**
     * Tarjetas sueltas (sin proyecto asociado, ver `App\Models\Card`) donde
     * este usuario aparece como responsable — mismo criterio de visibilidad
     * que `assignedProjects()`, tabla pivote propia `card_user`.
     *
     * @return BelongsToMany<Card, $this>
     */
    public function assignedCards(): BelongsToMany
    {
        return $this->belongsToMany(Card::class)->withTimestamps();
    }

    /**
     * Historial de pagos de nómina registrados para este usuario.
     *
     * @return HasMany<PayrollPayment, $this>
     */
    public function payrollPayments(): HasMany
    {
        return $this->hasMany(PayrollPayment::class);
    }

    /**
     * Mensajes de chat enviados por este usuario — ver `App\Models\Message`
     * y `App\Livewire\Chat\Index` (una conversación 1 a 1 no tiene modelo
     * propio, es solo el conjunto de mensajes entre dos usuarios).
     *
     * @return HasMany<Message, $this>
     */
    public function sentMessages(): HasMany
    {
        return $this->hasMany(Message::class, 'sender_id');
    }

    /**
     * @return HasMany<Message, $this>
     */
    public function receivedMessages(): HasMany
    {
        return $this->hasMany(Message::class, 'recipient_id');
    }
}
