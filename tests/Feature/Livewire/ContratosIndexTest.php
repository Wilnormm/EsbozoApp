<?php

namespace Tests\Feature\Livewire;

use App\Livewire\Contratos\Index;
use App\Models\Client;
use App\Models\ClientContract;
use App\Models\ContractFolder;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class ContratosIndexTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_are_redirected_to_login(): void
    {
        $this->get(route('contratos.index'))->assertRedirect(route('login'));
    }

    public function test_non_admin_gets_a_real_403(): void
    {
        $user = User::factory()->create(['role' => 'user']);

        $this->actingAs($user)->get(route('contratos.index'))->assertForbidden();
    }

    public function test_admin_can_access_contratos(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->get(route('contratos.index'))->assertOk();
    }

    public function test_no_folders_are_created_automatically_for_clients(): void
    {
        // Brief: "no debe crearse una carpeta por cada cliente creado".
        $admin = User::factory()->admin()->create();
        Client::factory()->count(3)->create();

        Livewire::actingAs($admin)
            ->test(Index::class)
            ->assertSee('Aún no hay carpetas');

        $this->assertDatabaseCount('contract_folders', 0);
    }

    public function test_crear_carpeta_adds_a_new_folder_created_by_the_admin(): void
    {
        $admin = User::factory()->admin()->create();

        Livewire::actingAs($admin)
            ->test(Index::class)
            ->set('nuevaCarpetaNombre', 'Contratos 2026')
            ->call('crearCarpeta');

        $this->assertDatabaseHas('contract_folders', ['name' => 'Contratos 2026', 'created_by' => $admin->id]);
    }

    public function test_lists_folders_with_their_contract_count(): void
    {
        $admin = User::factory()->admin()->create();
        $folder = ContractFolder::factory()->create(['name' => 'Acuerdos marco']);
        ClientContract::factory()->count(2)->create(['folder_id' => $folder->id]);

        Livewire::actingAs($admin)
            ->test(Index::class)
            ->assertSee('Acuerdos marco')
            ->assertSee('2 contratos');
    }

    public function test_search_filters_folders_by_name(): void
    {
        $admin = User::factory()->admin()->create();
        ContractFolder::factory()->create(['name' => 'Acuerdos marco']);
        ContractFolder::factory()->create(['name' => 'Otros documentos']);

        Livewire::actingAs($admin)
            ->test(Index::class)
            ->set('search', 'acuerdos')
            ->assertSee('Acuerdos marco')
            ->assertDontSee('Otros documentos');
    }

    public function test_abrir_carpeta_shows_its_contracts(): void
    {
        $admin = User::factory()->admin()->create();
        $folder = ContractFolder::factory()->create();
        ClientContract::factory()->create(['folder_id' => $folder->id, 'original_name' => 'contrato-firmado.pdf']);

        Livewire::actingAs($admin)
            ->test(Index::class)
            ->call('abrirCarpeta', $folder->id)
            ->assertSee('contrato-firmado.pdf');
    }

    public function test_subir_contrato_stores_it_in_the_folder(): void
    {
        Storage::fake('local');

        $admin = User::factory()->admin()->create();
        $folder = ContractFolder::factory()->create();
        $file = UploadedFile::fake()->create('contrato.pdf', 500);

        Livewire::actingAs($admin)
            ->test(Index::class)
            ->call('abrirCarpeta', $folder->id)
            ->set('nuevoContrato', $file)
            ->call('subirContrato');

        $contract = ClientContract::where('folder_id', $folder->id)->firstOrFail();
        $this->assertSame('contrato.pdf', $contract->original_name);
        $this->assertSame($admin->id, $contract->user_id);
        Storage::disk('local')->assertExists($contract->path);
    }

    public function test_eliminar_contrato_removes_it_from_disk_and_db(): void
    {
        Storage::fake('local');

        $admin = User::factory()->admin()->create();
        $folder = ContractFolder::factory()->create();
        $path = UploadedFile::fake()->create('contrato.pdf', 100)->store('client-contracts/'.$folder->id, 'local');
        $contract = ClientContract::factory()->create(['folder_id' => $folder->id, 'path' => $path]);

        Livewire::actingAs($admin)
            ->test(Index::class)
            ->call('abrirCarpeta', $folder->id)
            ->call('eliminarContrato', $contract->id);

        $this->assertDatabaseMissing('client_contracts', ['id' => $contract->id]);
        Storage::disk('local')->assertMissing($path);
    }

    public function test_eliminar_contrato_ignores_a_contract_from_a_different_folder(): void
    {
        $admin = User::factory()->admin()->create();
        $folderA = ContractFolder::factory()->create();
        $folderB = ContractFolder::factory()->create();
        $contract = ClientContract::factory()->create(['folder_id' => $folderB->id]);

        Livewire::actingAs($admin)
            ->test(Index::class)
            ->call('abrirCarpeta', $folderA->id)
            ->call('eliminarContrato', $contract->id);

        $this->assertDatabaseHas('client_contracts', ['id' => $contract->id]);
    }

    public function test_renombrar_carpeta_updates_its_name(): void
    {
        $admin = User::factory()->admin()->create();
        $folder = ContractFolder::factory()->create(['name' => 'Nombre viejo']);

        Livewire::actingAs($admin)
            ->test(Index::class)
            ->call('abrirRenombrarCarpeta', $folder->id)
            ->assertSet('nuevoNombreCarpeta', 'Nombre viejo')
            ->set('nuevoNombreCarpeta', 'Nombre nuevo')
            ->call('renombrarCarpeta')
            ->assertSet('renombrandoCarpetaId', null);

        $this->assertSame('Nombre nuevo', $folder->fresh()->name);
    }

    public function test_renombrar_carpeta_requires_a_name(): void
    {
        $admin = User::factory()->admin()->create();
        $folder = ContractFolder::factory()->create(['name' => 'Nombre viejo']);

        Livewire::actingAs($admin)
            ->test(Index::class)
            ->call('abrirRenombrarCarpeta', $folder->id)
            ->set('nuevoNombreCarpeta', '')
            ->call('renombrarCarpeta')
            ->assertHasErrors(['nuevoNombreCarpeta' => 'required']);

        $this->assertSame('Nombre viejo', $folder->fresh()->name);
    }

    public function test_eliminar_carpeta_deletes_it_and_its_contracts(): void
    {
        Storage::fake('local');

        $admin = User::factory()->admin()->create();
        $folder = ContractFolder::factory()->create();
        $path = UploadedFile::fake()->create('contrato.pdf', 100)->store('client-contracts/'.$folder->id, 'local');
        $contract = ClientContract::factory()->create(['folder_id' => $folder->id, 'path' => $path]);

        Livewire::actingAs($admin)
            ->test(Index::class)
            ->call('eliminarCarpeta', $folder->id);

        $this->assertDatabaseMissing('contract_folders', ['id' => $folder->id]);
        $this->assertDatabaseMissing('client_contracts', ['id' => $contract->id]);
        Storage::disk('local')->assertMissing($path);
    }

    public function test_subir_contrato_saves_the_optional_expiration_date(): void
    {
        Storage::fake('local');

        $admin = User::factory()->admin()->create();
        $folder = ContractFolder::factory()->create();
        $file = UploadedFile::fake()->create('contrato.pdf', 500);

        Livewire::actingAs($admin)
            ->test(Index::class)
            ->call('abrirCarpeta', $folder->id)
            ->set('nuevoContrato', $file)
            ->set('nuevoContratoVence', '2026-12-31')
            ->call('subirContrato');

        $contract = ClientContract::where('folder_id', $folder->id)->firstOrFail();
        $this->assertSame('2026-12-31', $contract->expires_at->format('Y-m-d'));
    }

    public function test_estadisticas_counts_folders_contracts_expired_and_upcoming(): void
    {
        $admin = User::factory()->admin()->create();
        $folder = ContractFolder::factory()->create();
        // Caducado este mes (ya pasó).
        ClientContract::factory()->create(['folder_id' => $folder->id, 'expires_at' => now()->startOfMonth()]);
        // Por vencer (dentro de 30 días).
        ClientContract::factory()->create(['folder_id' => $folder->id, 'expires_at' => now()->addDays(10)]);
        // Sin fecha — no cuenta para ninguno de los dos.
        ClientContract::factory()->create(['folder_id' => $folder->id, 'expires_at' => null]);

        $component = Livewire::actingAs($admin)->test(Index::class);
        $estadisticas = $component->viewData('estadisticas');

        $this->assertSame(1, $estadisticas['carpetas']);
        $this->assertSame(3, $estadisticas['contratos']);
        $this->assertSame(1, $estadisticas['caducadosEsteMes']);
        $this->assertSame(1, $estadisticas['porVencer']);
    }

    public function test_folder_badge_shows_por_vencer_when_a_contract_is_expiring_soon(): void
    {
        $admin = User::factory()->admin()->create();
        $folder = ContractFolder::factory()->create(['name' => 'Sharksia']);
        ClientContract::factory()->create(['folder_id' => $folder->id, 'expires_at' => now()->addDays(5)]);

        Livewire::actingAs($admin)
            ->test(Index::class)
            ->assertSee('Por vencer');
    }

    public function test_folder_badge_shows_sin_alertas_when_no_contract_has_an_expiration_date(): void
    {
        $admin = User::factory()->admin()->create();
        $folder = ContractFolder::factory()->create(['name' => 'Cardini']);
        ClientContract::factory()->create(['folder_id' => $folder->id, 'expires_at' => null]);

        Livewire::actingAs($admin)
            ->test(Index::class)
            ->assertSee('Sin alertas');
    }

    public function test_filtro_tab_con_contratos_hides_empty_folders(): void
    {
        $admin = User::factory()->admin()->create();
        ContractFolder::factory()->create(['name' => 'Con archivos'])
            ->contracts()->save(ClientContract::factory()->make());
        ContractFolder::factory()->create(['name' => 'Vacia']);

        Livewire::actingAs($admin)
            ->test(Index::class)
            ->call('verTab', 'con_contratos')
            ->assertSee('Con archivos')
            ->assertDontSee('Vacia');
    }

    public function test_filtro_tab_vacios_only_shows_empty_folders(): void
    {
        $admin = User::factory()->admin()->create();
        ContractFolder::factory()->create(['name' => 'Con archivos'])
            ->contracts()->save(ClientContract::factory()->make());
        ContractFolder::factory()->create(['name' => 'Vacia']);

        Livewire::actingAs($admin)
            ->test(Index::class)
            ->call('verTab', 'vacios')
            ->assertSee('Vacia')
            ->assertDontSee('Con archivos');
    }

    public function test_ordenar_por_nombre_sorts_folders_alphabetically(): void
    {
        $admin = User::factory()->admin()->create();
        ContractFolder::factory()->create(['name' => 'Zebra']);
        ContractFolder::factory()->create(['name' => 'Aesthetic']);

        $nombres = Livewire::actingAs($admin)
            ->test(Index::class)
            ->call('ordenar', 'nombre')
            ->instance()
            ->carpetas()
            ->pluck('name');

        $this->assertSame(['Aesthetic', 'Zebra'], $nombres->all());
    }

    public function test_ordenar_por_mas_contratos_sorts_descending(): void
    {
        $admin = User::factory()->admin()->create();
        $pocos = ContractFolder::factory()->create(['name' => 'Pocos']);
        ClientContract::factory()->create(['folder_id' => $pocos->id]);
        $muchos = ContractFolder::factory()->create(['name' => 'Muchos']);
        ClientContract::factory()->count(3)->create(['folder_id' => $muchos->id]);

        $nombres = Livewire::actingAs($admin)
            ->test(Index::class)
            ->call('ordenar', 'mas_contratos')
            ->instance()
            ->carpetas()
            ->pluck('name');

        $this->assertSame(['Muchos', 'Pocos'], $nombres->all());
    }

    public function test_ver_lista_switches_to_the_compact_view(): void
    {
        $admin = User::factory()->admin()->create();

        Livewire::actingAs($admin)
            ->test(Index::class)
            ->call('verLista')
            ->assertSet('vistaCarpetas', 'lista')
            ->call('verGrid')
            ->assertSet('vistaCarpetas', 'grid');
    }

    public function test_descargar_contrato_is_admin_only(): void
    {
        Storage::fake('local');

        $user = User::factory()->create(['role' => 'user']);
        $contract = ClientContract::factory()->create();

        $this->actingAs($user)->get(route('contratos.descargar', $contract))->assertForbidden();
    }

    public function test_descargar_contrato_works_for_admin(): void
    {
        Storage::fake('local');

        $admin = User::factory()->admin()->create();
        $path = UploadedFile::fake()->create('contrato.pdf', 100)->store('client-contracts', 'local');
        $contract = ClientContract::factory()->create(['path' => $path]);

        $this->actingAs($admin)->get(route('contratos.descargar', $contract))->assertOk();
    }
}
