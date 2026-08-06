<?php

namespace App\Models;

use Database\Factories\ServiceFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/**
 * Catálogo editable de servicios (brief: "dar la opción de agregar nuevo
 * servicio y modificar el nombre de los ya existentes", ahora integrado
 * dentro del propio formulario de Proyectos en vez de una sección aparte —
 * ver `App\Livewire\Proyectos\ProyectoModal`). `slug` es el mismo valor que
 * ya vive guardado en `projects.service` (columna string, sin relación FK a
 * propósito — ver `Project::serviceLabels()`, único lugar donde se resuelve
 * slug → nombre, para no acoplar el modelo Project a este catálogo).
 */
#[Fillable(['slug', 'name'])]
class Service extends Model
{
    /** @use HasFactory<ServiceFactory> */
    use HasFactory;

    /**
     * Mapeo slug => nombre editable de todo el catálogo — fuente única
     * reutilizada por `Project::serviceLabels()` y `Card::serviceLabel()`
     * para no duplicar esta resolución en cada modelo que referencia un
     * `service` (columna string plana, sin FK — ver docblock de
     * `Project::serviceLabels()`).
     *
     * @return array<string, string>
     */
    public static function labels(): array
    {
        return self::orderBy('name')->pluck('name', 'slug')->all();
    }

    /**
     * Crea un servicio a partir de un nombre, derivando un slug único (si el
     * slug base ya existe, sufija -2/-3/... hasta encontrar uno libre).
     */
    public static function crearDesdeNombre(string $nombre): self
    {
        $base = Str::slug($nombre, '_') ?: 'servicio';
        $slug = $base;
        $intento = 2;

        while (self::where('slug', $slug)->exists()) {
            $slug = "{$base}_{$intento}";
            $intento++;
        }

        return self::create(['slug' => $slug, 'name' => $nombre]);
    }
}
