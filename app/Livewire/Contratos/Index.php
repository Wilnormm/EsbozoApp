<?php

namespace App\Livewire\Contratos;

use App\Models\ClientContract;
use App\Models\ContractFolder;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Attributes\Validate;
use Livewire\Component;
use Livewire\WithFileUploads;

/**
 * Sección de contratos de clientes (ruta `/contratos`, admin-only — brief:
 * "solo visible para el administrador"). Alcance actualizado (brief: "no
 * debe crearse una carpeta por cada cliente creado, el mismo administrador
 * debe tener la opción de agregar carpeta") — las carpetas
 * (`App\Models\ContractFolder`) las crea el admin a mano, ya no se derivan
 * automáticamente de la lista de clientes. La vista alterna entre una
 * grilla de carpetas y, al entrar a una, la lista de contratos de esa
 * carpeta con subir/descargar/eliminar.
 */
#[Layout('layouts.app')]
class Index extends Component
{
    use WithFileUploads;

    #[Url(as: 'q', except: '')]
    public string $search = '';

    #[Url(as: 'carpeta', except: '')]
    public ?int $selectedFolderId = null;

    public bool $showCarpetaForm = false;

    public string $nuevaCarpetaNombre = '';

    /**
     * Renombrar una carpeta existente (brief: mockup — "..." de una carpeta
     * muestra "Editar carpeta / Eliminar") — mismo patrón que
     * `App\Livewire\Tablero\Galeria::abrirRenombrar()`.
     */
    public ?int $renombrandoCarpetaId = null;

    public string $nuevoNombreCarpeta = '';

    #[Validate('nullable|file|max:20480')] // 20MB
    public $nuevoContrato = null;

    /**
     * Vencimiento opcional del contrato que se está subiendo — alimenta el
     * badge de vigencia de la carpeta (ver App\Models\ContractFolder::estadoVigencia()).
     */
    public string $nuevoContratoVence = '';

    public ?string $flashMessage = null;

    /**
     * Pestaña activa de la grilla de carpetas (mockup: "Todos / Recientes /
     * Con contratos / Vacíos").
     *
     * @var 'todos'|'recientes'|'con_contratos'|'vacios'
     */
    #[Url(as: 'filtro', except: 'todos')]
    public string $filtroTab = 'todos';

    /**
     * @var 'recientes'|'nombre'|'mas_contratos'
     */
    #[Url(as: 'orden', except: 'recientes')]
    public string $ordenarPor = 'recientes';

    /**
     * Grilla vs lista compacta (mockup: par de íconos junto a "Ordenar por").
     */
    #[Url(as: 'vista', except: 'grid')]
    public string $vistaCarpetas = 'grid';

    public function crearCarpeta(): void
    {
        $this->validate([
            'nuevaCarpetaNombre' => ['required', 'string', 'max:255'],
        ], [
            'nuevaCarpetaNombre.required' => 'Escribe el nombre de la carpeta.',
        ]);

        $carpeta = ContractFolder::create([
            'name' => $this->nuevaCarpetaNombre,
            'created_by' => auth()->id(),
        ]);

        $this->nuevaCarpetaNombre = '';
        $this->showCarpetaForm = false;
        $this->selectedFolderId = $carpeta->id;
    }

    public function abrirRenombrarCarpeta(int $folderId): void
    {
        $carpeta = ContractFolder::find($folderId);

        if (! $carpeta) {
            return;
        }

        $this->renombrandoCarpetaId = $folderId;
        $this->nuevoNombreCarpeta = $carpeta->name;
    }

    public function cerrarRenombrarCarpeta(): void
    {
        $this->renombrandoCarpetaId = null;
        $this->nuevoNombreCarpeta = '';
    }

    public function renombrarCarpeta(): void
    {
        $this->validate([
            'nuevoNombreCarpeta' => ['required', 'string', 'max:255'],
        ], [
            'nuevoNombreCarpeta.required' => 'Escribe el nombre de la carpeta.',
        ]);

        ContractFolder::whereKey($this->renombrandoCarpetaId)->update(['name' => $this->nuevoNombreCarpeta]);

        $this->cerrarRenombrarCarpeta();
    }

    public function eliminarCarpeta(int $folderId): void
    {
        $carpeta = ContractFolder::find($folderId);

        if (! $carpeta) {
            return;
        }

        foreach ($carpeta->contracts as $contrato) {
            Storage::disk('local')->delete($contrato->path);
            $contrato->delete();
        }

        $carpeta->delete();

        if ($this->selectedFolderId === $folderId) {
            $this->selectedFolderId = null;
        }
    }

    public function abrirCarpeta(int $folderId): void
    {
        $this->selectedFolderId = $folderId;
    }

    public function volverACarpetas(): void
    {
        $this->selectedFolderId = null;
        $this->nuevoContrato = null;
    }

    public function carpetaSeleccionada(): ?ContractFolder
    {
        return $this->selectedFolderId ? ContractFolder::find($this->selectedFolderId) : null;
    }

