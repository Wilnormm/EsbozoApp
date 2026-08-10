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
        // Vigencia POR CONTRATO, no por carpeta (decisión explícita del
        // usuario): cada archivo puede tener su propia fecha de vencimiento
        // — una carpeta con varios contratos (NDA, contrato de servicios...)
        // puede tener unos vigentes y otros por vencer al mismo tiempo.
        // Nullable: un contrato sin fecha simplemente no participa en las
        // alertas de vigencia (ver App\Models\ContractFolder::estadoVigencia()).
        Schema::table('client_contracts', function (Blueprint $table) {
            $table->date('expires_at')->nullable()->after('size');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('client_contracts', function (Blueprint $table) {
            $table->dropColumn('expires_at');
        });
    }
};
