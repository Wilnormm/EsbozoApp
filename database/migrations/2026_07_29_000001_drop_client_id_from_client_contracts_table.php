<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Elimina `client_id` de `client_contracts` (brief: "eliminar selector de
 * clientes de la sección de contratos, es redundante tener un selector de
 * clientes cuando la carpeta ya tiene el nombre del cliente"). Era una
 * etiqueta opcional de referencia por contrato (ver docblock de la migración
 * `add_folder_id_to_client_contracts_table`), ahora completamente sin uso:
 * la carpeta (`ContractFolder`) ya identifica al cliente.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('client_contracts', function (Blueprint $table) {
            $table->dropConstrainedForeignId('client_id');
        });
    }

    public function down(): void
    {
        Schema::table('client_contracts', function (Blueprint $table) {
            $table->foreignId('client_id')->nullable()->after('folder_id')->constrained()->nullOnDelete();
        });
    }
};
