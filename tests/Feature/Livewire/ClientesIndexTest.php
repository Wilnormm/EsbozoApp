<?php

namespace Tests\Feature\Livewire;

use App\Livewire\Clientes\Index;
use App\Models\Client;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class ClientesIndexTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_are_redirected_to_login(): void
    {
        $this->get(route('clientes.index'))->assertRedirect(route('login'));
    }

    /**
     * Brief: "los empleados con rol de usuario no deben tener acceso a la
     * pantalla de clientes de ninguna manera. Solo debe ser visible para el
     * administrador" — mismo criterio que /contratos (middleware 'admin' en
     * routes/web.php, 403 real en vez de redirect silencioso).
     */
    public function test_non_admin_gets_a_real_403(): void
    {
        $user = User::factory()->create(['role' => 'user']);

        $this->actingAs($user)->get(route('clientes.index'))->assertForbidden();
    }

    public function test_admin_can_access_clientes(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)->get(route('clientes.index'))->assertOk();
    }

    public function test_lists_all_clients_by_default(): void
    {
        $user = User::factory()->create();
        Client::factory()->count(3)->create();

        Livewire::actingAs($user)
            ->test(Index::class)
            ->assertViewHas('clients', fn ($clients) => $clients->total() === 3);
    }

    public function test_filtro_activo_only_shows_clients_with_that_status(): void
    {
        $user = User::factory()->create();
        $activo = Client::factory()->create(['status' => 'activo', 'manual_status' => 'activo']);
        Client::factory()->inactivo()->create();
        Client::factory()->conDeuda()->create();

        Livewire::actingAs($user)
            ->test(Index::class, ['filtro' => 'activo'])
            ->assertViewHas('clients', fn ($clients) => $clients->pluck('id')->all() === [$activo->id]);
    }

    public function test_filtro_con_deuda_only_shows_clients_with_that_status(): void
    {
        $user = User::factory()->create();
        Client::factory()->create(['status' => 'activo', 'manual_status' => 'activo']);
        $conDeuda = Client::factory()->conDeuda()->create();
        Client::factory()->inactivo()->create();

        Livewire::actingAs($user)
            ->test(Index::class, ['filtro' => 'con_deuda'])
            ->assertViewHas('clients', fn ($clients) => $clients->pluck('id')->all() === [$conDeuda->id]);
    }

    public function test_filtro_inactivo_only_shows_clients_with_that_status(): void
    {
        $user = User::factory()->create();
        Client::factory()->create(['status' => 'activo', 'manual_status' => 'activo']);
        Client::factory()->conDeuda()->create();
        $inactivo = Client::factory()->inactivo()->create();

        Livewire::actingAs($user)
            ->test(Index::class, ['filtro' => 'inactivo'])
            ->assertViewHas('clients', fn ($clients) => $clients->pluck('id')->all() === [$inactivo->id]);
    }

    public function test_dashboard_vip_query_param_preselects_the_vip_filter(): void
    {
        // La petición HTTP real pasa por el middleware 'admin' de la ruta
        // (ver test_non_admin_gets_a_real_403), así que necesita un admin —
        // el resto del test (Livewire::test directo) no pasa por rutas y le
        // es indiferente el rol.
        $admin = User::factory()->create(['role' => 'admin']);
        $vip = Client::factory()->vip()->create();
        Client::factory()->create(['is_vip' => false]);

        $this->actingAs($admin)
            ->get(route('clientes.index', ['filtro' => 'vip']))
            ->assertOk()
            ->assertSeeLivewire(Index::class);

        Livewire::actingAs($admin)
            ->test(Index::class, ['filtro' => 'vip'])
            ->assertSet('filtro', 'vip')
            ->assertViewHas('clients', fn ($clients) => $clients->pluck('id')->all() === [$vip->id]);
    }

    public function test_dashboard_nuevos_query_param_shows_only_clients_created_in_the_last_90_days(): void
    {
        $user = User::factory()->create();
        $nuevo = Client::factory()->create();
        $viejo = Client::factory()->create();
        $viejo->forceFill(['created_at' => now()->subDays(120)])->saveQuietly();

        Livewire::actingAs($user)
            ->test(Index::class, ['filtro' => 'nuevos'])
            ->assertSet('filtro', 'nuevos')
            ->assertViewHas('clients', fn ($clients) => $clients->pluck('id')->all() === [$nuevo->id]);
    }

    public function test_buscador_filters_by_name_case_insensitively(): void
    {
        $user = User::factory()->create();
        $match = Client::factory()->create(['name' => 'TechCorp Solutions']);
        Client::factory()->create(['name' => 'Nova Labs']);

        Livewire::actingAs($user)
            ->test(Index::class)
            ->set('search', 'techcorp')
            ->assertViewHas('clients', fn ($clients) => $clients->pluck('id')->all() === [$match->id]);
    }

    public function test_buscador_and_filtro_apply_together_without_overriding_each_other(): void
    {
        $user = User::factory()->create();
        $match = Client::factory()->create(['name' => 'Global Agency', 'status' => 'activo', 'manual_status' => 'activo']);
        Client::factory()->conDeuda()->create(['name' => 'Global Widgets']);
        Client::factory()->create(['name' => 'Other Agency', 'status' => 'activo', 'manual_status' => 'activo']);

        Livewire::actingAs($user)
            ->test(Index::class, ['filtro' => 'activo'])
            ->set('search', 'global')
            ->assertViewHas('clients', function ($clients) use ($match) {
                return $clients->pluck('id')->all() === [$match->id];
            });
    }

    public function test_search_resets_pagination_to_first_page(): void
    {
        $user = User::factory()->create();
        Client::factory()->count(15)->create(['name' => 'Cliente Generico']);
        $match = Client::factory()->create(['name' => 'Unico Especial']);

        Livewire::actingAs($user)
            ->test(Index::class)
            ->call('gotoPage', 2)
            ->set('search', 'Unico')
            ->assertViewHas('clients', fn ($clients) => $clients->currentPage() === 1 && $clients->pluck('id')->all() === [$match->id]);
    }

    public function test_filtro_moroso_only_shows_clients_marked_as_moroso(): void
    {
        $user = User::factory()->create();
        $moroso = Client::factory()->conDeuda()->create(['is_moroso' => true]);
        Client::factory()->conDeuda()->create(['is_moroso' => false]);

        Livewire::actingAs($user)
            ->test(Index::class, ['filtro' => 'moroso'])
            ->assertViewHas('clients', fn ($clients) => $clients->pluck('id')->all() === [$moroso->id]);
    }

    public function test_marcar_como_morosos_flags_the_selected_clients_without_touching_status(): void
    {
        $user = User::factory()->create();
        $uno = Client::factory()->conDeuda()->create();
        $dos = Client::factory()->conDeuda()->create();
        $noSeleccionado = Client::factory()->conDeuda()->create();

        Livewire::actingAs($user)
            ->test(Index::class)
            ->call('toggleSeleccion', $uno->id)
            ->call('toggleSeleccion', $dos->id)
            ->assertSet('selectedClientIds', [$uno->id, $dos->id])
            ->call('marcarComoMorosos')
            ->assertSet('selectedClientIds', []);

        $this->assertTrue($uno->fresh()->is_moroso);
        $this->assertTrue($dos->fresh()->is_moroso);
        $this->assertFalse($noSeleccionado->fresh()->is_moroso);
        // status sigue siendo el automático (con_deuda), is_moroso no lo pisa.
        $this->assertSame('con_deuda', $uno->fresh()->status);
    }

    public function test_quitar_de_morosos_unflags_the_selected_clients(): void
    {
        $user = User::factory()->create();
        $client = Client::factory()->conDeuda()->create(['is_moroso' => true]);

        Livewire::actingAs($user)
            ->test(Index::class, ['filtro' => 'moroso'])
            ->call('toggleSeleccion', $client->id)
            ->call('quitarDeMorosos');

        $this->assertFalse($client->fresh()->is_moroso);
    }

    public function test_toggle_seleccion_twice_unselects_the_client(): void
    {
        $user = User::factory()->create();
        $client = Client::factory()->create();

        Livewire::actingAs($user)
            ->test(Index::class)
            ->call('toggleSeleccion', $client->id)
            ->assertSet('selectedClientIds', [$client->id])
            ->call('toggleSeleccion', $client->id)
            ->assertSet('selectedClientIds', []);
    }

    public function test_eliminar_soft_deletes_the_client_and_removes_it_from_the_listing(): void
    {
        $user = User::factory()->create();
        $client = Client::factory()->create();

        Livewire::actingAs($user)
            ->test(Index::class)
            ->call('confirmarEliminar', $client->id)
            ->assertSet('showDeleteModal', true)
            ->call('eliminar')
            ->assertSet('showDeleteModal', false)
            ->assertViewHas('clients', fn ($clients) => $clients->total() === 0);

        $this->assertSoftDeleted('clients', ['id' => $client->id]);
        $this->assertDatabaseHas('clients', ['id' => $client->id]);
    }
}