    public function subirContrato(): void
    {
        $this->validate([
            'nuevoContrato' => ['nullable', 'file', 'max:20480'],
            'nuevoContratoVence' => ['nullable', 'date'],
        ]);

        $carpeta = $this->carpetaSeleccionada();

        if (! $carpeta || ! $this->nuevoContrato) {
            return;
        }

        $path = $this->nuevoContrato->store("client-contracts/{$carpeta->id}", 'local');

        ClientContract::create([
            'folder_id' => $carpeta->id,
            'user_id' => auth()->id(),
            'original_name' => $this->nuevoContrato->getClientOriginalName(),
            'path' => $path,
            'mime_type' => $this->nuevoContrato->getMimeType(),
            'size' => $this->nuevoContrato->getSize(),
            'expires_at' => $this->nuevoContratoVence !== '' ? $this->nuevoContratoVence : null,
        ]);

        $this->nuevoContrato = null;
        $this->nuevoContratoVence = '';
        $this->flashMessage = 'Contrato subido correctamente.';
    }

    public function verTab(string $tab): void
    {
        $this->filtroTab = $tab;
    }

    public function ordenar(string $orden): void
    {
        $this->ordenarPor = $orden;
    }

    public function verGrid(): void
    {
        $this->vistaCarpetas = 'grid';
    }

    public function verLista(): void
    {
        $this->vistaCarpetas = 'lista';
    }

    public function eliminarContrato(int $contractId): void
    {
        $contract = ClientContract::where('folder_id', $this->selectedFolderId)->find($contractId);

        if (! $contract) {
            return;
        }

        Storage::disk('local')->delete($contract->path);
        $contract->delete();

        $this->flashMessage = 'Contrato eliminado correctamente.';
    }

    /**
     * Última actividad de una carpeta: la fecha del contrato más reciente
     * subido, o su propia fecha de creación si todavía no tiene ninguno —
     * alimenta "Actualizado {fecha}" de la tarjeta y la pestaña "Recientes"/
     * el orden "Más recientes". Requiere `contracts_max_created_at`
     * (`withMax('contracts', 'created_at')` en `carpetas()`).
     */
    private function ultimaActividad(ContractFolder $carpeta): Carbon
    {
        return $carpeta->contracts_max_created_at
            ? Carbon::parse($carpeta->contracts_max_created_at)
            : $carpeta->created_at;
    }

    /**
     * @return Collection<int, ContractFolder>
     */
    public function carpetas(): Collection
    {
        $query = ContractFolder::query()
            ->withCount('contracts')
            ->withMax('contracts', 'created_at')
            ->with(['contracts:id,folder_id,expires_at'])
            ->orderBy('name');

        if ($this->search !== '') {
            $query->where('name', 'like', '%'.$this->search.'%');
        }

        $carpetas = $query->get()->each(function (ContractFolder $c) {
            // Atributos virtuales para la vista (no persistidos) — la vista
            // no puede llamar a métodos privados del componente Livewire.
            $c->setAttribute('ultimaActividad', $this->ultimaActividad($c));
            $c->setAttribute('vigencia', $c->estadoVigencia());
        });

        // Filtro por pestaña — en memoria (no SQL) porque `contracts_count`/
        // `contracts_max_created_at` son columnas agregadas (subqueries de
        // withCount/withMax), no columnas reales filtrables con where().
        $carpetas = match ($this->filtroTab) {
            'recientes' => $carpetas->filter(fn (ContractFolder $c) => $c->ultimaActividad->greaterThanOrEqualTo(now()->subDays(14))),
            'con_contratos' => $carpetas->filter(fn (ContractFolder $c) => $c->contracts_count > 0),
            'vacios' => $carpetas->filter(fn (ContractFolder $c) => $c->contracts_count === 0),
            default => $carpetas,
        };

        return match ($this->ordenarPor) {
            'nombre' => $carpetas->sortBy('name')->values(),
            'mas_contratos' => $carpetas->sortByDesc('contracts_count')->values(),
            default => $carpetas->sortByDesc(fn (ContractFolder $c) => $c->ultimaActividad)->values(),
        };
    }

    /**
     * Estadísticas globales de la barra superior (mockup: "12 carpetas · 38
     * contratos · 5 caducados este mes · 2 por vencer") — SIEMPRE sobre el
     * total real, sin importar la pestaña/búsqueda/orden activos (mismo
     * criterio que los KPIs de Ingresos/Egresos, que ignoran los filtros de
     * su propia tabla).
     *
     * @return array{carpetas: int, contratos: int, caducadosEsteMes: int, porVencer: int}
     */
    public function estadisticas(): array
    {
        $hoy = now();

        return [
            'carpetas' => ContractFolder::count(),
            'contratos' => ClientContract::count(),
            'caducadosEsteMes' => ClientContract::whereNotNull('expires_at')
                ->whereBetween('expires_at', [$hoy->copy()->startOfMonth(), $hoy->copy()->endOfMonth()])
                ->where('expires_at', '<', $hoy)
                ->count(),
            'porVencer' => ClientContract::whereNotNull('expires_at')
                ->whereBetween('expires_at', [$hoy, $hoy->copy()->addDays(30)])
                ->count(),
        ];
    }

    public function render()
    {
        $carpeta = $this->carpetaSeleccionada();

        return view('livewire.contratos.index', [
            'carpetas' => $this->carpetas(),
            'carpeta' => $carpeta,
            'contratos' => $carpeta?->contracts()->get() ?? collect(),
            'estadisticas' => $this->estadisticas(),
        ]);
    }
}
