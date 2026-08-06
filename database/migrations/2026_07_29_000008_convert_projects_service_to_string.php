<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Bug latente (mismo patrón que `update_invoices_payment_method_enum`):
 * `projects.service` sigue siendo un ENUM de MySQL fijo a los 6 slugs
 * originales (`create_projects_table`), pero desde que se agregó el
 * catálogo editable `App\Models\Service` (`create_services_table`), un
 * admin puede crear servicios nuevos con cualquier slug desde
 * `App\Livewire\Proyectos\ProyectoModal::crearServicio()`. Ese slug nuevo
 * nunca está en el ENUM, así que guardar un proyecto con un servicio
 * personalizado falla con "Data truncated for column 'service'" — no había
 * ocurrido aún en producción porque nadie había creado un servicio
 * personalizado todavía, pero es exactamente el mismo bug que ya causó el
 * error real de `payment_method`.
 *
 * A diferencia de esas otras migraciones (que solo ampliaron el ENUM con
 * los valores conocidos hasta ahora), aquí se convierte la columna a string
 * libre — igual que se hizo directamente para `cards.service` en esta misma
 * fase — para que el catálogo pueda seguir creciendo sin volver a romperse
 * cada vez que se agregue un servicio nuevo.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::getConnection()->getDriverName() === 'mysql') {
            DB::statement('ALTER TABLE projects MODIFY service VARCHAR(255) NOT NULL');
        }
    }

    public function down(): void
    {
        if (Schema::getConnection()->getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE projects MODIFY service ENUM('branding', 'web', 'redes_sociales', 'app', 'ecommerce', 'otro') NOT NULL");
        }
    }
};
