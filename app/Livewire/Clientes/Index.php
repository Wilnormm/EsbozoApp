<?php

namespace App\Livewire\Clientes;

use App\Models\Client;
use Livewire\Attributes\Layout;
use Livewire\Attributes\On;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * Listado full-page de Clientes: tabla paginada + chips de filtro
 * (Todos/Activo/Con Deuda/Inactivo) + buscador por nombre. Ver
 * `resources/views/livewire/clientes/index.blade.php` — declara sus
 * <x-slot> a nivel raíz, no envolver en <x-app-layout> (ver footgun de
 * Fase 3 en .superpowers/sdd/progress.md).
 */
#[Layout('layouts.app')]
class Index extends Component
{
    use WithPagination;

    /**
     * Valores posibles: 'todos' (default), 'activo', 'con_deuda', 'inactivo'
     * (los 4 chips visibles de la spec) además de 'vip' y 'nuevos' —
     * pseudo-filtros sin chip propio en esta pantalla que llegan
     * exclusivamente por el query param `?filtro=` que ya envían los chips
     * "VIP"/"Nuevos" del dashboard (ver brief Fase 3 punto 4 / Fase 4 punto
     * 2). El atributo #[Url] hidrata esta propiedad automáticamente desde
     * la query string al montar el componente, así que las rutas del
     * dashboard funcionan sin lógica adicional en mount().
     */
    #[Url(as: 'filtro', except: 'todos')]
    public string $filtro = 'todos';

    public string $search = '';

    public bool $showFormModal = false;

    public ?int $editingClientId = null;

    /**
     * Se incrementa cada vez que se abre el modal en modo "crear" para
     * forzar un `wire:key` distinto y garantizar que ClienteModal se monte
     * limpio (sin arrastrar el estado de un formulario anterior) aunque el
     * usuario abra "Añadir cliente" varias veces seguidas.
     */
    public int $formNonce = 0;

    public bool $showDeleteModal = false;

    public ?int $deletingClientId = null;

    public ?string $flashMessage = null;

    /**
     * IDs seleccionados vía checkbox en la tabla (brief: "poder
     * seleccionarlos e incluirlos en los morosos") — se limpia al cambiar de
     * filtro/página/búsqueda para no arrastrar selección de clientes que ya
     * no están visibles.
     *
     * @var array<int, int>
     */
    public array $selectedClientIds = [];

    /**
     * Chips de filtro visibles en la UI (las 4 de la spec + Recurrentes) más
     * 'moroso' (brief: "nueva clasificación para los clientes morosos...
     * separarlos de los clientes pendientes" — pendientes = 'con_deuda',
     * moroso es un subconjunto marcado a mano de esos, ver
     * `Client::is_moroso`). 'vip'/'nuevos' no tienen chip propio — ver
     * docblock de `$filtro`.
     *
     * @return array<int, array{value: string, label: string}>
     */
    public function chips(): array
    {
        return [
            ['value' => 'todos', 'label' => 'Todos'],
            ['value' => 'activo', 'label' => 'Activo'],
            ['value' => 'con_deuda', 'label' => 'Con deuda'],
            ['value' => 'moroso', 'label' => 'Morosos'],
            ['value' => 'inactivo', 'label' => 'Inactivo'],
            ['value' => 'recurrente', 'label' => 'Recurrentes'],
        ];
    }

    /**
     * Total de clientes para cada chip (brief: "que aparezca un total de
     * clientes activos, si hay clientes con deuda o inactivos, igualmente
     * debe aparecer el total") — independiente de `$search`/`$filtro`
     * actuales, para que el número no cambie según qué chip esté
     * seleccionado.
     *
     * @return array<string, int>
     */
    public function conteos(): array
    {
        return [
            'todos' => Client::count(),
            'activo' => Client::where('status', 'activo')->count(),
            'con_deuda' => Client::where('status', 'con_deuda')->count(),
            'moroso' => Client::where('is_moroso', true)->count(),
            'inactivo' => Client::where('status', 'inactivo')->count(),
            'recurrente' => Client::where('is_recurrente', true)->count(),
        ];
    }

    public function updatedFiltro(): void
    {
        $this->selectedClientIds = [];
        $this->resetPage();
    }

    public function updatedSearch(): void
    {
        $this->selectedClientIds = [];
        $this->resetPage();
    }

    public function toggleSeleccion(int $clientId): void
    {
        if (in_array($clientId, $this->selectedClientIds, true)) {
            $this->selectedClientIds = array_values(array_diff($this->selectedClientIds, [$clientId]));

            return;
        }

        $this->selectedClientIds[] = $clientId;
    }

