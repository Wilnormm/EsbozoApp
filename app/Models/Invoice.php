<?php

namespace App\Models;

use Carbon\Carbon;
use Database\Factories\InvoiceFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

#[Fillable([
    'code', 'client_id', 'client_name', 'client_tax_id', 'client_address', 'client_city',
    'client_phone', 'client_email', 'client_country', 'issue_date', 'due_date',
    'scheduled_collection_date', 'payment_method', 'currency', 'status', 'total',
])]
class Invoice extends Model
{
    /** @use HasFactory<InvoiceFactory> */
    use HasFactory, SoftDeletes;

    /**
     * Clave del lock atómico (cache) que serializa la generación de `code`
     * (ver `crearFacturaConItems()` / footgun de concurrencia debajo). Vive
     * en la tabla `cache` (CACHE_STORE=database), así que funciona igual en
     * SQLite (tests) y MySQL (producción) sin depender de un driver
     * específico.
     */
    private const CODE_LOCK_KEY = 'invoice-code-generation-lock';

    /**
     * Valores crudos de `payment_method` => etiqueta mostrada — fuente única
     * reutilizada por `App\Livewire\Facturas\FacturaModal::metodosPago()`
     * (selector del form) y el PDF de factura, para que "PayPal"/"ARQ" se
     * vean con la capitalización correcta en vez de `ucfirst()` genérico.
     *
     * @return array<string, string>
     */
    public static function metodosPagoLabels(): array
    {
        return [
            'transferencia' => 'Transferencia bancaria',
            'efectivo' => 'Efectivo',
            'paypal' => 'PayPal',
            'binance' => 'Binance',
            'meru' => 'Meru',
            'arq' => 'ARQ',
            'otro' => 'Otro',
        ];
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'issue_date' => 'date',
            'due_date' => 'date',
            'scheduled_collection_date' => 'date',
            'total' => 'decimal:2',
        ];
    }

    /**
     * @return BelongsTo<Client, $this>
     */
    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    /**
     * @return HasMany<InvoiceItem, $this>
     */
    public function items(): HasMany
    {
        return $this->hasMany(InvoiceItem::class);
    }

    /**
     * Siguiente código secuencial para el año de `$issueDate`, con formato
     * FAC-{YYYY}-{NNN}. Se apoya en `withTrashed()` para no reutilizar el
     * número de una factura eliminada lógicamente.
     *
     * ⚠️ Footgun heredado de Fase 0/3 (ver .superpowers/sdd/progress.md): este
     * SELECT MAX no es, por sí solo, seguro ante concurrencia — dos requests
     * que lo ejecuten a la vez pueden calcular el mismo `$lastNumber` y
     * generar el mismo `code`. `lockForUpdate()` aquí solo tiene efecto real
     * dentro de una transacción abierta por el caller (ver
     * `crearFacturaConItems()`), y solo si ya existen filas del año que
     * bloquear — por eso NO se usa como único mecanismo, sino como defensa
     * adicional barata además del lock atómico de `crearFacturaConItems()`.
     */
    public static function nextCodeFor(Carbon $issueDate): string
    {
        $year = $issueDate->format('Y');

        $lastNumber = static::withTrashed()
            ->where('code', 'like', "FAC-{$year}-%")
            ->lockForUpdate()
            ->pluck('code')
            ->map(fn (string $code): int => (int) Str::afterLast($code, '-'))
            ->max() ?? 0;

        return sprintf('FAC-%s-%03d', $year, $lastNumber + 1);
    }

    /**
     * Punto único de creación de una factura NUEVA (con su `code`
     * autogenerado por `InvoiceObserver::creating()`) junto con sus items.
     *
     * Resuelve el footgun de concurrencia de `nextCodeFor()`: el `SELECT MAX`
     * de arriba, por sí solo, no previene que dos requests concurrentes (dos
     * usuarios creando factura al mismo tiempo) calculen el mismo
     * `$lastNumber` y colisionen en `code` — `lockForUpdate()` no alcanza
     * cuando todavía no existe ninguna fila del año que bloquear (primera
     * factura del año), que es exactamente el caso más peligroso porque
     * ambas transacciones concurrentes partirían de `$lastNumber = 0`.
     *
     * Por eso el mecanismo real de exclusión mutua es un lock atómico de
     * aplicación (`Cache::lock`, respaldado por la tabla `cache` — funciona
     * igual en SQLite/tests que en MySQL/producción vía CACHE_STORE=database)
     * que envuelve TODA la sección crítica (leer MAX + insertar) dentro de
     * `DB::transaction()`. El lock se libera solo después de que la
     * transacción hace commit (el callback de `Cache::lock()->block()` no
     * retorna hasta que `DB::transaction()` termina), así que un segundo
     * request que esperaba el lock siempre ve ya escrito el `code` recién
     * generado por el primero al calcular el suyo.
     *
     * @param  array<string, mixed>  $attributes  Atributos de Invoice (sin `code`: lo genera el observer).
     * @param  array<int, array<string, mixed>>  $items  Cada uno con description/quantity/unit_price.
     */
    public static function crearFacturaConItems(array $attributes, array $items, int $blockSeconds = 5): self
    {
        return Cache::lock(self::CODE_LOCK_KEY, 10)->block($blockSeconds, function () use ($attributes, $items) {
            return DB::transaction(function () use ($attributes, $items) {
                /** @var self $invoice */
                $invoice = static::create($attributes);

                foreach ($items as $item) {
                    $invoice->items()->create($item);
                }

                return $invoice->fresh('items');
            });
        });
    }

    /**
     * Crea o reutiliza la factura BORRADOR del mes en curso para `$client`
     * — brief: "que al hacer click [botón Facturable de una tarjeta] se
     * agregue a la factura del mes de ese cliente, que no se emita la
     * factura, solo sería agregar ese concepto". Un cliente tiene como
     * máximo una factura `borrador` por mes calendario (`issue_date`); si ya
     * existe, se reutiliza en vez de crear una nueva cada vez que se marca
     * otra tarjeta como facturable.
     *
     * El admin sigue teniendo control total: la factura queda en `borrador`
     * (no cuenta como pendiente/pagada en ningún widget) hasta que la revise
     * y la emita manualmente desde Facturas — ver
     * `App\Livewire\Facturas\Index::emitirBorrador()`.
     */
    public static function borradorDelMes(Client $client): self
    {
        $existente = static::where('client_id', $client->id)
            ->where('status', 'borrador')
            ->whereBetween('issue_date', [now()->startOfMonth(), now()->endOfMonth()])
            ->first();

        if ($existente) {
            return $existente;
        }

        return static::crearFacturaConItems([
            'client_id' => $client->id,
            // (string) en name/email: igual que `client_tax_id` abajo, esas
            // columnas SÍ son NOT NULL aquí (a diferencia de `clients.name`/
            // `clients.email`, que se volvieron nullable — ver footgun en
            // FacturaModal::updatedClientId()) — un cliente guardado sin
            // nombre/correo tiraría una violación de constraint NOT NULL al
            // crear su borrador si se pasara null tal cual.
            'client_name' => (string) $client->name,
            // `client_tax_id` es NOT NULL en el esquema (nunca se hizo
            // nullable, a diferencia de address/city) — el form normal
            // (FacturaModal) siempre lo manda como '' cuando queda en
            // blanco, nunca null; mismo criterio aquí.
            'client_tax_id' => '',
            'client_address' => $client->address,
            'client_city' => $client->city,
            'client_phone' => $client->phone,
            'client_email' => (string) $client->email,
            'client_country' => $client->country,
            'issue_date' => now(),
            'payment_method' => 'transferencia',
            'currency' => 'USD',
            'status' => 'borrador',
        ], []);
    }

    /**
     * Recalcula `total` como la suma de `line_total` de sus items actuales.
     */
    public function recalculateTotal(): void
    {
        $total = (float) $this->items()->sum('line_total');

        if ((float) $this->total !== $total) {
            $this->total = $total;
            $this->saveQuietly();
        }
    }
}
