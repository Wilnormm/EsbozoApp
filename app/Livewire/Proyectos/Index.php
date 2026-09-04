<?php

namespace App\Livewire\Proyectos;

use App\Models\Card;
use App\Models\Client;
use App\Models\Project;
use Carbon\Carbon;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Livewire\Attributes\Layout;
use Livewire\Attributes\On;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * Listado full-page de Proyectos: tabla paginada + filtros (servicio, estado,
 * cliente, rango de fecha de entrega) + buscador por nombre. Sigue el mismo
 * patrón de `App\Livewire\Clientes\Index` — ver
 * `resources/views/livewire/proyectos/index.blade.php` para el comentario
 * extenso sobre el footgun de Livewire full-page (slots reactivos / modales
 * anidados fuera del `wire:id`), que aquí tiene MÁS riesgo porque el modal de
 * Proyecto anida a su vez el modal de Cliente (3 niveles de componentes).
 *
 * La tabla combina DOS fuentes (brief: "los proyectos no son lo mismo que la
 * tarjeta, pero al crear una tarjeta esto es lo que debe visualizarse en la
 * sección de proyectos") — `App\Models\Project` (gestión formal) y
 * `App\Models\Card` (tarjetas creadas desde "Mi tablero"), sin duplicar
 * ningún modelo. Antes vivían en dos pestañas separadas y solo la de
 * Proyectos tenía filtros; ahora los mismos filtros del header aplican a
 * ambas fuentes y se muestran juntas, ordenadas por fecha de entrega — ver
 * `proyectosNormalizados()`/`tarjetasNormalizadas()`.
 */
#[Layout('layouts.app')]
class Index extends Component
{
    use WithPagination;

    /**
     * El Dashboard (Fase 3) envía `?q=<término>` al buscador del header hacia
     * esta ruta — se hidrata automáticamente al montar gracias a #[Url].
     */
    #[Url(as: 'q', except: '')]
    public string $search = '';

    /**
     * Valor crudo de la columna `service` (enum) o '' (todos los servicios).
     */
    #[Url(except: '')]
    public string $servicio = '';

    /**
     * Uno de los 5 valores humanizados de `Project::status` o '' (cualquier
     * estado). Se filtra en PHP sobre el accessor real (ver `render()`), no
     * reimplementando la lógica de fecha/precedencia en una query aparte.
     */
    #[Url(except: '')]
    public string $estado = '';

    #[Url(as: 'cliente', except: '')]
    public string $clienteId = '';

    #[Url(as: 'desde', except: '')]
    public string $fechaDesde = '';

    #[Url(as: 'hasta', except: '')]
    public string $fechaHasta = '';

    public bool $showFormModal = false;

    public ?int $editingProjectId = null;

    /**
     * Ver docblock equivalente en `Clientes\Index::$formNonce`: fuerza un
     * `wire:key` fresco para `ProyectoModal` cada vez que se abre en modo
     * "crear", para no arrastrar el estado de un formulario anterior.
     */
    public int $formNonce = 0;

    public bool $showDeleteModal = false;

    public ?int $deletingProjectId = null;

    public ?string $flashMessage = null;

    /**
     * Los 5 valores posibles de `Project::status`, en el orden que deben
     * aparecer en el dropdown de filtro de estado.
     *
     * @return array<int, string>
     */
    public function estadosDisponibles(): array
    {
        return ['Pendiente', 'En progreso', 'Revisión', 'Completado', 'Atrasado'];
    }

    /**
     * @return array<string, string>
     */
    public function serviciosDisponibles(): array
    {
        return Project::serviceLabels();
    }

    /**
     * @return \Illuminate\Support\Collection<int, Client>
     */
    public function clientesDisponibles(): \Illuminate\Support\Collection
    {
        return Client::query()->orderBy('name')->get(['id', 'name']);
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedServicio(): void
    {
        $this->resetPage();
    }

    public function updatedEstado(): void
    {
        $this->resetPage();
    }

    public function updatedClienteId(): void
    {
        $this->resetPage();
    }

    public function updatedFechaDesde(): void
    {
        $this->resetPage();
    }

    public function updatedFechaHasta(): void
    {
        $this->resetPage();
    }

    public function limpiarFiltros(): void
    {
        $this->reset(['search', 'servicio', 'estado', 'clienteId', 'fechaDesde', 'fechaHasta']);
        $this->resetPage();
    }

    public function crear(): void
    {
        $this->editingProjectId = null;
        $this->formNonce++;
        $this->showFormModal = true;
    }

    public function editar(int $projectId): void
    {
        $this->editingProjectId = $projectId;
        $this->formNonce++;
        $this->showFormModal = true;
    }

    #[On('proyecto-guardado')]
    public function onProyectoGuardado(int $projectId, bool $wasCreated): void
    {
        $this->showFormModal = false;
        $this->editingProjectId = null;
        $this->flashMessage = $wasCreated ? 'Proyecto creado correctamente.' : 'Proyecto actualizado correctamente.';
    }

    #[On('cerrar-modal-proyecto')]
    public function cerrarModalProyecto(): void
    {
        $this->showFormModal = false;
        $this->editingProjectId = null;
    }

    public function confirmarEliminar(int $projectId): void
    {
        $this->deletingProjectId = $projectId;
        $this->showDeleteModal = true;
    }

    public function cancelarEliminar(): void
    {
        $this->showDeleteModal = false;
        $this->deletingProjectId = null;
    }

    /**
     * Soft delete real (`SoftDeletes` en el modelo `Project`).
     */
    public function eliminar(): void
    {
        if ($this->deletingProjectId) {
            Project::find($this->deletingProjectId)?->delete();
        }

        $this->showDeleteModal = false;
        $this->deletingProjectId = null;
        $this->flashMessage = 'Contenido eliminado correctamente.';
        $this->resetPage();
    }

    /**
     * @return \Illuminate\Database\Eloquent\Builder<Project>
     */
    private function baseQuery()
    {
        $query = Project::query()->with(['client', 'assignedUsers']);

        // Un empleado (role != admin) solo ve los proyectos donde aparece
        // como responsable asignado — el admin ve todos, sin restricción.
        // Ver `Project::assignedUsers()` / decisión de spec en la Fase 2.
        if (auth()->user()->role !== 'admin') {
            $query->whereHas('assignedUsers', function ($q) {
                $q->where('users.id', auth()->id());
            });
        }

        if ($this->servicio !== '') {
            $query->where('service', $this->servicio);
        }

        if ($this->clienteId !== '') {
            $query->where('client_id', $this->clienteId);
        }

        if ($this->fechaDesde !== '') {
            $query->whereDate('due_date', '>=', $this->fechaDesde);
        }

        if ($this->fechaHasta !== '') {
            $query->whereDate('due_date', '<=', $this->fechaHasta);
        }

        if ($this->search !== '') {
            $query->where('name', 'like', '%'.$this->search.'%');
        }

        return $query;
    }

    /**
     * Tarjetas del tablero Trello (`App\Models\Card`) filtradas con los
     * MISMOS filtros del header (brief: "las tareas que se agregan desde
     * Mi tablero deben aparecer también en la sección de Proyectos... al
     * crear una tarjeta esto es lo que debe visualizarse en la sección de
     * proyectos") — mismo criterio de visibilidad que `baseQuery()` (admin
     * ve todas, un empleado solo las suyas), no archivadas (mismo filtro
     * que `App\Livewire\Tablero\Index::boardColumnas()`). Devuelve items ya
     * normalizados a la misma forma que `proyectosNormalizados()` para que
     * `render()` pueda combinar ambas fuentes en una sola tabla/paginación.
     *
     * @return Collection<int, object>
     */
    private function tarjetasNormalizadas(): Collection
    {
        $query = Card::query()->whereNull('archived_at')->with(['client', 'boardColumn', 'assignedUsers', 'tasks']);

        if (auth()->user()->role !== 'admin') {
            $query->whereHas('assignedUsers', function ($q) {
                $q->where('users.id', auth()->id());
            });
        }

        // Mismos filtros de servicio/cliente/rango de fecha que
        // `baseQuery()`, mapeados a las columnas equivalentes de `Card`
        // (`delivery_date` en vez de `due_date`) — mismo catálogo de
        // servicios (`App\Models\Service`) para ambos modelos, así que el
        // valor del dropdown "Tipo de servicio" sirve tal cual.
        if ($this->servicio !== '') {
            $query->where('service', $this->servicio);
        }

        if ($this->clienteId !== '') {
            $query->where('client_id', $this->clienteId);
        }

        if ($this->fechaDesde !== '') {
            $query->whereDate('delivery_date', '>=', $this->fechaDesde);
        }

        if ($this->fechaHasta !== '') {
            $query->whereDate('delivery_date', '<=', $this->fechaHasta);
        }

        if ($this->search !== '') {
            $query->where('title', 'like', '%'.$this->search.'%');
        }

        $items = $query->get()->map(fn (Card $card) => (object) [
            'tipo' => 'card',
            'id' => $card->id,
            'titulo' => $card->title,
            'cliente' => $card->client,
            'responsables' => $card->assignedUsers,
            'progreso' => $card->progresoTareas(),
            'estado' => $this->estadoDeTarjeta($card),
            'fecha' => $card->delivery_date,
            'modelo' => $card,
        ]);

        if ($this->estado !== '') {
            $items = $items->filter(fn ($item) => $item->estado === $this->estado)->values();
        }

        return $items;
    }

    /**
     * Estado de una tarjeta para la columna "Estado" y el filtro — mismo
     * criterio de precedencia que `Project::status` (atrasado gana sobre
     * cualquier otra cosa), pero sin hitos/porcentaje: una tarjeta completada
     * es la que ya tiene `completed_at` (se marca sola al moverla a una
     * columna de cierre, ver `App\Livewire\Tablero\Index::moverTarjeta()`);
     * si no está atrasada ni completada, su "estado" es el nombre real de la
     * columna en la que vive — las 4 columnas por defecto (Pendiente/En
     * progreso/Revisión/Completado) ya coinciden con los valores del
     * dropdown de "Estado", así que el filtro funciona sin mapeo extra en el
     * caso común; una columna con nombre personalizado simplemente no
     * coincide con ningún filtro de estado fijo (mismo límite que tiene
     * cualquier columna personalizada frente a un enum cerrado).
     */
    private function estadoDeTarjeta(Card $card): string
    {
        $atrasada = $card->delivery_date !== null
            && $card->delivery_date->lt(Carbon::today())
            && $card->completed_at === null;

        return match (true) {
            $atrasada => 'Atrasado',
            $card->completed_at !== null => 'Completado',
            default => $card->boardColumn?->name ?? 'Pendiente',
        };
    }

    /**
     * Proyectos (`App\Models\Project`) normalizados a la misma forma que
     * `tarjetasNormalizadas()` — ver ese método para el porqué de la forma
     * común.
     *
     * @return Collection<int, object>
     */
    private function proyectosNormalizados(): Collection
    {
        // El filtro de estado se aplica en PHP sobre `Project::status`
        // (accessor con precedencia de 5 niveles, Fase 1) en vez de
        // reimplementar la comparación de fechas en SQL — así nunca puede
        // divergir del badge/estado que se muestra en la tabla. El resto de
        // los filtros (servicio, cliente, rango de fecha, buscador) sí van a
        // nivel de query porque mapean 1:1 a columnas reales.
        $projects = $this->baseQuery()->get();

        if ($this->estado !== '') {
            $projects = $projects->filter(fn (Project $project) => $project->status === $this->estado)->values();
        }

        return $projects->map(fn (Project $project) => (object) [
            'tipo' => 'project',
            'id' => $project->id,
            'titulo' => $project->name,
            'cliente' => $project->client,
            'responsables' => $project->assignedUsers,
            'progreso' => $project->progress,
            'estado' => $project->status,
            'fecha' => $project->due_date,
            'modelo' => $project,
        ]);
    }

    public function render()
    {
        // Una sola tabla con las dos fuentes combinadas (brief: "al crear
        // una tarjeta esto es lo que debe visualizarse en la sección de
        // proyectos") — no hay forma limpia de unir dos modelos Eloquent
        // distintos en una sola query SQL, así que cada fuente ya filtrada
        // se normaliza a la misma forma (`tipo`/`id`/`titulo`/...) y se
        // combina/pagina en PHP, mismo patrón que ya usaba el filtro de
        // "Estado" de Proyectos.
        $items = $this->proyectosNormalizados()
            ->concat($this->tarjetasNormalizadas())
            ->sortBy(fn ($item) => $item->fecha ?? Carbon::create(9999, 12, 31))
            ->values();

        $perPage = 10;
        $page = $this->getPage();

        $paginated = new LengthAwarePaginator(
            $items->forPage($page, $perPage)->values(),
            $items->count(),
            $perPage,
            $page,
            ['path' => request()->url(), 'pageName' => 'page'],
        );

        return view('livewire.proyectos.index', [
            'projects' => $paginated,
        ]);
    }
}
