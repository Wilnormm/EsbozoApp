<?php

namespace App\Livewire\Facturas;

use App\Models\Client;
use App\Models\ExchangeRate;
use App\Models\Invoice;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Livewire\Attributes\On;
use Livewire\Component;

/**
 * Modal Livewire (hijo de `App\Livewire\Facturas\Index`) para crear/editar
 * una factura. Sigue el mismo patrón de anidamiento de
 * `App\Livewire\Proyectos\ProyectoModal` — ver footgun CRÍTICO en el brief
 * Fase 5 y en `resources/views/livewire/facturas/factura-modal.blade.php`:
 * TODO este componente (las 3 secciones + las filas dinámicas de items) vive
 * dentro de un único `<div>` raíz.
 *
 * El total en vivo que se muestra mientras se edita el formulario (antes de
 * que exista ningún `InvoiceItem` persistido) usa `lineTotal()`/`granTotal()`
 * abajo, que replican EXACTAMENTE la fórmula de
 * `InvoiceItemObserver::saving()` (round(quantity * unit_price, 2)) y
 * `Invoice::recalculateTotal()` (suma de line_total) — a propósito, para que
 * nunca diverja del total real que el modelo calcula al guardar. No se
 * reimplementa `InvoiceItem::line_total`/`Invoice::total` como fuente de
 * verdad: son solo un espejo de la misma fórmula mientras no hay filas
 * persistidas todavía.
 */
class FacturaModal extends Component
{
    public ?int $invoiceId = null;

    public ?int $clientId = null;

    public string $clientName = '';

    public string $clientTaxId = '';

    public string $clientAddress = '';

    public string $clientPhone = '';

    public string $clientEmail = '';

    public string $clientCountry = '';

    public string $issueDate = '';

    public string $dueDate = '';

    /**
     * Fecha en la que el equipo planea dar seguimiento/cobrar la factura —
     * distinta de `dueDate` (vencimiento). Opcional.
     */
    public string $scheduledCollectionDate = '';

    public string $paymentMethod = 'transferencia';

    public string $currency = 'USD';

    /**
     * Filas dinámicas de items: cada una con description/notes/quantity/unit_price.
     * `notes` es texto libre opcional para detalles adicionales del servicio
     * (brief: "agregar... una descripción o notas a cada concepto para
     * dejar más detalles") — `description` sigue siendo el nombre corto de
     * una sola línea, `notes` es el detalle largo opcional.
     * Se agregan/quitan con `agregarItem()`/`quitarItem()`.
     *
     * @var array<int, array{description: string, notes: string, quantity: string, unit_price: string}>
     */
    public array $items = [];

    public bool $showClienteModal = false;

    /**
     * Se incrementa cada vez que se abre el modal de cliente anidado para
     * forzar un `wire:key` fresco (mismo patrón que `Proyectos\ProyectoModal`).
     */
    public int $clienteModalNonce = 0;

    public function mount(?int $invoiceId = null): void
    {
        $this->invoiceId = $invoiceId;

        if ($invoiceId === null) {
            $this->issueDate = now()->format('Y-m-d');
            $this->items = [$this->itemVacio()];

            return;
        }

        $invoice = Invoice::with('items')->findOrFail($invoiceId);

        $this->clientId = $invoice->client_id;
        $this->clientName = $invoice->client_name;
        $this->clientTaxId = $invoice->client_tax_id;
        $this->clientAddress = (string) $invoice->client_address;
        $this->clientPhone = $invoice->client_phone;
        $this->clientEmail = $invoice->client_email;
        $this->clientCountry = $invoice->client_country;
        $this->issueDate = $invoice->issue_date->format('Y-m-d');
        $this->dueDate = $invoice->due_date?->format('Y-m-d') ?? '';
        $this->scheduledCollectionDate = $invoice->scheduled_collection_date?->format('Y-m-d') ?? '';
        $this->paymentMethod = $invoice->payment_method;
        $this->currency = $invoice->currency;

        // unit_price se guarda siempre en USD (ver Invoice::total); se
        // muestra convertido a la divisa de la factura para no confundir al
        // editar (mismo criterio que guardar()/updatingCurrency() abajo).
        $this->items = $invoice->items->map(fn ($item) => [
            'description' => $item->description,
            'notes' => (string) $item->notes,
            'quantity' => (string) $item->quantity,
            'unit_price' => (string) ExchangeRate::convertFromUsd((float) $item->unit_price, $invoice->currency),
        ])->all();

        if ($this->items === []) {
            $this->items = [$this->itemVacio()];
        }
    }

    /**
     * @return array{description: string, notes: string, quantity: string, unit_price: string}
     */
    private function itemVacio(): array
    {
        return ['description' => '', 'notes' => '', 'quantity' => '1', 'unit_price' => '0'];
    }

    /**
     * @return Collection<int, Client>
     */
    public function clientesDisponibles(): Collection
    {
        return Client::query()->orderBy('name')->get(['id', 'name', 'phone', 'email', 'country']);
    }

