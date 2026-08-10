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
        // Columnas string libres, NO enum de MySQL — mismo criterio que
        // `cards.service`/`projects.service` (ver
        // `2026_07_29_000008_convert_projects_service_to_string.php`): un
        // enum de MySQL fijo se rompe con "Data truncated for column" el día
        // que se agregue una categoría/método/estado nuevo sin migrar la
        // columna a la vez. Los valores válidos se validan en
        // `App\Livewire\Facturas\ExpenseModal::rules()` vía `Rule::in()`
        // contra `App\Models\Expense::categorias()`/etc.
        Schema::table('expenses', function (Blueprint $table) {
            $table->string('category')->default('otros')->after('concept');
            $table->string('provider')->nullable()->after('amount');
            $table->string('payment_method')->default('transferencia')->after('provider');
            $table->string('status')->default('pagado')->after('payment_method');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('expenses', function (Blueprint $table) {
            $table->dropColumn(['category', 'provider', 'payment_method', 'status']);
        });
    }
};
