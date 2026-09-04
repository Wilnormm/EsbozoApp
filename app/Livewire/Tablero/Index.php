<?php

namespace App\Livewire\Tablero;

use App\Models\BoardColumn;
use App\Models\Card;
use App\Models\Invoice;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\On;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * Tablero "Trello" personal (ruta `/tablero/{user?}`): una tarjeta =
 * `App\Models\Card`, una tarea real e independiente de `App\Models\Project`
 * (brief: "se debe separar proyecto de tarjeta, no deben ser lo mismo, ya
 * que las tarjetas son tareas asignadas que se deben crear desde mi tablero
 * como administrador"). Un proyecto ya no aparece automáticamente como
 * tarjeta aquí — se gestiona por completo en `/proyectos`
 * (`App\Livewire\Proyectos\Ficha`).
 *
 * Columnas: 100% personalizadas (`App\Models\BoardColumn`), sin ningún set
 * fijo — el admin puede agregar/renombrar/recolorear/eliminar tantas como
 * quiera desde este mismo tablero (antes esa gestión vivía solo en el
 * tablero macro del admin; ahora vive aquí, brief: "aún no me permite
 * agregar columnas... quiero tener la posibilidad de agregar más columnas
 * verticales"). `is_closing_column` marca cuál cuenta como "completada" para
 * la Meta Semanal del escritorio — ya no es un toggle expuesto en la UI
 * (brief: "el toggle de columna de cierre no debe salir nunca, elimínalo
 * por completo"), solo la trae marcada la columna "Completado" sembrada por
 * defecto (ver migración `seed_default_board_columns`).
 *
 * Visibilidad: cada usuario ve su propio tablero por defecto y puede
 * arrastrar SUS tarjetas entre columnas. El admin puede además ver el
 * tablero de cualquier otro usuario pasando `{user}` en la URL (con un
 * selector en la vista) — un no-admin que intente ver el tablero de otro por
 * URL directa recibe un 403 real. Crear/editar/eliminar tarjetas y toda la
 * gestión de columnas es admin-only (brief: "tareas asignadas que se deben
 * crear... como administrador"); un empleado solo arrastra/archiva las
 * suyas. Sí puede ABRIR el detalle de sus propias tarjetas en modo solo
 * lectura (brief: "el empleado no puede revisar el detalle de las
 * tarjetas... es importante que lo pueda ver", sobre todo adjuntos) — ver
 * `App\Livewire\Tablero\TarjetaModal::$puedeEditar`.
 */
#[Layout('layouts.app')]
class Index extends Component
{
    public User $boardOwner;

    /**
     * Buscador por título de tarjeta.
     */
    #[Url(as: 'q', except: '')]
    public string $search = '';

    public ?string $flashMessage = null;

    /**
     * Gestión de columnas — admin-only (ver docblock de la clase).
     */
    public bool $showColumnaForm = false;

    public string $nuevaColumnaNombre = '';

    public string $nuevaColumnaColor = 'amber';

    public string $nuevaColumnaHex = '';

    /**
     * Ajustes de una columna existente (renombrar/color/de cierre/eliminar)
     * — modal centrado en vez de un dropdown anclado al botón ⚙: un
     * dropdown `position: absolute` dentro de la fila de columnas queda
     * recortado por el `overflow-x-auto` del contenedor horizontal (el eje Y
     * también queda clippeado en cuanto el eje X deja de ser `visible`), así
     * que el botón "Eliminar columna" al final del panel podía quedar fuera
     * del área visible/clicable. Un modal no tiene ese problema.
     */
    public bool $showColumnaAjustesModal = false;

    public ?int $ajustandoColumnaId = null;

    public bool $showCardModal = false;

    public ?int $editingCardId = null;

    public ?int $preselectedBoardColumnId = null;

    public int $cardModalNonce = 0;

    public ?int $deletingCardId = null;

    public bool $showDeleteCardModal = false;

    public function mount(?User $user = null): void
    {
        $viewer = auth()->user();
        $target = $user ?? $viewer;

        if ($target->id !== $viewer->id && $viewer->role !== 'admin') {
            abort(403, 'No tienes permiso para ver el tablero de otro usuario.');
        }

        $this->boardOwner = $target;
    }

    /**
     * @return Collection<int, User>
     */
    public function usuariosDisponibles(): Collection
    {
        return User::where('is_bot', false)->orderBy('name')->get(['id', 'name']);
    }

    /**
     * Todas las columnas ACTIVAS del tablero (brief: mockup del menú "..."
     * de una lista — "Archivar" las oculta de aquí sin tocar sus tarjetas,
     * ver `archivarColumna()`), con las tarjetas asignadas al dueño de este
     * tablero (no archivadas) — ver `App\Livewire\Archivo\Index` para dónde
     * sí se listan las tarjetas archivadas.
     *
     * @return Collection<int, BoardColumn>
     */
    public function boardColumnas(): Collection
    {
        return BoardColumn::whereNull('archived_at')->orderBy('position')->with(['cards' => function ($query) {
            $query->whereNull('archived_at')
                ->whereHas('assignedUsers', fn ($q) => $q->where('users.id', $this->boardOwner->id))
                ->with(['client', 'assignedUsers', 'labels', 'attachments', 'tasks']);

            if ($this->search !== '') {
                $query->where('title', 'like', '%'.$this->search.'%');
            }
        }])->get();
    }

    public function crearColumna(): void
    {
        abort_if(auth()->user()->role !== 'admin', 403);

        $this->validate([
            'nuevaColumnaNombre' => ['required', 'string', 'max:100'],
            'nuevaColumnaColor' => ['required', Rule::in(array_keys(BoardColumn::colorOptions()))],
            'nuevaColumnaHex' => ['nullable', 'regex:/^#[0-9a-fA-F]{6}$/'],
        ], [
            'nuevaColumnaNombre.required' => 'Escribe el nombre de la columna.',
            'nuevaColumnaHex.regex' => 'El color libre debe ser un hex válido.',
        ]);

        $siguientePosicion = ((int) BoardColumn::max('position')) + 1;

        BoardColumn::create([
            'name' => $this->nuevaColumnaNombre,
            'position' => $siguientePosicion,
            'color' => $this->nuevaColumnaColor,
            'hex_color' => $this->nuevaColumnaHex !== '' ? $this->nuevaColumnaHex : null,
        ]);

        $this->nuevaColumnaNombre = '';
        $this->nuevaColumnaHex = '';
        $this->showColumnaForm = false;
    }

    public function abrirAjustesColumna(int $boardColumnId): void
    {
        abort_if(auth()->user()->role !== 'admin', 403);

        $this->ajustandoColumnaId = $boardColumnId;
        $this->showColumnaAjustesModal = true;
    }

    public function cerrarAjustesColumna(): void
    {
        $this->showColumnaAjustesModal = false;
        $this->ajustandoColumnaId = null;
    }

    public function renombrarColumna(int $boardColumnId, string $nuevoNombre): void
    {
        abort_if(auth()->user()->role !== 'admin', 403);

        $nuevoNombre = trim($nuevoNombre);

        if ($nuevoNombre === '') {
            return;
        }

        BoardColumn::whereKey($boardColumnId)->update(['name' => $nuevoNombre]);
    }

    /**
     * Elegir un swatch de la paleta curada limpia cualquier color libre
     * previo (`hex_color`) — la paleta siempre manda cuando se usa
     * explícitamente.
     */
    public function cambiarColorColumna(int $boardColumnId, string $color): void
    {
        abort_if(auth()->user()->role !== 'admin', 403);

        if (! array_key_exists($color, BoardColumn::colorOptions())) {
            return;
        }

        BoardColumn::whereKey($boardColumnId)->update(['color' => $color, 'hex_color' => null]);
    }

    public function cambiarColorHexColumna(int $boardColumnId, string $hex): void
    {
        abort_if(auth()->user()->role !== 'admin', 403);

        if (! preg_match('/^#[0-9a-fA-F]{6}$/', $hex)) {
            return;
        }

        BoardColumn::whereKey($boardColumnId)->update(['hex_color' => $hex]);
    }

    /**
     * Elimina una columna: sus tarjetas se eliminan (soft delete) con ella,
     * no quedan huérfanas sin columna. No se permite dejar el tablero sin
     * ninguna columna activa.
     */
    public function eliminarColumna(int $boardColumnId): void
    {
        abort_if(auth()->user()->role !== 'admin', 403);

        if (BoardColumn::whereNull('archived_at')->count() <= 1) {
            $this->flashMessage = 'Debe quedar al menos una columna en el tablero.';

            return;
        }

        $columna = BoardColumn::find($boardColumnId);

        if (! $columna) {
            return;
        }

        $columna->cards()->get()->each->delete();
        $columna->delete();

        $this->showColumnaAjustesModal = false;
        $this->ajustandoColumnaId = null;
    }

    /**
     * "Duplicar lista" del menú "..." de una columna (brief: mockup) — copia
     * la estructura (nombre + color), a propósito SIN copiar sus tarjetas
     * (duplicar contenido de tarjetas asignadas a otro empleado no tiene un
     * dueño claro). Queda justo después de la original.
     */
    public function duplicarColumna(int $boardColumnId): void
    {
        abort_if(auth()->user()->role !== 'admin', 403);

        $columna = BoardColumn::find($boardColumnId);

        if (! $columna) {
            return;
        }

        BoardColumn::where('position', '>', $columna->position)->increment('position');

        BoardColumn::create([
            'name' => $columna->name.' (copia)',
            'position' => $columna->position + 1,
            'color' => $columna->color,
            'hex_color' => $columna->hex_color,
        ]);

        $this->showColumnaAjustesModal = false;
        $this->ajustandoColumnaId = null;
    }

    /**
     * "Archivar" del menú "..." de una columna (brief: mockup) — alternativa
     * más segura que "Eliminar": solo oculta la columna del tablero, sus
     * tarjetas quedan intactas (a diferencia de `eliminarColumna()`, que sí
     * las borra). No se permite dejar el tablero sin ninguna columna activa.
     */
    public function archivarColumna(int $boardColumnId): void
    {
        abort_if(auth()->user()->role !== 'admin', 403);

        if (BoardColumn::whereNull('archived_at')->count() <= 1) {
            $this->flashMessage = 'Debe quedar al menos una columna en el tablero.';

            return;
        }

        BoardColumn::whereKey($boardColumnId)->update(['archived_at' => now()]);

        $this->showColumnaAjustesModal = false;
        $this->ajustandoColumnaId = null;
    }

    /**
     * Arrastrar una tarjeta entre columnas (o reordenarla dentro de la
     * misma) — cualquier usuario puede mover SUS propias tarjetas asignadas
     * (no requiere ser admin).
     *
     * `$newIndex` es la posición visual exacta donde SortableJS soltó la
     * tarjeta (`evt.newIndex`, ver x-init de la columna en el blade) — brief:
     * "las tarjetas no deben seguir un orden [fijo]... si el usuario desea
     * ponerlas arriba o abajo de otras, debe tener total libertad, siempre
     * pone debajo la tarjeta". Antes este método solo actualizaba
     * `board_column_id`, nunca `Card::position` (la columna real por la que
     * ordena `BoardColumn::cards()`), así que cualquier drop terminaba
     * cayendo donde fuera que la posición vieja (siempre 0 por defecto, ver
     * `TarjetaModal::mount()`) empatara en el ORDER BY — de ahí que pareciera
     * "siempre al fondo". Ahora se reindexan TODAS las tarjetas de la
     * columna destino (0, 1, 2...) insertando esta tarjeta exactamente en
     * `$newIndex`, dentro de una transacción para que la re-numeración
     * completa sea atómica.
     */
    public function moverTarjeta(int $cardId, int $boardColumnId, int $newIndex = 0): void
    {
        $card = $this->boardOwner->assignedCards()->find($cardId);
        $boardColumn = BoardColumn::find($boardColumnId);

        if (! $card || ! $boardColumn) {
            return;
        }

        DB::transaction(function () use ($card, $boardColumn, $newIndex) {
            $hermanas = Card::where('board_column_id', $boardColumn->id)
                ->where('id', '!=', $card->id)
                ->orderBy('position')
                ->pluck('id')
                ->all();

            $newIndex = max(0, min($newIndex, count($hermanas)));
            array_splice($hermanas, $newIndex, 0, [$card->id]);

            foreach ($hermanas as $position => $id) {
                Card::whereKey($id)->update(['position' => $position]);
            }

            // refresh() ANTES de tocar los otros campos: recoge el
            // `position` recién asignado en el loop de arriba (si se
            // llamara después, pisaría en memoria los cambios de abajo con
            // los valores viejos que trae la fila en la base de datos).
            $card->refresh();
            $card->board_column_id = $boardColumn->id;
            $card->completed_at = $boardColumn->is_closing_column ? now() : null;
            $card->save();
        });
    }

    public function crearTarjeta(int $boardColumnId): void
    {
        abort_if(auth()->user()->role !== 'admin', 403);

        $this->editingCardId = null;
        $this->preselectedBoardColumnId = $boardColumnId;
        $this->cardModalNonce++;
        $this->showCardModal = true;
    }

    /**
     * Abre el modal de una tarjeta — admin en modo edición completa, un
     * empleado en modo solo lectura (brief: "el empleado no puede revisar
     * el detalle de las tarjetas... es importante que lo pueda ver", sobre
     * todo para revisar adjuntos). `App\Livewire\Tablero\TarjetaModal`
     * decide qué se puede tocar según `$puedeEditar`; aquí solo se valida
     * que un no-admin únicamente abra tarjetas de SU propio tablero (mismo
     * criterio que `moverTarjeta()`/`archivarTarjeta()`).
     */
    public function editarTarjeta(int $cardId): void
    {
        if (auth()->user()->role !== 'admin') {
            abort_if(! $this->boardOwner->assignedCards()->whereKey($cardId)->exists(), 403);
        }

        $this->editingCardId = $cardId;
        $this->preselectedBoardColumnId = null;
        $this->cardModalNonce++;
        $this->showCardModal = true;
    }

    #[On('card-guardada')]
    public function onCardGuardada(): void
    {
        $this->showCardModal = false;
        $this->editingCardId = null;
        $this->flashMessage = 'Tarjeta guardada correctamente.';
    }

    #[On('cerrar-modal-card-suelta')]
    public function cerrarModalCard(): void
    {
        $this->showCardModal = false;
    }

    /**
     * "Archivar tarjeta" del menú "..." dentro del propio modal de edición
     * (brief: mockup de detalle de tarjeta) — cierra el modal de edición y
     * reutiliza `archivarTarjeta()`, la misma acción que el ícono de archivo
     * en la cara de la tarjeta.
     */
    #[On('archivar-tarjeta-solicitada')]
    public function onArchivarTarjetaSolicitada(int $cardId): void
    {
        $this->showCardModal = false;
        $this->editingCardId = null;
        $this->archivarTarjeta($cardId);
    }

    /**
     * "Eliminar tarjeta" del menú "..." dentro del modal de edición — cierra
     * el modal de edición y abre el modal de confirmación de eliminación ya
     * existente (mismo flujo que el ícono de papelera en la cara de la
     * tarjeta).
     */
    #[On('eliminar-tarjeta-solicitada')]
    public function onEliminarTarjetaSolicitada(int $cardId): void
    {
        $this->showCardModal = false;
        $this->editingCardId = null;
        $this->confirmarEliminarTarjeta($cardId);
    }

    public function confirmarEliminarTarjeta(int $cardId): void
    {
        abort_if(auth()->user()->role !== 'admin', 403);

        $this->deletingCardId = $cardId;
        $this->showDeleteCardModal = true;
    }

    public function cancelarEliminarTarjeta(): void
    {
        $this->showDeleteCardModal = false;
        $this->deletingCardId = null;
    }

    /**
     * Soft delete real — brief: "debe permitirse eliminar las tarjetas del
     * trello".
     */
    public function eliminarTarjeta(): void
    {
        abort_if(auth()->user()->role !== 'admin', 403);

        Card::find($this->deletingCardId)?->delete();

        $this->showDeleteCardModal = false;
        $this->deletingCardId = null;
        $this->flashMessage = 'Tarjeta eliminada correctamente.';
    }

    /**
     * Botón "Facturable" de una tarjeta (brief: "que al hacer click se
     * agregue a la factura del mes de ese cliente, que no se emita la
     * factura, solo sería agregar ese concepto") — admin-only, mismo
     * criterio que el resto de acciones de Finanzas.
     */
    public function marcarFacturable(int $cardId): void
    {
        abort_if(auth()->user()->role !== 'admin', 403);

        $card = Card::find($cardId);

        if (! $card || ! $card->client) {
            return;
        }

        $invoice = Invoice::borradorDelMes($card->client);
        $invoice->items()->create([
            'description' => $card->title,
            'quantity' => 1,
            'unit_price' => 0,
        ]);

        $this->flashMessage = "Agregado a la factura borrador de {$invoice->client_name} de este mes.";
    }

    /**
     * Archiva una tarjeta ya completada (brief: "al momento de archivar una
     * tarea ya hecha aparezca dentro del archivo") — solo aplica a tarjetas
     * con `completed_at` ya marcado; una tarea a medias no se puede
     * archivar. Cualquier usuario puede archivar SUS propias tarjetas
     * (self-service, no requiere admin). Reversible desde
     * `App\Livewire\Archivo\Index::desarchivar()`, a diferencia de eliminar.
     */
    public function archivarTarjeta(int $cardId): void
    {
        $card = $this->boardOwner->assignedCards()->find($cardId);

        if ($card && $card->completed_at) {
            $card->update(['archived_at' => now()]);
        }

        $this->flashMessage = 'Tarjeta archivada correctamente.';
    }

    public function render()
    {
        $esAdmin = auth()->user()->role === 'admin';

        return view('livewire.tablero.index', [
            'usuarios' => $esAdmin ? $this->usuariosDisponibles() : null,
            'boardColumnas' => $this->boardColumnas(),
            'esAdmin' => $esAdmin,
        ]);
    }
}