    /**
     * @return array<string, string>
     */
    public function metodosPago(): array
    {
        return Invoice::metodosPagoLabels();
    }

    /**
     * @return array<string, string>
     */
    public function monedas(): array
    {
        return [
            'USD' => 'USD - Dólar estadounidense',
            'MXN' => 'MXN - Peso mexicano',
            'COP' => 'COP - Peso colombiano',
            'EUR' => 'EUR - Euro',
        ];
    }

    /**
     * Al elegir un cliente existente, precarga sus datos disponibles en los
     * campos snapshot (editables) — incluyendo número de identificación
     * (`Client::identification_number`) y dirección (`Client::address`),
     * que antes había que escribir a mano en cada factura.
     */
    public function updatedClientId($value): void
    {
        if (blank($value)) {
            return;
        }

        $client = Client::find($value);

        if (! $client) {
            return;
        }

        // (string) en name/email: ambas columnas se volvieron nullable en
        // `clients` (ver migración add_recurrente_photo_and_optional_fields,
        // brief: "no debería ser obligatorio... registrar sin esos datos"),
        // así que un cliente guardado sin ese dato es real y esperado —
        // asignar null directo tiraba TypeError ("Cannot assign null to
        // property ...::$clientName/$clientEmail of type string"), que
        // Livewire renderizaba como si la página hubiera expirado en vez del
        // error real. Mismo criterio que clientTaxId/clientAddress abajo.
        $this->clientName = (string) $client->name;
        $this->clientTaxId = (string) $client->identification_number;
        $this->clientAddress = (string) $client->address;
        $this->clientPhone = $client->phone;
        $this->clientEmail = (string) $client->email;
        $this->clientCountry = $client->country;
    }

    public function crearNuevoCliente(): void
    {
        $this->clienteModalNonce++;
        $this->showClienteModal = true;
    }

    #[On('cliente-guardado')]
    public function onClienteGuardado(int $clientId, bool $wasCreated): void
    {
        $this->clientId = $clientId;
        $this->showClienteModal = false;

        // Precarga los mismos campos snapshot que updatedClientId() para un
        // cliente ya existente — un cliente recién creado toma el mismo
        // camino para no duplicar la lógica de precarga.
        $this->updatedClientId($clientId);
    }

    #[On('cerrar-modal-cliente')]
    public function cerrarClienteModal(): void
    {
        $this->showClienteModal = false;
    }

    /**
     * Al cambiar la divisa, convierte los montos ya escritos a su
     * equivalente real en la nueva divisa (brief: "si pongo 250 dólares y
     * cambio a euro, siguen siendo 250... necesito que haga la conversión")
     * — antes el número se quedaba igual, cambiando solo la etiqueta. Se
     * dispara ANTES de que `$this->currency` cambie (hook `updating`, no
     * `updated`), así que aquí todavía vale como divisa "de origen".
     */
    public function updatingCurrency($value): void
    {
        if ($value === $this->currency) {
            return;
        }

        $this->items = collect($this->items)->map(function (array $item) use ($value) {
            $montoUsd = ExchangeRate::convertToUsd((float) ($item['unit_price'] ?? 0), $this->currency);
            $item['unit_price'] = (string) ExchangeRate::convertFromUsd($montoUsd, $value);

            return $item;
        })->all();
    }

    public function agregarItem(): void
    {
        $this->items[] = $this->itemVacio();
    }

    public function quitarItem(int $index): void
    {
        if (count($this->items) <= 1) {
            return;
        }

        unset($this->items[$index]);
        $this->items = array_values($this->items);
    }

    /**
     * Misma fórmula que `InvoiceItemObserver::saving()`: quantity * unit_price
     * redondeado a 2 decimales. Ver docblock de la clase.
     *
     * @param  array{description?: string, quantity?: string, unit_price?: string}  $item
     */
    public function lineTotal(array $item): float
    {
        return round(((float) ($item['quantity'] ?? 0)) * ((float) ($item['unit_price'] ?? 0)), 2);
    }

    /**
     * Misma fórmula que `Invoice::recalculateTotal()`: suma de line_total.
     */
    public function granTotal(): float
    {
        return round(collect($this->items)->sum(fn (array $item) => $this->lineTotal($item)), 2);
    }

