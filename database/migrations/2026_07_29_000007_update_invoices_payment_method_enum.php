<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Bug de producción (mismo patrón que `add_borrador_to_invoices_status_enum`):
 * `invoices.payment_method` es un ENUM de MySQL que se quedó con los
 * valores originales (`transferencia`/`efectivo`/`tarjeta`/`otro`) cuando
 * `App\Models\Invoice::metodosPagoLabels()` se actualizó para agregar
 * PayPal/Binance/Meru/ARQ y quitar "tarjeta" — nadie amplió el ENUM en la
 * base de datos en ese momento. SQLite (tests) no valida el set de un enum,
 * así que los tests pasaban en verde mientras producción (MySQL real)
 * fallaba con "Data truncated for column 'payment_method'" al intentar
 * guardar una factura con método 'arq' (visto en los logs de producción).
 *
 * `doctrine/dbal` no está instalado, así que se amplía el enum con SQL
 * crudo — mismo criterio que esa migración anterior.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::getConnection()->getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE invoices MODIFY payment_method ENUM('transferencia', 'efectivo', 'paypal', 'binance', 'meru', 'arq', 'otro') NOT NULL");
        }
    }

    public function down(): void
    {
        if (Schema::getConnection()->getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE invoices MODIFY payment_method ENUM('transferencia', 'efectivo', 'tarjeta', 'otro') NOT NULL");
        }
    }
};
