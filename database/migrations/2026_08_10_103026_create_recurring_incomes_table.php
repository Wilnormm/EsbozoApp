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
     * "Ingresos mensuales fijos" (mockup de Clientes fijos) — a diferencia
     * de `Invoice` (que representa dinero YA facturado/cobrado), esto es un
     * presupuesto recurrente que el admin mantiene a mano: "este cliente
     * paga ~$180/mes por redes sociales", sin importar si ya se facturó ese
     * mes o no. `service`/`recurrence` son strings libres, NO enum de MySQL
     * (mismo criterio que `cards.service`/`projects.service` — ver
     * `2026_07_29_000008_convert_projects_service_to_string.php`).
     */
    public function up(): void
    {
        Schema::create('recurring_incomes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('client_id')->constrained()->cascadeOnDelete();
            $table->string('service');
            $table->decimal('amount', 12, 2);
            $table->string('recurrence')->default('mensual');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('recurring_incomes');
    }
};
