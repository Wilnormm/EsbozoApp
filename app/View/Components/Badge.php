<?php

namespace App\View\Components;

use Illuminate\Support\Str;
use Illuminate\View\Component;
use Illuminate\View\View;

/**
 * Badge de estado (pill) reutilizable — centraliza el mapeo color↔estado que
 * se repite entre proyectos, clientes y facturas (Fase 3 en adelante, ver
 * brief punto 7). Acepta tanto los valores ya humanizados por los accessors
 * de dominio (p. ej. `Project::status`: "En progreso", "Revisión", ...) como
 * los valores crudos de columna enum (`Client::status`: "activo",
 * "con_deuda"...; `Invoice::status`: "pagada", "en_progreso"...), así que
 * cualquier vista puede pasar el status tal cual venga del modelo sin
 * transformarlo antes.
 *
 * Nuevos estados no listados en el mapa no rompen la vista: se muestran con
 * un color gris neutro y una etiqueta derivada del valor crudo, en vez de
 * lanzar un error o quedar en blanco.
 */
class Badge extends Component
{
    /**
     * Mapeo estado normalizado (lower snake_case sin acentos) => etiqueta
     * mostrada + clases Tailwind de color. Único lugar donde deben vivir
     * estos colores — no los hardcodees en otra vista.
     *
     * @var array<string, array{label: string, classes: string}>
     */
    private const MAP = [
        // Las clases dark: van como literales completos en cada string — el
        // JIT de Tailwind purga en silencio cualquier clase que no aparezca
        // literal en los archivos del glob `content` (ver tailwind.config.js).

        // Proyectos (Project::status ya viene humanizado).
        'en_progreso' => ['label' => 'En Progreso', 'classes' => 'bg-blue-50 text-blue-600 dark:bg-blue-500/15 dark:text-blue-300'],
        'revision' => ['label' => 'Revisión', 'classes' => 'bg-amber-50 text-amber-600 dark:bg-amber-500/15 dark:text-amber-300'],
        'completado' => ['label' => 'Completado', 'classes' => 'bg-emerald-50 text-emerald-600 dark:bg-emerald-500/15 dark:text-emerald-300'],
        'atrasado' => ['label' => 'Atrasado', 'classes' => 'bg-red-50 text-red-600 dark:bg-red-500/15 dark:text-red-300'],

        // Clientes (Client::status, columna enum cruda). Azul muestreado del
        // mockup Modulo de clientes/Clientes.png ("Activo" no es verde ahí).
        'activo' => ['label' => 'Activo', 'classes' => 'bg-blue-50 text-blue-600 dark:bg-blue-500/15 dark:text-blue-300'],
        'con_deuda' => ['label' => 'Con deuda', 'classes' => 'bg-red-50 text-red-600 dark:bg-red-500/15 dark:text-red-300'],
        'inactivo' => ['label' => 'Inactivo', 'classes' => 'bg-gray-100 text-gray-500 dark:bg-gray-700 dark:text-gray-300'],

        // Facturas (Invoice::status, columna enum cruda).
        'pagada' => ['label' => 'Pagado', 'classes' => 'bg-emerald-50 text-emerald-600 dark:bg-emerald-500/15 dark:text-emerald-300'],
        // Egresos (Expense::status — ver App\Models\Expense::estadosLabels()).
        // 'pendiente' reutiliza el mapeo de facturas de arriba (mismo color).
        'pagado' => ['label' => 'Pagado', 'classes' => 'bg-emerald-50 text-emerald-600 dark:bg-emerald-500/15 dark:text-emerald-300'],
        'pendiente' => ['label' => 'Pendiente', 'classes' => 'bg-amber-50 text-amber-600 dark:bg-amber-500/15 dark:text-amber-300'],
        'vencida' => ['label' => 'Vencido', 'classes' => 'bg-red-50 text-red-600 dark:bg-red-500/15 dark:text-red-300'],
        'anulada' => ['label' => 'Anulada', 'classes' => 'bg-gray-100 text-gray-500 dark:bg-gray-700 dark:text-gray-300'],
        // Factura BORRADOR (brief: botón "Facturable" de una tarjeta, ver
        // App\Models\Invoice::borradorDelMes()) — todavía no se emitió.
        'borrador' => ['label' => 'Borrador', 'classes' => 'bg-violet-50 text-violet-600 dark:bg-violet-500/15 dark:text-violet-300'],

        // Cuentas (Fase 6a): User::role y User::status (este último
        // reutiliza 'activo'/'inactivo' ya definidos arriba para Client —
        // mismos colores, semántica compatible).
        'admin' => ['label' => 'Administrador', 'classes' => 'bg-emerald-50 text-emerald-600 dark:bg-emerald-500/15 dark:text-emerald-300'],
        'user' => ['label' => 'Usuario', 'classes' => 'bg-blue-50 text-blue-600 dark:bg-blue-500/15 dark:text-blue-300'],
        'suspendido' => ['label' => 'Suspendido', 'classes' => 'bg-red-50 text-red-600 dark:bg-red-500/15 dark:text-red-300'],

        // Carpetas de Contratos (estado de vigencia derivado de
        // ClientContract::expires_at — ver App\Models\ContractFolder::estadoVigencia()).
        'vigente' => ['label' => 'Vigente', 'classes' => 'bg-emerald-50 text-emerald-600 dark:bg-emerald-500/15 dark:text-emerald-300'],
        'por_vencer' => ['label' => 'Por vencer', 'classes' => 'bg-amber-50 text-amber-600 dark:bg-amber-500/15 dark:text-amber-300'],
        'vencido' => ['label' => 'Vencido', 'classes' => 'bg-red-50 text-red-600 dark:bg-red-500/15 dark:text-red-300'],
        'sin_alertas' => ['label' => 'Sin alertas', 'classes' => 'bg-gray-100 text-gray-500 dark:bg-gray-700 dark:text-gray-300'],
        'vacio' => ['label' => 'Vacío', 'classes' => 'bg-gray-100 text-gray-500 dark:bg-gray-700 dark:text-gray-300'],

        // Recurrencia de "Ingresos mensuales fijos" (RecurringIncome::recurrence).
        'mensual' => ['label' => 'Mensual', 'classes' => 'bg-emerald-50 text-emerald-600 dark:bg-emerald-500/15 dark:text-emerald-300'],
        'variable' => ['label' => 'Variable', 'classes' => 'bg-gray-100 text-gray-500 dark:bg-gray-700 dark:text-gray-300'],

        // Créditos/Deudas (App\Models\Debt::type y estado derivado de
        // Debt::estaSaldada() — ver App\Livewire\Creditos\Index).
        'deuda' => ['label' => 'Deuda', 'classes' => 'bg-red-50 text-red-600 dark:bg-red-500/15 dark:text-red-300'],
        'credito' => ['label' => 'Crédito', 'classes' => 'bg-emerald-50 text-emerald-600 dark:bg-emerald-500/15 dark:text-emerald-300'],
        'activa' => ['label' => 'Activa', 'classes' => 'bg-amber-50 text-amber-600 dark:bg-amber-500/15 dark:text-amber-300'],
        'saldada' => ['label' => 'Saldada', 'classes' => 'bg-gray-100 text-gray-500 dark:bg-gray-700 dark:text-gray-300'],
    ];

    public string $label;

    public string $classes;

    public function __construct(public string $status)
    {
        $key = self::normalize($status);
        $entry = self::MAP[$key] ?? null;

        $this->label = $entry['label'] ?? Str::title(str_replace('_', ' ', $key));
        $this->classes = $entry['classes'] ?? 'bg-gray-100 text-gray-500 dark:bg-gray-700 dark:text-gray-300';
    }

    /**
     * lower + sin acentos + espacios a "_", para poder mapear tanto "Revisión"
     * como "en_progreso" con la misma tabla.
     */
    private static function normalize(string $status): string
    {
        return str_replace(' ', '_', Str::ascii(strtolower(trim($status))));
    }

    public function render(): View
    {
        return view('components.badge');
    }
}
