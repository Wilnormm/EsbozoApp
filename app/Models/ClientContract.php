<?php

namespace App\Models;

use Database\Factories\ClientContractFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Contrato dentro de una carpeta creada a mano por el admin (brief: "sección
 * de contratos de clientes... el mismo administrador debe tener la opción de
 * agregar carpeta" — ver docblock de `create_contract_folders_table`).
 * Ya no tiene `client_id` propio (brief: "eliminar selector de clientes...
 * es redundante tener un selector de clientes cuando la carpeta ya tiene el
 * nombre del cliente") — la carpeta (`ContractFolder`) identifica al
 * cliente. Admin-only en toda la superficie (Livewire + descarga), mismo
 * patrón de disco `local` que `App\Models\ProjectAttachment`.
 */
#[Fillable(['folder_id', 'user_id', 'original_name', 'path', 'mime_type', 'size', 'expires_at'])]
class ClientContract extends Model
{
    /** @use HasFactory<ClientContractFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'expires_at' => 'date',
        ];
    }

    /**
     * @return BelongsTo<ContractFolder, $this>
     */
    public function folder(): BelongsTo
    {
        return $this->belongsTo(ContractFolder::class, 'folder_id');
    }

    /**
     * Vigencia POR CONTRATO (decisión explícita del usuario, ver
     * migración `add_expires_at_to_client_contracts_table`) — un contrato
     * sin `expires_at` nunca cuenta como vencido/por vencer.
     */
    public function estaVencido(): bool
    {
        return $this->expires_at !== null && $this->expires_at->isPast();
    }

    /**
     * "Por vencer" = vence dentro de los próximos `$dias` (default 30),
     * pero todavía no venció.
     */
    public function estaPorVencer(int $dias = 30): bool
    {
        return $this->expires_at !== null
            && ! $this->estaVencido()
            && $this->expires_at->lte(now()->addDays($dias));
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Mismo criterio que `App\Models\CardAttachment::esImagen()`.
     */
    public function esImagen(): bool
    {
        return $this->mime_type !== null && str_starts_with($this->mime_type, 'image/');
    }

    /**
     * Mismo criterio que `App\Models\CardAttachment::tipoArchivo()` (brief:
     * mockup de detalle de tarjeta — "debe tener el logo de PDF, Word,
     * Excel...").
     *
     * @return 'imagen'|'pdf'|'word'|'excel'|'archivo'
     */
    public function tipoArchivo(): string
    {
        if ($this->esImagen()) {
            return 'imagen';
        }

        $extension = strtolower(pathinfo($this->original_name, PATHINFO_EXTENSION));

        return match (true) {
            $this->mime_type === 'application/pdf' || $extension === 'pdf' => 'pdf',
            in_array($this->mime_type, ['application/msword', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document'], true)
                || in_array($extension, ['doc', 'docx'], true) => 'word',
            in_array($this->mime_type, ['application/vnd.ms-excel', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'], true)
                || in_array($extension, ['xls', 'xlsx'], true) => 'excel',
            default => 'archivo',
        };
    }
}
