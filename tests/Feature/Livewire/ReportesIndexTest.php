<?php

namespace Tests\Feature\Livewire;

use App\Livewire\Reportes\Index;
use App\Models\Client;
use App\Models\Expense;
use App\Models\Invoice;
use App\Models\RecurringIncome;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Reportes (Fase 6b): verifica que las 4 gráficas + tarjetas de resumen
 * agreguen datos REALES (no solo que la vista renderice). Cada test arma un
 * escenario controlado y recalcula la cifra esperada de forma independiente
 * (no reutiliza la misma fórmula del componente bajo prueba).
 */
class ReportesIndexTest extends TestCase
{
    use RefreshDatabase;

    private function login(): User
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        return $user;
    }

    public function test_ingresos_por_mes_suma_solo_facturas_pagadas_agrupadas_por_issue_date(): void
    {
        $this->login();
        $client = Client::factory()->create();

        $mesActual = now()->startOfMonth();
        $mesAnterior = now()->copy()->subMonthNoOverflow()->startOfMonth();

        // 2 pagadas en el mes actual (100 + 50 = 150).
        Invoice::factory()->create(['client_id' => $client->id, 'status' => 'pagada', 'issue_date' => $mesActual->copy()->addDays(2), 'total' => 100]);
        Invoice::factory()->create(['client_id' => $client->id, 'status' => 'pagada', 'issue_date' => $mesActual->copy()->addDays(5), 'total' => 50]);

        // 1 pagada el mes anterior (200) — debe caer en un mes distinto.
        Invoice::factory()->create(['client_id' => $client->id, 'status' => 'pagada', 'issue_date' => $mesAnterior->copy()->addDays(1), 'total' => 200]);

        // 1 pendiente en el mes actual — NO debe contar (no es 'pagada').
        Invoice::factory()->create(['client_id' => $client->id, 'status' => 'pendiente', 'issue_date' => $mesActual->copy()->addDays(3), 'total' => 999]);

        Livewire::test(Index::class)
            ->assertViewHas('ingresosPorMes', function (array $data) use ($mesActual, $mesAnterior) {
                $labels = $data['labels'];
                $values = $data['values'];

                $claveActual = array_search($mesActual->locale('es')->translatedFormat('M Y'), $labels, true);
                $claveAnterior = array_search($mesAnterior->locale('es')->translatedFormat('M Y'), $labels, true);

                return count($labels) === 12
                    && $claveActual !== false && (float) $values[$claveActual] === 150.0
                    && $claveAnterior !== false && (float) $values[$claveAnterior] === 200.0;
            });
    }

    public function test_ingresos_por_mes_ignora_facturas_fuera_de_la_ventana_de_12_meses(): void
    {
        $this->login();
        $client = Client::factory()->create();

        Invoice::factory()->create([
            'client_id' => $client->id,
            'status' => 'pagada',
            'issue_date' => now()->copy()->subMonths(13),
            'total' => 500,
        ]);

        Livewire::test(Index::class)
            ->assertViewHas('ingresosPorMes', fn (array $data) => array_sum($data['values']) === 0.0);
    }

    public function test_facturas_por_estado_cuenta_por_columna_status(): void
    {
        $this->login();
        $client = Client::factory()->create();

        Invoice::factory()->create(['client_id' => $client->id, 'status' => 'pagada']);
        Invoice::factory()->create(['client_id' => $client->id, 'status' => 'pagada']);
        Invoice::factory()->create(['client_id' => $client->id, 'status' => 'pendiente']);
        Invoice::factory()->create(['client_id' => $client->id, 'status' => 'vencida']);
        Invoice::factory()->create(['client_id' => $client->id, 'status' => 'anulada']);
        Invoice::factory()->create(['client_id' => $client->id, 'status' => 'anulada']);
        Invoice::factory()->create(['client_id' => $client->id, 'status' => 'en_progreso']);

        Livewire::test(Index::class)
            ->assertViewHas('facturasPorEstado', function (array $data) {
                $porLabel = array_combine($data['labels'], $data['values']);

                return $porLabel['Pagada'] === 2
                    && $porLabel['Pendiente'] === 1
                    && $porLabel['Vencida'] === 1
                    && $porLabel['Anulada'] === 2
                    && $porLabel['En progreso'] === 1;
            });
    }

    public function test_top_5_clientes_usa_total_facturado_y_excluye_anuladas(): void
    {
        $this->login();

        $clienteA = Client::factory()->create(['name' => 'Cliente A']);
        $clienteB = Client::factory()->create(['name' => 'Cliente B']);
        $clienteC = Client::factory()->create(['name' => 'Cliente C']);

        // A: 300 (pagada) — total_facturado esperado 300.
        Invoice::factory()->create(['client_id' => $clienteA->id, 'status' => 'pagada', 'total' => 300]);

        // B: 100 (pendiente) + 1000 (anulada, no debe contar) = 100.
        Invoice::factory()->create(['client_id' => $clienteB->id, 'status' => 'pendiente', 'total' => 100]);
        Invoice::factory()->create(['client_id' => $clienteB->id, 'status' => 'anulada', 'total' => 1000]);

        // C: sin facturas = 0.
        Invoice::factory()->create(['client_id' => $clienteC->id, 'status' => 'anulada', 'total' => 50]);

        // Confirma independientemente contra el accessor real (no se
        // reimplementa la fórmula del test, se verifica que coincide).
        $this->assertSame(300.0, $clienteA->fresh()->total_facturado);
        $this->assertSame(100.0, $clienteB->fresh()->total_facturado);
        $this->assertSame(0.0, $clienteC->fresh()->total_facturado);

        Livewire::test(Index::class)
            ->assertViewHas('topClientes', function (array $data) {
                $porLabel = array_combine($data['labels'], $data['values']);

                return $porLabel['Cliente A'] === 300.0
                    && $porLabel['Cliente B'] === 100.0
                    && $porLabel['Cliente C'] === 0.0
                    // Orden descendente por facturación.
                    && array_values($data['labels'])[0] === 'Cliente A';
            });
    }

    public function test_las_tarjetas_de_resumen_reflejan_cifras_reales(): void
    {
        $this->login();
        $client = Client::factory()->create(['name' => 'Cliente Rentable']);

        Invoice::factory()->create(['client_id' => $client->id, 'status' => 'pagada', 'total' => 400]);
        Invoice::factory()->create(['client_id' => $client->id, 'status' => 'pendiente', 'total' => 100]);
        Invoice::factory()->create(['client_id' => $client->id, 'status' => 'anulada', 'total' => 9999]);

        Expense::factory()->create(['amount' => 250]);
        Expense::factory()->create(['amount' => 50]);

        Livewire::test(Index::class)
            ->assertViewHas('resumen', function (array $resumen) {
                return $resumen['ingresosTotales'] === 400.0
                    && $resumen['totalFacturadoHistorico'] === 500.0 // 400 + 100, sin la anulada
                    && $resumen['clienteTopNombre'] === 'Cliente Rentable'
                    && (float) $resumen['egresosTotales'] === 300.0;
            });
    }

    public function test_balance_del_mes_separa_ingresos_y_egresos_fijos_de_variables(): void
    {
        $this->login();
        $client = Client::factory()->create();

        RecurringIncome::factory()->create(['client_id' => $client->id, 'recurrence' => 'mensual', 'amount' => 500]);
        RecurringIncome::factory()->create(['client_id' => $client->id, 'recurrence' => 'mensual', 'amount' => 300]);
        RecurringIncome::factory()->create(['client_id' => $client->id, 'recurrence' => 'variable', 'amount' => 120]);

        // 'hosting_servidores' es fija (Expense::categoriaEsFija()), 'marketing' es variable.
        Expense::factory()->create(['category' => 'hosting_servidores', 'amount' => 100, 'date' => now()]);
        Expense::factory()->create(['category' => 'marketing', 'amount' => 70, 'date' => now()]);
        // Fuera del mes en curso: no debe contar en ninguno de los dos lados.
        Expense::factory()->create(['category' => 'hosting_servidores', 'amount' => 9999, 'date' => now()->subMonths(2)]);

        Livewire::test(Index::class)
            ->assertViewHas('balanceDelMes', function (array $balance) {
                return $balance['ingresosFijos'] === 800.0
                    && $balance['ingresosVariables'] === 120.0
                    && $balance['egresosFijos'] === 100.0
                    && $balance['egresosVariables'] === 70.0
                    // (800 + 120) - (100 + 70) = 750.
                    && $balance['total'] === 750.0;
            });
    }

    public function test_la_pagina_renderiza_correctamente_para_un_usuario_autenticado(): void
    {
        // Ruta real (con middleware 'admin', ver routes/web.php) — a
        // diferencia del resto de tests de este archivo, que prueban el
        // componente Livewire directo y no pasan por el middleware de ruta.
        $this->actingAs(User::factory()->create(['role' => 'admin']));

        $response = $this->get(route('reportes.index'));

        $response->assertOk();
        $response->assertSeeText('Ingresos por mes');
        $response->assertSeeText('Facturas por estado');
        $response->assertSeeText('Top 5 clientes por facturación');
    }

    public function test_proyectos_por_estado_is_no_longer_shown_in_reportes(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        // La gráfica se movió a Proyectos (brief: "no debe estar en
        // finanzas... debía moverse a proyectos") — ver ProyectosIndexTest.
        $this->actingAs($admin)->get(route('reportes.index'))->assertDontSeeText('Proyectos por estado');
    }
}
