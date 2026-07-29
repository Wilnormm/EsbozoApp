<?php

namespace App\Livewire\Calculadora;

use App\Models\OverheadExpense;
use App\Models\User;
use Illuminate\Support\Collection;
use Livewire\Attributes\Layout;
use Livewire\Component;

/**
 * Calculadora de costo de producción por empleado — sección propia del
 * sidebar (brief: "esa calculadora de gastos debe ser un apartado
 * diferente en el sidebar, así como finanzas, proyectos, etc"), separada
 * del Cotizador de precios (ese vive dentro de Finanzas, junto a "+
 * Factura" — ver `App\Livewire\Facturas\*`).
 *
 * Cálculo individual por empleado (brief: "se debe poder seleccionar
 * individualmente cada empleado y hacer el cálculo individual, no todos
 * juntos"): se elige UN empleado y se muestra su tarifa de día/hora,
 * derivada de `salary` sobre un mes de 30 días y una jornada de 8 horas,
 * más los gastos fijos de operar la agencia ese día/hora (Internet/Luz/
 * Oficina, ver `App\Models\OverheadExpense`) — ese gasto se suma COMPLETO,
 * no se reparte entre empleados: es lo que le cuesta a la empresa operar
 * ese período sin importar cuántos empleados estén trabajando en él.
 *
 * Admin-only: expone el salario de cada empleado.
 */
#[Layout('layouts.app')]
class Index extends Component
{
    public string $empleadoId = '';

    /**
     * Valor a cobrar por el proyecto (brief: "debe poder agregarse el valor
     * del proyecto para sacar el cálculo de la ganancia por el empleado") —
     * junto con `$cantidad`/`$unidad` (tiempo estimado), determina la
     * ganancia real: valor del proyecto menos el costo real del empleado
     * para ese tiempo.
     */
    public string $valorProyecto = '';

    public string $cantidad = '1';

    /** @var 'horas'|'dias' */
    public string $unidad = 'horas';

    public string $internetInput = '';

    public string $luzInput = '';

    public string $oficinaInput = '';

    public bool $editandoGastos = false;

    public ?string $flashMessage = null;

    public function mount(): void
    {
        abort_if(auth()->user()->role !== 'admin', 403);

        $gastos = $this->gastosActuales();
        $this->internetInput = (string) $gastos->internet;
        $this->luzInput = (string) $gastos->luz;
        $this->oficinaInput = (string) $gastos->oficina;
    }

    private function gastosActuales(): OverheadExpense
    {
        return OverheadExpense::latestSetting() ?? new OverheadExpense([
            'internet' => 0,
            'luz' => 0,
            'oficina' => 0,
        ]);
    }

    public function toggleEditarGastos(): void
    {
        $this->editandoGastos = ! $this->editandoGastos;
    }

    public function guardarGastos(): void
    {
        abort_if(auth()->user()->role !== 'admin', 403);

        $this->validate([
            'internetInput' => ['required', 'numeric', 'min:0'],
            'luzInput' => ['required', 'numeric', 'min:0'],
            'oficinaInput' => ['required', 'numeric', 'min:0'],
        ], [
            'internetInput.required' => 'Ingresa el gasto de Internet.',
            'luzInput.required' => 'Ingresa el gasto de Luz.',
            'oficinaInput.required' => 'Ingresa el gasto de Oficina.',
        ]);

        OverheadExpense::create([
            'internet' => $this->internetInput,
            'luz' => $this->luzInput,
            'oficina' => $this->oficinaInput,
            'created_by' => auth()->id(),
        ]);

        $this->editandoGastos = false;
        $this->flashMessage = 'Gastos fijos actualizados correctamente.';
    }

    /**
     * @return Collection<int, User>
     */
    public function empleadosDisponibles(): Collection
    {
        return User::where('status', 'activo')
            ->where('is_bot', false)
            ->whereNotNull('salary')
            ->where('salary', '>', 0)
            ->orderBy('name')
            ->get();
    }

    /**
     * Tarifas del empleado elegido en `$empleadoId` (día/hora, con y sin
     * gastos fijos), más el costo real y la ganancia del proyecto cotizado
     * en `$valorProyecto`/`$cantidad`/`$unidad` — null si todavía no se ha
     * seleccionado ningún empleado.
     *
     * @return array{user: User, dia: float, hora: float, diaGastos: float, horaGastos: float, costoReal: float, ganancia: float}|null
     */
    public function calculo(): ?array
    {
        if ($this->empleadoId === '') {
            return null;
        }

        $user = $this->empleadosDisponibles()->firstWhere('id', (int) $this->empleadoId);

        if (! $user) {
            return null;
        }

        $gastos = $this->gastosActuales();
        $dia = round((float) $user->salary / 30, 2);
        $hora = round($dia / 8, 2);
        $diaGastos = round($dia + $gastos->totalDiario(), 2);
        $horaGastos = round($hora + $gastos->totalHorario(), 2);

        $tarifa = $this->unidad === 'dias' ? $diaGastos : $horaGastos;
        $costoReal = round($tarifa * (float) $this->cantidad, 2);
        $ganancia = round((float) $this->valorProyecto - $costoReal, 2);

        return [
            'user' => $user,
            'dia' => $dia,
            'hora' => $hora,
            'diaGastos' => $diaGastos,
            'horaGastos' => $horaGastos,
            'costoReal' => $costoReal,
            'ganancia' => $ganancia,
        ];
    }

    public function render()
    {
        return view('livewire.calculadora.index', [
            'gastos' => $this->gastosActuales(),
            'empleados' => $this->empleadosDisponibles(),
            'calculo' => $this->calculo(),
        ]);
    }
}
