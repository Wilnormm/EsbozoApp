<?php

namespace App\Livewire\Facturas;

use App\Models\Client;
use App\Models\ExchangeRate;
use App\Models\OverheadExpense;
use App\Models\User;
use Illuminate\Support\Collection;
use Livewire\Component;

/**
 * Cotizador de precios (brief: "el cotizador debe ser un forms al lado del
 * botón de crear nueva factura con casi los mismos campos de ese forms,
 * pero más a detalle los servicios y su coste") — modal anidado hijo de
 * `App\Livewire\Facturas\Index`, mismo patrón de anidamiento que
 * `FacturaModal` (TODO este componente vive dentro de un único `<div>`
 * raíz, ver footgun en `resources/views/livewire/facturas/index.blade.php`).
 *
 * A propósito NO persiste nada (decisión explícita del usuario): es una
 * herramienta de cálculo en pantalla para decidir el precio antes de crear
 * la factura real — si el cliente acepta, la factura se crea aparte desde
 * "+ Factura". Por eso no tiene `guardar()`/`mount(?int $id)`, solo estado
 * de componente que se descarta al cerrar.
 *
 * Diferencia clave con `FacturaModal`: cada servicio, además de
 * descripción/cantidad/precio, tiene un empleado asignado y su costo real
 * se calcula igual que en `App\Livewire\Calculadora\Index` (tarifa día/hora
 * del empleado + gastos fijos de la agencia) — así se ve la ganancia real
 * de cada línea, no solo el total facturado.
 */
class CotizadorModal extends Component
{
    public string $clienteId = '';

    public string $currency = 'USD';

    /**
     * Filas dinámicas: cada una con description/empleadoId/cantidad/unidad/precio.
     * Se agregan/quitan con `agregarItem()`/`quitarItem()`.
     *
     * @var array<int, array{description: string, empleadoId: string, cantidad: string, unidad: string, precio: string}>
     */
    public array $items = [];

    public function mount(): void
    {
        $this->items = [$this->itemVacio()];
    }

    /**
     * @return array{description: string, empleadoId: string, cantidad: string, unidad: string, precio: string}
     */
    private function itemVacio(): array
    {
        return ['description' => '', 'empleadoId' => '', 'cantidad' => '1', 'unidad' => 'horas', 'precio' => '0'];
    }

    /**
     * @return Collection<int, Client>
     */
    public function clientesDisponibles(): Collection
    {
        return Client::query()->orderBy('name')->get(['id', 'name']);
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
     * @return Collection<int, User>
     */
    public function empleadosDisponibles(): Collection
    {
        return User::where('status', 'activo')
            ->where('is_bot', false)
            ->whereNotNull('salary')
            ->where('salary', '>', 0)
            ->orderBy('name')
            ->get();
    }

    private function gastosActuales(): OverheadExpense
    {
        return OverheadExpense::latestSetting() ?? new OverheadExpense([
            'internet' => 0,
            'luz' => 0,
            'oficina' => 0,
        ]);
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
     * Costo real del servicio (en la divisa activa): tarifa día/hora +
     * gastos fijos del empleado asignado, por la cantidad de horas/días
     * estimada — mismo cálculo que `App\Livewire\Calculadora\Index`,
     * convertido a `$this->currency` para poder compararlo con el precio.
     *
     * @param  array{description?: string, empleadoId?: string, cantidad?: string, unidad?: string, precio?: string}  $item
     */
    public function costoItem(array $item): float
    {
        if (($item['empleadoId'] ?? '') === '') {
            return 0.0;
        }

        $empleado = $this->empleadosDisponibles()->firstWhere('id', (int) $item['empleadoId']);

        if (! $empleado) {
            return 0.0;
        }

        $gastos = $this->gastosActuales();
        $dia = round((float) $empleado->salary / 30, 2);
        $hora = round($dia / 8, 2);

        $tarifaUsd = ($item['unidad'] ?? 'horas') === 'dias'
            ? round($dia + $gastos->totalDiario(), 2)
            : round($hora + $gastos->totalHorario(), 2);

        $costoUsd = round($tarifaUsd * (float) ($item['cantidad'] ?? 0), 2);

        return ExchangeRate::convertFromUsd($costoUsd, $this->currency);
    }

    /**
     * @param  array{precio?: string}  $item
     */
    public function precioItem(array $item): float
    {
        return round((float) ($item['precio'] ?? 0), 2);
    }

    /**
     * @param  array{description?: string, empleadoId?: string, cantidad?: string, unidad?: string, precio?: string}  $item
     */
    public function gananciaItem(array $item): float
    {
        return round($this->precioItem($item) - $this->costoItem($item), 2);
    }

    public function costoTotal(): float
    {
        return round(collect($this->items)->sum(fn (array $item) => $this->costoItem($item)), 2);
    }

    public function precioTotal(): float
    {
        return round(collect($this->items)->sum(fn (array $item) => $this->precioItem($item)), 2);
    }

    public function gananciaTotal(): float
    {
        return round($this->precioTotal() - $this->costoTotal(), 2);
    }

    public function cerrar(): void
    {
        $this->dispatch('cerrar-modal-cotizador');
    }

    public function render()
    {
        return view('livewire.facturas.cotizador-modal');
    }
}
