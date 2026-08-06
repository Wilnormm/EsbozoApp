<?php

namespace App\Models;

use Database\Factories\CardAttachmentFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Archivo adjunto a una tarjeta del tablero — ver docblock de la migración
 * `create_card_attachments_table`. `path` es relativo al disco `local`
 * (no público) — se descarga/previsualiza vía rutas propias
 * (`App\Http\Controllers\CardAttachmentDownloadController`/
 * `CardAttachmentPreviewController`) que validan acceso.
 */
#[Fillable(['card_id', 'user_id', 'original_name', 'path', 'mime_type', 'size'])]
class CardAttachment extends Model
{
    /** @use HasFactory<CardAttachmentFactory> */
    use HasFactory;

    /**
     * @return BelongsTo<Card, $this>
     */
    public function card(): BelongsTo
    {
        return $this->belongsTo(Card::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Mismo criterio que `App\Models\ProjectAttachment::esImagen()`.
     */
    public function esImagen(): bool
    {
        return $this->mime_type !== null && str_starts_with($this->mime_type, 'image/');
    }

    /**
     * Tipo de archivo para elegir el ícono correcto en la lista de adjuntos
     * (brief: mockup de detalle de tarjeta — "debe tener el logo de PDF,
     * Word, Excel o el formato que tiene jpg, png, etc."). Se apoya primero
     * en `mime_type`, y si no está disponible cae a la extensión del nombre
     * original — mismo criterio que `App\Models\ProjectAttachment::tipoArchivo()`.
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
