<?php

namespace App\Livewire\Tablero;

use App\Models\BoardColumn;
use App\Models\Card;
use App\Models\CardActivityLog;
use App\Models\CardAttachment;
use App\Models\CardTask;
use App\Models\Client;
use App\Models\Label;
use App\Models\Service;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Validate;
use Livewire\Component;
use Livewire\WithFileUploads;

/**
 * Crear/editar una tarjeta del tablero (brief: "las tarjetas son tareas
 * asignadas que se deben crear desde mi tablero como administrador") —
 * admin-only, `App\Livewire\Tablero\Index` ya gatea `crearTarjeta()`/
 * `editarTarjeta()`, pero se re-valida aquí también (una llamada directa a
 * este componente sin pasar por esos métodos no debe colarse).
 *
 * Tiene adjuntos, historial de actividad y checklist de "Tareas" (mismo
 * patrón que `App\Livewire\Proyectos\Ficha` para proyectos, ver
 * `App\Models\CardAttachment`/`CardActivityLog`/`CardTask`) — solo visibles
 * al editar una tarjeta ya existente (`$cardId` no null), porque todos
 * dependen de que la tarjeta ya tenga un id real. Sin hitos: eso sigue
 * siendo exclusivo de la gestión formal de proyectos.
 *
 * `service` es un string suelto (slug del catálogo `App\Models\Service`, sin
 * foreign key) — mismo criterio que `App\Livewire\Proyectos\ProyectoModal`
 * (crearServicio() aquí es una copia deliberada de ese patrón).
 * `orderDate`/`deliveryDate` separan "cuándo se pidió" de "para cuándo debe
 * estar lista" (brief: mockup de detalle de tarjeta).
 */
class TarjetaModal extends Component
{
    use WithFileUploads;

    public ?int $cardId = null;

    public ?int $boardColumnId = null;

    public string $title = '';

    public string $description = '';

    /**
     * Modo edición de la descripción — ver docblock de `mount()`.
     */
    public bool $editandoDescripcion = false;

    public string $orderDate = '';

    public string $deliveryDate = '';

    public string $clienteId = '';

    public string $service = '';

    public bool $mostrarFormNuevoServicio = false;

    public string $nuevoServicioNombre = '';

    /** @var array<int, int> */
    public array $selectedUserIds = [];

    /** @var array<int, int> */
    public array $selectedLabelIds = [];

    /**
     * Crear/editar/eliminar etiquetas — antes solo se podían SELECCIONAR
     * etiquetas ya existentes (creadas desde la Ficha de un proyecto), sin
     * ninguna forma de gestionarlas desde una tarjeta. `editingLabelId` null
     * = el form crea una etiqueta nueva; con valor = edita esa etiqueta
     * existente (afecta a TODAS las tarjetas/proyectos que ya la usan, no
     * solo a esta).
     */
    public bool $mostrarFormEtiqueta = false;

    public ?int $editingLabelId = null;

    public string $etiquetaNombre = '';

    public string $etiquetaColor = '';

    public string $etiquetaHex = '';

    public string $nuevaTareaDescripcion = '';

    #[Validate('nullable|file|max:10240')] // 10MB
    public $nuevoArchivo = null;

    public ?string $flashMessage = null;

    public function mount(?int $cardId = null, ?int $boardColumnId = null, bool $abrirEtiquetas = false, ?int $boardOwnerId = null): void
    {
        abort_if(auth()->user()->role !== 'admin', 403);

        $this->cardId = $cardId;
        $this->boardColumnId = $boardColumnId;
        $this->etiquetaColor = array_key_first(Label::colorOptions());
        $this->mostrarFormEtiqueta = $abrirEtiquetas;

        if ($cardId) {
            $card = Card::with(['assignedUsers', 'labels'])->findOrFail($cardId);
            $this->boardColumnId = $card->board_column_id;
            $this->title = $card->title;
            $this->description = (string) $card->description;
            $this->orderDate = $card->order_date?->format('Y-m-d') ?? '';
            $this->deliveryDate = $card->delivery_date?->format('Y-m-d') ?? '';
            $this->clienteId = $card->client_id ? (string) $card->client_id : '';
            $this->service = (string) $card->service;
            $this->selectedUserIds = $card->assignedUsers->pluck('id')->all();
            $this->selectedLabelIds = $card->labels->pluck('id')->all();
        } elseif ($boardOwnerId) {
            // Tarjeta nueva creada desde el tablero de un empleado (brief:
            // "Añadir tarjeta" en el pie de columna) — el tablero solo
            // muestra tarjetas asignadas al dueño del tablero
            // (`Index::boardColumnas()` filtra por `assignedUsers`), así que
            // sin esto la tarjeta se crea pero desaparece de la vista al
            // guardar (no tiene a nadie asignado todavía).
            $this->selectedUserIds = [$boardOwnerId];
        }

        // Brief: mockup de detalle de tarjeta — "Descripción" se muestra en
        // modo lectura (con "Ver más"/botón "Editar") cuando ya tiene
        // contenido; una tarjeta nueva o sin descripción arranca
        // directamente en modo edición porque no hay nada que "ver" todavía.
        $this->editandoDescripcion = $this->description === '';
    }

