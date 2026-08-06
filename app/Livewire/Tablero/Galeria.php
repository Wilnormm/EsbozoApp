<?php

namespace App\Livewire\Tablero;

use App\Models\User;
use Illuminate\Support\Collection;
use Livewire\Attributes\Layout;
use Livewire\Component;

/**
 * Galería de tableros por empleado (brief: "una sección donde cada empleado
 * cuente con una tarjeta personalizada, al hacer click en esa tarjeta se
 * entra al tablero de tareas del empleado") — reemplaza "Mi tablero" en el
 * sidebar SOLO para admin; un empleado normal sigue entrando directo a su
 * propio tablero (ver `App\Livewire\Sidebar`).
 *
 * No existe una tabla "boards": cada tarjeta de esta galería es un
 * `App\Models\User` con `is_bot=false`. El tablero al que enlaza cada
 * tarjeta sigue siendo el mismo `App\Livewire\Tablero\Index`, filtrado por
 * `Card::assignedUsers` (ver su docblock) — las columnas siguen siendo
 * compartidas/globales. "Editar"/"Eliminar" de una tarjeta NO crean/borran
 * empleados (eso sigue siendo `App\Livewire\Cuentas\Index`): son solo
 * presentación de esta galería — un alias de nombre y ocultar/mostrar.
 */
#[Layout('layouts.app')]
class Galeria extends Component
{
    public bool $showRenombrarModal = false;

    public ?int $renombrandoUserId = null;

    public string $nuevoAlias = '';

    public bool $showAnadirModal = false;

    public function mount(): void
    {
        abort_if(auth()->user()->role !== 'admin', 403);
    }

    /**
     * @return Collection<int, User>
     */
    public function empleados(): Collection
    {
        return User::where('is_bot', false)
            ->whereNull('board_archived_at')
            ->orderBy('name')
            ->get();
    }

    /**
     * @return Collection<int, User>
     */
    public function empleadosArchivados(): Collection
    {
        return User::where('is_bot', false)
            ->whereNotNull('board_archived_at')
            ->orderBy('name')
            ->get();
    }

    public function abrirRenombrar(int $userId): void
    {
        $empleado = User::where('is_bot', false)->find($userId);

        if (! $empleado) {
            return;
        }

        $this->renombrandoUserId = $userId;
        $this->nuevoAlias = (string) $empleado->board_alias;
        $this->showRenombrarModal = true;
    }

    public function cerrarRenombrar(): void
    {
        $this->showRenombrarModal = false;
        $this->renombrandoUserId = null;
    }

    public function guardarAlias(): void
    {
        $this->validate([
            'nuevoAlias' => ['nullable', 'string', 'max:100'],
        ]);

        User::whereKey($this->renombrandoUserId)->update([
            'board_alias' => $this->nuevoAlias !== '' ? $this->nuevoAlias : null,
        ]);

        $this->cerrarRenombrar();
    }

    /**
     * "Eliminar" en la tarjeta de un empleado — oculta la tarjeta de esta
     * galería (brief: "Eliminar = archivar"), su tablero real sigue intacto
     * y accesible por URL directa.
     */
    public function archivar(int $userId): void
    {
        User::where('is_bot', false)->whereKey($userId)->update(['board_archived_at' => now()]);
    }

    public function toggleAnadirModal(): void
    {
        $this->showAnadirModal = ! $this->showAnadirModal;
    }

    public function desarchivar(int $userId): void
    {
        User::where('is_bot', false)->whereKey($userId)->update(['board_archived_at' => null]);

        if ($this->empleadosArchivados()->isEmpty()) {
            $this->showAnadirModal = false;
        }
    }

    public function render()
    {
        return view('livewire.tablero.galeria', [
            'empleados' => $this->empleados(),
            'empleadosArchivados' => $this->empleadosArchivados(),
        ]);
    }
}
