<?php

namespace Tests\Feature\Livewire;

use App\Livewire\Facturas\RecurringIncomeModal;
use App\Models\Client;
use App\Models\RecurringIncome;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class RecurringIncomeModalTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_creates_a_recurring_income_and_dispatches_the_saved_event(): void
    {
        $user = User::factory()->create();
        $client = Client::factory()->create(['name' => 'Universo']);

        Livewire::actingAs($user)
            ->test(RecurringIncomeModal::class)
            ->set('clientId', (string) $client->id)
            ->set('service', 'Redes sociales')
            ->set('amount', '180')
            ->set('recurrence', 'mensual')
            ->call('guardar')
            ->assertDispatched('ingreso-fijo-guardado', wasCreated: true);

        $income = RecurringIncome::where('client_id', $client->id)->firstOrFail();
        $this->assertSame('Redes sociales', $income->service);
        $this->assertSame(180.0, (float) $income->amount);
        $this->assertSame('mensual', $income->recurrence);
    }

    public function test_it_requires_the_mandatory_fields(): void
    {
        $user = User::factory()->create();

        Livewire::actingAs($user)
            ->test(RecurringIncomeModal::class)
            ->set('clientId', '')
            ->set('service', '')
            ->set('amount', '')
            ->call('guardar')
            ->assertHasErrors(['clientId', 'service', 'amount']);
    }

    public function test_editing_prefills_the_form(): void
    {
        $user = User::factory()->create();
        $client = Client::factory()->create();
        $income = RecurringIncome::factory()->create([
            'client_id' => $client->id,
            'service' => 'Mantenimiento web',
            'amount' => 200,
            'recurrence' => 'variable',
        ]);

        Livewire::actingAs($user)
            ->test(RecurringIncomeModal::class, ['recurringIncomeId' => $income->id])
            ->assertSet('clientId', (string) $client->id)
            ->assertSet('service', 'Mantenimiento web')
            ->assertSet('amount', '200.00')
            ->assertSet('recurrence', 'variable');
    }

    public function test_editing_updates_the_recurring_income(): void
    {
        $user = User::factory()->create();
        $income = RecurringIncome::factory()->create(['amount' => 100]);

        Livewire::actingAs($user)
            ->test(RecurringIncomeModal::class, ['recurringIncomeId' => $income->id])
            ->set('amount', '250')
            ->call('guardar')
            ->assertDispatched('ingreso-fijo-guardado', wasCreated: false);

        $this->assertSame(250.0, (float) $income->fresh()->amount);
    }

    public function test_cerrar_dispatches_the_close_event(): void
    {
        $user = User::factory()->create();

        Livewire::actingAs($user)
            ->test(RecurringIncomeModal::class)
            ->call('cerrar')
            ->assertDispatched('cerrar-modal-ingreso-fijo');
    }
}
