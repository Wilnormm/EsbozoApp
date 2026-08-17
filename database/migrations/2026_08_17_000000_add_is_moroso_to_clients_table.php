<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('clients', function (Blueprint $table) {
            // Marca manual (brief: "clasificación para los clientes
            // morosos... separarlos de los clientes pendientes, poder
            // seleccionarlos e incluirlos en los morosos") — mismo patrón
            // que `is_vip`/`is_recurrente`: independiente de `status`
            // (que sigue siendo 100% automático vía Client::recalculateStatus(),
            // ver footgun en el docblock de esa clase). Un cliente "con_deuda"
            // se vuelve "moroso" solo cuando un admin lo selecciona a mano
            // en el listado — la deuda no lo marca sola.
            $table->boolean('is_moroso')->default(false)->after('is_recurrente');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('clients', function (Blueprint $table) {
            $table->dropColumn('is_moroso');
        });
    }
};
