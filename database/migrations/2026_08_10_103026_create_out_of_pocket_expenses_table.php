<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    /**
     * "Gastos cubiertos de su bolsillo" (mockup de Clientes fijos, tarjeta
     * "Aporte de {nombre}") — dinero que UN admin puntual adelanta de su
     * propio bolsillo para pagar gastos de la empresa (tarjetas de crédito,
     * servicios, software) que todavía no pasan por Nómina ni por Egresos.
     * `user_id` es quién lo cubrió — cada admin ve/gestiona solo los suyos
     * (ver App\Livewire\Facturas\Index::guardarAportePersonal()). `category`
     * decide el ícono en la vista, string libre (mismo criterio que
     * `expenses.category`).
     */
    public function up(): void
    {
        Schema::create('out_of_pocket_expenses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('concept');
            $table->decimal('amount', 12, 2);
            $table->string('category')->default('otro');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('out_of_pocket_expenses');
    }
};
