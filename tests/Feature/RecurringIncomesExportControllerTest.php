<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\RecurringIncome;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RecurringIncomesExportControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_are_redirected_to_login(): void
    {
        $this->get(route('facturas.clientes-fijos.exportar'))->assertRedirect(route('login'));
    }

    public function test_non_admin_gets_a_real_403(): void
    {
        $user = User::factory()->create(['role' => 'user']);

        $this->actingAs($user)->get(route('facturas.clientes-fijos.exportar'))->assertForbidden();
    }

    public function test_it_streams_a_csv_with_the_recurring_incomes(): void
    {
        $admin = User::factory()->admin()->create();
        $client = Client::factory()->create(['name' => 'Universo']);
        RecurringIncome::factory()->create(['client_id' => $client->id, 'service' => 'Redes sociales', 'amount' => 180, 'recurrence' => 'mensual']);

        $response = $this->actingAs($admin)->get(route('facturas.clientes-fijos.exportar'));

        $response->assertOk();
        $response->assertHeader('content-type', 'text/csv; charset=UTF-8');

        $content = $response->streamedContent();
        $this->assertStringContainsString('Universo', $content);
        $this->assertStringContainsString('Redes sociales', $content);
        $this->assertStringContainsString('180.00', $content);
    }
}
