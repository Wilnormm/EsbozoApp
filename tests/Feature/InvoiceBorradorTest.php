<?php

use App\Models\Client;
use App\Models\Invoice;

/**
 * Invoice::borradorDelMes() — brief del botón "Facturable" de una tarjeta
 * del tablero: crea o reutiliza UNA factura borrador por cliente y mes.
 */
test('crea una factura borrador nueva si el cliente no tiene una este mes', function () {
    $client = Client::factory()->create();

    $invoice = Invoice::borradorDelMes($client);

    expect($invoice->status)->toBe('borrador')
        ->and($invoice->client_id)->toBe($client->id)
        ->and($invoice->issue_date->isSameMonth(now()))->toBeTrue();
});

test('reutiliza la factura borrador existente del mes en vez de crear otra', function () {
    $client = Client::factory()->create();

    $primera = Invoice::borradorDelMes($client);
    $segunda = Invoice::borradorDelMes($client);

    expect($segunda->id)->toBe($primera->id);
    expect(Invoice::where('client_id', $client->id)->where('status', 'borrador')->count())->toBe(1);
});

test('un cliente distinto obtiene su propia factura borrador', function () {
    $clienteA = Client::factory()->create();
    $clienteB = Client::factory()->create();

    $facturaA = Invoice::borradorDelMes($clienteA);
    $facturaB = Invoice::borradorDelMes($clienteB);

    expect($facturaA->id)->not->toBe($facturaB->id);
});

test('una factura borrador de un mes anterior no se reutiliza', function () {
    $client = Client::factory()->create();

    $vieja = Invoice::borradorDelMes($client);
    $vieja->forceFill(['issue_date' => now()->subMonthsNoOverflow(2)])->save();

    $nueva = Invoice::borradorDelMes($client);

    expect($nueva->id)->not->toBe($vieja->id);
});

test('borrador queda excluido de total_facturado del cliente', function () {
    $client = Client::factory()->create();
    $invoice = Invoice::borradorDelMes($client);
    $invoice->items()->create(['description' => 'x', 'quantity' => 1, 'unit_price' => 500]);

    expect((float) $client->fresh()->total_facturado)->toBe(0.0);
});

/**
 * Regresión de producción: `clients.name`/`clients.email` se volvieron
 * nullable (brief: "no debería ser obligatorio... registrar sin esos
 * datos"), pero `invoices.client_name`/`client_email` siguen siendo NOT
 * NULL — sin el cast a string, esto violaba el constraint de la columna al
 * crear el borrador de un cliente sin nombre/correo registrado.
 */
test('crea el borrador sin error para un cliente sin nombre ni correo', function () {
    $client = Client::factory()->create(['name' => null, 'email' => null]);

    $invoice = Invoice::borradorDelMes($client);

    expect($invoice->client_name)->toBe('')
        ->and($invoice->client_email)->toBe('');
});
