<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Sección "Créditos/Deudas" (admin-only, ver App\Livewire\Creditos\Index):
 * `type` distingue 'deuda' (la empresa le debe a alguien) de 'credito'
 * (alguien le debe a la empresa) — mismo registro, dos direcciones, así el
 * listado y los widgets de resumen pueden filtrar por uno u otro sin dos
 * tablas casi idénticas.
 *
 * Sin columna de "estado" (saldada/activa): se deriva siempre de
 * `total_amount` contra la suma de `debt_payments` (ver
 * `App\Models\Debt::saldoPendiente()`) — un campo de estado guardado aparte
 * podría desincronizarse de los pagos reales.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('debts', function (Blueprint $table) {
            $table->id();
            $table->enum('type', ['deuda', 'credito']);
            $table->string('name');
            $table->text('description')->nullable();
            $table->decimal('total_amount', 12, 2);
            $table->date('due_date')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('debts');
    }
};