    /**
     * @return Collection<int, BoardColumn>
     */
    public function columnasDisponibles(): Collection
    {
        return BoardColumn::orderBy('position')->get();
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
    public function serviciosDisponibles(): array
    {
        return Service::labels();
    }

    /**
     * @return Collection<int, User>
     */
    public function usuariosDisponibles(): Collection
    {
        return User::where('is_bot', false)->orderBy('name')->get(['id', 'name']);
    }

    /**
     * @return Collection<int, Label>
     */
    public function etiquetasDisponibles(): Collection
    {
        return Label::orderBy('name')->get();
    }

    /**
     * @return Collection<int, CardAttachment>
     */
    public function attachments(): Collection
    {
        return $this->cardId
            ? CardAttachment::where('card_id', $this->cardId)->latest()->get()
            : collect();
    }

    /**
     * @return Collection<int, CardActivityLog>
     */
    public function historial(): Collection
    {
        return $this->cardId
            ? CardActivityLog::where('card_id', $this->cardId)->with('user')->latest()->get()
            : collect();
    }

    /**
     * @return Collection<int, CardTask>
     */
    public function tareas(): Collection
    {
        return $this->cardId
            ? CardTask::where('card_id', $this->cardId)->orderBy('position')->get()
            : collect();
    }

    /**
     * Porcentaje 0-100 de tareas hechas — mismo cálculo que
     * `App\Models\Card::progresoTareas()`, aquí sobre la colección ya
     * cargada por `tareas()` para no repetir la consulta.
     */
    public function progresoTareas(): int
    {
        $tareas = $this->tareas();
        $total = $tareas->count();

        if ($total === 0) {
            return 0;
        }

        return (int) round(($tareas->where('is_done', true)->count() / $total) * 100);
    }

    /**
     * @return array<string, mixed>
     */
    protected function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:255'],
            'boardColumnId' => ['required', 'exists:board_columns,id'],
            'description' => ['nullable', 'string', 'max:2000'],
            'orderDate' => ['nullable', 'date'],
            'deliveryDate' => ['nullable', 'date', 'after_or_equal:orderDate'],
            'clienteId' => ['nullable', 'exists:clients,id'],
            'service' => ['nullable', Rule::in(array_keys($this->serviciosDisponibles()))],
            'selectedUserIds' => ['array'],
            'selectedUserIds.*' => ['exists:users,id'],
            'selectedLabelIds' => ['array', 'max:3'],
            'selectedLabelIds.*' => ['exists:labels,id'],
        ];
    }

    /**
     * @return array<string, string>
     */
    protected function messages(): array
    {
        return [
            'title.required' => 'Escribe un título para la tarjeta.',
            'boardColumnId.required' => 'Elige una columna.',
            'deliveryDate.after_or_equal' => 'La fecha de entrega no puede ser anterior a la de pedido.',
            'selectedLabelIds.max' => 'Una tarjeta admite máximo 3 etiquetas.',
        ];
    }

    /**
     * Crea un servicio nuevo desde este mismo form (mismo patrón que
     * `App\Livewire\Proyectos\ProyectoModal::crearServicio()`) y lo deja
     * seleccionado de inmediato.
     */
    public function toggleFormNuevoServicio(): void
    {
        $this->mostrarFormNuevoServicio = ! $this->mostrarFormNuevoServicio;
        $this->nuevoServicioNombre = '';
    }

    public function toggleEditarDescripcion(): void
    {
        $this->editandoDescripcion = ! $this->editandoDescripcion;
    }

    public function crearServicio(): void
    {
        abort_if(auth()->user()->role !== 'admin', 403);

        $this->validate([
            'nuevoServicioNombre' => ['required', 'string', 'max:255'],
        ], [
            'nuevoServicioNombre.required' => 'Escribe el nombre del nuevo servicio.',
        ]);

        $servicio = Service::crearDesdeNombre($this->nuevoServicioNombre);

        $this->service = $servicio->slug;
        $this->nuevoServicioNombre = '';
        $this->mostrarFormNuevoServicio = false;
    }

    /**
     * Abre el form en modo "crear etiqueta nueva".
     */
    public function toggleFormEtiqueta(): void
    {
        if ($this->mostrarFormEtiqueta) {
            $this->mostrarFormEtiqueta = false;

            return;
        }

        $this->editingLabelId = null;
        $this->etiquetaNombre = '';
        $this->etiquetaHex = '';
        $this->etiquetaColor = array_key_first(Label::colorOptions());
        $this->mostrarFormEtiqueta = true;
    }

    /**
     * Abre el form pre-cargado con los datos de una etiqueta existente.
     */
    public function editarEtiqueta(int $labelId): void
    {
        $label = Label::findOrFail($labelId);

        $this->editingLabelId = $label->id;
        $this->etiquetaNombre = $label->name;
        $this->etiquetaColor = $label->hex_color ? array_key_first(Label::colorOptions()) : $label->color_classes;
        $this->etiquetaHex = (string) $label->hex_color;
        $this->mostrarFormEtiqueta = true;
    }

    /**
     * @return array<string, mixed>
     */
    protected function etiquetaRules(): array
    {
        return [
            'etiquetaNombre' => ['required', 'string', 'max:50'],
            'etiquetaHex' => ['nullable', 'regex:/^#[0-9a-fA-F]{6}$/'],
        ];
    }

    public function guardarEtiqueta(): void
    {
        abort_if(auth()->user()->role !== 'admin', 403);

        $this->validate($this->etiquetaRules(), [
            'etiquetaNombre.required' => 'Escribe el nombre de la etiqueta.',
            'etiquetaHex.regex' => 'El color libre debe ser un hex válido.',
        ]);

        if ($this->editingLabelId === null && count($this->selectedLabelIds) >= 3) {
            $this->flashMessage = 'Una tarjeta admite máximo 3 etiquetas.';

            return;
        }

        $wasCreated = $this->editingLabelId === null;

        $label = Label::updateOrCreate(
            ['id' => $this->editingLabelId],
            [
                'name' => $this->etiquetaNombre,
                'color_classes' => $this->etiquetaColor,
                'hex_color' => $this->etiquetaHex !== '' ? $this->etiquetaHex : null,
            ]
        );

        if ($wasCreated) {
            $this->selectedLabelIds[] = $label->id;
        }

        if ($this->cardId) {
            Card::find($this->cardId)?->registrarActividad(
                $wasCreated ? "Creó y agregó la etiqueta \"{$label->name}\"." : "Editó la etiqueta \"{$label->name}\"."
            );
        }

        $this->mostrarFormEtiqueta = false;
        $this->editingLabelId = null;
        $this->etiquetaNombre = '';
        $this->etiquetaHex = '';
    }

    /**
     * Elimina la etiqueta por completo (no solo de esta tarjeta) — afecta a
     * cualquier tarjeta/proyecto que ya la use, mismo criterio que borrar
     * una columna: es un recurso compartido, no algo exclusivo de esta
     * tarjeta.
     */
    public function eliminarEtiqueta(int $labelId): void
    {
        abort_if(auth()->user()->role !== 'admin', 403);

        $label = Label::find($labelId);

        if (! $label) {
            return;
        }

        $nombre = $label->name;
        $label->delete();

        $this->selectedLabelIds = array_values(array_diff($this->selectedLabelIds, [$labelId]));

        if ($this->editingLabelId === $labelId) {
            $this->mostrarFormEtiqueta = false;
            $this->editingLabelId = null;
        }

        if ($this->cardId) {
            Card::find($this->cardId)?->registrarActividad("Eliminó la etiqueta \"{$nombre}\".");
        }
    }

    /**
     * Agrega un ítem al checklist "Tareas" — solo disponible al editar una
     * tarjeta ya existente (necesita un `card_id` real).
     */
    public function agregarTarea(): void
    {
        abort_if(auth()->user()->role !== 'admin', 403);

        $this->validate([
            'nuevaTareaDescripcion' => ['required', 'string', 'max:255'],
        ], [
            'nuevaTareaDescripcion.required' => 'Escribe la tarea.',
        ]);

        if (! $this->cardId) {
            return;
        }

        $siguientePosicion = ((int) CardTask::where('card_id', $this->cardId)->max('position')) + 1;

        CardTask::create([
            'card_id' => $this->cardId,
            'description' => $this->nuevaTareaDescripcion,
            'position' => $siguientePosicion,
        ]);

        $this->nuevaTareaDescripcion = '';
    }

    public function toggleTarea(int $taskId): void
    {
        abort_if(auth()->user()->role !== 'admin', 403);

        $tarea = CardTask::where('card_id', $this->cardId)->find($taskId);

        if (! $tarea) {
            return;
        }

        $tarea->update(['is_done' => ! $tarea->is_done]);
    }

    public function eliminarTarea(int $taskId): void
    {
        abort_if(auth()->user()->role !== 'admin', 403);

        CardTask::where('card_id', $this->cardId)->where('id', $taskId)->delete();
    }

    public function subirArchivo(): void
    {
        abort_if(auth()->user()->role !== 'admin', 403);

        $this->validate(['nuevoArchivo' => ['nullable', 'file', 'max:10240']]);

        if (! $this->nuevoArchivo || ! $this->cardId) {
            return;
        }

        $card = Card::findOrFail($this->cardId);
        $path = $this->nuevoArchivo->store("card-attachments/{$card->id}", 'local');

        CardAttachment::create([
            'card_id' => $card->id,
            'user_id' => auth()->id(),
            'original_name' => $this->nuevoArchivo->getClientOriginalName(),
            'path' => $path,
            'mime_type' => $this->nuevoArchivo->getMimeType(),
            'size' => $this->nuevoArchivo->getSize(),
        ]);

        $card->registrarActividad("Adjuntó el archivo \"{$this->nuevoArchivo->getClientOriginalName()}\".");
        $this->nuevoArchivo = null;
        $this->flashMessage = 'Archivo adjuntado correctamente.';
    }

    public function eliminarArchivo(int $attachmentId): void
    {
        abort_if(auth()->user()->role !== 'admin', 403);

        $attachment = CardAttachment::where('card_id', $this->cardId)->find($attachmentId);

        if (! $attachment) {
            return;
        }

        Storage::disk('local')->delete($attachment->path);
        $nombre = $attachment->original_name;
        $attachment->delete();

        Card::find($this->cardId)?->registrarActividad("Eliminó el archivo \"{$nombre}\".");
    }

    public function guardar(): void
    {
        abort_if(auth()->user()->role !== 'admin', 403);

        $this->validate();

        $wasCreated = $this->cardId === null;

        $card = Card::updateOrCreate(
            ['id' => $this->cardId],
            [
                'board_column_id' => $this->boardColumnId,
                'client_id' => $this->clienteId !== '' ? $this->clienteId : null,
                'service' => $this->service !== '' ? $this->service : null,
                'title' => $this->title,
                'description' => $this->description !== '' ? $this->description : null,
                'order_date' => $this->orderDate !== '' ? $this->orderDate : null,
                'delivery_date' => $this->deliveryDate !== '' ? $this->deliveryDate : null,
            ]
        );

        $card->assignedUsers()->sync($this->selectedUserIds);
        $card->labels()->sync($this->selectedLabelIds);

        if (! $wasCreated) {
            $card->registrarActividad('Actualizó la tarjeta.');
        }

        $this->dispatch('card-guardada');
    }

    public function cerrar(): void
    {
        $this->dispatch('cerrar-modal-card-suelta');
    }

    public function render()
    {
        return view('livewire.tablero.tarjeta-modal', [
            'attachments' => $this->attachments(),
            'historial' => $this->historial(),
            'tareas' => $this->tareas(),
            'progresoTareas' => $this->progresoTareas(),
        ]);
    }
}
