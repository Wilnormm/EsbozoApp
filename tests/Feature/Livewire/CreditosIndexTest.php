<?php

namespace Tests\Feature\Livewire;

use App\Livewire\Creditos\DeudaModal;
use App\Livewire\Creditos\Index;
use App\Models\Debt;
use App\Models\DebtPayment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class CreditosIndexTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_regular_user_cannot_access_the_route(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get('/creditos')->assertForbidden();
    }

    public function test_an_admin_can_access_the_route(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->get('/creditos')->assertOk();
    }

    public function test_lists_debts_and_credits(): void
    {
        $admin = User::factory()->admin()->create();
        Debt::factory()->deuda()->create();
        Debt::factory()->credito()->create();

        Livewire::actingAs($admin)
            ->test(Index::class)
            ->assertViewHas('debts', fn ($debts) => $debts->total() === 2);
    }

    public function test_tipo_filter_only_shows_matching_records(): void
    {
        $admin = User::factory()->admin()->create();
        $deuda = Debt::factory()->deuda()->create();
        Debt::factory()->credito()->create();

        Livewire::actingAs($admin)
            ->test(Index::class)
            ->set('tipoFiltro', 'deuda')
            ->assertViewHas('debts', fn ($debts) => $debts->pluck('id')->all() === [$deuda->id]);
    }

    public function test_creating_a_debt_persists_it_and_closes_the_modal(): void
    {
        $admin = User::factory()->admin()->create();

        Livewire::actingAs($admin)
            ->test(Index::class)
            ->call('crear', 'deuda')
            ->assertSet('showFormModal', true);

        Livewire::actingAs($admin)
            ->test(DeudaModal::class, ['debtId' => null, 'tipoPreseleccionado' => 'deuda'])
            ->set('name', 'Proveedor X')
            ->set('totalAmount', '600')
            ->call('guardar')
            ->assertDispatched('deuda-guardada');

        $this->assertDatabaseHas('debts', [
            'name' => 'Proveedor X',
            'type' => 'deuda',
            'total_amount' => 600,
        ]);
    }

    public function test_registering_payments_reduces_the_remaining_balance_until_it_reaches_zero(): void
    {
        $admin = User::factory()->admin()->create();
        $debt = Debt::factory()->deuda()->create(['total_amount' => 600]);

        $component = Livewire::actingAs($admin)
            ->test(DeudaModal::class, ['debtId' => $debt->id])
            ->set('nuevoPagoMonto', '100')
            ->set('nuevoPagoFecha', '2026-09-01')
            ->call('agregarPago')
            ->assertViewHas('saldoPendiente', 500.0);

        $component
            ->set('nuevoPagoMonto', '100')
            ->set('nuevoPagoFecha', '2026-10-01')
            ->call('agregarPago')
            ->assertViewHas('saldoPendiente', 400.0);

        $this->assertSame(2, DebtPayment::where('debt_id', $debt->id)->count());

        DebtPayment::create([
            'debt_id' => $debt->id,
            'amount' => 400,
            'payment_date' => '2026-11-01',
        ]);

        $debt->refresh();
        $this->assertSame(0.0, $debt->saldoPendiente());
        $this->assertTrue($debt->estaSaldada());
    }

    public function test_deleting_a_debt_soft_deletes_it_and_removes_it_from_the_listing(): void
    {
        $admin = User::factory()->admin()->create();
        $debt = Debt::factory()->create();
        DebtPayment::factory()->create(['debt_id' => $debt->id]);

        Livewire::actingAs($admin)
            ->test(Index::class)
            ->call('confirmarEliminar', $debt->id)
            ->call('eliminar')
            ->assertViewHas('debts', fn ($debts) => $debts->total() === 0);

        $this->assertSoftDeleted('debts', ['id' => $debt->id]);
    }
}
