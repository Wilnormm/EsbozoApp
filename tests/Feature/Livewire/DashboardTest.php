<?php

namespace Tests\Feature\Livewire;

use App\Livewire\Dashboard;
use App\Models\Card;
use App\Models\Client;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\Milestone;
use App\Models\Project;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_are_redirected_to_login(): void
    {
        $this->get(route('dashboard'))->assertRedirect(route('login'));
    }

    public function test_total_clientes_matches_the_real_count(): void
    {
        $user = User::factory()->create();
        Client::factory()->count(5)->create();

        Livewire::actingAs($user)
            ->test(Dashboard::class)
            ->assertViewHas('totalClientes', 5);
    }

    public function test_clientes_variacion_is_hidden_without_a_previous_month_baseline(): void
    {
        $user = User::factory()->create();
        // Todos los clientes creados "ahora": sin ningún cliente anterior a
        // este mes, no hay dato previo real — la flecha debe ocultarse
        // (null), nunca mostrar 0% o infinito.
        Client::factory()->count(3)->create();

        Livewire::actingAs($user)
            ->test(Dashboard::class)
            ->assertViewHas('clientesVariacion', null);
    }

    public function test_clientes_variacion_is_computed_when_a_previous_month_baseline_exists(): void
    {
        $user = User::factory()->create();

        // 2 clientes "del mes pasado" (baseline) + 1 nuevo este mes: 3 total
        // vs 2 previos => +50%.
        Client::factory()->count(2)->create()->each(
            fn (Client $client) => $client->forceFill(['created_at' => now()->subMonthsNoOverflow(2)])->saveQuietly()
        );
        Client::factory()->create();

        Livewire::actingAs($user)
            ->test(Dashboard::class)
            ->assertViewHas('clientesVariacion', ['value' => 50.0, 'up' => true]);
    }

    public function test_proyectos_activos_only_counts_en_progreso_y_revision(): void
    {
        // Admin para no interferir con el scoping por usuario asignado (ver
        // test_proyectos_activos_solo_muestra_los_asignados_a_un_empleado) —
        // esto prueba el filtro de status, no el de asignación.
        $user = User::factory()->admin()->create();

        $enProgreso = $this->projectWithProgress(50);
        $enRevision = Project::factory()->create(['in_review' => true, 'due_date' => now()->addMonth()]);
        $this->completeMilestones($enRevision, completed: 1, total: 2);
        $completado = $this->projectWithProgress(100);
        $atrasado = Project::factory()->create(['due_date' => now()->subWeek()]);
        $this->completeMilestones($atrasado, completed: 1, total: 2);

        $component = Livewire::actingAs($user)->test(Dashboard::class);

        $component->assertViewHas('proyectosActivosCount', 2);
        $component->assertViewHas('proyectosActivos', function ($proyectos) use ($enProgreso, $enRevision, $completado, $atrasado) {
            $ids = $proyectos->pluck('id')->all();

            return in_array($enProgreso->id, $ids, true)
                && in_array($enRevision->id, $ids, true)
                && ! in_array($completado->id, $ids, true)
                && ! in_array($atrasado->id, $ids, true);
        });
    }

    public function test_proyectos_activos_are_sorted_by_soonest_due_date_first(): void
    {
        $user = User::factory()->admin()->create();

        $lejano = $this->projectWithProgress(50, dueDate: now()->addMonths(3));
        $cercano = $this->projectWithProgress(50, dueDate: now()->addWeek());

        Livewire::actingAs($user)
            ->test(Dashboard::class)
            ->assertViewHas('proyectosActivos', fn ($proyectos) => $proyectos->pluck('id')->all() === [$cercano->id, $lejano->id]);
    }

    public function test_proyectos_activos_solo_muestra_los_asignados_a_un_empleado(): void
    {
        // Regresión: antes `activeProjects()` no filtraba por usuario en
        // absoluto, así que cualquier empleado veía los proyectos activos de
        // TODOS, no solo los suyos.
        $empleado = User::factory()->create(['role' => 'user']);

        $asignado = $this->projectWithProgress(50);
        $asignado->assignedUsers()->attach($empleado);

        $ajeno = $this->projectWithProgress(50);

        Livewire::actingAs($empleado)
            ->test(Dashboard::class)
            ->assertViewHas('proyectosActivos', function ($proyectos) use ($asignado, $ajeno) {
                $ids = $proyectos->pluck('id')->all();

                return in_array($asignado->id, $ids, true) && ! in_array($ajeno->id, $ids, true);
            });
    }

    public function test_proyectos_activos_muestra_todos_para_un_admin(): void
    {
        $admin = User::factory()->admin()->create();

        $unProyecto = $this->projectWithProgress(50);
        $otroProyecto = $this->projectWithProgress(50);

        Livewire::actingAs($admin)
            ->test(Dashboard::class)
            ->assertViewHas('proyectosActivosCount', 2)
            ->assertViewHas('proyectosActivos', function ($proyectos) use ($unProyecto, $otroProyecto) {
                $ids = $proyectos->pluck('id')->all();

                return in_array($unProyecto->id, $ids, true) && in_array($otroProyecto->id, $ids, true);
            });
    }

    public function test_proyectos_activos_widget_only_shows_a_summary_of_3_but_keeps_the_full_count(): void
    {
        // Brief: "un resumen de tres en esa sección de proyectos activos de
        // escritorio antes de desplegar el ver todos" — el link "Ver todos"
        // ya navega a /proyectos (lista completa), la métrica de arriba
        // debe seguir mostrando el total real, no 3.
        $admin = User::factory()->admin()->create();

        for ($i = 0; $i < 5; $i++) {
            $this->projectWithProgress(50);
        }

        Livewire::actingAs($admin)
            ->test(Dashboard::class)
            ->assertViewHas('proyectosActivosCount', 5)
            ->assertViewHas('proyectosActivos', fn ($proyectos) => $proyectos->count() === 3);
    }

    public function test_a_non_admin_does_not_see_financial_widgets(): void
    {
        // Brief: "los usuarios no deben tener acceso a finanzas ni a ver las
        // facturas... pendientes por cobrar".
        $user = User::factory()->create(['role' => 'user']);
        Invoice::factory()->pagada()->create();

        Livewire::actingAs($user)
            ->test(Dashboard::class)
            ->assertDontSee('Pagos pendientes')
            ->assertDontSee('Ingresos mensuales')
            ->assertDontSee('Facturas pendientes por cobrar');
    }

    public function test_an_admin_sees_financial_widgets(): void
    {
        $admin = User::factory()->admin()->create();

        Livewire::actingAs($admin)
            ->test(Dashboard::class)
            ->assertSee('Pagos pendientes')
            ->assertSee('Ingresos mensuales')
            ->assertSee('Facturas pendientes por cobrar');
    }

    public function test_pagos_pendientes_sums_only_pendiente_y_vencida(): void
    {
        $user = User::factory()->create();

        $this->invoiceWithTotal('pendiente', 100);
        $this->invoiceWithTotal('vencida', 50);
        $this->invoiceWithTotal('pagada', 999);
        $this->invoiceWithTotal('anulada', 999);

        Livewire::actingAs($user)
            ->test(Dashboard::class)
            ->assertViewHas('pagosPendientes', 150.0);
    }

    /**
     * Brief: "los clientes morosos no totalicen sus deudas en la tarjeta
     * pagos pendientes... crea una tarjeta nueva con el total de deuda en
     * mora" — la deuda de un cliente moroso se mueve a `deudaEnMora`, no
     * desaparece.
     */
    public function test_pagos_pendientes_excluye_deuda_de_clientes_morosos(): void
    {
        $user = User::factory()->create();

        $clienteNormal = Client::factory()->create(['is_moroso' => false]);
        $clienteMoroso = Client::factory()->create(['is_moroso' => true]);

        Invoice::factory()->create(['client_id' => $clienteNormal->id, 'status' => 'pendiente', 'total' => 100]);
        Invoice::factory()->create(['client_id' => $clienteMoroso->id, 'status' => 'pendiente', 'total' => 40]);
        Invoice::factory()->create(['client_id' => $clienteMoroso->id, 'status' => 'vencida', 'total' => 60]);

        Livewire::actingAs($user)
            ->test(Dashboard::class)
            ->assertViewHas('pagosPendientes', 100.0)
            ->assertViewHas('deudaEnMora', 100.0);
    }

    public function test_ingresos_mensuales_solo_suma_facturas_pagadas_del_mes_actual(): void
    {
        $user = User::factory()->create();

        $this->invoiceWithTotal('pagada', 200, issueDate: now());
        $this->invoiceWithTotal('pagada', 100, issueDate: now()->subMonthNoOverflow());
        $this->invoiceWithTotal('pendiente', 500, issueDate: now());

        Livewire::actingAs($user)
            ->test(Dashboard::class)
            ->assertViewHas('ingresosMensuales', 200.0)
            ->assertViewHas('ingresosVariacion', ['value' => 100.0, 'up' => true]);
    }

    public function test_ingresos_variacion_is_hidden_without_previous_month_revenue(): void
    {
        $user = User::factory()->create();

        $this->invoiceWithTotal('pagada', 200, issueDate: now());

        Livewire::actingAs($user)
            ->test(Dashboard::class)
            ->assertViewHas('ingresosVariacion', null);
    }

    public function test_facturas_pendientes_por_cobrar_returns_only_the_latest_3(): void
    {
        // Brief: "deja solo las 3 más recientes pendientes por cobrar en
        // escritorio" (antes eran 4, y también existía un widget de
        // "últimas cobradas" que se quitó del todo).
        $user = User::factory()->create();

        $viejas = collect(range(1, 4))->map(
            fn (int $i) => $this->invoiceWithTotal('pendiente', 10, issueDate: now()->subDays(10 + $i))
        );
        $masReciente = $this->invoiceWithTotal('pendiente', 10, issueDate: now());

        Livewire::actingAs($user)
            ->test(Dashboard::class)
            ->assertViewHas('facturasPendientesPorCobrar', function ($facturas) use ($masReciente) {
                return $facturas->count() === 3 && $facturas->first()->is($masReciente);
            });
    }

    public function test_facturas_pendientes_por_cobrar_excludes_pagada_and_anulada(): void
    {
        $user = User::factory()->create();

        $pendiente = $this->invoiceWithTotal('pendiente', 10, issueDate: now());
        $this->invoiceWithTotal('pagada', 10, issueDate: now());
        $this->invoiceWithTotal('anulada', 10, issueDate: now());

        Livewire::actingAs($user)
            ->test(Dashboard::class)
            ->assertViewHas('facturasPendientesPorCobrar', function ($facturas) use ($pendiente) {
                return $facturas->count() === 1 && $facturas->first()->is($pendiente);
            });
    }

    public function test_meta_semanal_only_counts_cards_completed_monday_to_friday(): void
    {
        // Brief: "la meta semanal... debe ser por las tareas realizadas
        // durante la semana, de lunes a viernes" — sábado/domingo NO cuentan.
        // Solo App\Models\Card (Proyecto y Tarjeta están separados, ver
        // App\Livewire\Dashboard::metaSemanal()).
        $admin = User::factory()->admin()->create();

        $lunes = $this->diaDeEstaSemana(0);
        $viernes = $this->diaDeEstaSemana(4);
        $sabado = $this->diaDeEstaSemana(5);

        Card::factory()->create(['completed_at' => $lunes]);
        Card::factory()->create(['completed_at' => $viernes]);
        Card::factory()->create(['completed_at' => $sabado]);

        Livewire::actingAs($admin)
            ->test(Dashboard::class)
            ->assertViewHas('metaSemanal', fn ($meta) => $meta['total'] === 2);
    }

    public function test_meta_semanal_ignores_cards_that_are_not_completed(): void
    {
        $admin = User::factory()->admin()->create();

        Card::factory()->create(['completed_at' => $this->diaDeEstaSemana(2)]);
        Card::factory()->create(['completed_at' => null]);

        Livewire::actingAs($admin)
            ->test(Dashboard::class)
            ->assertViewHas('metaSemanal', fn ($meta) => $meta['total'] === 1);
    }

    public function test_meta_semanal_ignores_completed_projects(): void
    {
        // Brief: "se debe separar proyecto de tarjeta, no deben ser lo
        // mismo" — completar un proyecto ya no alimenta esta métrica.
        $admin = User::factory()->admin()->create();
        Project::factory()->create(['completed_at' => $this->diaDeEstaSemana(1)]);

        Livewire::actingAs($admin)
            ->test(Dashboard::class)
            ->assertViewHas('metaSemanal', fn ($meta) => $meta['total'] === 0);
    }

    public function test_meta_semanal_solo_cuenta_las_tarjetas_del_empleado_para_un_no_admin(): void
    {
        $empleado = User::factory()->create(['role' => 'user']);

        $mia = Card::factory()->create(['completed_at' => $this->diaDeEstaSemana(1)]);
        $mia->assignedUsers()->attach($empleado);

        Card::factory()->create(['completed_at' => $this->diaDeEstaSemana(1)]); // de otro usuario

        Livewire::actingAs($empleado)
            ->test(Dashboard::class)
            ->assertViewHas('metaSemanal', fn ($meta) => $meta['total'] === 1);
    }

    public function test_meta_semanal_percent_is_computed_against_the_configured_goal(): void
    {
        $admin = User::factory()->admin()->create();
        config(['esbozo.weekly_goal' => 4]);

        Card::factory()->create(['completed_at' => $this->diaDeEstaSemana(0)]);
        Card::factory()->create(['completed_at' => $this->diaDeEstaSemana(1)]);

        Livewire::actingAs($admin)
            ->test(Dashboard::class)
            ->assertViewHas('metaSemanal', fn ($meta) => $meta['goal'] === 4 && $meta['percent'] === 50);
    }

    private function diaDeEstaSemana(int $offsetDesdeLunes): Carbon
    {
        return now()->startOfWeek(Carbon::MONDAY)->addDays($offsetDesdeLunes)->setTime(10, 0);
    }

    private function projectWithProgress(int $progress, ?Carbon $dueDate = null): Project
    {
        $project = Project::factory()->create(['due_date' => $dueDate ?? now()->addMonth()]);
        $total = 4;
        $completed = (int) round($progress / 100 * $total);
        $this->completeMilestones($project, $completed, $total);

        return $project;
    }

    private function completeMilestones(Project $project, int $completed, int $total): void
    {
        for ($i = 0; $i < $total; $i++) {
            Milestone::factory()->create([
                'project_id' => $project->id,
                'position' => $i,
                'is_completed' => $i < $completed,
            ]);
        }
    }

    private function invoiceWithTotal(string $status, float $total, ?Carbon $issueDate = null): Invoice
    {
        $invoice = Invoice::factory()->create([
            'status' => $status,
            'issue_date' => $issueDate ?? now(),
        ]);

        InvoiceItem::factory()->create([
            'invoice_id' => $invoice->id,
            'quantity' => 1,
            'unit_price' => $total,
            'line_total' => $total,
        ]);

        return $invoice->fresh();
    }
}
