<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * "Archivar" una columna/lista (brief: mockup del menú "..." de una lista —
 * "Renombrar / Añadir tarjeta / Duplicar lista / Archivar / Eliminar") —
 * alternativa más segura que "Eliminar" (que borra la columna y sus
 * tarjetas): archivar solo la oculta del tablero, sin tocar sus tarjetas.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('board_columns', function (Blueprint $table) {
            $table->timestamp('archived_at')->nullable()->after('is_closing_column');
        });
    }

    public function down(): void
    {
        Schema::table('board_columns', function (Blueprint $table) {
            $table->dropColumn('archived_at');
        });
    }
};
