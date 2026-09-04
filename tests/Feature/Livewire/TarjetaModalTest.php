<?php

namespace Tests\Feature\Livewire;

use App\Livewire\Tablero\TarjetaModal;
use App\Models\BoardColumn;
use App\Models\Card;
use App\Models\CardActivityLog;
use App\Models\CardAttachment;
use App\Models\CardTask;
use App\Models\Client;
use App\Models\Label;
use App\Models\Project;
use App\Models\Service;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class TarjetaModalTest extends TestCase
{
    use RefreshDatabase;

    public function test_mount_aborts_with_403_for_a_non_admin(): void
    {
        // Brief: "las tarjetas son tareas asignadas que se deben crear
        // desde mi tablero como administrador" — crear/editar es admin-only.
        $user = User::factory()->create(['role' => 'user']);
        $columna = BoardColumn::factory()->create();

        Livewire::actingAs($user)
            ->test(TarjetaModal::class, ['boardColumnId' => $columna->id])
            ->assertForbidden();
    }

    /**
     * Brief: "el empleado no puede revisar el detalle de las tarjetas...
     * es importante que lo pueda ver" — un no-admin SÍ puede abrir una
     * tarjeta ya existente que tiene asignada, pero en modo solo lectura.
     */
    public function test_mount_allows_a_non_admin_to_view_their_own_card_read_only(): void
    {
        $user = User::factory()->create(['role' => 'user']);
        $columna = BoardColumn::factory()->create();
        $card = Card::factory()->create(['board_column_id' => $columna->id, 'title' => 'Mi tarjeta']);
        $card->assignedUsers()->attach($user->id);

        Livewire::actingAs($user)
            ->test(TarjetaModal::class, ['cardId' => $card->id])
            ->assertOk()
            ->assertSet('puedeEditar', false)
            ->assertSet('title', 'Mi tarjeta');
    }

    /**
     * Un no-admin no puede abrir el detalle de una tarjeta que NO tiene
     * asignada (ni siquiera en modo lectura) — mismo criterio que el resto
     * de acciones del tablero (moverTarjeta/archivarTarjeta), que también
     * filtran por `assignedCards()`.
     */
    public function test_mount_forbids_a_non_admin_from_viewing_a_card_not_assigned_to_them(): void
    {
        $user = User::factory()->create(['role' => 'user']);
        $otro = User::factory()->create(['role' => 'user']);
        $columna = BoardColumn::factory()->create();
        $card = Card::factory()->create(['board_column_id' => $columna->id]);
        $card->assignedUsers()->attach($otro->id);

        Livewire::actingAs($user)
            ->test(TarjetaModal::class, ['cardId' => $card->id])
            ->assertForbidden();
    }

    /**
     * Aunque un no-admin ya puede abrir la tarjeta, guardar/mutar sigue
     * siendo admin-only — la vista solo esconde los controles, el backend
     * también se re-valida (defensa en profundidad).
     */
    public function test_guardar_still_aborts_with_403_for_a_non_admin_viewing_their_own_card(): void
    {
        $user = User::factory()->create(['role' => 'user']);
        $columna = BoardColumn::factory()->create();
        $card = Card::factory()->create(['board_column_id' => $columna->id]);
        $card->assignedUsers()->attach($user->id);

        Livewire::actingAs($user)
            ->test(TarjetaModal::class, ['cardId' => $card->id])
            ->set('title', 'Intento de edición')
            ->call('guardar')
            ->assertForbidden();
    }

    public function test_guardar_creates_a_new_card_with_labels(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $columna = BoardColumn::factory()->create();
        $etiqueta = Label::factory()->create();

        Livewire::actingAs($admin)
            ->test(TarjetaModal::class, ['boardColumnId' => $columna->id])
            ->set('title', 'Preparar propuesta')
            ->set('selectedLabelIds', [$etiqueta->id])
            ->call('guardar');

        $this->assertDatabaseHas('cards', ['title' => 'Preparar propuesta', 'board_column_id' => $columna->id]);
        $card = Card::where('title', 'Preparar propuesta')->firstOrFail();
        $this->assertTrue($card->labels->pluck('id')->contains($etiqueta->id));
    }

    public function test_guardar_can_optionally_link_a_client(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $columna = BoardColumn::factory()->create();
        $cliente = Client::factory()->create();

        Livewire::actingAs($admin)
            ->test(TarjetaModal::class, ['boardColumnId' => $columna->id])
            ->set('title', 'Diseño de logo')
            ->set('clienteId', (string) $cliente->id)
            ->call('guardar');

        $this->assertDatabaseHas('cards', ['title' => 'Diseño de logo', 'client_id' => $cliente->id]);
    }

    public function test_guardar_requires_a_title_and_a_column(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        Livewire::actingAs($admin)
            ->test(TarjetaModal::class)
            ->call('guardar')
            ->assertHasErrors(['title' => 'required', 'boardColumnId' => 'required']);
    }

    public function test_guardar_rejects_more_than_3_labels(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $columna = BoardColumn::factory()->create();
        $etiquetas = Label::factory()->count(4)->create();

        Livewire::actingAs($admin)
            ->test(TarjetaModal::class, ['boardColumnId' => $columna->id])
            ->set('title', 'Tarjeta con muchas etiquetas')
            ->set('selectedLabelIds', $etiquetas->pluck('id')->all())
            ->call('guardar')
            ->assertHasErrors(['selectedLabelIds']);
    }

    public function test_mount_prefills_an_existing_card_for_editing(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $columna = BoardColumn::factory()->create();
        $card = Card::factory()->create(['board_column_id' => $columna->id, 'title' => 'Tarea existente']);

        Livewire::actingAs($admin)
            ->test(TarjetaModal::class, ['cardId' => $card->id])
            ->assertSet('title', 'Tarea existente')
            ->assertSet('boardColumnId', $columna->id);
    }

    public function test_mount_preselects_the_board_owner_for_a_new_card(): void
    {
        // Bug: "Añadir tarjeta" desde el tablero de un empleado guardaba la
        // tarjeta sin nadie asignado, así que desaparecía de la vista al
        // instante (Index::boardColumnas() filtra por assignedUsers). Sin
        // campo de "Responsables" en el form (brief: se asigna desde el
        // perfil de la persona), esto se verifica directo contra la
        // relación en vez de una propiedad del componente.
        $admin = User::factory()->create(['role' => 'admin']);
        $empleado = User::factory()->create();
        $columna = BoardColumn::factory()->create();

        $component = Livewire::actingAs($admin)
            ->test(TarjetaModal::class, ['boardColumnId' => $columna->id, 'boardOwnerId' => $empleado->id]);

        $card = Card::findOrFail($component->get('cardId'));
        $this->assertTrue($card->assignedUsers->pluck('id')->contains($empleado->id));
    }

    public function test_guardar_keeps_a_new_card_assigned_to_the_board_owner_by_default(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $empleado = User::factory()->create();
        $columna = BoardColumn::factory()->create();

        Livewire::actingAs($admin)
            ->test(TarjetaModal::class, ['boardColumnId' => $columna->id, 'boardOwnerId' => $empleado->id])
            ->set('title', 'Tarea nueva')
            ->call('guardar');

        $card = Card::where('title', 'Tarea nueva')->firstOrFail();
        $this->assertTrue($card->assignedUsers->pluck('id')->contains($empleado->id));
    }

    public function test_editar_una_tarjeta_existente_no_toca_sus_asignaciones(): void
    {
        // Sin campo de "Responsables" en el form (brief: "elimina el campo
        // de responsables... se asigna desde el perfil de la persona"):
        // editar/guardar una tarjeta ya existente nunca debe alterar quién
        // tiene asignada esa tarjeta, ni siquiera si `boardOwnerId` llega
        // distinto (ese parámetro solo aplica al CREAR, ver mount()).
        $admin = User::factory()->create(['role' => 'admin']);
        $asignadoOriginal = User::factory()->create();
        $otroEmpleado = User::factory()->create();
        $card = Card::factory()->create();
        $card->assignedUsers()->attach($asignadoOriginal->id);

        Livewire::actingAs($admin)
            ->test(TarjetaModal::class, ['cardId' => $card->id, 'boardOwnerId' => $otroEmpleado->id])
            ->set('title', 'Título actualizado')
            ->call('guardar');

        $asignados = $card->fresh()->assignedUsers->pluck('id');
        $this->assertTrue($asignados->contains($asignadoOriginal->id));
        $this->assertFalse($asignados->contains($otroEmpleado->id));
    }

    public function test_guardar_updates_an_existing_card(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $columna = BoardColumn::factory()->create();
        $card = Card::factory()->create(['board_column_id' => $columna->id, 'title' => 'Título viejo']);

        Livewire::actingAs($admin)
            ->test(TarjetaModal::class, ['cardId' => $card->id])
            ->set('title', 'Título nuevo')
            ->call('guardar');

        $this->assertSame('Título nuevo', $card->fresh()->title);
    }

    public function test_mount_opens_the_label_form_when_abrir_etiquetas_is_true(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $card = Card::factory()->create();

        Livewire::actingAs($admin)
            ->test(TarjetaModal::class, ['cardId' => $card->id, 'abrirEtiquetas' => true])
            ->assertSet('mostrarFormEtiqueta', true);
    }

    public function test_mount_keeps_the_label_form_closed_by_default(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $card = Card::factory()->create();

        Livewire::actingAs($admin)
            ->test(TarjetaModal::class, ['cardId' => $card->id])
            ->assertSet('mostrarFormEtiqueta', false);
    }

    public function test_mount_starts_in_edit_mode_for_a_card_without_a_description(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $card = Card::factory()->create(['description' => null]);

        Livewire::actingAs($admin)
            ->test(TarjetaModal::class, ['cardId' => $card->id])
            ->assertSet('editandoDescripcion', true);
    }

    public function test_mount_starts_in_view_mode_for_a_card_with_a_description(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $card = Card::factory()->create(['description' => 'Detalles del proyecto']);

        Livewire::actingAs($admin)
            ->test(TarjetaModal::class, ['cardId' => $card->id])
            ->assertSet('editandoDescripcion', false);
    }

    public function test_toggle_editar_descripcion_flips_the_flag(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $card = Card::factory()->create(['description' => 'Detalles del proyecto']);

        Livewire::actingAs($admin)
            ->test(TarjetaModal::class, ['cardId' => $card->id])
            ->call('toggleEditarDescripcion')
            ->assertSet('editandoDescripcion', true)
            ->call('toggleEditarDescripcion')
            ->assertSet('editandoDescripcion', false);
    }

    public function test_guardar_etiqueta_creates_a_new_label_and_selects_it(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $columna = BoardColumn::factory()->create();

        $component = Livewire::actingAs($admin)
            ->test(TarjetaModal::class, ['boardColumnId' => $columna->id])
            ->set('etiquetaNombre', 'Urgente')
            ->call('guardarEtiqueta');

        $label = Label::where('name', 'Urgente')->firstOrFail();
        $component->assertSet('selectedLabelIds', [$label->id]);
    }

    public function test_guardar_etiqueta_can_use_a_free_hex_color(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        Livewire::actingAs($admin)
            ->test(TarjetaModal::class)
            ->set('etiquetaNombre', 'Prioridad')
            ->set('etiquetaHex', '#ff5733')
            ->call('guardarEtiqueta');

        $label = Label::where('name', 'Prioridad')->firstOrFail();
        $this->assertSame('#ff5733', $label->hex_color);
    }

    public function test_guardar_etiqueta_refuses_a_4th_label_when_creating(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $etiquetas = Label::factory()->count(3)->create();

        Livewire::actingAs($admin)
            ->test(TarjetaModal::class)
            ->set('selectedLabelIds', $etiquetas->pluck('id')->all())
            ->set('etiquetaNombre', 'Cuarta')
            ->call('guardarEtiqueta');

        $this->assertDatabaseMissing('labels', ['name' => 'Cuarta']);
    }

    public function test_editar_etiqueta_prefills_the_form(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $etiqueta = Label::factory()->create(['name' => 'Vieja', 'hex_color' => '#123456']);

        Livewire::actingAs($admin)
            ->test(TarjetaModal::class)
            ->call('editarEtiqueta', $etiqueta->id)
            ->assertSet('editingLabelId', $etiqueta->id)
            ->assertSet('etiquetaNombre', 'Vieja')
            ->assertSet('etiquetaHex', '#123456')
            ->assertSet('mostrarFormEtiqueta', true);
    }

    public function test_guardar_etiqueta_updates_an_existing_label_in_place(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $etiqueta = Label::factory()->create(['name' => 'Vieja']);

        Livewire::actingAs($admin)
            ->test(TarjetaModal::class)
            ->call('editarEtiqueta', $etiqueta->id)
            ->set('etiquetaNombre', 'Nueva')
            ->call('guardarEtiqueta');

        $this->assertSame('Nueva', $etiqueta->fresh()->name);
        $this->assertSame(1, Label::count());
    }

    public function test_eliminar_etiqueta_deletes_it_and_unselects_it(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $etiqueta = Label::factory()->create();

        Livewire::actingAs($admin)
            ->test(TarjetaModal::class)
            ->set('selectedLabelIds', [$etiqueta->id])
            ->call('eliminarEtiqueta', $etiqueta->id)
            ->assertSet('selectedLabelIds', []);

        $this->assertDatabaseMissing('labels', ['id' => $etiqueta->id]);
    }

    public function test_eliminar_etiqueta_also_detaches_it_from_a_project(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $etiqueta = Label::factory()->create();
        $project = Project::factory()->create();
        $project->labels()->attach($etiqueta->id);

        Livewire::actingAs($admin)
            ->test(TarjetaModal::class)
            ->call('eliminarEtiqueta', $etiqueta->id);

        $this->assertDatabaseMissing('label_project', ['label_id' => $etiqueta->id]);
    }

    public function test_guardar_registers_activity_when_updating_an_existing_card(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $columna = BoardColumn::factory()->create();
        $card = Card::factory()->create(['board_column_id' => $columna->id, 'title' => 'Título viejo']);

        Livewire::actingAs($admin)
            ->test(TarjetaModal::class, ['cardId' => $card->id])
            ->set('title', 'Título nuevo')
            ->call('guardar');

        $this->assertDatabaseHas('card_activity_logs', [
            'card_id' => $card->id,
            'description' => 'Actualizó la tarjeta.',
        ]);
    }

    public function test_guardar_does_not_register_activity_when_creating_a_new_card(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $columna = BoardColumn::factory()->create();

        Livewire::actingAs($admin)
            ->test(TarjetaModal::class, ['boardColumnId' => $columna->id])
            ->set('title', 'Tarjeta nueva')
            ->call('guardar');

        $this->assertSame(0, CardActivityLog::count());
    }

    public function test_subir_archivo_stores_it_and_creates_an_attachment(): void
    {
        Storage::fake('local');

        $admin = User::factory()->create(['role' => 'admin']);
        $columna = BoardColumn::factory()->create();
        $card = Card::factory()->create(['board_column_id' => $columna->id]);
        $file = UploadedFile::fake()->create('documento.pdf', 100);

        Livewire::actingAs($admin)
            ->test(TarjetaModal::class, ['cardId' => $card->id])
            ->set('nuevoArchivo', $file)
            ->call('subirArchivo');

        $attachment = CardAttachment::where('card_id', $card->id)->firstOrFail();
        $this->assertSame('documento.pdf', $attachment->original_name);
        Storage::disk('local')->assertExists($attachment->path);
        $this->assertDatabaseHas('card_activity_logs', [
            'card_id' => $card->id,
            'description' => 'Adjuntó el archivo "documento.pdf".',
        ]);
    }

    public function test_eliminar_archivo_removes_it_from_disk_and_db(): void
    {
        Storage::fake('local');

        $admin = User::factory()->create(['role' => 'admin']);
        $columna = BoardColumn::factory()->create();
        $card = Card::factory()->create(['board_column_id' => $columna->id]);
        $path = 'card-attachments/'.$card->id.'/archivo.pdf';
        Storage::disk('local')->put($path, 'contenido');
        $attachment = CardAttachment::factory()->create(['card_id' => $card->id, 'path' => $path]);

        Livewire::actingAs($admin)
            ->test(TarjetaModal::class, ['cardId' => $card->id])
            ->call('eliminarArchivo', $attachment->id);

        $this->assertDatabaseMissing('card_attachments', ['id' => $attachment->id]);
        Storage::disk('local')->assertMissing($path);
    }

    public function test_guardar_saves_service_and_split_dates(): void
    {
        // 'branding' ya viene sembrado por la migración create_services_table
        // (ver su docblock) — no hace falta crearlo aquí.
        $admin = User::factory()->create(['role' => 'admin']);
        $columna = BoardColumn::factory()->create();

        Livewire::actingAs($admin)
            ->test(TarjetaModal::class, ['boardColumnId' => $columna->id])
            ->set('title', 'Video promocional')
            ->set('service', 'branding')
            ->set('orderDate', '2026-08-01')
            ->set('deliveryDate', '2026-08-10')
            ->call('guardar');

        $this->assertDatabaseHas('cards', [
            'title' => 'Video promocional',
            'service' => 'branding',
            'order_date' => '2026-08-01 00:00:00',
            'delivery_date' => '2026-08-10 00:00:00',
        ]);
    }

    public function test_guardar_rejects_a_delivery_date_before_the_order_date(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $columna = BoardColumn::factory()->create();

        Livewire::actingAs($admin)
            ->test(TarjetaModal::class, ['boardColumnId' => $columna->id])
            ->set('title', 'Tarea')
            ->set('orderDate', '2026-08-10')
            ->set('deliveryDate', '2026-08-01')
            ->call('guardar')
            ->assertHasErrors(['deliveryDate']);
    }

    public function test_crear_servicio_creates_it_and_selects_it(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $component = Livewire::actingAs($admin)
            ->test(TarjetaModal::class)
            ->set('nuevoServicioNombre', 'Motion graphics')
            ->call('crearServicio');

        $servicio = Service::where('name', 'Motion graphics')->firstOrFail();
        $component->assertSet('service', $servicio->slug);
    }

    public function test_agregar_tarea_adds_a_checklist_item(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $columna = BoardColumn::factory()->create();
        $card = Card::factory()->create(['board_column_id' => $columna->id]);

        Livewire::actingAs($admin)
            ->test(TarjetaModal::class, ['cardId' => $card->id])
            ->set('nuevaTareaDescripcion', 'Revisar con el cliente')
            ->call('agregarTarea');

        $this->assertDatabaseHas('card_tasks', [
            'card_id' => $card->id,
            'description' => 'Revisar con el cliente',
            'is_done' => false,
        ]);
    }

    public function test_toggle_tarea_flips_is_done(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $columna = BoardColumn::factory()->create();
        $card = Card::factory()->create(['board_column_id' => $columna->id]);
        $tarea = CardTask::factory()->create(['card_id' => $card->id, 'is_done' => false]);

        Livewire::actingAs($admin)
            ->test(TarjetaModal::class, ['cardId' => $card->id])
            ->call('toggleTarea', $tarea->id);

        $this->assertTrue($tarea->fresh()->is_done);
    }

    public function test_eliminar_tarea_removes_it(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $columna = BoardColumn::factory()->create();
        $card = Card::factory()->create(['board_column_id' => $columna->id]);
        $tarea = CardTask::factory()->create(['card_id' => $card->id]);

        Livewire::actingAs($admin)
            ->test(TarjetaModal::class, ['cardId' => $card->id])
            ->call('eliminarTarea', $tarea->id);

        $this->assertDatabaseMissing('card_tasks', ['id' => $tarea->id]);
    }

    public function test_progreso_tareas_computes_the_percentage_done(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $columna = BoardColumn::factory()->create();
        $card = Card::factory()->create(['board_column_id' => $columna->id]);
        CardTask::factory()->create(['card_id' => $card->id, 'is_done' => true]);
        CardTask::factory()->create(['card_id' => $card->id, 'is_done' => false]);
        CardTask::factory()->create(['card_id' => $card->id, 'is_done' => false]);
        CardTask::factory()->create(['card_id' => $card->id, 'is_done' => true]);

        $progreso = Livewire::actingAs($admin)
            ->test(TarjetaModal::class, ['cardId' => $card->id])
            ->instance()
            ->progresoTareas();

        $this->assertSame(50, $progreso);
    }

    /**
     * Brief: "unificar el formulario de crear tarjeta y editar tarjeta...
     * las mismas opciones disponibles siempre: adjuntar documentos y
     * agregar tareas" — la tarjeta borrador existe en la base de datos
     * desde `mount()`, no solo tras `guardar()`.
     */
    public function test_mount_creates_the_card_immediately_when_creating(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $columna = BoardColumn::factory()->create();

        $countAntes = Card::count();

        $component = Livewire::actingAs($admin)
            ->test(TarjetaModal::class, ['boardColumnId' => $columna->id]);

        $this->assertSame($countAntes + 1, Card::count());
        $this->assertNotNull($component->get('cardId'));
        $this->assertSame('', Card::findOrFail($component->get('cardId'))->title);
    }

    /**
     * Brief sobre orden libre (App\Livewire\Tablero\Index::moverTarjeta()):
     * una tarjeta nueva sin arrastrar todavía cae al final de la columna,
     * no pisa la posición de las que ya existían ahí.
     */
    public function test_mount_places_a_new_card_at_the_end_of_the_column(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $columna = BoardColumn::factory()->create();
        Card::factory()->create(['board_column_id' => $columna->id, 'position' => 0]);
        Card::factory()->create(['board_column_id' => $columna->id, 'position' => 3]);

        $component = Livewire::actingAs($admin)
            ->test(TarjetaModal::class, ['boardColumnId' => $columna->id]);

        $this->assertSame(4, Card::findOrFail($component->get('cardId'))->position);
    }

    public function test_es_nueva_is_true_only_while_creating(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $columna = BoardColumn::factory()->create();
        $card = Card::factory()->create();

        Livewire::actingAs($admin)
            ->test(TarjetaModal::class, ['boardColumnId' => $columna->id])
            ->assertSet('esNueva', true);

        Livewire::actingAs($admin)
            ->test(TarjetaModal::class, ['cardId' => $card->id])
            ->assertSet('esNueva', false);
    }

    /**
     * Prueba directa del brief: adjuntar un documento y agregar una tarea
     * funcionan de inmediato al crear, sin haber guardado un título todavía.
     */
    public function test_attachments_and_tasks_work_before_the_first_real_save(): void
    {
        Storage::fake('local');

        $admin = User::factory()->create(['role' => 'admin']);
        $columna = BoardColumn::factory()->create();
        $file = UploadedFile::fake()->create('brief.pdf', 50);

        $component = Livewire::actingAs($admin)
            ->test(TarjetaModal::class, ['boardColumnId' => $columna->id])
            ->set('nuevoArchivo', $file)
            ->call('subirArchivo')
            ->set('nuevaTareaDescripcion', 'Revisar referencias')
            ->call('agregarTarea');

        $cardId = $component->get('cardId');
        $this->assertSame(1, CardAttachment::where('card_id', $cardId)->count());
        $this->assertSame(1, CardTask::where('card_id', $cardId)->count());
    }

    /**
     * Brief implícito: cancelar sin haber guardado nunca no debe dejar
     * rastro — ni la tarjeta borrador, ni sus adjuntos/tareas.
     */
    public function test_cerrar_discards_an_unsaved_draft_card_with_its_attachments_and_tasks(): void
    {
        Storage::fake('local');

        $admin = User::factory()->create(['role' => 'admin']);
        $columna = BoardColumn::factory()->create();
        $file = UploadedFile::fake()->create('borrador.pdf', 20);

        $component = Livewire::actingAs($admin)
            ->test(TarjetaModal::class, ['boardColumnId' => $columna->id])
            ->set('nuevoArchivo', $file)
            ->call('subirArchivo')
            ->set('nuevaTareaDescripcion', 'Tarea suelta')
            ->call('agregarTarea');

        $cardId = $component->get('cardId');
        $attachment = CardAttachment::where('card_id', $cardId)->firstOrFail();

        $component->call('cerrar');

        $this->assertDatabaseMissing('cards', ['id' => $cardId]);
        $this->assertSame(0, CardAttachment::where('card_id', $cardId)->count());
        $this->assertSame(0, CardTask::where('card_id', $cardId)->count());
        Storage::disk('local')->assertMissing($attachment->path);
    }

    public function test_cerrar_keeps_a_card_that_was_already_saved_with_a_real_title(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $card = Card::factory()->create(['title' => 'Tarjeta real']);

        Livewire::actingAs($admin)
            ->test(TarjetaModal::class, ['cardId' => $card->id])
            ->call('cerrar');

        $this->assertDatabaseHas('cards', ['id' => $card->id]);
    }

    public function test_cerrar_keeps_a_new_card_once_the_title_was_saved(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $columna = BoardColumn::factory()->create();

        $component = Livewire::actingAs($admin)
            ->test(TarjetaModal::class, ['boardColumnId' => $columna->id])
            ->set('title', 'Ya tiene título')
            ->call('guardar');

        $cardId = $component->get('cardId');
        $component->call('cerrar');

        $this->assertDatabaseHas('cards', ['id' => $cardId, 'title' => 'Ya tiene título']);
    }
}
