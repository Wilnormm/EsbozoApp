<?php

namespace Tests\Feature\Livewire;

use App\Livewire\Proyectos\Index;
use App\Models\BoardColumn;
use App\Models\Card;
use App\Models\Client;
use App\Models\Project;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class ProyectosIndexTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_are_redirected_to_login(): void
    {
        $this->get(route('proyectos.index'))->assertRedirect(route('login'));
    }

    public function test_lists_all_projects_by_default(): void
    {
        $user = User::factory()->admin()->create();
        Project::factory()->count(3)->create();

        Livewire::actingAs($user)
            ->test(Index::class)
            ->assertViewHas('projects', fn ($projects) => $projects->total() === 3);
    }

    public function test_dashboard_q_query_param_preapplies_the_search_term(): void
    {
        $user = User::factory()->admin()->create();
        $match = Project::factory()->create(['name' => 'Rediseño Web 2.0']);
        Project::factory()->create(['name' => 'Identity Branding']);

        // Petición HTTP real (no simulada) al endpoint que usa el buscador
        // del Dashboard (Fase 3): confirma que #[Url(as: 'q')] realmente
        // hidrata $search desde la query string en el mount real, no solo
        // cuando se pasa como prop de test. No se afirma `assertDontSee`
        // sobre la página completa: las 5 tarjetas de "Proyectos por
        // estado" (admin-only) listan TODOS los proyectos a propósito, sin
        // filtrar por el buscador — el filtrado real de la tabla se verifica
        // con precisión más abajo vía `assertViewHas('projects', ...)`.
        $this->actingAs($user)
            ->get(route('proyectos.index', ['q' => 'Rediseño']))
            ->assertOk()
            ->assertSeeLivewire(Index::class)
            ->assertSee('Rediseño Web 2.0');

        Livewire::actingAs($user)
            ->test(Index::class, ['search' => 'Rediseño'])
            ->assertSet('search', 'Rediseño')
            ->assertViewHas('projects', fn ($projects) => $projects->pluck('id')->all() === [$match->id]);
    }

    public function test_buscador_filters_by_name_case_insensitively(): void
    {
        $user = User::factory()->admin()->create();
        $match = Project::factory()->create(['name' => 'Social Ads Pack']);
        Project::factory()->create(['name' => 'Logo Refresh']);

        Livewire::actingAs($user)
            ->test(Index::class)
            ->set('search', 'social ads')
            ->assertViewHas('projects', fn ($projects) => $projects->pluck('id')->all() === [$match->id]);
    }

    public function test_filtro_servicio_only_shows_projects_with_that_service(): void
    {
        $user = User::factory()->admin()->create();
        $web = Project::factory()->create(['service' => 'web']);
        Project::factory()->create(['service' => 'branding']);

        Livewire::actingAs($user)
            ->test(Index::class)
            ->set('servicio', 'web')
            ->assertViewHas('projects', fn ($projects) => $projects->pluck('id')->all() === [$web->id]);
    }

    public function test_filtro_cliente_only_shows_projects_of_that_client(): void
    {
        $user = User::factory()->admin()->create();
        $client = Client::factory()->create();
        $ofClient = Project::factory()->create(['client_id' => $client->id]);
        Project::factory()->create();

        Livewire::actingAs($user)
            ->test(Index::class)
            ->set('clienteId', (string) $client->id)
            ->assertViewHas('projects', fn ($projects) => $projects->pluck('id')->all() === [$ofClient->id]);
    }

    public function test_filtro_rango_fecha_entrega_only_shows_projects_within_range(): void
    {
        $user = User::factory()->admin()->create();
        $inRange = Project::factory()->create(['due_date' => '2026-08-15']);
        Project::factory()->create(['due_date' => '2026-01-01']);
        Project::factory()->create(['due_date' => '2026-12-31']);

        Livewire::actingAs($user)
            ->test(Index::class)
            ->set('fechaDesde', '2026-08-01')
            ->set('fechaHasta', '2026-08-31')
            ->assertViewHas('projects', fn ($projects) => $projects->pluck('id')->all() === [$inRange->id]);
    }

    public function test_filtro_estado_atrasado_uses_the_project_status_accessor(): void
    {
        $user = User::factory()->admin()->create();
        $atrasado = Project::factory()->atrasado()->create();
        $enProgreso = Project::factory()->create(['due_date' => now()->addMonth(), 'progress' => 50]);

        $this->assertSame('Atrasado', $atrasado->fresh()->status);
        $this->assertSame('En progreso', $enProgreso->fresh()->status);

        Livewire::actingAs($user)
            ->test(Index::class)
            ->set('estado', 'Atrasado')
            ->assertViewHas('projects', fn ($projects) => $projects->pluck('id')->all() === [$atrasado->id]);
    }

    public function test_limpiar_filtros_resets_all_filters_and_pagination(): void
    {
        $user = User::factory()->admin()->create();
        Project::factory()->count(3)->create();

        Livewire::actingAs($user)
            ->test(Index::class)
            ->set('search', 'algo')
            ->set('servicio', 'web')
            ->set('estado', 'Atrasado')
            ->set('clienteId', '1')
            ->set('fechaDesde', '2026-01-01')
            ->set('fechaHasta', '2026-12-31')
            ->call('limpiarFiltros')
            ->assertSet('search', '')
            ->assertSet('servicio', '')
            ->assertSet('estado', '')
            ->assertSet('clienteId', '')
            ->assertSet('fechaDesde', '')
            ->assertSet('fechaHasta', '')
            ->assertViewHas('projects', fn ($projects) => $projects->total() === 3);
    }

    public function test_eliminar_soft_deletes_the_project_and_removes_it_from_the_listing(): void
    {
        $user = User::factory()->admin()->create();
        $project = Project::factory()->create();

        Livewire::actingAs($user)
            ->test(Index::class)
            ->call('confirmarEliminar', $project->id)
            ->assertSet('showDeleteModal', true)
            ->call('eliminar')
            ->assertSet('showDeleteModal', false)
            ->assertViewHas('projects', fn ($projects) => $projects->total() === 0);

        $this->assertSoftDeleted('projects', ['id' => $project->id]);
        $this->assertDatabaseHas('projects', ['id' => $project->id]);
    }

    public function test_a_non_admin_only_sees_projects_assigned_to_them(): void
    {
        $empleado = User::factory()->create();
        $asignado = Project::factory()->create();
        $ajeno = Project::factory()->create();
        $asignado->assignedUsers()->attach($empleado->id);

        Livewire::actingAs($empleado)
            ->test(Index::class)
            ->assertViewHas('projects', fn ($projects) => $projects->pluck('id')->all() === [$asignado->id]);
    }

    public function test_an_admin_sees_every_project_regardless_of_assignment(): void
    {
        $admin = User::factory()->admin()->create();
        Project::factory()->count(3)->create();

        Livewire::actingAs($admin)
            ->test(Index::class)
            ->assertViewHas('projects', fn ($projects) => $projects->total() === 3);
    }

    /**
     * Brief: "los proyectos no son lo mismo que la tarjeta, pero al crear
     * una tarjeta esto es lo que debe visualizarse en la sección de
     * proyectos" — las tarjetas de `App\Models\Card` (creadas desde "Mi
     * tablero") aparecen en la MISMA tabla/paginación que los proyectos
     * (sin duplicar el modelo), con el mismo criterio de visibilidad (admin
     * ve todas, un empleado solo las suyas).
     */
    public function test_cards_from_mi_tablero_appear_in_the_unified_listing_scoped_by_assignment(): void
    {
        $admin = User::factory()->admin()->create();
        $empleado = User::factory()->create();
        $columna = BoardColumn::factory()->create();

        $miTarjeta = Card::factory()->create(['board_column_id' => $columna->id, 'title' => 'Tarjeta del empleado']);
        $miTarjeta->assignedUsers()->attach($empleado->id);

        $otraTarjeta = Card::factory()->create(['board_column_id' => $columna->id, 'title' => 'Tarjeta de otra persona']);
        $otraTarjeta->assignedUsers()->attach($admin->id);

        // Admin ve ambas.
        Livewire::actingAs($admin)
            ->test(Index::class)
            ->assertViewHas('projects', fn ($items) => $items->total() === 2);

        // El empleado solo ve la suya.
        Livewire::actingAs($empleado)
            ->test(Index::class)
            ->assertViewHas('projects', fn ($items) => $items->pluck('id')->all() === [$miTarjeta->id]);
    }

    public function test_archived_cards_are_excluded_from_the_unified_listing(): void
    {
        $admin = User::factory()->admin()->create();
        $columna = BoardColumn::factory()->create();
        Card::factory()->create(['board_column_id' => $columna->id, 'archived_at' => now()]);

        Livewire::actingAs($admin)
            ->test(Index::class)
            ->assertViewHas('projects', fn ($items) => $items->total() === 0);
    }

    public function test_filtro_servicio_also_matches_cards(): void
    {
        $admin = User::factory()->admin()->create();
        $columna = BoardColumn::factory()->create();
        $web = Card::factory()->create(['board_column_id' => $columna->id, 'service' => 'web']);
        Card::factory()->create(['board_column_id' => $columna->id, 'service' => 'branding']);

        Livewire::actingAs($admin)
            ->test(Index::class)
            ->set('servicio', 'web')
            ->assertViewHas('projects', fn ($items) => $items->pluck('id')->all() === [$web->id]);
    }

    public function test_filtro_cliente_also_matches_cards(): void
    {
        $admin = User::factory()->admin()->create();
        $columna = BoardColumn::factory()->create();
        $client = Client::factory()->create();
        $delCliente = Card::factory()->create(['board_column_id' => $columna->id, 'client_id' => $client->id]);
        Card::factory()->create(['board_column_id' => $columna->id]);

        Livewire::actingAs($admin)
            ->test(Index::class)
            ->set('clienteId', (string) $client->id)
            ->assertViewHas('projects', fn ($items) => $items->pluck('id')->all() === [$delCliente->id]);
    }

    public function test_filtro_rango_fecha_entrega_also_matches_cards(): void
    {
        $admin = User::factory()->admin()->create();
        $columna = BoardColumn::factory()->create();
        $enRango = Card::factory()->create(['board_column_id' => $columna->id, 'delivery_date' => '2026-08-15']);
        Card::factory()->create(['board_column_id' => $columna->id, 'delivery_date' => '2026-01-01']);

        Livewire::actingAs($admin)
            ->test(Index::class)
            ->set('fechaDesde', '2026-08-01')
            ->set('fechaHasta', '2026-08-31')
            ->assertViewHas('projects', fn ($items) => $items->pluck('id')->all() === [$enRango->id]);
    }

    public function test_buscador_also_matches_cards_by_title(): void
    {
        $admin = User::factory()->admin()->create();
        $columna = BoardColumn::factory()->create();
        $match = Card::factory()->create(['board_column_id' => $columna->id, 'title' => 'Social Ads Pack']);
        Card::factory()->create(['board_column_id' => $columna->id, 'title' => 'Logo Refresh']);

        Livewire::actingAs($admin)
            ->test(Index::class)
            ->set('search', 'social ads')
            ->assertViewHas('projects', fn ($items) => $items->pluck('id')->all() === [$match->id]);
    }

    /**
     * Brief: sin hitos ni "progress" para tarjetas — el estado se deriva de
     * `delivery_date`/`completed_at`/nombre de columna, ver
     * `App\Livewire\Proyectos\Index::estadoDeTarjeta()`. Misma precedencia
     * que `Project::status`: atrasada gana sobre cualquier otra cosa.
     */
    public function test_filtro_estado_atrasado_also_matches_an_overdue_card(): void
    {
        $admin = User::factory()->admin()->create();
        $columna = BoardColumn::factory()->create();
        $atrasada = Card::factory()->create(['board_column_id' => $columna->id, 'delivery_date' => now()->subWeek()]);
        Card::factory()->create(['board_column_id' => $columna->id, 'delivery_date' => now()->addWeek()]);

        Livewire::actingAs($admin)
            ->test(Index::class)
            ->set('estado', 'Atrasado')
            ->assertViewHas('projects', fn ($items) => $items->pluck('id')->all() === [$atrasada->id]);
    }

    public function test_filtro_estado_completado_matches_a_card_marked_completed_even_if_overdue_date_passed(): void
    {
        $admin = User::factory()->admin()->create();
        $columna = BoardColumn::factory()->create();
        $completada = Card::factory()->create([
            'board_column_id' => $columna->id,
            'delivery_date' => now()->subWeek(),
            'completed_at' => now(),
        ]);

        Livewire::actingAs($admin)
            ->test(Index::class)
            ->set('estado', 'Completado')
            ->assertViewHas('projects', fn ($items) => $items->pluck('id')->all() === [$completada->id]);
    }

    public function test_filtro_estado_matches_a_card_by_its_board_column_name(): void
    {
        $admin = User::factory()->admin()->create();
        $enProgreso = BoardColumn::factory()->create(['name' => 'En progreso']);
        $pendiente = BoardColumn::factory()->create(['name' => 'Pendiente']);
        $tarjeta = Card::factory()->create(['board_column_id' => $enProgreso->id]);
        Card::factory()->create(['board_column_id' => $pendiente->id]);

        Livewire::actingAs($admin)
            ->test(Index::class)
            ->set('estado', 'En progreso')
            ->assertViewHas('projects', fn ($items) => $items->pluck('id')->all() === [$tarjeta->id]);
    }

    /**
     * Brief: "oculta el bloque/vista 'Proyectos por estado'" — el bloque de
     * 5 tarjetas (Atrasado/Revisión/Pendiente/En progreso/Completado) ya no
     * se muestra en esta página para nadie, admin incluido. La dona de
     * conteos con el mismo nombre en `Proyectos\TableroAdmin`
     * (`/proyectos/tablero`) es una vista DISTINTA que no cambió — ver
     * `TableroAdminTest::test_proyectos_por_estado_chart_is_shown_here_too`.
     */
    public function test_proyectos_por_estado_ya_no_se_muestra(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->get(route('proyectos.index'))->assertDontSeeText('Proyectos por estado');
    }
}
