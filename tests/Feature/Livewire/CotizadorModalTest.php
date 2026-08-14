<?php

namespace Tests\Feature\Livewire;

use App\Livewire\Facturas\CotizadorModal;
use App\Models\OverheadExpense;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class CotizadorModalTest extends TestCase
{
    use RefreshDatabase;

    public function test_mount_starts_with_a_single_empty_item(): void
    {
        $admin = User::factory()->admin()->create();

        Livewire::actingAs($admin)
            ->test(CotizadorModal::class)
            ->assertCount('items', 1);
    }

    public function test_agregar_y_quitar_item_cambia_la_cantidad_de_filas(): void
    {
        $admin = User::factory()->admin()->create();

        $component = Livewire::actingAs($admin)
            ->test(CotizadorModal::class)
            ->call('agregarItem')
            ->assertCount('items', 2);

        $component->call('quitarItem', 1)->assertCount('items', 1);
    }

    public function test_no_se_puede_quitar_la_ultima_fila(): void
    {
        $admin = User::factory()->admin()->create();

        Livewire::actingAs($admin)
            ->test(CotizadorModal::class)
            ->call('quitarItem', 0)
            ->assertCount('items', 1);
    }

    public function test_costo_item_calcula_la_tarifa_del_empleado_asignado_mas_gastos_fijos(): void
    {
        // Mismos números que la tabla de costos vigente de la agencia:
        // salario/30 = día, día/8 = hora, +gastos fijos suma completa.
        $admin = User::factory()->admin()->create();
        $maria = User::factory()->create(['name' => 'Maria', 'status' => 'activo', 'salary' => 667.00]);
        OverheadExpense::factory()->create(['internet' => 1.70, 'luz' => 2.23, 'oficina' => 12.77]);

        $component = Livewire::actingAs($admin)
            ->test(CotizadorModal::class)
            ->set('items.0.empleadoId', (string) $maria->id)
            ->set('items.0.cantidad', '2')
            ->set('items.0.unidad', 'horas');

        // Hora + gastos = 4.87, por 2 horas = 9.74.
        $this->assertEqualsWithDelta(9.74, $component->instance()->costoItem($component->get('items')[0]), 0.01);
    }

    public function test_costo_item_es_cero_sin_empleado_asignado(): void
    {
        $admin = User::factory()->admin()->create();

        $component = Livewire::actingAs($admin)->test(CotizadorModal::class);

        $this->assertSame(0.0, $component->instance()->costoItem($component->get('items')[0]));
    }

    public function test_ganancia_item_es_precio_menos_costo(): void
    {
        $admin = User::factory()->admin()->create();
        $empleado = User::factory()->create(['status' => 'activo', 'salary' => 667.00]);
        OverheadExpense::factory()->create(['internet' => 1.70, 'luz' => 2.23, 'oficina' => 12.77]);

        $component = Livewire::actingAs($admin)
            ->test(CotizadorModal::class)
            ->set('items.0.empleadoId', (string) $empleado->id)
            ->set('items.0.cantidad', '1')
            ->set('items.0.unidad', 'horas')
            ->set('items.0.precio', '60');

        // Costo (1 hora) = 4.87, ganancia = 60 - 4.87 = 55.13.
        $this->assertEqualsWithDelta(55.13, $component->instance()->gananciaItem($component->get('items')[0]), 0.01);
    }

    public function test_totales_suman_todos_los_items(): void
    {
        $admin = User::factory()->admin()->create();
        $empleado = User::factory()->create(['status' => 'activo', 'salary' => 667.00]);
        OverheadExpense::factory()->create(['internet' => 1.70, 'luz' => 2.23, 'oficina' => 12.77]);

        $component = Livewire::actingAs($admin)
            ->test(CotizadorModal::class)
            ->set('items.0.empleadoId', (string) $empleado->id)
            ->set('items.0.cantidad', '1')
            ->set('items.0.unidad', 'horas')
            ->set('items.0.precio', '60')
            ->call('agregarItem')
            ->set('items.1.empleadoId', (string) $empleado->id)
            ->set('items.1.cantidad', '1')
            ->set('items.1.unidad', 'horas')
            ->set('items.1.precio', '40');

        $instance = $component->instance();
        $this->assertEqualsWithDelta(9.74, $instance->costoTotal(), 0.01);
        $this->assertEqualsWithDelta(100.0, $instance->precioTotal(), 0.01);
        $this->assertEqualsWithDelta(90.26, $instance->gananciaTotal(), 0.01);
    }

    public function test_descargar_pdf_triggers_a_file_download(): void
    {
        $admin = User::factory()->admin()->create();

        Livewire::actingAs($admin)
            ->test(CotizadorModal::class)
            ->set('items.0.description', 'Diseño de logo')
            ->set('items.0.cantidad', '1')
            ->set('items.0.precio', '60')
            ->call('descargarPdf')
            ->assertFileDownloaded();
    }

    public function test_cerrar_dispatches_the_close_event(): void
    {
        $admin = User::factory()->admin()->create();

        Livewire::actingAs($admin)
            ->test(CotizadorModal::class)
            ->call('cerrar')
            ->assertDispatched('cerrar-modal-cotizador');
    }
}
