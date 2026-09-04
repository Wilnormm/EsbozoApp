<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Registro de abonos contra una `Debt` (brief: "un registro de cuanto se ha
 * pagado de esa deuda... hasta que llegue a 0"). `cascadeOnDelete` en
 * `debt_id`: si el admin borra la deuda/crédito por completo (no soft
 * delete, ver `App\Models\Debt`), sus abonos no deben quedar huérfanos.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('debt_payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('debt_id')->constrained()->cascadeOnDelete();
            $table->decimal('amount', 12, 2);
            $table->date('payment_date');
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('debt_payments');
    }
};
