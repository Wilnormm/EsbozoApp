<?php

namespace Tests\Feature\Livewire;

use App\Livewire\Facturas\Index;
use App\Models\Alert;
use App\Models\Client;
use App\Models\ExchangeRate;
use App\Models\Expense;
use App\Models\Invoice;
use App\Models\OutOfPocketExpense;
use App\Models\PayrollPayment;
use App\Models\RecurringIncome;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class FacturasIndexTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_are_redirected_to_login(): void
    {
        $this->get(route('facturas.index'))->assertRedirect(route('login'));
    }

    public function test_lists_all_invoices_by_default(): void
    {
        $user = User::factory()->create();
        Invoice::factory()->count(3)->create();

        Livewire::actingAs($user)
            ->test(Index::class)
            ->assertViewHas('invoices', fn ($invoices) => $invoices->total() === 3);
    }

    public function test_filters_by_estado(): void
    {
        $user = User::factory()->create();
        Invoice::factory()->pagada()->create();
        Invoice::factory()->pendiente()->create();

        Livewire::actingAs($user)
            ->test(Index::class)
            ->set('estado', 'pagada')
            ->assertViewHas('invoices', fn ($invoices) => $invoices->total() === 1);
    }

    public function test_filters_by_cliente(): void
    {
        $user = User::factory()->create();
        $client = Client::factory()->create();
        Invoice::factory()->create(['client_id' => $client->id]);
        Invoice::factory()->create();

        Livewire::actingAs($user)
            ->test(Index::class)
            ->set('clienteId', (string) $client->id)
            ->assertViewHas('invoices', fn ($invoices) => $invoices->total() === 1);
    }

    public function test_limpiar_filtros_resets_all_filters(): void
    {
        $user = User::factory()->create();

        Livewire::actingAs($user)
            ->test(Index::class)
            ->set('estado', 'pagada')
            ->set('search', 'algo')
            ->set('orden', 'monto')
            ->set('anioFiltro', '2025')
            ->set('mesFiltro', '3')
            ->call('limpiarFiltros')
            ->assertSet('estado', '')
            ->assertSet('search', '')
            ->assertSet('orden', 'id')
            ->assertSet('anioFiltro', '')
            ->assertSet('mesFiltro', '');
    }

    public function test_orders_by_id_desc_by_default(): void
    {
        $user = User::factory()->create();
        $primera = Invoice::factory()->create();
        $segunda = Invoice::factory()->create();

        Livewire::actingAs($user)
            ->test(Index::class)
            ->assertViewHas('invoices', fn ($invoices) => $invoices->pluck('id')->all() === [$segunda->id, $primera->id]);
    }

    public function test_can_order_by_monto(): void
    {
        $user = User::factory()->create();
        $barata = Invoice::factory()->create(['total' => 50]);
        $cara = Invoice::factory()->create(['total' => 500]);

        Livewire::actingAs($user)
            ->test(Index::class)
            ->set('orden', 'monto')
            ->assertViewHas('invoices', fn ($invoices) => $invoices->pluck('id')->all() === [$cara->id, $barata->id]);
    }

    public function test_can_order_by_cliente(): void
    {
        $user = User::factory()->create();
        $zeta = Invoice::factory()->create(['client_id' => Client::factory()->create(['name' => 'Zeta Corp'])]);
        $alfa = Invoice::factory()->create(['client_id' => Client::factory()->create(['name' => 'Alfa Corp'])]);

        Livewire::actingAs($user)
            ->test(Index::class)
            ->set('orden', 'cliente')
            ->assertViewHas('invoices', fn ($invoices) => $invoices->pluck('id')->all() === [$alfa->id, $zeta->id]);
    }

    public function test_filters_by_anio_and_mes(): void
    {
        $user = User::factory()->create();
        $deJulio2026 = Invoice::factory()->create(['issue_date' => '2026-07-15']);
        Invoice::factory()->create(['issue_date' => '2026-08-15']);
        Invoice::factory()->create(['issue_date' => '2025-07-15']);

        Livewire::actingAs($user)
            ->test(Index::class)
            ->set('anioFiltro', '2026')
            ->set('mesFiltro', '7')
            ->assertViewHas('invoices', fn ($invoices) => $invoices->pluck('id')->all() === [$deJulio2026->id]);
    }

    public function test_emitir_borrador_moves_it_to_pendiente(): void
    {
        $user = User::factory()->create();
        $invoice = Invoice::factory()->create(['status' => 'borrador']);

        Livewire::actingAs($user)
            ->test(Index::class)
            ->call('emitirBorrador', $invoice->id);

        $this->assertSame('pendiente', $invoice->fresh()->status);
    }

    public function test_emitir_borrador_does_nothing_to_a_non_draft_invoice(): void
    {
        $user = User::factory()->create();
        $invoice = Invoice::factory()->pagada()->create();

        Livewire::actingAs($user)
            ->test(Index::class)
            ->call('emitirBorrador', $invoice->id);

        $this->assertSame('pagada', $invoice->fresh()->status);
    }

    public function test_toggle_montos_ocultos_masks_ingresos_totales(): void
    {
        $user = User::factory()->create();
        $invoice = Invoice::factory()->pagada()->create();
        $invoice->items()->create(['description' => 'x', 'quantity' => 1, 'unit_price' => 500]);

        Livewire::actingAs($user)
            ->test(Index::class)
            ->assertSee('500.00')
            ->call('toggleMontosOcultos')
            ->assertDontSee('500.00')
            ->assertSee('••••••');
    }

    public function test_anios_disponibles_lists_distinct_years_with_invoices(): void
    {
        $user = User::factory()->create();
        Invoice::factory()->create(['issue_date' => '2026-01-10']);
        Invoice::factory()->create(['issue_date' => '2025-05-10']);
        Invoice::factory()->create(['issue_date' => '2025-11-10']);

        $component = Livewire::actingAs($user)->test(Index::class);

        $this->assertSame([2026, 2025], $component->instance()->aniosDisponibles());
    }

    public function test_eliminar_hace_soft_delete_real(): void
    {
        $user = User::factory()->create();
        $invoice = Invoice::factory()->create();

        Livewire::actingAs($user)
            ->test(Index::class)
            ->call('confirmarEliminar', $invoice->id)
            ->call('eliminar');

        $this->assertSoftDeleted('invoices', ['id' => $invoice->id]);
    }

    /**
     * "Anular" pasó de `wire:confirm` nativo del navegador a un modal Livewire
     * de marca (deviation conocida #2 de la pasada de fidelidad de diseño),
     * mismo patrón confirmar→ejecutar que "Eliminar".
     */
    public function test_anular_cambia_el_status_sin_borrar_el_registro(): void
    {
        $user = User::factory()->create();
        $invoice = Invoice::factory()->pendiente()->create();

        Livewire::actingAs($user)
            ->test(Index::class)
            ->call('confirmarAnular', $invoice->id)
            ->assertSet('showAnularModal', true)
            ->call('anular')
            ->assertSet('showAnularModal', false);

        $fresh = $invoice->fresh();
        $this->assertSame('anulada', $fresh->status);
        $this->assertNull($fresh->deleted_at);
    }

    /**
     * Criterio EXACTO del brief Fase 5: marcar pagada debe quitar la deuda
     * del cliente si no tiene otras facturas pendiente/vencida — verificado
     * a través de la UI real (componente Livewire), no llamando al modelo
     * directamente.
     */
    public function test_marcar_pagada_quita_la_deuda_del_cliente_sin_otras_facturas_pendientes(): void
    {
        $user = User::factory()->create();
        $client = Client::factory()->create(['manual_status' => 'activo']);
        $invoice = Invoice::factory()->pendiente()->create(['client_id' => $client->id]);

        $this->assertSame('con_deuda', $client->fresh()->status);

        Livewire::actingAs($user)
            ->test(Index::class)
            ->call('marcarPagada', $invoice->id);

        $this->assertSame('pagada', $invoice->fresh()->status);
        $this->assertSame('activo', $client->fresh()->status);
    }

    public function test_marcar_pagada_mantiene_la_deuda_si_quedan_otras_facturas_pendientes(): void
    {
        $user = User::factory()->create();
        $client = Client::factory()->create(['manual_status' => 'activo']);
        $invoiceA = Invoice::factory()->pendiente()->create(['client_id' => $client->id]);
        Invoice::factory()->vencida()->create(['client_id' => $client->id]);

        Livewire::actingAs($user)
            ->test(Index::class)
            ->call('marcarPagada', $invoiceA->id);

        $this->assertSame('con_deuda', $client->fresh()->status);
    }

    public function test_marcar_pagada_genera_una_alert_tipo_pago_recibido(): void
    {
        $user = User::factory()->create();
        $invoice = Invoice::factory()->pendiente()->create();

        Livewire::actingAs($user)
            ->test(Index::class)
            ->call('marcarPagada', $invoice->id);

        $this->assertDatabaseHas('alerts', [
            'type' => 'pago_recibido',
            'related_type' => Invoice::class,
            'related_id' => $invoice->id,
        ]);

        // Fase 6a añadió App\Observers\ClientObserver (alert `cliente_nuevo`
        // al crear el Client de la factura vía factory): related_id por sí
        // solo ya no identifica una única alert entre distintos
        // related_type, hay que acotar por type/related_type también.
        $alert = Alert::where('related_id', $invoice->id)
            ->where('related_type', Invoice::class)
            ->where('type', 'pago_recibido')
            ->firstOrFail();
        $this->assertStringContainsString($invoice->code, $alert->body);
    }

    public function test_marcar_pagada_no_hace_nada_si_ya_estaba_pagada(): void
    {
        $user = User::factory()->create();
        $invoice = Invoice::factory()->pagada()->create();

        Livewire::actingAs($user)
            ->test(Index::class)
            ->call('marcarPagada', $invoice->id);

        $this->assertDatabaseMissing('alerts', ['related_id' => $invoice->id, 'type' => 'pago_recibido']);
    }

    public function test_la_tarjeta_de_ingresos_suma_solo_facturas_pagadas(): void
    {
        $user = User::factory()->create();
        $invoice = Invoice::factory()->pagada()->create();
        $invoice->items()->create(['description' => 'x', 'quantity' => 1, 'unit_price' => 500]);
        Invoice::factory()->pendiente()->create();

        Livewire::actingAs($user)
            ->test(Index::class)
            ->assertViewHas('ingresosTotales', 500.0);
    }

    public function test_ingresos_del_mes_usa_la_fecha_de_emision_no_la_de_actualizacion(): void
    {
        // Regresión: una factura de un mes ANTERIOR marcada pagada HOY (p. ej.
        // al cargar facturas atrasadas) no debe contar como ingreso del mes en
        // curso solo porque su `updated_at` quedó en hoy.
        $user = User::factory()->create();

        $delMesPasado = Invoice::factory()->pagada()->create(['issue_date' => now()->subMonths(2)]);
        $delMesPasado->items()->create(['description' => 'x', 'quantity' => 1, 'unit_price' => 900]);

        $delMesActual = Invoice::factory()->pagada()->create(['issue_date' => now()]);
        $delMesActual->items()->create(['description' => 'x', 'quantity' => 1, 'unit_price' => 100]);

        Livewire::actingAs($user)
            ->test(Index::class)
            ->assertViewHas('ingresosDelMes', 100.0)
            ->assertViewHas('ingresosTotales', 1000.0);
    }

    public function test_la_tarjeta_de_egresos_suma_solo_el_mes_actual(): void
    {
        $user = User::factory()->create();
        Expense::factory()->create(['amount' => 100, 'date' => now()]);
        Expense::factory()->create(['amount' => 999, 'date' => now()->subMonths(2)]);

        Livewire::actingAs($user)
            ->test(Index::class)
            ->assertViewHas('egresosDelMes', 100.0);
    }

    public function test_filtrar_por_mes_cambia_ingresos_totales_y_del_mes(): void
    {
        // Brief: "al filtrar por meses en finanzas, debe aparecer y cambiar
        // los ingresos totales y mensuales correspondientes a ese mes
        // filtrado" — antes ambas tarjetas ignoraban anioFiltro/mesFiltro.
        $user = User::factory()->create();

        $mesPasado = Carbon::create(2026, 5, 15);
        $invoiceMayo = Invoice::factory()->pagada()->create(['issue_date' => $mesPasado]);
        $invoiceMayo->items()->create(['description' => 'x', 'quantity' => 1, 'unit_price' => 700]);

        $invoiceOtroMes = Invoice::factory()->pagada()->create(['issue_date' => Carbon::create(2026, 6, 10)]);
        $invoiceOtroMes->items()->create(['description' => 'x', 'quantity' => 1, 'unit_price' => 300]);

        Livewire::actingAs($user)
            ->test(Index::class)
            ->set('anioFiltro', '2026')
            ->set('mesFiltro', '5')
            ->assertViewHas('ingresosTotales', 700.0)
            ->assertViewHas('ingresosDelMes', 700.0);
    }

    public function test_filtra_ingresos_por_moneda(): void
    {
        $user = User::factory()->create();

        $enUsd = Invoice::factory()->pagada()->create(['currency' => 'USD']);
        $enUsd->items()->create(['description' => 'x', 'quantity' => 1, 'unit_price' => 200]);

        $enCop = Invoice::factory()->pagada()->create(['currency' => 'COP']);
        $enCop->items()->create(['description' => 'x', 'quantity' => 1, 'unit_price' => 50]);

        $component = Livewire::actingAs($user)
            ->test(Index::class)
            ->set('monedaFiltro', 'COP');

        $component->assertViewHas('invoices', function ($invoices) use ($enCop, $enUsd) {
            $ids = $invoices->pluck('id')->all();

            return in_array($enCop->id, $ids, true) && ! in_array($enUsd->id, $ids, true);
        });
        $component->assertViewHas('ingresosTotales', 50.0);
    }

    public function test_el_historico_de_egresos_lista_todos_los_meses_no_solo_el_actual(): void
    {
        $user = User::factory()->create();
        $delMesPasado = Expense::factory()->create(['date' => now()->subMonths(3), 'concept' => 'Gasto viejo']);
        $deEsteMes = Expense::factory()->create(['date' => now(), 'concept' => 'Gasto nuevo']);

        Livewire::actingAs($user)
            ->test(Index::class)
            ->call('verEgresos')
            ->assertViewHas('expenses', function ($expenses) use ($delMesPasado, $deEsteMes) {
                $ids = $expenses->pluck('id')->all();

                return in_array($delMesPasado->id, $ids, true) && in_array($deEsteMes->id, $ids, true);
            });
    }

    public function test_filtrar_egresos_por_mes_cambia_el_historico_y_los_gastos_del_mes(): void
    {
        // Brief: "crear un filtro por mes en egresos y nóminas" + "mostrar el
        // gasto por mes al momento de filtrar por mes".
        $user = User::factory()->create();
        $deMayo = Expense::factory()->create(['date' => Carbon::create(2026, 5, 20), 'amount' => 400, 'concept' => 'Gasto de mayo']);
        $deJunio = Expense::factory()->create(['date' => Carbon::create(2026, 6, 5), 'amount' => 999, 'concept' => 'Gasto de junio']);

        $component = Livewire::actingAs($user)
            ->test(Index::class)
            ->call('verEgresos')
            ->set('egresoAnioFiltro', '2026')
            ->set('egresoMesFiltro', '5');

        $component->assertViewHas('egresosDelMes', 400.0);
        $component->assertViewHas('expenses', function ($expenses) use ($deMayo, $deJunio) {
            $ids = $expenses->pluck('id')->all();

            return in_array($deMayo->id, $ids, true) && ! in_array($deJunio->id, $ids, true);
        });
    }

    public function test_resumen_combinado_de_egresos_y_nomina_filtra_por_mes_e_historico(): void
    {
        $admin = User::factory()->admin()->create();

        Expense::factory()->create(['date' => Carbon::create(2026, 5, 10), 'amount' => 100]);
        Expense::factory()->create(['date' => Carbon::create(2026, 6, 1), 'amount' => 500]);
        PayrollPayment::factory()->create(['payment_date' => Carbon::create(2026, 5, 10), 'amount' => 200]);
        PayrollPayment::factory()->create(['payment_date' => Carbon::create(2026, 6, 1), 'amount' => 900]);

        $component = Livewire::actingAs($admin)
            ->test(Index::class)
            ->call('verEgresos')
            ->set('egresoAnioFiltro', '2026')
            ->set('egresoMesFiltro', '5');

        // Mes filtrado: 100 (egreso de mayo) + 200 (nómina de mayo) = 300.
        $component->assertViewHas('totalCombinadoGastos', 300.0);

        $component->call('verResumenGastosHistorico');

        // Histórico: todos los egresos (100+500) + toda la nómina (200+900) = 1700.
        $component->assertViewHas('totalCombinadoGastos', 1700.0);
    }

    public function test_resumen_combinado_de_egresos_y_nomina_no_se_calcula_para_un_no_admin(): void
    {
        $user = User::factory()->create();

        Livewire::actingAs($user)
            ->test(Index::class)
            ->call('verEgresos')
            ->assertViewHas('totalCombinadoGastos', null);
    }

    public function test_egreso_mini_crud_crear_editar_eliminar(): void
    {
        $user = User::factory()->create();

        $component = Livewire::actingAs($user)->test(Index::class);

        $component->call('crearEgreso')->assertSet('showExpenseModal', true);
        $component->call('cerrarModalEgreso')->assertSet('showExpenseModal', false);

        $expense = Expense::factory()->create();
        $component->call('confirmarEliminarEgreso', $expense->id)->assertSet('showExpenseDeleteModal', true);
        $component->call('eliminarEgreso');

        $this->assertSoftDeleted('expenses', ['id' => $expense->id]);
    }

    public function test_abrir_y_cerrar_el_modal_de_factura(): void
    {
        $user = User::factory()->create();

        Livewire::actingAs($user)
            ->test(Index::class)
            ->call('crear')
            ->assertSet('showFormModal', true)
            ->call('cerrarModalFactura')
            ->assertSet('showFormModal', false);
    }

    public function test_abrir_y_cerrar_el_cotizador(): void
    {
        $user = User::factory()->create();

        Livewire::actingAs($user)
            ->test(Index::class)
            ->call('abrirCotizador')
            ->assertSet('showCotizadorModal', true)
            ->call('cerrarModalCotizador')
            ->assertSet('showCotizadorModal', false);
    }

    public function test_descargar_pdf_devuelve_un_pdf_valido(): void
    {
        $user = User::factory()->create(['role' => 'admin']);
        $invoice = Invoice::factory()->create();
        $invoice->items()->create(['description' => 'Servicio', 'quantity' => 1, 'unit_price' => 100]);

        $response = $this->actingAs($user)->get(route('facturas.pdf', $invoice));

        $response->assertOk();
        $response->assertHeader('content-type', 'application/pdf');
        $this->assertStringStartsWith('%PDF', $response->getContent());
    }

    public function test_defaults_to_the_ingresos_tab(): void
    {
        $user = User::factory()->create();

        Livewire::actingAs($user)
            ->test(Index::class)
            ->assertSet('tab', 'ingresos');
    }

    public function test_ver_egresos_switches_the_tab(): void
    {
        $user = User::factory()->create();

        Livewire::actingAs($user)
            ->test(Index::class)
            ->call('verEgresos')
            ->assertSet('tab', 'egresos')
            ->call('verIngresos')
            ->assertSet('tab', 'ingresos');
    }

    public function test_nomina_summary_is_only_shown_to_admins_in_egresos_tab(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $user = User::factory()->create(['role' => 'user']);

        Livewire::actingAs($admin)
            ->test(Index::class)
            ->call('verEgresos')
            ->assertSee('Nómina pagada/estimada');

        Livewire::actingAs($user)
            ->test(Index::class)
            ->call('verEgresos')
            ->assertDontSee('Nómina pagada/estimada');
    }

    /**
     * Brief: "los gastos fijos deben ser introducidos mediante un
     * formulario al administrador, no mediante la calculadora de gastos
     * fijos... deben registrarse en una categoría de gastos fijos" —
     * reemplaza el enfoque anterior basado en OverheadExpense/Calculadora.
     */
    public function test_gastos_fijos_de_esbozo_card_sums_expenses_in_that_category_only_for_admins(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $user = User::factory()->create(['role' => 'user']);

        Expense::factory()->create(['category' => 'gastos_fijos', 'amount' => 300, 'date' => now()]);
        Expense::factory()->create(['category' => 'gastos_fijos', 'amount' => 150, 'date' => now()]);
        // Otra categoría: no debe contar aquí.
        Expense::factory()->create(['category' => 'marketing', 'amount' => 999, 'date' => now()]);

        Livewire::actingAs($admin)
            ->test(Index::class)
            ->call('verEgresos')
            ->assertSee('Gastos fijos de Esbozo')
            ->assertSee('450.00');

        Livewire::actingAs($user)
            ->test(Index::class)
            ->call('verEgresos')
            ->assertDontSee('Gastos fijos de Esbozo');
    }

    public function test_gastos_fijos_de_esbozo_section_lists_the_individual_expenses(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        Expense::factory()->create(['category' => 'gastos_fijos', 'concept' => 'Arriendo oficina', 'amount' => 500, 'date' => now()]);

        Livewire::actingAs($admin)
            ->test(Index::class)
            ->call('verEgresos')
            ->assertSee('Arriendo oficina')
            ->assertSee('500.00');
    }

    public function test_gastos_fijos_de_esbozo_section_shows_an_empty_state_without_expenses_in_that_category(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        Livewire::actingAs($admin)
            ->test(Index::class)
            ->call('verEgresos')
            ->assertSee('Aún no hay gastos fijos registrados');
    }

    public function test_ver_nomina_link_is_only_shown_to_admins_in_egresos_tab(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $user = User::factory()->create(['role' => 'user']);

        Livewire::actingAs($admin)
            ->test(Index::class)
            ->call('verEgresos')
            ->assertSeeHtml(route('nomina.index'));

        Livewire::actingAs($user)
            ->test(Index::class)
            ->call('verEgresos')
            ->assertDontSeeHtml(route('nomina.index'));
    }

    public function test_invoice_table_shows_the_clients_photo_when_set(): void
    {
        $user = User::factory()->create();
        $client = Client::factory()->create(['photo_path' => 'clients/foto.jpg']);
        Invoice::factory()->create(['client_id' => $client->id, 'client_name' => $client->name]);

        Livewire::actingAs($user)
            ->test(Index::class)
            ->assertSeeHtml('clients/foto.jpg');
    }

    public function test_formatear_monto_uses_usd_by_default(): void
    {
        $user = User::factory()->create();

        $component = Livewire::actingAs($user)->test(Index::class);

        $this->assertSame('$100.00 USD', $component->instance()->formatearMonto(100));
    }

    public function test_formatear_monto_converts_to_cop_using_the_latest_rate(): void
    {
        $user = User::factory()->create();
        ExchangeRate::factory()->create(['usd_to_cop' => 4000]);

        $component = Livewire::actingAs($user)
            ->test(Index::class)
            ->call('usarCop');

        $this->assertSame('$400,000 COP', $component->instance()->formatearMonto(100));
    }

    public function test_formatear_monto_falls_back_to_usd_when_no_rate_is_synced_yet(): void
    {
        $user = User::factory()->create();

        $component = Livewire::actingAs($user)
            ->test(Index::class)
            ->call('usarCop');

        $this->assertSame('$100.00 USD', $component->instance()->formatearMonto(100));
    }

    public function test_pendiente_por_cobrar_sums_unpaid_invoices(): void
    {
        $user = User::factory()->create();
        Invoice::factory()->create(['status' => 'pendiente', 'total' => 100]);
        Invoice::factory()->create(['status' => 'vencida', 'total' => 50]);
        Invoice::factory()->create(['status' => 'en_progreso', 'total' => 25]);
        Invoice::factory()->pagada()->create(['total' => 999]);
        Invoice::factory()->create(['status' => 'anulada', 'total' => 999]);

        Livewire::actingAs($user)
            ->test(Index::class)
            ->assertViewHas('pendientePorCobrar', 175.0)
            ->assertViewHas('pendienteCount', 3);
    }

    public function test_segunda_fila_ingresos_reports_facturas_vencidas_y_cliente_top(): void
    {
        // client_name se sobreescribe con el nombre real del cliente
        // asociado en InvoiceFactory::configure() (afterMaking) — hay que
        // crear los clientes explícitos para que el nombre "gane".
        $aesthetic = Client::factory()->create(['name' => 'Aesthetic']);
        $sharksia = Client::factory()->create(['name' => 'Sharksia']);

        $user = User::factory()->create();
        Invoice::factory()->create(['status' => 'vencida', 'total' => 80]);
        Invoice::factory()->pagada()->create(['client_id' => $aesthetic->id, 'total' => 500]);
        Invoice::factory()->pagada()->create(['client_id' => $aesthetic->id, 'total' => 100]);
        Invoice::factory()->pagada()->create(['client_id' => $sharksia->id, 'total' => 200]);

        $component = Livewire::actingAs($user)->test(Index::class);
        $segunda = $component->viewData('segundaFilaIngresos');

        $this->assertSame(1, $segunda['facturasVencidasCount']);
        $this->assertSame(80.0, $segunda['facturasVencidasMonto']);
        $this->assertSame('Aesthetic', $segunda['clienteTopNombre']);
        $this->assertSame(600.0, $segunda['clienteTopMonto']);
    }

    public function test_tasa_de_cobranza_only_counts_the_last_30_days(): void
    {
        $user = User::factory()->create();
        Invoice::factory()->pagada()->create(['issue_date' => now()->subDays(5)]);
        Invoice::factory()->create(['status' => 'pendiente', 'issue_date' => now()->subDays(5)]);
        // Fuera de la ventana de 30 días — no debe afectar la tasa.
        Invoice::factory()->create(['status' => 'pendiente', 'issue_date' => now()->subDays(60)]);

        $component = Livewire::actingAs($user)->test(Index::class);
        $segunda = $component->viewData('segundaFilaIngresos');

        $this->assertSame(50.0, $segunda['tasaCobranza']);
    }

    public function test_egresos_query_filtra_por_categoria_proveedor_metodo_y_estado(): void
    {
        $user = User::factory()->create();
        Expense::factory()->create(['category' => 'marketing', 'provider' => 'Meta Platforms', 'payment_method' => 'tarjeta', 'status' => 'pagado']);
        Expense::factory()->create(['category' => 'herramientas', 'provider' => 'Adobe', 'payment_method' => 'transferencia', 'status' => 'pendiente']);

        Livewire::actingAs($user)
            ->test(Index::class)
            ->call('verEgresos')
            ->set('egresoCategoriaFiltro', 'marketing')
            ->assertViewHas('expenses', fn ($expenses) => $expenses->total() === 1 && $expenses->first()->provider === 'Meta Platforms');

        Livewire::actingAs($user)
            ->test(Index::class)
            ->call('verEgresos')
            ->set('egresoProveedorFiltro', 'Adobe')
            ->assertViewHas('expenses', fn ($expenses) => $expenses->total() === 1);

        Livewire::actingAs($user)
            ->test(Index::class)
            ->call('verEgresos')
            ->set('egresoEstadoFiltro', 'pendiente')
            ->assertViewHas('expenses', fn ($expenses) => $expenses->total() === 1 && $expenses->first()->status === 'pendiente');
    }

    public function test_limpiar_filtros_egresos_resets_the_new_filters(): void
    {
        $user = User::factory()->create();

        Livewire::actingAs($user)
            ->test(Index::class)
            ->call('verEgresos')
            ->set('egresoCategoriaFiltro', 'marketing')
            ->set('egresoProveedorFiltro', 'Adobe')
            ->set('egresoMetodoFiltro', 'tarjeta')
            ->set('egresoEstadoFiltro', 'pendiente')
            ->call('limpiarFiltrosEgresos')
            ->assertSet('egresoCategoriaFiltro', '')
            ->assertSet('egresoProveedorFiltro', '')
            ->assertSet('egresoMetodoFiltro', '')
            ->assertSet('egresoEstadoFiltro', '');
    }

    public function test_gasto_por_categoria_agrupa_y_calcula_porcentajes_del_mes_de_referencia(): void
    {
        $user = User::factory()->create();
        Expense::factory()->create(['category' => 'marketing', 'amount' => 75, 'date' => now()]);
        Expense::factory()->create(['category' => 'herramientas', 'amount' => 25, 'date' => now()]);
        Expense::factory()->create(['category' => 'marketing', 'amount' => 999, 'date' => now()->subMonths(3)]);

        $component = Livewire::actingAs($user)->test(Index::class)->call('verEgresos');
        $segunda = $component->viewData('segundaFilaEgresos');

        $this->assertSame(['Marketing', 'Herramientas'], $segunda['categorias']['labels']);
        $this->assertSame([75.0, 25.0], $segunda['categorias']['values']);
        $this->assertSame([75.0, 25.0], $segunda['categorias']['percentages']);
    }

    public function test_fijos_vs_variables_clasifica_por_categoria(): void
    {
        $user = User::factory()->create();
        Expense::factory()->create(['category' => 'hosting_servidores', 'amount' => 60, 'date' => now()]);
        Expense::factory()->create(['category' => 'marketing', 'amount' => 40, 'date' => now()]);

        $component = Livewire::actingAs($user)->test(Index::class)->call('verEgresos');
        $segunda = $component->viewData('segundaFilaEgresos');

        $this->assertSame(60.0, $segunda['fijos']);
        $this->assertSame(40.0, $segunda['variables']);
        $this->assertSame(60.0, $segunda['fijosPct']);
        $this->assertSame(40.0, $segunda['variablesPct']);
    }

    public function test_ver_clientes_fijos_switches_the_tab(): void
    {
        $user = User::factory()->create();

        Livewire::actingAs($user)
            ->test(Index::class)
            ->call('verClientesFijos')
            ->assertSet('tab', 'clientes_fijos');
    }

    public function test_ingresos_fijos_lists_and_filters_by_client_name(): void
    {
        $user = User::factory()->create();
        $aesthetic = Client::factory()->create(['name' => 'Aesthetic']);
        $sharksia = Client::factory()->create(['name' => 'Sharksia']);
        RecurringIncome::factory()->create(['client_id' => $aesthetic->id, 'amount' => 180]);
        RecurringIncome::factory()->create(['client_id' => $sharksia->id, 'amount' => 1800]);

        $component = Livewire::actingAs($user)
            ->test(Index::class)
            ->call('verClientesFijos')
            ->set('clientesFijosSearch', 'aesth');

        $ingresosFijos = $component->viewData('ingresosFijos');

        $this->assertCount(1, $ingresosFijos);
        $this->assertSame('Aesthetic', $ingresosFijos->first()->client->name);
    }

    public function test_clientes_fijos_stats_computes_ingreso_nomina_y_balances(): void
    {
        $admin = User::factory()->admin()->create(['name' => 'Will Smith', 'salary' => 1000, 'status' => 'activo']);
        $client = Client::factory()->create();
        RecurringIncome::factory()->create(['client_id' => $client->id, 'amount' => 500]);
        OutOfPocketExpense::factory()->create(['user_id' => $admin->id, 'amount' => 50]);
        // Aporte de OTRO admin — no debe sumarse al de $admin (scoped por auth()->id()).
        $otroAdmin = User::factory()->admin()->create();
        OutOfPocketExpense::factory()->create(['user_id' => $otroAdmin->id, 'amount' => 999]);

        $component = Livewire::actingAs($admin)
            ->test(Index::class)
            ->call('verClientesFijos');

        $stats = $component->viewData('clientesFijosStats');

        $this->assertSame(500.0, $stats['ingresoFijoMensual']);
        $this->assertSame(1000.0, $stats['nominaActual']);
        $this->assertSame(50.0, $stats['aportePersonal']);
        $this->assertSame(round(500 - (1000 + $stats['gastosOperativos']), 2), $stats['balanceOperativo']);
        $this->assertSame(round(500 - (1000 + $stats['gastosOperativos'] + 50), 2), $stats['balanceReal']);
        $this->assertSame(round(500 - $stats['gastosVariables'] - 1000, 2), $stats['resultadoNeto']);
    }

    public function test_resultado_neto_sums_both_mensual_and_variable_recurring_incomes(): void
    {
        // "Clientes fijos+variables" (brief) — RecurringIncome::recurrence
        // 'mensual' Y 'variable' cuentan igual para "resultadoNeto", ambos
        // suman al mismo ingresoFijoMensual.
        $admin = User::factory()->admin()->create(['salary' => 0, 'status' => 'activo']);
        $client = Client::factory()->create();
        RecurringIncome::factory()->create(['client_id' => $client->id, 'amount' => 300, 'recurrence' => 'mensual']);
        RecurringIncome::factory()->create(['client_id' => $client->id, 'amount' => 200, 'recurrence' => 'variable']);

        $component = Livewire::actingAs($admin)
            ->test(Index::class)
            ->call('verClientesFijos');

        $stats = $component->viewData('clientesFijosStats');

        $this->assertSame(500.0, $stats['ingresoFijoMensual']);
        $this->assertSame(round(500 - $stats['gastosVariables'] - 0, 2), $stats['resultadoNeto']);
    }

    public function test_clientes_fijos_data_is_not_computed_outside_its_own_tab(): void
    {
        $user = User::factory()->create();
        $client = Client::factory()->create();
        RecurringIncome::factory()->create(['client_id' => $client->id]);

        Livewire::actingAs($user)
            ->test(Index::class)
            ->assertViewHas('ingresosFijos', fn ($ingresosFijos) => $ingresosFijos->isEmpty())
            ->assertViewHas('clientesFijosStats', fn ($stats) => $stats === null);
    }

    public function test_crear_editar_y_eliminar_ingreso_fijo(): void
    {
        $user = User::factory()->create();
        $client = Client::factory()->create();

        Livewire::actingAs($user)
            ->test(Index::class)
            ->call('crearIngresoFijo')
            ->assertSet('showRecurringIncomeModal', true);

        $income = RecurringIncome::factory()->create(['client_id' => $client->id]);

        Livewire::actingAs($user)
            ->test(Index::class)
            ->call('editarIngresoFijo', $income->id)
            ->assertSet('editingRecurringIncomeId', $income->id)
            ->call('confirmarEliminarIngresoFijo', $income->id)
            ->assertSet('showRecurringIncomeDeleteModal', true)
            ->call('eliminarIngresoFijo');

        $this->assertDatabaseMissing('recurring_incomes', ['id' => $income->id]);
    }

    public function test_eliminar_aporte_personal_only_deletes_the_current_users_own_entry(): void
    {
        $admin = User::factory()->admin()->create();
        $otroAdmin = User::factory()->admin()->create();
        $ajeno = OutOfPocketExpense::factory()->create(['user_id' => $otroAdmin->id]);

        Livewire::actingAs($admin)
            ->test(Index::class)
            ->call('confirmarEliminarAportePersonal', $ajeno->id)
            ->call('eliminarAportePersonal');

        $this->assertDatabaseHas('out_of_pocket_expenses', ['id' => $ajeno->id]);
    }
}
