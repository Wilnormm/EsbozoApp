<?php

namespace Tests\Feature;

use App\Models\PayrollPayment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PayrollPaymentPdfControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_are_redirected_to_login(): void
    {
        $payment = PayrollPayment::factory()->create();

        $this->get(route('nomina.pagos.pdf', $payment))->assertRedirect(route('login'));
    }

    public function test_the_owning_employee_can_download_their_own_receipt(): void
    {
        $employee = User::factory()->create();
        $payment = PayrollPayment::factory()->create(['user_id' => $employee->id]);

        $response = $this->actingAs($employee)->get(route('nomina.pagos.pdf', $payment));

        $response->assertOk();
        $response->assertHeader('content-type', 'application/pdf');
        $this->assertStringStartsWith('%PDF', $response->getContent());
    }

    public function test_the_admin_can_download_any_employees_receipt(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $payment = PayrollPayment::factory()->create();

        $this->actingAs($admin)->get(route('nomina.pagos.pdf', $payment))->assertOk();
    }

    public function test_a_different_non_admin_employee_cannot_download_someone_elses_receipt(): void
    {
        $employee = User::factory()->create();
        $otherEmployee = User::factory()->create();
        $payment = PayrollPayment::factory()->create(['user_id' => $otherEmployee->id]);

        $this->actingAs($employee)->get(route('nomina.pagos.pdf', $payment))->assertForbidden();
    }

    /**
     * Regresión: `$payment->user` es null si el empleado dueño del pago fue
     * eliminado (SoftDeletes en App\Models\User) — el PDF debe seguir
     * generándose para el admin en vez de tirar "Attempt to read property
     * 'name' on null".
     */
    public function test_admin_can_download_a_receipt_of_a_deleted_employee(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $employee = User::factory()->create();
        $payment = PayrollPayment::factory()->create(['user_id' => $employee->id]);
        $employee->delete();

        $response = $this->actingAs($admin)->get(route('nomina.pagos.pdf', $payment));

        $response->assertOk();
        $this->assertStringStartsWith('%PDF', $response->getContent());
    }
}
