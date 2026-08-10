<?php

namespace Tests\Feature\Livewire;

use App\Livewire\Tablero\Galeria;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class GaleriaTest extends TestCase
{
    use RefreshDatabase;

    public function test_mount_aborts_with_403_for_a_non_admin(): void
    {
        $user = User::factory()->create();

        Livewire::actingAs($user)
            ->test(Galeria::class)
            ->assertForbidden();
    }

    public function test_empleados_lists_non_bot_non_archived_users(): void
    {
        $admin = User::factory()->admin()->create();
        $empleado = User::factory()->create(['name' => 'Ana']);
        $bot = User::factory()->create(['name' => 'Bot', 'is_bot' => true]);

        $nombres = Livewire::actingAs($admin)
            ->test(Galeria::class)
            ->instance()
            ->empleados()
            ->pluck('name');

        $this->assertTrue($nombres->contains('Ana'));
        $this->assertTrue($nombres->contains($admin->name));
        $this->assertFalse($nombres->contains('Bot'));
    }

    public function test_the_card_shows_the_employees_avatar_photo_when_set(): void
    {
        $admin = User::factory()->admin()->create();
        User::factory()->create(['name' => 'Ana', 'avatar_path' => 'avatars/ana.jpg']);

        Livewire::actingAs($admin)
            ->test(Galeria::class)
            ->assertSee('avatars/ana.jpg', false);
    }

    public function test_archivar_hides_the_employee_from_the_gallery(): void
    {
        $admin = User::factory()->admin()->create();
        $empleado = User::factory()->create(['name' => 'Ana']);

        Livewire::actingAs($admin)
            ->test(Galeria::class)
            ->call('archivar', $empleado->id);

        $this->assertNotNull($empleado->fresh()->board_archived_at);
    }

    public function test_desarchivar_shows_the_employee_again(): void
    {
        $admin = User::factory()->admin()->create();
        $empleado = User::factory()->create(['name' => 'Ana', 'board_archived_at' => now()]);

        $component = Livewire::actingAs($admin)->test(Galeria::class);
        $component->call('desarchivar', $empleado->id);

        $this->assertNull($empleado->fresh()->board_archived_at);
        $this->assertTrue($component->instance()->empleados()->contains('id', $empleado->id));
    }

    public function test_guardar_alias_sets_a_display_name(): void
    {
        $admin = User::factory()->admin()->create();
        $empleado = User::factory()->create(['name' => 'Ana García']);

        Livewire::actingAs($admin)
            ->test(Galeria::class)
            ->call('abrirRenombrar', $empleado->id)
            ->set('nuevoAlias', 'Equipo Diseño')
            ->call('guardarAlias');

        $this->assertSame('Equipo Diseño', $empleado->fresh()->board_alias);
        $this->assertSame('Equipo Diseño', $empleado->fresh()->boardDisplayName());
    }

    public function test_guardar_alias_can_clear_it_back_to_the_real_name(): void
    {
        $admin = User::factory()->admin()->create();
        $empleado = User::factory()->create(['name' => 'Ana García', 'board_alias' => 'Alias viejo']);

        Livewire::actingAs($admin)
            ->test(Galeria::class)
            ->call('abrirRenombrar', $empleado->id)
            ->set('nuevoAlias', '')
            ->call('guardarAlias');

        $this->assertNull($empleado->fresh()->board_alias);
        $this->assertSame('Ana García', $empleado->fresh()->boardDisplayName());
    }
}
