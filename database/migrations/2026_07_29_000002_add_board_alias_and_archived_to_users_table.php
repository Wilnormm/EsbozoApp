<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Estado del tablero de cada empleado en la galería "Tableros" (brief:
 * "sección donde cada empleado cuente con una tarjeta personalizada").
 * NO hay una tabla "boards" separada: las columnas (`board_columns`) siguen
 * siendo compartidas/globales (ver docblock de `App\Livewire\Tablero\Index`)
 * — un "tablero de empleado" siempre fue, y sigue siendo, la MISMA vista
 * filtrada por `Card::assignedUsers`. Estas dos columnas son puramente de
 * presentación de la galería:
 *
 * - `board_alias`: nombre alterno opcional para la tarjeta en la galería
 *   (brief: "Editar = renombrar"); si es null, se usa `name`.
 * - `board_archived_at`: oculta al empleado de la galería (brief: "Eliminar
 *   = archivar, no borra al empleado") — su tablero real sigue intacto y
 *   accesible por URL directa, "+ Añadir tablero" lo vuelve a mostrar.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('board_alias')->nullable()->after('name');
            $table->timestamp('board_archived_at')->nullable()->after('board_alias');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['board_alias', 'board_archived_at']);
        });
    }
};
