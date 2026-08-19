<?php

namespace Tests\Feature\Livewire;

use App\Livewire\Nomina\Index;
use App\Models\PayrollPayment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class NominaIndexTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_are_redirected_to_login(): void
    {
        $this->get(route('nomina.index'))->assertRedirect(route('login'));
    }

    public function test_non_admin_gets_a_real_403(): void
    {
        $user = User::factory()->create(['role' => 'user']);

        $this->actingAs($user)->get(route('nomina.index'))->assertForbidden();
    }

    public function test_admin_can_access_nomina(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)->get(route('nomina.index'))->assertOk();
    }

    /**
     * Regresión de producción: `PayrollPayment.user_id` sigue apuntando a un
     * `User` con SoftDeletes — si ese empleado se elimina, `$pago->user`
     * pasa a ser null (la relación respeta el global scope de SoftDeletes)
     * y `$pago->user->name` sin null-safe tiraba "Attempt to read property
     * 'name' on null" al cargar el historial de pagos.
     */
    public function test_historial_de_pagos_no_falla_si_el_empleado_fue_eliminado(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $empleado = User::factory()->create(['name' => 'Empleado Eliminado']);
        PayrollPayment::factory()->create(['user_id' => $empleado->id]);
        $empleado->delete();

        $this->actingAs($admin)
            ->get(route('nomina.index'))
            ->assertOk()
            ->assertSeeText('Empleado eliminado');
    }

    public function test_lists_all_employees(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $empleado = User::factory()->create(['name' => 'Ana Empleada']);

        Livewire::actingAs($admin)
            ->test(Index::class)
            ->assertSee('Ana Empleada')
            ->assertSee($admin->name);
    }

    public function test_the_ai_assistant_never_appears_in_the_employee_directory(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $asistente = User::where('is_bot', true)->firstOrFail();

        Livewire::actingAs($admin)
            ->test(Index::class)
            ->assertViewHas('empleados', fn ($empleados) => ! $empleados->pluck('id')->contains($asistente->id));
    }

    public function test_actualizar_salario_updates_the_employee_salary(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $empleado = User::factory()->create(['salary' => null]);

        Livewire::actingAs($admin)
            ->test(Index::class)
            ->call('actualizarSalario', $empleado->id, '1500.50');

        $this->assertEquals(1500.50, (float) $empleado->fresh()->salary);
    }

    public function test_actualizar_salario_rejects_invalid_values(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $empleado = User::factory()->create(['salary' => 1000]);

        Livewire::actingAs($admin)
            ->test(Index::class)
            ->call('actualizarSalario', $empleado->id, 'no-es-un-numero');

        $this->assertEquals(1000, (float) $empleado->fresh()->salary);
    }

    public function test_registrar_pago_opens_the_modal_with_preselected_employee(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $empleado = User::factory()->create();

        Livewire::actingAs($admin)
            ->test(Index::class)
            ->call('registrarPago', $empleado->id)
            ->assertSet('showPagoModal', true)
            ->assertSet('preselectedUserId', $empleado->id);
    }

    public function test_eliminar_pago_soft_deletes_it(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $payment = PayrollPayment::factory()->create();

        Livewire::actingAs($admin)
            ->test(Index::class)
            ->call('confirmarEliminarPago', $payment->id)
            ->assertSet('showDeleteModal', true)
            ->call('eliminarPago')
            ->assertSet('showDeleteModal', false);

        $this->assertSoftDeleted('payroll_payments', ['id' => $payment->id]);
    }

    public function test_summary_totals_are_calculated_correctly(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        User::factory()->create(['status' => 'activo', 'salary' => 1000]);
        User::factory()->create(['status' => 'activo', 'salary' => 2000]);
        User::factory()->create(['status' => 'inactivo', 'salary' => 5000]);

        PayrollPayment::factory()->create(['amount' => 300, 'payment_date' => now()]);
        PayrollPayment::factory()->create(['amount' => 700, 'payment_date' => now()->subMonths(2)]);

        Livewire::actingAs($admin)
            ->test(Index::class)
            ->assertViewHas('nominaMensualEstimada', 3000.0)
            ->assertViewHas('pagadoEsteMes', 300.0)
            ->assertViewHas('pagadoHistorico', 1000.0);
    }

    public function test_filters_pagos_by_anio_and_mes(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $deJulio2026 = PayrollPayment::factory()->create(['payment_date' => '2026-07-15']);
        PayrollPayment::factory()->create(['payment_date' => '2026-08-15']);
        PayrollPayment::factory()->create(['payment_date' => '2025-07-15']);

        Livewire::actingAs($admin)
            ->test(Index::class)
            ->set('anioFiltro', '2026')
            ->set('mesFiltro', '7')
            ->assertViewHas('pagos', fn ($pagos) => $pagos->pluck('id')->all() === [$deJulio2026->id]);
    }

    public function test_limpiar_filtros_resets_anio_and_mes(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        Livewire::actingAs($admin)
            ->test(Index::class)
            ->set('anioFiltro', '2026')
            ->set('mesFiltro', '7')
            ->call('limpiarFiltros')
            ->assertSet('anioFiltro', '')
            ->assertSet('mesFiltro', '');
    }

    public function test_toggle_montos_ocultos_masks_the_salary_summary(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        User::factory()->create(['status' => 'activo', 'salary' => 1234]);

        Livewire::actingAs($admin)
            ->test(Index::class)
            ->assertSee('1,234.00')
            ->call('toggleMontosOcultos')
            ->assertDontSee('1,234.00')
            ->assertSee('••••••');
    }
}
