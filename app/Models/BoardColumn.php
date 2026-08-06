<?php

namespace App\Models;

use Database\Factories\BoardColumnFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Columna extra del tablero, 100% personalizada por el admin — aloja
 * tarjetas sueltas (`App\Models\Card`), no proyectos. Ver docblock de la
 * migración `create_board_columns_table` para el porqué de este alcance.
 *
 * Color: `color` (paleta curada, clave => Tailwind) es el default; `hex_color`
 * es opcional y manda sobre `color` cuando está presente — ver docblock de
 * la migración `add_hex_color_to_labels_and_board_columns`.
 */
#[Fillable(['name', 'position', 'color', 'hex_color', 'is_closing_column', 'archived_at'])]
class BoardColumn extends Model
{
    /** @use HasFactory<BoardColumnFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'position' => 'integer',
            'is_closing_column' => 'boolean',
            'archived_at' => 'datetime',
        ];
    }

    /**
     * @return HasMany<Card, $this>
     */
    public function cards(): HasMany
    {
        return $this->hasMany(Card::class)->orderBy('position');
    }

    /**
     * Paleta curada y fija (mismo criterio que
     * `App\Models\Label::colorOptions()`/`Badge::MAP`) — clave persistida en
     * `color`, clases resueltas aquí para no guardar Tailwind crudo en DB.
     *
     * @return array<string, array{dot: string, header: string, border: string, label: string}>
     */
    public static function colorOptions(): array
    {
        return [
            'red' => ['dot' => 'bg-red-500', 'header' => 'text-red-600 dark:text-red-400', 'border' => 'border-t-red-500', 'label' => 'Rojo'],
            'orange' => ['dot' => 'bg-orange-500', 'header' => 'text-orange-600 dark:text-orange-400', 'border' => 'border-t-orange-500', 'label' => 'Naranja'],
            'amber' => ['dot' => 'bg-amber-400', 'header' => 'text-amber-600 dark:text-amber-400', 'border' => 'border-t-amber-400', 'label' => 'Ámbar'],
            'lime' => ['dot' => 'bg-lime-500', 'header' => 'text-lime-600 dark:text-lime-400', 'border' => 'border-t-lime-500', 'label' => 'Lima'],
            'emerald' => ['dot' => 'bg-emerald-500', 'header' => 'text-emerald-600 dark:text-emerald-400', 'border' => 'border-t-emerald-500', 'label' => 'Verde'],
            'teal' => ['dot' => 'bg-teal-500', 'header' => 'text-teal-600 dark:text-teal-400', 'border' => 'border-t-teal-500', 'label' => 'Verde azulado'],
            'cyan' => ['dot' => 'bg-cyan-500', 'header' => 'text-cyan-600 dark:text-cyan-400', 'border' => 'border-t-cyan-500', 'label' => 'Cian'],
            'sky' => ['dot' => 'bg-sky-500', 'header' => 'text-sky-600 dark:text-sky-400', 'border' => 'border-t-sky-500', 'label' => 'Celeste'],
            'blue' => ['dot' => 'bg-blue-500', 'header' => 'text-blue-600 dark:text-blue-400', 'border' => 'border-t-blue-500', 'label' => 'Azul'],
            'indigo' => ['dot' => 'bg-indigo-500', 'header' => 'text-indigo-600 dark:text-indigo-400', 'border' => 'border-t-indigo-500', 'label' => 'Índigo'],
            'violet' => ['dot' => 'bg-violet-500', 'header' => 'text-violet-600 dark:text-violet-400', 'border' => 'border-t-violet-500', 'label' => 'Violeta'],
            'fuchsia' => ['dot' => 'bg-fuchsia-500', 'header' => 'text-fuchsia-600 dark:text-fuchsia-400', 'border' => 'border-t-fuchsia-500', 'label' => 'Fucsia'],
            'pink' => ['dot' => 'bg-pink-500', 'header' => 'text-pink-600 dark:text-pink-400', 'border' => 'border-t-pink-500', 'label' => 'Rosa'],
            'rose' => ['dot' => 'bg-rose-500', 'header' => 'text-rose-600 dark:text-rose-400', 'border' => 'border-t-rose-500', 'label' => 'Rosado'],
            'gray' => ['dot' => 'bg-gray-400', 'header' => 'text-gray-600 dark:text-gray-400', 'border' => 'border-t-gray-400', 'label' => 'Gris'],
        ];
    }

    /**
     * Clases + estilo inline de esta columna — cuando hay `hex_color`, las
     * clases quedan vacías y el color libre se aplica vía `dotStyle`/
     * `headerStyle`/`borderStyle` (Tailwind JIT no puede generar clases para
     * un hex arbitrario en runtime).
     *
     * @return array{dot: string, header: string, border: string, label: string, dotStyle: string, headerStyle: string, borderStyle: string}
     */
    public function meta(): array
    {
        if ($this->hex_color) {
            return [
                'dot' => '',
                'header' => '',
                'border' => '',
                'label' => 'Personalizado',
                'dotStyle' => "background-color: {$this->hex_color};",
                'headerStyle' => "color: {$this->hex_color};",
                'borderStyle' => "border-top-color: {$this->hex_color};",
            ];
        }

        $opcion = self::colorOptions()[$this->color] ?? self::colorOptions()['gray'];

        return [...$opcion, 'dotStyle' => '', 'headerStyle' => '', 'borderStyle' => ''];
    }
}