    /**
     * "Seleccionar todos" solo marca los clientes de la PÁGINA actual (los
     * únicos IDs que `baseQuery()` trae aquí) — no toda la tabla filtrada.
     */
    public function toggleSeleccionarTodos(): void
    {
        $idsPagina = $this->baseQuery()->pluck('id')->all();

        $todosSeleccionados = count(array_diff($idsPagina, $this->selectedClientIds)) === 0 && $idsPagina !== [];

        $this->selectedClientIds = $todosSeleccionados
            ? array_values(array_diff($this->selectedClientIds, $idsPagina))
            : array_values(array_unique([...$this->selectedClientIds, ...$idsPagina]));
    }

    /**
     * Incluye a los clientes seleccionados en "Morosos" (brief: "poder
     * seleccionarlos e incluirlos en los morosos") — marca manual
     * independiente de `status` (que sigue siendo 100% automático, ver
     * footgun en `App\Models\Client::recalculateStatus()`), así que no
     * fuerza ni revisa que el cliente tenga deuda: el admin es quien decide.
     */
    public function marcarComoMorosos(): void
    {
        if ($this->selectedClientIds === []) {
            return;
        }

        Client::whereIn('id', $this->selectedClientIds)->update(['is_moroso' => true]);

        $this->flashMessage = count($this->selectedClientIds) === 1
            ? 'Cliente marcado como moroso.'
            : count($this->selectedClientIds).' clientes marcados como morosos.';

        $this->selectedClientIds = [];
    }

    /**
     * Contraparte de `marcarComoMorosos()` — saca a los clientes
     * seleccionados de la clasificación sin tocar su `status`.
     */
    public function quitarDeMorosos(): void
    {
        if ($this->selectedClientIds === []) {
            return;
        }

        Client::whereIn('id', $this->selectedClientIds)->update(['is_moroso' => false]);

        $this->flashMessage = count($this->selectedClientIds) === 1
            ? 'Cliente quitado de morosos.'
            : count($this->selectedClientIds).' clientes quitados de morosos.';

        $this->selectedClientIds = [];
    }

    public function crear(): void
    {
        $this->editingClientId = null;
        $this->formNonce++;
        $this->showFormModal = true;
    }

    public function editar(int $clientId): void
    {
        $this->editingClientId = $clientId;
        $this->showFormModal = true;
    }

    #[On('cliente-guardado')]
    public function onClienteGuardado(int $clientId, bool $wasCreated): void
    {
        $this->showFormModal = false;
        $this->editingClientId = null;
        $this->flashMessage = $wasCreated ? 'Cliente creado correctamente.' : 'Cliente actualizado correctamente.';
    }

    #[On('cerrar-modal-cliente')]
    public function cerrarModalCliente(): void
    {
        $this->showFormModal = false;
        $this->editingClientId = null;
    }

    public function confirmarEliminar(int $clientId): void
    {
        $this->deletingClientId = $clientId;
        $this->showDeleteModal = true;
    }

    public function cancelarEliminar(): void
    {
        $this->showDeleteModal = false;
        $this->deletingClientId = null;
    }

    /**
     * Soft delete real (`SoftDeletes` en el modelo `Client`): el registro
     * deja de aparecer en el listado normal pero permanece en la tabla
     * `clients` (columna `deleted_at`), no un hard delete.
     */
    public function eliminar(): void
    {
        if ($this->deletingClientId) {
            Client::find($this->deletingClientId)?->delete();
        }

        $this->showDeleteModal = false;
        $this->deletingClientId = null;
        $this->flashMessage = 'Contenido eliminado correctamente.';
        $this->resetPage();
    }

    public function limpiarFiltroEspecial(): void
    {
        $this->filtro = 'todos';
        $this->resetPage();
    }

    /**
     * @return \Illuminate\Database\Eloquent\Builder<Client>
     */
    private function baseQuery()
    {
        $query = Client::query();

        match ($this->filtro) {
            'activo', 'con_deuda', 'inactivo' => $query->where('status', $this->filtro),
            'vip' => $query->where('is_vip', true),
            'recurrente' => $query->where('is_recurrente', true),
            'moroso' => $query->where('is_moroso', true),
            'nuevos' => $query->where('created_at', '>=', now()->subDays(90)),
            default => null,
        };

        if ($this->search !== '') {
            $query->where('name', 'like', '%'.$this->search.'%');
        }

        return $query;
    }

    public function render()
    {
        // Paginado a 10 por página: el accessor `projects_count` (COUNT
        // propio) y `total_facturado` (SUM de facturas) de Client generan 2
        // queries extra por fila — con la tabla acotada por paginación el
        // costo total por carga de página queda bajo control (ver footgun de
        // N+1 anotado en .superpowers/sdd/progress.md, heredado de Fase 3).
        $clients = $this->baseQuery()
            ->orderBy('name')
            ->paginate(10);

        return view('livewire.clientes.index', [
            'clients' => $clients,
            'conteos' => $this->conteos(),
        ]);
    }
}