    /**
     * @return array<string, mixed>
     */
    protected function rules(): array
    {
        return [
            // Solo clientId/issueDate/items siguen siendo obligatorios — sin
            // ellos la factura no tiene a quién facturar, fecha, ni
            // contenido (brief: "el form de facturas tampoco debe tener
            // campos obligatorios", salvo lo mínimo indispensable). El
            // resto de campos snapshot del cliente quedan opcionales.
            'clientId' => ['required', Rule::exists('clients', 'id')],
            'clientName' => ['nullable', 'string', 'max:255'],
            'clientTaxId' => ['nullable', 'string', 'max:100'],
            'clientAddress' => ['nullable', 'string', 'max:255'],
            'clientPhone' => ['nullable', 'string', 'max:50'],
            'clientEmail' => ['nullable', 'email', 'max:255'],
            'clientCountry' => ['nullable', 'string', 'max:255'],
            'issueDate' => ['required', 'date'],
            'dueDate' => ['nullable', 'date', 'after_or_equal:issueDate'],
            'scheduledCollectionDate' => ['nullable', 'date'],
            'paymentMethod' => ['required', Rule::in(array_keys(Invoice::metodosPagoLabels()))],
            'currency' => ['required', Rule::in(['USD', 'MXN', 'COP', 'EUR'])],
            'items' => ['required', 'array', 'min:1'],
            'items.*.description' => ['nullable', 'string', 'max:255'],
            'items.*.notes' => ['nullable', 'string', 'max:2000'],
            'items.*.quantity' => ['required', 'numeric', 'min:0.01'],
            'items.*.unit_price' => ['required', 'numeric', 'min:0'],
        ];
    }

    /**
     * @return array<string, string>
     */
    protected function messages(): array
    {
        return [
            'clientId.required' => 'Selecciona un cliente.',
            'clientId.exists' => 'El cliente seleccionado no es válido.',
            'clientEmail.email' => 'Ingresa un correo electrónico válido.',
            'issueDate.required' => 'La fecha de pedido es obligatoria.',
            'dueDate.after_or_equal' => 'La fecha de vencimiento no puede ser anterior a la fecha de pedido.',
            'scheduledCollectionDate.date' => 'Ingresa una fecha de cobro válida.',
            'items.required' => 'Agrega al menos un servicio a facturar.',
            'items.min' => 'Agrega al menos un servicio a facturar.',
            'items.*.quantity.required' => 'La cantidad es obligatoria.',
            'items.*.quantity.min' => 'La cantidad debe ser mayor a 0.',
            'items.*.unit_price.min' => 'El valor unitario no puede ser negativo.',
        ];
    }

    public function guardar(): void
    {
        $this->validate();

        // Ciudad sigue sin pedirse en este form — se toma siempre del
        // registro del cliente (brief original: "ese dato ya está
        // registrado al crear al cliente"). Dirección sí es un campo del
        // form (precargado por updatedClientId(), editable a mano).
        $client = Client::find($this->clientId);

        $attributes = [
            'client_id' => $this->clientId,
            'client_name' => $this->clientName,
            'client_tax_id' => $this->clientTaxId,
            'client_address' => $this->clientAddress !== '' ? $this->clientAddress : null,
            'client_city' => $client?->city,
            'client_phone' => $this->clientPhone,
            'client_email' => $this->clientEmail,
            'client_country' => $this->clientCountry,
            'issue_date' => $this->issueDate,
            'due_date' => $this->dueDate !== '' ? $this->dueDate : null,
            'scheduled_collection_date' => $this->scheduledCollectionDate !== '' ? $this->scheduledCollectionDate : null,
            'payment_method' => $this->paymentMethod,
            'currency' => $this->currency,
        ];

        // Los montos escritos están en $this->currency (ver
        // updatingCurrency()/mount()) — se convierten a USD para persistir,
        // porque Invoice::total/InvoiceItem::unit_price siempre se guardan
        // en USD (ver docblock de esa columna en la migración).
        $items = collect($this->items)->map(fn (array $item) => [
            'description' => $item['description'],
            'notes' => ($item['notes'] ?? '') !== '' ? $item['notes'] : null,
            'quantity' => $item['quantity'],
            'unit_price' => ExchangeRate::convertToUsd((float) $item['unit_price'], $this->currency),
        ])->all();

        if ($this->invoiceId === null) {
            $attributes['status'] = 'pendiente';

            // Ver footgun de concurrencia (App\Models\Invoice::crearFacturaConItems):
            // el code se genera dentro de un lock atómico + transacción para
            // que dos requests concurrentes no colisionen.
            $invoice = Invoice::crearFacturaConItems($attributes, $items);
            $wasCreated = true;
        } else {
            $invoice = Invoice::findOrFail($this->invoiceId);

            DB::transaction(function () use ($invoice, $attributes, $items) {
                $invoice->fill($attributes);
                $invoice->save();

                // Reemplaza los items existentes por los del formulario — más
                // simple y a salvo de desincronización que intentar
                // diffear altas/bajas/cambios fila por fila; el total
                // cacheado se recalcula solo vía InvoiceItemObserver.
                $invoice->items()->delete();
                foreach ($items as $item) {
                    $invoice->items()->create($item);
                }
            });

            $wasCreated = false;
        }

        $this->dispatch('factura-guardada', invoiceId: $invoice->id, wasCreated: $wasCreated);
    }

    public function cerrar(): void
    {
        $this->dispatch('cerrar-modal-factura');
    }

    public function render()
    {
        return view('livewire.facturas.factura-modal', [
            'clientes' => $this->clientesDisponibles(),
        ]);
    }
}
