<?php

namespace Tests\Feature\Livewire;

use App\Livewire\Tablero\Index;
use App\Models\BoardColumn;
use App\Models\Card;
use App\Models\Client;
use App\Models\Invoice;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class TableroIndexTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_are_redirected_to_login(): void
    {
        $this->get(route('tablero.index'))->assertRedirect(route('login'));
    }

    public function test_a_non_admin_cannot_view_another_users_board(): void
    {
        $user = User::factory()->create();
        $otherUser = User::factory()->create();

        $this->actingAs($user)
            ->get(route('tablero.index', $otherUser))
            ->assertForbidden();
    }

    public function test_an_admin_can_view_another_users_board(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $employee = User::factory()->create(['name' => 'Empleado Uno']);

        $this->actingAs($admin)
            ->get(route('tablero.index', $employee))
            ->assertOk()
            ->assertSeeLivewire(Index::class);
    }

    /**
     * Brief: "debe haber un botón de regreso a los perfiles de tableros de
     * los usuarios, la única manera de entrar a ellos es desde el sidebar,
     * cuando esté dentro de un perfil de tableros, debe salir el botón de
     * regreso a los perfiles" — solo aplica a admin (el selector "Viendo el
     * tablero de" ya era admin-only, ver `$usuarios` en Index::render()).
     */
    public function test_shows_a_back_to_galeria_button_for_an_admin(): void
    {
        $admin = User::factory()->admin()->create();
        $employee = User::factory()->create();

        $this->actingAs($admin)
            ->get(route('tablero.index', $employee))
            ->assertSeeText('Volver a tableros')
            ->assertSeeHtml(route('tablero.galeria'));
    }

    public function test_does_not_show_a_back_to_galeria_button_for_a_non_admin(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get(route('tablero.index'))
            ->assertDontSeeText('Volver a tableros');
    }

    public function test_shows_the_board_owners_avatar_when_set(): void
    {
        $user = User::factory()->create(['avatar_path' => 'avatars/foto.jpg']);

        Livewire::actingAs($user)
            ->test(Index::class)
            ->assertSee('avatars/foto.jpg', false);
    }

    public function test_falls_back_to_an_initial_when_the_board_owner_has_no_avatar(): void
    {
        $user = User::factory()->create(['name' => 'Zoe Diseñadora', 'avatar_path' => null]);

        Livewire::actingAs($user)
            ->test(Index::class)
            ->assertSee('Z');
    }

    public function test_board_columnas_only_shows_cards_assigned_to_the_board_owner(): void
    {
        $user = User::factory()->create();
        $columna = BoardColumn::factory()->create();

        $mia = Card::factory()->create(['board_column_id' => $columna->id]);
        $mia->assignedUsers()->attach($user->id);

        Card::factory()->create(['board_column_id' => $columna->id]); // de otro usuario

        $ids = Livewire::actingAs($user)
            ->test(Index::class)
            ->instance()
            ->boardColumnas()
            ->firstWhere('id', $columna->id)
            ->cards
            ->pluck('id')
            ->all();

        $this->assertSame([$mia->id], $ids);
    }

    public function test_archived_cards_are_excluded_from_the_board(): void
    {
        $user = User::factory()->create();
        $columna = BoardColumn::factory()->create();
        $activa = Card::factory()->create(['board_column_id' => $columna->id]);
        $activa->assignedUsers()->attach($user->id);
        $archivada = Card::factory()->create(['board_column_id' => $columna->id, 'completed_at' => now(), 'archived_at' => now()]);
        $archivada->assignedUsers()->attach($user->id);

        $ids = Livewire::actingAs($user)
            ->test(Index::class)
            ->instance()
            ->boardColumnas()
            ->firstWhere('id', $columna->id)
            ->cards
            ->pluck('id')
            ->all();

        $this->assertContains($activa->id, $ids);
        $this->assertNotContains($archivada->id, $ids);
    }

    public function test_search_filters_cards_by_title(): void
    {
        $user = User::factory()->create();
        $columna = BoardColumn::factory()->create();
        $match = Card::factory()->create(['board_column_id' => $columna->id, 'title' => 'Rediseño de logo']);
        $match->assignedUsers()->attach($user->id);
        $other = Card::factory()->create(['board_column_id' => $columna->id, 'title' => 'Ajustar landing']);
        $other->assignedUsers()->attach($user->id);

        $ids = Livewire::actingAs($user)
            ->test(Index::class)
            ->set('search', 'rediseño')
            ->instance()
            ->boardColumnas()
            ->firstWhere('id', $columna->id)
            ->cards
            ->pluck('id')
            ->all();

        $this->assertSame([$match->id], $ids);
    }

    public function test_crear_columna_adds_a_new_board_column_for_an_admin(): void
    {
        $admin = User::factory()->admin()->create();

        Livewire::actingAs($admin)
            ->test(Index::class)
            ->set('nuevaColumnaNombre', 'Backlog')
            ->set('nuevaColumnaColor', 'blue')
            ->call('crearColumna');

        $this->assertDatabaseHas('board_columns', ['name' => 'Backlog', 'color' => 'blue']);
    }

    public function test_crear_columna_aborts_with_403_for_a_non_admin(): void
    {
        $user = User::factory()->create();

        Livewire::actingAs($user)
            ->test(Index::class)
            ->set('nuevaColumnaNombre', 'Backlog')
            ->call('crearColumna')
            ->assertForbidden();
    }

    public function test_crear_columna_can_use_a_free_hex_color(): void
    {
        $admin = User::factory()->admin()->create();

        Livewire::actingAs($admin)
            ->test(Index::class)
            ->set('nuevaColumnaNombre', 'Ideas')
            ->set('nuevaColumnaHex', '#abcdef')
            ->call('crearColumna');

        $this->assertDatabaseHas('board_columns', ['name' => 'Ideas', 'hex_color' => '#abcdef']);
    }

    public function test_abrir_ajustes_columna_opens_the_settings_modal_for_an_admin(): void
    {
        $admin = User::factory()->admin()->create();
        $columna = BoardColumn::factory()->create();

        Livewire::actingAs($admin)
            ->test(Index::class)
            ->call('abrirAjustesColumna', $columna->id)
            ->assertSet('showColumnaAjustesModal', true)
            ->assertSet('ajustandoColumnaId', $columna->id);
    }

    public function test_abrir_ajustes_columna_aborts_with_403_for_a_non_admin(): void
    {
        $user = User::factory()->create();
        $columna = BoardColumn::factory()->create();

        Livewire::actingAs($user)
            ->test(Index::class)
            ->call('abrirAjustesColumna', $columna->id)
            ->assertForbidden();
    }

    public function test_eliminar_columna_closes_the_settings_modal(): void
    {
        $admin = User::factory()->admin()->create();
        BoardColumn::factory()->create(); // para que no sea la última columna
        $columna = BoardColumn::factory()->create();

        Livewire::actingAs($admin)
            ->test(Index::class)
            ->call('abrirAjustesColumna', $columna->id)
            ->call('eliminarColumna', $columna->id)
            ->assertSet('showColumnaAjustesModal', false);
    }

    public function test_renombrar_columna_updates_the_name_for_an_admin(): void
    {
        $admin = User::factory()->admin()->create();
        $columna = BoardColumn::factory()->create(['name' => 'Viejo']);

        Livewire::actingAs($admin)
            ->test(Index::class)
            ->call('renombrarColumna', $columna->id, 'Nuevo');

        $this->assertSame('Nuevo', $columna->fresh()->name);
    }

    public function test_renombrar_columna_aborts_with_403_for_a_non_admin(): void
    {
        $user = User::factory()->create();
        $columna = BoardColumn::factory()->create(['name' => 'Viejo']);

        Livewire::actingAs($user)
            ->test(Index::class)
            ->call('renombrarColumna', $columna->id, 'Nuevo')
            ->assertForbidden();
    }

    public function test_cambiar_color_columna_clears_any_previous_hex_color(): void
    {
        $admin = User::factory()->admin()->create();
        $columna = BoardColumn::factory()->create(['color' => 'blue', 'hex_color' => '#112233']);

        Livewire::actingAs($admin)
            ->test(Index::class)
            ->call('cambiarColorColumna', $columna->id, 'emerald');

        $fresh = $columna->fresh();
        $this->assertSame('emerald', $fresh->color);
        $this->assertNull($fresh->hex_color);
    }

    public function test_cambiar_color_hex_columna_sets_the_free_color(): void
    {
        $admin = User::factory()->admin()->create();
        $columna = BoardColumn::factory()->create(['hex_color' => null]);

        Livewire::actingAs($admin)
            ->test(Index::class)
            ->call('cambiarColorHexColumna', $columna->id, '#112233');

        $this->assertSame('#112233', $columna->fresh()->hex_color);
    }

    public function test_eliminar_columna_also_soft_deletes_its_cards(): void
    {
        $admin = User::factory()->admin()->create();
        BoardColumn::factory()->create(); // para que no sea la última columna
        $columna = BoardColumn::factory()->create();
        $card = Card::factory()->create(['board_column_id' => $columna->id]);

        Livewire::actingAs($admin)
            ->test(Index::class)
            ->call('eliminarColumna', $columna->id);

        $this->assertDatabaseMissing('board_columns', ['id' => $columna->id]);
        $this->assertSoftDeleted('cards', ['id' => $card->id]);
    }

    public function test_eliminar_columna_refuses_to_delete_the_last_remaining_column(): void
    {
        $admin = User::factory()->admin()->create();
        BoardColumn::query()->delete();
        $unica = BoardColumn::factory()->create();

        Livewire::actingAs($admin)
            ->test(Index::class)
            ->call('eliminarColumna', $unica->id);

        $this->assertDatabaseHas('board_columns', ['id' => $unica->id]);
    }

    public function test_duplicar_columna_copies_name_and_color_without_cards(): void
    {
        $admin = User::factory()->admin()->create();
        $columna = BoardColumn::factory()->create(['name' => 'Revisión', 'color' => 'violet', 'position' => 1]);
        Card::factory()->create(['board_column_id' => $columna->id]);

        Livewire::actingAs($admin)
            ->test(Index::class)
            ->call('duplicarColumna', $columna->id);

        $copia = BoardColumn::where('name', 'Revisión (copia)')->firstOrFail();
        $this->assertSame('violet', $copia->color);
        $this->assertSame(0, $copia->cards()->count());
    }

    public function test_duplicar_columna_aborts_with_403_for_a_non_admin(): void
    {
        $user = User::factory()->create(['role' => 'user']);
        $columna = BoardColumn::factory()->create();

        Livewire::actingAs($user)
            ->test(Index::class)
            ->call('duplicarColumna', $columna->id)
            ->assertForbidden();
    }

    public function test_archivar_columna_hides_it_from_the_board_without_touching_its_cards(): void
    {
        $admin = User::factory()->admin()->create();
        BoardColumn::factory()->create(); // para que no sea la última columna activa
        $columna = BoardColumn::factory()->create();
        $card = Card::factory()->create(['board_column_id' => $columna->id]);

        Livewire::actingAs($admin)
            ->test(Index::class)
            ->call('archivarColumna', $columna->id);

        $this->assertNotNull($columna->fresh()->archived_at);
        $this->assertDatabaseHas('cards', ['id' => $card->id, 'deleted_at' => null]);
    }

    public function test_archivar_columna_refuses_to_archive_the_last_active_column(): void
    {
        $admin = User::factory()->admin()->create();
        BoardColumn::query()->delete();
        $unica = BoardColumn::factory()->create();

        Livewire::actingAs($admin)
            ->test(Index::class)
            ->call('archivarColumna', $unica->id);

        $this->assertNull($unica->fresh()->archived_at);
    }

    public function test_board_columnas_excludes_archived_columns(): void
    {
        $admin = User::factory()->admin()->create();
        BoardColumn::factory()->create(['name' => 'Activa']);
        BoardColumn::factory()->create(['name' => 'Archivada', 'archived_at' => now()]);

        $nombres = Livewire::actingAs($admin)
            ->test(Index::class)
            ->instance()
            ->boardColumnas()
            ->pluck('name');

        $this->assertTrue($nombres->contains('Activa'));
        $this->assertFalse($nombres->contains('Archivada'));
    }

    public function test_archivar_tarjeta_solicitada_event_closes_the_modal_and_archives_the_card(): void
    {
        $admin = User::factory()->admin()->create();
        $columna = BoardColumn::factory()->create();
        $card = Card::factory()->create(['board_column_id' => $columna->id, 'completed_at' => now()]);
        $card->assignedUsers()->attach($admin->id);

        Livewire::actingAs($admin)
            ->test(Index::class)
            ->call('editarTarjeta', $card->id)
            ->dispatch('archivar-tarjeta-solicitada', cardId: $card->id)
            ->assertSet('showCardModal', false);

        $this->assertNotNull($card->fresh()->archived_at);
    }

    public function test_eliminar_tarjeta_solicitada_event_closes_the_edit_modal_and_opens_the_delete_modal(): void
    {
        $admin = User::factory()->admin()->create();
        $columna = BoardColumn::factory()->create();
        $card = Card::factory()->create(['board_column_id' => $columna->id]);

        Livewire::actingAs($admin)
            ->test(Index::class)
            ->call('editarTarjeta', $card->id)
            ->dispatch('eliminar-tarjeta-solicitada', cardId: $card->id)
            ->assertSet('showCardModal', false)
            ->assertSet('showDeleteCardModal', true)
            ->assertSet('deletingCardId', $card->id);
    }

    public function test_mover_tarjeta_updates_its_column_and_marks_completed_when_closing(): void
    {
        $user = User::factory()->create();
        $origen = BoardColumn::factory()->create();
        $destino = BoardColumn::factory()->create(['is_closing_column' => true]);
        $card = Card::factory()->create(['board_column_id' => $origen->id]);
        $card->assignedUsers()->attach($user->id);

        Livewire::actingAs($user)
            ->test(Index::class)
            ->call('moverTarjeta', $card->id, $destino->id);

        $fresh = $card->fresh();
        $this->assertSame($destino->id, $fresh->board_column_id);
        $this->assertNotNull($fresh->completed_at);
    }

    public function test_mover_tarjeta_requires_the_card_to_be_assigned_to_the_board_owner(): void
    {
        $user = User::factory()->create();
        $origen = BoardColumn::factory()->create();
        $destino = BoardColumn::factory()->create();
        $ajena = Card::factory()->create(['board_column_id' => $origen->id]); // sin asignar a $user

        Livewire::actingAs($user)
            ->test(Index::class)
            ->call('moverTarjeta', $ajena->id, $destino->id);

        $this->assertSame($origen->id, $ajena->fresh()->board_column_id);
    }

    /**
     * Brief: "las tarjetas no deben seguir un orden [fijo]... si el usuario
     * desea ponerlas arriba o abajo de otras, debe tener total libertad,
     * siempre pone debajo la tarjeta" — antes `moverTarjeta()` nunca tocaba
     * `Card::position`, así que el drop exacto (`evt.newIndex`) se perdía.
     */
    public function test_mover_tarjeta_inserts_at_the_exact_dropped_index_in_the_target_column(): void
    {
        $user = User::factory()->create();
        $origen = BoardColumn::factory()->create();
        $destino = BoardColumn::factory()->create();

        $existenteA = Card::factory()->create(['board_column_id' => $destino->id, 'position' => 0]);
        $existenteB = Card::factory()->create(['board_column_id' => $destino->id, 'position' => 1]);

        $card = Card::factory()->create(['board_column_id' => $origen->id]);
        $card->assignedUsers()->attach($user->id);

        // Soltada justo ENTRE $existenteA y $existenteB (índice 1), no al final.
        Livewire::actingAs($user)
            ->test(Index::class)
            ->call('moverTarjeta', $card->id, $destino->id, 1);

        $ordenFinal = Card::where('board_column_id', $destino->id)->orderBy('position')->pluck('id')->all();
        $this->assertSame([$existenteA->id, $card->id, $existenteB->id], $ordenFinal);
    }

    public function test_mover_tarjeta_reorders_cards_within_the_same_column(): void
    {
        $user = User::factory()->create();
        $columna = BoardColumn::factory()->create();

        $primera = Card::factory()->create(['board_column_id' => $columna->id, 'position' => 0]);
        $segunda = Card::factory()->create(['board_column_id' => $columna->id, 'position' => 1]);
        $card = Card::factory()->create(['board_column_id' => $columna->id, 'position' => 2]);
        $card->assignedUsers()->attach($user->id);

        // La tercera tarjeta se arrastra al principio de la misma columna.
        Livewire::actingAs($user)
            ->test(Index::class)
            ->call('moverTarjeta', $card->id, $columna->id, 0);

        $ordenFinal = Card::where('board_column_id', $columna->id)->orderBy('position')->pluck('id')->all();
        $this->assertSame([$card->id, $primera->id, $segunda->id], $ordenFinal);
    }

    public function test_mover_tarjeta_clamps_an_out_of_range_index_to_the_end(): void
    {
        $user = User::factory()->create();
        $columna = BoardColumn::factory()->create();

        $existente = Card::factory()->create(['board_column_id' => $columna->id, 'position' => 0]);
        $card = Card::factory()->create(['board_column_id' => $columna->id, 'position' => 1]);
        $existente->assignedUsers()->attach($user->id);

        Livewire::actingAs($user)
            ->test(Index::class)
            ->call('moverTarjeta', $existente->id, $columna->id, 999);

        $ordenFinal = Card::where('board_column_id', $columna->id)->orderBy('position')->pluck('id')->all();
        $this->assertSame([$card->id, $existente->id], $ordenFinal);
    }

    public function test_crear_tarjeta_opens_the_card_modal_for_an_admin(): void
    {
        $admin = User::factory()->admin()->create();
        $columna = BoardColumn::factory()->create();

        Livewire::actingAs($admin)
            ->test(Index::class)
            ->call('crearTarjeta', $columna->id)
            ->assertSet('showCardModal', true)
            ->assertSet('preselectedBoardColumnId', $columna->id);
    }

    public function test_crear_tarjeta_aborts_with_403_for_a_non_admin(): void
    {
        $user = User::factory()->create();
        $columna = BoardColumn::factory()->create();

        Livewire::actingAs($user)
            ->test(Index::class)
            ->call('crearTarjeta', $columna->id)
            ->assertForbidden();
    }

    /**
     * Brief: "el empleado no puede revisar el detalle de las tarjetas...
     * es importante que lo pueda ver" — un no-admin SÍ puede abrir el
     * detalle (solo lectura) de una tarjeta que tiene asignada en SU propio
     * tablero. `App\Livewire\Tablero\TarjetaModal` decide el modo
     * lectura/edición vía `$puedeEditar`.
     */
    public function test_editar_tarjeta_opens_the_card_modal_for_a_non_admin_viewing_their_own_card(): void
    {
        $user = User::factory()->create();
        $card = Card::factory()->create();
        $card->assignedUsers()->attach($user->id);

        Livewire::actingAs($user)
            ->test(Index::class)
            ->call('editarTarjeta', $card->id)
            ->assertSet('showCardModal', true)
            ->assertSet('editingCardId', $card->id);
    }

    /**
     * Sin importar el rol, un no-admin no puede abrir una tarjeta que NO
     * tiene asignada (ni siquiera en modo lectura) — mismo criterio de
     * "solo tus propias tarjetas" que `moverTarjeta()`/`archivarTarjeta()`.
     */
    public function test_editar_tarjeta_aborts_with_403_for_a_non_admin_viewing_a_card_not_assigned_to_them(): void
    {
        $user = User::factory()->create();
        $card = Card::factory()->create();

        Livewire::actingAs($user)
            ->test(Index::class)
            ->call('editarTarjeta', $card->id)
            ->assertForbidden();
    }

    public function test_confirmar_eliminar_tarjeta_aborts_with_403_for_a_non_admin(): void
    {
        $user = User::factory()->create();
        $card = Card::factory()->create();

        Livewire::actingAs($user)
            ->test(Index::class)
            ->call('confirmarEliminarTarjeta', $card->id)
            ->assertForbidden();
    }

    public function test_eliminar_tarjeta_soft_deletes_it_for_an_admin(): void
    {
        $admin = User::factory()->admin()->create();
        $card = Card::factory()->create();

        Livewire::actingAs($admin)
            ->test(Index::class)
            ->call('confirmarEliminarTarjeta', $card->id)
            ->call('eliminarTarjeta');

        $this->assertSoftDeleted('cards', ['id' => $card->id]);
    }

    public function test_archivar_tarjeta_archives_a_completed_card_assigned_to_the_owner(): void
    {
        $user = User::factory()->create();
        $card = Card::factory()->create(['completed_at' => now()]);
        $card->assignedUsers()->attach($user->id);

        Livewire::actingAs($user)
            ->test(Index::class)
            ->call('archivarTarjeta', $card->id);

        $this->assertNotNull($card->fresh()->archived_at);
    }

    public function test_archivar_tarjeta_ignores_a_card_that_is_not_completed(): void
    {
        $user = User::factory()->create();
        $card = Card::factory()->create(['completed_at' => null]);
        $card->assignedUsers()->attach($user->id);

        Livewire::actingAs($user)
            ->test(Index::class)
            ->call('archivarTarjeta', $card->id);

        $this->assertNull($card->fresh()->archived_at);
    }

    public function test_marcar_facturable_adds_a_card_to_its_clients_draft_invoice(): void
    {
        $admin = User::factory()->admin()->create();
        $client = Client::factory()->create();
        $card = Card::factory()->create(['client_id' => $client->id, 'title' => 'Ajustes de landing']);

        Livewire::actingAs($admin)
            ->test(Index::class)
            ->call('marcarFacturable', $card->id);

        $invoice = Invoice::where('client_id', $client->id)->where('status', 'borrador')->firstOrFail();
        $this->assertDatabaseHas('invoice_items', [
            'invoice_id' => $invoice->id,
            'description' => 'Ajustes de landing',
        ]);
    }

    public function test_marcar_facturable_ignores_a_card_without_a_client(): void
    {
        $admin = User::factory()->admin()->create();
        $card = Card::factory()->create(['client_id' => null]);

        Livewire::actingAs($admin)
            ->test(Index::class)
            ->call('marcarFacturable', $card->id);

        $this->assertDatabaseCount('invoices', 0);
    }

    public function test_marcar_facturable_aborts_with_403_for_a_non_admin(): void
    {
        $user = User::factory()->create();
        $client = Client::factory()->create();
        $card = Card::factory()->create(['client_id' => $client->id]);

        Livewire::actingAs($user)
            ->test(Index::class)
            ->call('marcarFacturable', $card->id)
            ->assertForbidden();
    }
}
