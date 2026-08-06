<?php

namespace App\Livewire\Contratos;

use App\Models\ClientContract;
use App\Models\ContractFolder;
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

    public ?string $flashMessage = null;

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
        $this->validate();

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
        ]);

        $this->nuevoContrato = null;
        $this->flashMessage = 'Contrato subido correctamente.';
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
     * @return Collection<int, ContractFolder>
     */
    public function carpetas(): Collection
    {
        $query = ContractFolder::query()->withCount('contracts')->orderBy('name');

        if ($this->search !== '') {
            $query->where('name', 'like', '%'.$this->search.'%');
        }

        return $query->get();
    }

    public function render()
    {
        $carpeta = $this->carpetaSeleccionada();

        return view('livewire.contratos.index', [
            'carpetas' => $this->carpetas(),
            'carpeta' => $carpeta,
            'contratos' => $carpeta?->contracts()->get() ?? collect(),
        ]);
    }
}
