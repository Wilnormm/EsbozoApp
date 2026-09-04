<?php

namespace Tests\Feature\Livewire;

use App\Livewire\Sidebar;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class SidebarTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_user_sees_usuarios_link(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        Livewire::actingAs($admin)
            ->test(Sidebar::class)
            ->assertSee('Usuarios')
            ->assertSee('Escritorio')
            ->assertSee('Clientes');
    }

    public function test_non_admin_user_does_not_see_usuarios_link(): void
    {
        $user = User::factory()->create(['role' => 'user']);

        Livewire::actingAs($user)
            ->test(Sidebar::class)
            ->assertDontSee('Usuarios')
            ->assertSee('Escritorio');
    }

    public function test_only_admin_sees_the_clientes_link(): void
    {
        // Brief: "los empleados con rol de usuario no deben tener acceso a
        // la pantalla de clientes de ninguna manera. Solo debe ser visible
        // para el administrador" — mismo criterio que /contratos.
        $admin = User::factory()->create(['role' => 'admin']);
        $user = User::factory()->create(['role' => 'user']);

        Livewire::actingAs($admin)->test(Sidebar::class)->assertSee('Clientes');
        Livewire::actingAs($user)->test(Sidebar::class)->assertDontSee('Clientes');
    }

    public function test_only_admin_sees_the_finanzas_link(): void
    {
        // Brief: "los usuarios no deben tener acceso a finanzas" — el link
        // ahora es admin-only (antes lo veía cualquiera), mismo criterio que
        // routes/web.php (middleware 'admin' en facturas.index).
        $admin = User::factory()->create(['role' => 'admin']);
        $user = User::factory()->create(['role' => 'user']);

        Livewire::actingAs($admin)->test(Sidebar::class)->assertSee('Finanzas')->assertDontSee('Facturas');
        Livewire::actingAs($user)->test(Sidebar::class)->assertDontSee('Finanzas');
    }

    public function test_only_admin_sees_the_contratos_link(): void
    {
        // Brief: "sección de contratos de clientes solo visible para el
        // administrador".
        $admin = User::factory()->create(['role' => 'admin']);
        $user = User::factory()->create(['role' => 'user']);

        Livewire::actingAs($admin)->test(Sidebar::class)->assertSee('Contratos');
        Livewire::actingAs($user)->test(Sidebar::class)->assertDontSee('Contratos');
    }

    public function test_only_admin_sees_the_calculadora_link(): void
    {
        // Brief: "esa calculadora de gastos debe ser un apartado diferente
        // en el sidebar" — separado de Finanzas, admin-only (expone salarios).
        $admin = User::factory()->create(['role' => 'admin']);
        $user = User::factory()->create(['role' => 'user']);

        Livewire::actingAs($admin)->test(Sidebar::class)->assertSee('Calculadora');
        Livewire::actingAs($user)->test(Sidebar::class)->assertDontSee('Calculadora');
    }

    public function test_tableros_link_points_to_the_gallery_for_an_admin_and_own_board_for_an_employee(): void
    {
        // Brief: "cada empleado cuente con una tarjeta personalizada, al
        // hacer click en esa tarjeta se entra al tablero de tareas del
        // empleado" — el admin ve la galería, un empleado normal entra
        // directo a su propio tablero (ver App\Livewire\Tablero\Galeria).
        $admin = User::factory()->create(['role' => 'admin']);
        $user = User::factory()->create(['role' => 'user']);

        Livewire::actingAs($admin)
            ->test(Sidebar::class)
            ->assertSee('Tableros')
            ->assertSee(route('tablero.galeria'), false);

        Livewire::actingAs($user)
            ->test(Sidebar::class)
            ->assertSee('Tableros')
            ->assertSee(route('tablero.index'), false);
    }

    public function test_reportes_is_no_longer_a_standalone_sidebar_item(): void
    {
        $user = User::factory()->create(['role' => 'user']);

        Livewire::actingAs($user)
            ->test(Sidebar::class)
            ->assertDontSee('Reportes');
    }

    public function test_servicios_is_not_a_sidebar_item_for_anyone(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $user = User::factory()->create(['role' => 'user']);

        Livewire::actingAs($admin)->test(Sidebar::class)->assertDontSee('Servicios');
        Livewire::actingAs($user)->test(Sidebar::class)->assertDontSee('Servicios');
    }

    public function test_non_admin_user_sees_mis_pagos_link(): void
    {
        $user = User::factory()->create(['role' => 'user']);

        Livewire::actingAs($user)
            ->test(Sidebar::class)
            ->assertSee('Mis pagos');
    }

    public function test_admin_user_does_not_see_mis_pagos_link(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        Livewire::actingAs($admin)
            ->test(Sidebar::class)
            ->assertDontSee('Mis pagos');
    }

    public function test_chat_is_not_a_sidebar_item_for_anyone(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $user = User::factory()->create(['role' => 'user']);

        // El chat ahora es una burbuja flotante (App\Livewire\Chat\Widget),
        // no un ítem de sidebar — ver ChatWidgetTest.
        Livewire::actingAs($admin)->test(Sidebar::class)->assertDontSee('Chat');
        Livewire::actingAs($user)->test(Sidebar::class)->assertDontSee('Chat');
    }
}
