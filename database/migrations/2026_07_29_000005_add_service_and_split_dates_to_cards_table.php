<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Brief (mockup de detalle de tarjeta): agrega "Servicio" y separa la única
 * "Fecha límite" en "Fecha de pedido" (nueva, `order_date`) + "Fecha de
 * entrega" (renombre de la ya existente `due_date` → `delivery_date`, mismo
 * significado de siempre: para cuándo debe estar lista la tarjeta).
 *
 * `service` es un string suelto (slug del catálogo `App\Models\Service`,
 * SIN foreign key) — mismo criterio ya establecido en `projects.service`
 * (ver `Project::serviceLabels()`/`ProyectoModal::crearServicio()`), a
 * propósito para no acoplar `Card` a ese catálogo; opcional aquí (a
 * diferencia de Project, donde es obligatorio) porque una tarjeta suelta
 * puede no tener un servicio definido todavía.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('cards', function (Blueprint $table) {
            $table->string('service')->nullable()->after('client_id');
            $table->date('order_date')->nullable()->after('description');
            $table->renameColumn('due_date', 'delivery_date');
        });
    }

    public function down(): void
    {
        Schema::table('cards', function (Blueprint $table) {
            $table->renameColumn('delivery_date', 'due_date');
            $table->dropColumn(['order_date', 'service']);
        });
    }
};
