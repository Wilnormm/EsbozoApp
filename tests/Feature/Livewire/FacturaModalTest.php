<?php

namespace Tests\Feature\Livewire;

use App\Livewire\Clientes\ClienteModal;
use App\Livewire\Facturas\FacturaModal;
use App\Models\Client;
use App\Models\ExchangeRate;
use App\Models\Invoice;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class FacturaModalTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Criterio de aceptación EXACTO del brief Fase 5: 1 item de cantidad 3 ×
     * $100 debe mostrar total $300 — ejercitando el cálculo EN VIVO del
     * formulario (Livewire::test), no solo InvoiceItem::line_total en el
     * modelo (ya cubierto en tests/Feature/InvoiceTotalTest.php).
     */
    public function test_el_total_en_vivo_muestra_300_para_cantidad_3_por_100(): void
    {
        $user = User::factory()->create();
        $client = Client::factory()->create();

        Livewire::actingAs($user)
            ->test(FacturaModal::class)
            ->set('clientId', $client->id)
            ->set('items.0.quantity', '3')
            ->set('items.0.unit_price', '100')
            ->assertSee('$300.00');
    }

    public function test_agregar_y_quitar_filas_de_items_cambia_la_cantidad_de_filas(): void
    {
        $user = User::factory()->create();

        $component = Livewire::actingAs($user)->test(FacturaModal::class);

        $component->assertCount('items', 1);

        $component->call('agregarItem')->assertCount('items', 2);
        $component->call('agregarItem')->assertCount('items', 3);

        $component->call('quitarItem', 1)->assertCount('items', 2);
    }

    public function test_no_se_puede_quitar_la_ultima_fila_de_items(): void
    {
        $user = User::factory()->create();

        Livewire::actingAs($user)
            ->test(FacturaModal::class)
            ->call('quitarItem', 0)
            ->assertCount('items', 1);
    }

    public function test_seleccionar_un_cliente_existente_precarga_los_campos_snapshot_editables(): void
    {
        $user = User::factory()->create();
        $client = Client::factory()->create([
            'name' => 'Estudio Horizonte',
            'identification_number' => '900.123.456-1',
            'address' => 'Calle 9 #80F - 14',
            'phone' => '555-0199',
            'email' => 'contacto@horizonte.com',
            'country' => 'Chile',
        ]);

        Livewire::actingAs($user)
            ->test(FacturaModal::class)
            ->set('clientId', $client->id)
            ->assertSet('clientName', 'Estudio Horizonte')
            ->assertSet('clientTaxId', '900.123.456-1')
            ->assertSet('clientAddress', 'Calle 9 #80F - 14')
            ->assertSet('clientPhone', '555-0199')
            ->assertSet('clientEmail', 'contacto@horizonte.com')
            ->assertSet('clientCountry', 'Chile');
    }

    /**
     * Regresión de producción: `clients.name`/`clients.email` se volvieron
     * nullable (brief: "no debería ser obligatorio... registrar sin esos
     * datos"), pero `updatedClientId()` asignaba esos valores directo a
     * propiedades tipadas `string` (no nullable) — un cliente guardado sin
     * nombre o sin correo tiraba un TypeError ("Cannot assign null to
     * property ...::$clientName/$clientEmail of type string") que Livewire
     * mostraba como si la sesión hubiera expirado en vez del error real.
     */
    public function test_seleccionar_un_cliente_sin_nombre_ni_correo_no_lanza_error(): void
    {
        $user = User::factory()->create();
        $client = Client::factory()->create(['name' => null, 'email' => null]);

        Livewire::actingAs($user)
            ->test(FacturaModal::class)
            ->set('clientId', $client->id)
            ->assertHasNoErrors()
            ->assertSet('clientName', '')
            ->assertSet('clientEmail', '');
    }

    public function test_guardar_saves_the_client_address_from_the_form(): void
    {
        $user = User::factory()->create();
        $client = Client::factory()->create();

        Livewire::actingAs($user)
            ->test(FacturaModal::class)
            ->set('clientId', $client->id)
            ->set('clientAddress', 'Avenida Siempre Viva 742')
            ->set('items.0.description', 'Servicio')
            ->set('items.0.quantity', '1')
            ->set('items.0.unit_price', '100')
            ->call('guardar');

        $this->assertDatabaseHas('invoices', [
            'client_id' => $client->id,
            'client_address' => 'Avenida Siempre Viva 742',
        ]);
    }

    public function test_crea_una_factura_con_items_y_dispara_el_evento_de_guardado(): void
    {
        $user = User::factory()->create();
        $client = Client::factory()->create();

        Livewire::actingAs($user)
            ->test(FacturaModal::class)
            ->set('clientId', $client->id)
            ->set('clientName', 'Cliente de Prueba')
            ->set('clientTaxId', 'TAX-999')
            ->set('clientPhone', '555-0000')
            ->set('clientEmail', 'cliente@prueba.com')
            ->set('clientCountry', 'México')
            ->set('issueDate', '2026-06-01')
            ->set('items.0.description', 'Diseño de identidad')
            ->set('items.0.quantity', '2')
            ->set('items.0.unit_price', '500')
            ->call('agregarItem')
            ->set('items.1.description', 'Sesión de fotos')
            ->set('items.1.quantity', '1')
            ->set('items.1.unit_price', '300')
            ->call('guardar')
            ->assertDispatched('factura-guardada', wasCreated: true);

        $invoice = Invoice::where('client_name', 'Cliente de Prueba')->firstOrFail();

        $this->assertSame('pendiente', $invoice->status);
        $this->assertMatchesRegularExpression('/^FAC-\d{4}-\d{3}$/', $invoice->code);
        $this->assertCount(2, $invoice->items);
        $this->assertSame(1300.0, (float) $invoice->fresh()->total);
    }

    public function test_guarda_las_notas_opcionales_de_cada_item(): void
    {
        $user = User::factory()->create();
        $client = Client::factory()->create();

        Livewire::actingAs($user)
            ->test(FacturaModal::class)
            ->set('clientId', $client->id)
            ->set('issueDate', '2026-06-01')
            ->set('items.0.description', 'Diseño de identidad')
            ->set('items.0.notes', 'Incluye 3 propuestas de logo y una revisión.')
            ->set('items.0.quantity', '1')
            ->set('items.0.unit_price', '500')
            ->call('guardar');

        $item = Invoice::where('client_id', $client->id)->firstOrFail()->items->first();
        $this->assertSame('Incluye 3 propuestas de logo y una revisión.', $item->notes);
    }

    public function test_editar_precarga_las_notas_del_item(): void
    {
        $user = User::factory()->create();
        $invoice = Invoice::factory()->create();
        $invoice->items()->create(['description' => 'Servicio', 'notes' => 'Detalle previo', 'quantity' => 1, 'unit_price' => 100]);

        Livewire::actingAs($user)
            ->test(FacturaModal::class, ['invoiceId' => $invoice->id])
            ->assertSet('items.0.notes', 'Detalle previo');
    }

    public function test_cambiar_de_divisa_convierte_los_montos_ya_escritos(): void
    {
        // Regresión: antes el número se quedaba igual al cambiar de divisa
        // (250 seguía siendo "250" aunque cambiara la etiqueta USD -> EUR).
        ExchangeRate::factory()->create(['usd_to_eur' => 0.90]);
        $user = User::factory()->create();

        Livewire::actingAs($user)
            ->test(FacturaModal::class)
            ->set('items.0.unit_price', '250')
            ->set('currency', 'EUR')
            ->assertSet('items.0.unit_price', '225');
    }

    public function test_guardar_convierte_el_monto_de_la_divisa_seleccionada_a_usd(): void
    {
        ExchangeRate::factory()->create(['usd_to_eur' => 0.90]);
        $user = User::factory()->create();
        $client = Client::factory()->create();

        Livewire::actingAs($user)
            ->test(FacturaModal::class)
            ->set('clientId', $client->id)
            ->set('clientName', 'Cliente EUR')
            ->set('clientTaxId', 'TAX-1')
            ->set('clientPhone', '555')
            ->set('clientEmail', 'cliente@eur.com')
            ->set('clientCountry', 'España')
            ->set('issueDate', '2026-06-01')
            ->set('currency', 'EUR')
            ->set('items.0.description', 'Servicio')
            ->set('items.0.quantity', '1')
            ->set('items.0.unit_price', '90')
            ->call('guardar');

        $invoice = Invoice::where('client_name', 'Cliente EUR')->firstOrFail();

        // 90 EUR / 0.90 = 100 USD guardados internamente.
        $this->assertSame(100.0, (float) $invoice->fresh()->total);
        $this->assertSame('EUR', $invoice->currency);
    }

    public function test_editar_una_factura_en_otra_divisa_muestra_el_monto_ya_convertido(): void
    {
        ExchangeRate::factory()->create(['usd_to_eur' => 0.90]);
        $user = User::factory()->create();
        $client = Client::factory()->create();
        $invoice = Invoice::factory()->create(['client_id' => $client->id, 'currency' => 'EUR']);
        $invoice->items()->create(['description' => 'Servicio', 'quantity' => 1, 'unit_price' => 100]);

        Livewire::actingAs($user)
            ->test(FacturaModal::class, ['invoiceId' => $invoice->id])
            ->assertSet('items.0.unit_price', '90');
    }

    public function test_requiere_los_campos_obligatorios(): void
    {
        // Solo clientId/issueDate/items siguen siendo obligatorios (brief:
        // "el form de facturas tampoco debe tener campos obligatorios") —
        // clientName y la descripción del item ya no son obligatorios.
        $user = User::factory()->create();

        Livewire::actingAs($user)
            ->test(FacturaModal::class)
            ->set('clientId', null)
            ->set('clientName', '')
            ->set('items.0.description', '')
            ->call('guardar')
            ->assertHasErrors(['clientId'])
            ->assertHasNoErrors(['clientName', 'items.0.description']);
    }

    public function test_puede_guardarse_sin_los_campos_snapshot_opcionales(): void
    {
        $user = User::factory()->create();
        $client = Client::factory()->create();

        Livewire::actingAs($user)
            ->test(FacturaModal::class)
            ->set('clientId', $client->id)
            ->set('clientName', '')
            ->set('clientTaxId', '')
            ->set('clientPhone', '')
            ->set('clientEmail', '')
            ->set('clientCountry', '')
            ->set('issueDate', '2026-06-01')
            ->set('items.0.description', '')
            ->set('items.0.quantity', '1')
            ->set('items.0.unit_price', '100')
            ->call('guardar')
            ->assertHasNoErrors();
    }

    public function test_editar_precarga_la_factura_existente_y_sus_items(): void
    {
        $user = User::factory()->create();
        $client = Client::factory()->create();
        $invoice = Invoice::factory()->create(['client_id' => $client->id]);
        $invoice->items()->create(['description' => 'Servicio A', 'quantity' => 2, 'unit_price' => 150]);

        Livewire::actingAs($user)
            ->test(FacturaModal::class, ['invoiceId' => $invoice->id])
            ->assertSet('clientId', $client->id)
            ->assertSet('clientName', $invoice->client_name)
            ->assertSet('items.0.description', 'Servicio A');
    }

    public function test_editar_una_factura_actualiza_sus_items_y_recalcula_el_total(): void
    {
        $user = User::factory()->create();
        $client = Client::factory()->create();
        $invoice = Invoice::factory()->create(['client_id' => $client->id]);
        $invoice->items()->create(['description' => 'Servicio A', 'quantity' => 1, 'unit_price' => 100]);

        Livewire::actingAs($user)
            ->test(FacturaModal::class, ['invoiceId' => $invoice->id])
            ->set('items.0.quantity', '3')
            ->set('items.0.unit_price', '100')
            ->call('guardar')
            ->assertDispatched('factura-guardada', wasCreated: false);

        $this->assertSame(300.0, (float) $invoice->fresh()->total);
        $this->assertCount(1, $invoice->fresh()->items);
    }

    public function test_cerrar_dispatches_the_close_event(): void
    {
        $user = User::factory()->create();

        Livewire::actingAs($user)
            ->test(FacturaModal::class)
            ->call('cerrar')
            ->assertDispatched('cerrar-modal-factura');
    }

    /**
     * Mismo patrón que ProyectoModal (ver
     * test_creating_a_client_from_the_nested_modal_preselects_it_without_losing_other_fields
     * en ProyectoModalTest): el botón "Crear nuevo cliente" abre ClienteModal
     * ANIDADO. Al guardar, FacturaModal recibe 'cliente-guardado', precarga
     * los campos snapshot del cliente nuevo y conserva el resto del
     * formulario ya llenado.
     */
    public function test_creating_a_client_from_the_nested_modal_preselects_it_without_losing_other_fields(): void
    {
        $user = User::factory()->create();

        $component = Livewire::actingAs($user)
            ->test(FacturaModal::class)
            ->set('issueDate', '2026-07-01')
            ->set('items.0.description', 'Diseño de logo')
            ->call('crearNuevoCliente')
            ->assertSet('showClienteModal', true);

        Livewire::actingAs($user)
            ->test(ClienteModal::class)
            ->set('name', 'Cliente Nuevo Desde Factura')
            ->set('email', 'nuevo-factura@example.com')
            ->set('phone', '555-2222')
            ->set('country', 'México')
            ->set('type', 'corporativo')
            ->set('estado', 'activo')
            ->call('guardar')
            ->assertDispatched('cliente-guardado', wasCreated: true);

        $newClient = Client::where('email', 'nuevo-factura@example.com')->firstOrFail();

        $component
            ->call('onClienteGuardado', $newClient->id, true)
            ->assertSet('showClienteModal', false)
            ->assertSet('clientId', $newClient->id)
            ->assertSet('clientName', 'Cliente Nuevo Desde Factura')
            ->assertSet('clientPhone', '555-2222')
            ->assertSet('clientCountry', 'México')
            // Los campos ya llenados antes de abrir el modal de cliente
            // siguen intactos: es la misma instancia de FacturaModal.
            ->assertSet('issueDate', '2026-07-01')
            ->assertSet('items.0.description', 'Diseño de logo');
    }

    public function test_it_saves_the_scheduled_collection_date(): void
    {
        $user = User::factory()->create();
        $client = Client::factory()->create();

        Livewire::actingAs($user)
            ->test(FacturaModal::class)
            ->set('clientId', $client->id)
            ->set('clientName', 'Cliente de Prueba')
            ->set('clientTaxId', 'TAX-999')
            ->set('clientPhone', '555-0000')
            ->set('clientEmail', 'cliente@prueba.com')
            ->set('clientCountry', 'México')
            ->set('issueDate', '2026-06-01')
            ->set('scheduledCollectionDate', '2026-08-15')
            ->set('items.0.description', 'Servicio')
            ->set('items.0.quantity', '1')
            ->set('items.0.unit_price', '100')
            ->call('guardar')
            ->assertDispatched('factura-guardada', wasCreated: true);

        $invoice = Invoice::latest()->firstOrFail();

        $this->assertSame('2026-08-15', $invoice->scheduled_collection_date->format('Y-m-d'));
    }

    public function test_scheduled_collection_date_is_optional(): void
    {
        $user = User::factory()->create();
        $client = Client::factory()->create();

        Livewire::actingAs($user)
            ->test(FacturaModal::class)
            ->set('clientId', $client->id)
            ->set('clientName', 'Cliente de Prueba')
            ->set('clientTaxId', 'TAX-999')
            ->set('clientPhone', '555-0000')
            ->set('clientEmail', 'cliente@prueba.com')
            ->set('clientCountry', 'México')
            ->set('issueDate', '2026-06-01')
            ->set('items.0.description', 'Servicio')
            ->set('items.0.quantity', '1')
            ->set('items.0.unit_price', '100')
            ->call('guardar')
            ->assertHasNoErrors(['scheduledCollectionDate']);
    }
}
