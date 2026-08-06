<?php

namespace App\Models;

use Database\Factories\ProjectAttachmentFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Archivo adjunto a una tarjeta/proyecto (brief: "poderse adjuntar archivos
 * de distintos formatos"). `path` es relativo al disco `local`
 * (FILESYSTEM_DISK=local) — se descarga vía ruta propia
 * (`App\Http\Controllers\ProjectAttachmentDownloadController`) que valida
 * que el usuario tenga acceso al proyecto, no vía URL pública directa.
 */
#[Fillable(['project_id', 'user_id', 'original_name', 'path', 'mime_type', 'size'])]
class ProjectAttachment extends Model
{
    /** @use HasFactory<ProjectAttachmentFactory> */
    use HasFactory;

    /**
     * @return BelongsTo<Project, $this>
     */
    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Determina si el adjunto debe mostrarse como miniatura de imagen en la
     * tarjeta del tablero en vez de un ícono de documento genérico — mismo
     * criterio que `Message::attachmentEsImagen()`.
     */
    public function esImagen(): bool
    {
        return $this->mime_type !== null && str_starts_with($this->mime_type, 'image/');
    }

    /**
     * Tipo de archivo para elegir el ícono correcto en la lista de adjuntos
     * (brief: mockup de detalle de tarjeta — "debe tener el logo de PDF,
     * Word, Excel o el formato que tiene jpg, png, etc."). Mismo criterio
     * que `App\Models\CardAttachment::tipoArchivo()`.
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
