<?php

namespace Tests\Feature\Livewire;

use App\Livewire\Calculadora\Index;
use App\Models\OverheadExpense;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class CalculadoraIndexTest extends TestCase
{
    use RefreshDatabase;

    public function test_mount_aborts_with_403_for_a_non_admin(): void
    {
        $user = User::factory()->create();

        Livewire::actingAs($user)
            ->test(Index::class)
            ->assertForbidden();
    }

    public function test_calculo_is_null_until_an_employee_is_selected(): void
    {
        $admin = User::factory()->admin()->create();
        User::factory()->create(['status' => 'activo', 'salary' => 667.00]);

        $calculo = Livewire::actingAs($admin)
            ->test(Index::class)
            ->instance()
            ->calculo();

        $this->assertNull($calculo);
    }

    public function test_calculo_computes_day_and_hour_rates_for_the_selected_employee_only(): void
    {
        // Mismos números que la tabla de costos vigente de la agencia:
        // salario/30 = día, día/8 = hora, +gastos fijos suma completa.
        $admin = User::factory()->admin()->create();
        $maria = User::factory()->create(['name' => 'Maria', 'status' => 'activo', 'salary' => 667.00]);
        User::factory()->create(['name' => 'Otro', 'status' => 'activo', 'salary' => 1000.00]);
        OverheadExpense::factory()->create(['internet' => 1.70, 'luz' => 2.23, 'oficina' => 12.77]);

        $calculo = Livewire::actingAs($admin)
            ->test(Index::class)
            ->set('empleadoId', (string) $maria->id)
            ->instance()
            ->calculo();

        $this->assertSame('Maria', $calculo['user']->name);
        $this->assertSame(22.23, $calculo['dia']);
        $this->assertSame(2.78, $calculo['hora']);
        $this->assertSame(38.93, $calculo['diaGastos']);
        $this->assertSame(4.87, $calculo['horaGastos']);
    }

    public function test_calculo_computes_costo_real_y_ganancia_del_proyecto(): void
    {
        $admin = User::factory()->admin()->create();
        $maria = User::factory()->create(['name' => 'Maria', 'status' => 'activo', 'salary' => 667.00]);
        OverheadExpense::factory()->create(['internet' => 1.70, 'luz' => 2.23, 'oficina' => 12.77]);

        $calculo = Livewire::actingAs($admin)
            ->test(Index::class)
            ->set('empleadoId', (string) $maria->id)
            ->set('valorProyecto', '60')
            ->set('cantidad', '2')
            ->set('unidad', 'horas')
            ->instance()
            ->calculo();

        // Hora + gastos = 4.87, por 2 horas = 9.74. Ganancia = 60 - 9.74 = 50.26.
        $this->assertEqualsWithDelta(9.74, $calculo['costoReal'], 0.01);
        $this->assertEqualsWithDelta(50.26, $calculo['ganancia'], 0.01);
    }

    public function test_calculo_computes_por_dias_cuando_la_unidad_es_dias(): void
    {
        $admin = User::factory()->admin()->create();
        $maria = User::factory()->create(['name' => 'Maria', 'status' => 'activo', 'salary' => 667.00]);
        OverheadExpense::factory()->create(['internet' => 1.70, 'luz' => 2.23, 'oficina' => 12.77]);

        $calculo = Livewire::actingAs($admin)
            ->test(Index::class)
            ->set('empleadoId', (string) $maria->id)
            ->set('valorProyecto', '100')
            ->set('cantidad', '2')
            ->set('unidad', 'dias')
            ->instance()
            ->calculo();

        // Día + gastos = 38.93, por 2 días = 77.86. Ganancia = 100 - 77.86 = 22.14.
        $this->assertEqualsWithDelta(77.86, $calculo['costoReal'], 0.01);
        $this->assertEqualsWithDelta(22.14, $calculo['ganancia'], 0.01);
    }

    public function test_calculo_puede_dar_perdida_si_el_valor_del_proyecto_es_bajo(): void
    {
        $admin = User::factory()->admin()->create();
        $maria = User::factory()->create(['name' => 'Maria', 'status' => 'activo', 'salary' => 667.00]);
        OverheadExpense::factory()->create(['internet' => 1.70, 'luz' => 2.23, 'oficina' => 12.77]);

        $calculo = Livewire::actingAs($admin)
            ->test(Index::class)
            ->set('empleadoId', (string) $maria->id)
            ->set('valorProyecto', '1')
            ->set('cantidad', '1')
            ->set('unidad', 'horas')
            ->instance()
            ->calculo();

        $this->assertTrue($calculo['ganancia'] < 0);
    }

    public function test_empleados_disponibles_excluye_inactivos_bots_y_sin_salario(): void
    {
        $admin = User::factory()->admin()->create();
        User::factory()->create(['name' => 'Activo', 'status' => 'activo', 'salary' => 500]);
        User::factory()->suspendido()->create(['name' => 'Suspendido', 'salary' => 500]);
        User::factory()->create(['name' => 'SinSalario', 'status' => 'activo', 'salary' => null]);
        User::factory()->create(['name' => 'Bot', 'status' => 'activo', 'salary' => 500, 'is_bot' => true]);

        $nombres = Livewire::actingAs($admin)
            ->test(Index::class)
            ->instance()
            ->empleadosDisponibles()
            ->pluck('name');

        $this->assertTrue($nombres->contains('Activo'));
        $this->assertFalse($nombres->contains('Suspendido'));
        $this->assertFalse($nombres->contains('SinSalario'));
        $this->assertFalse($nombres->contains('Bot'));
    }

    public function test_guardar_gastos_crea_un_nuevo_registro_de_gastos_fijos(): void
    {
        $admin = User::factory()->admin()->create();
        OverheadExpense::factory()->create(['internet' => 1, 'luz' => 1, 'oficina' => 1]);
        $countAntes = OverheadExpense::count();

        Livewire::actingAs($admin)
            ->test(Index::class)
            ->call('toggleEditarGastos')
            ->set('internetInput', '2.50')
            ->set('luzInput', '3.00')
            ->set('oficinaInput', '15.00')
            ->call('guardarGastos')
            ->assertSet('editandoGastos', false);

        $latest = OverheadExpense::latestSetting();
        $this->assertSame('2.50', $latest->internet);
        $this->assertSame($admin->id, $latest->created_by);
        $this->assertSame($countAntes + 1, OverheadExpense::count());
    }

    public function test_guardar_gastos_requiere_valores_numericos(): void
    {
        $admin = User::factory()->admin()->create();

        Livewire::actingAs($admin)
            ->test(Index::class)
            ->set('internetInput', '')
            ->call('guardarGastos')
            ->assertHasErrors(['internetInput' => 'required']);
    }
}
