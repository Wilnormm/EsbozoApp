<?php

namespace App\Livewire;

use Livewire\Component;

class Sidebar extends Component
{
    /**
     * Ítems del menú principal. "Usuarios" se agrega condicionalmente en
     * render() solo si el usuario autenticado es admin — debe estar
     * realmente ausente del árbol renderizado para role=user, no solo
     * ocultado por CSS.
     *
     * @return array<int, array{label: string, route: string, icon: string}>
     */
    protected function baseItems(): array
    {
        return [
            ['label' => 'Escritorio', 'route' => 'dashboard', 'icon' => 'grid'],
            ['label' => 'Proyectos', 'route' => 'proyectos.index', 'icon' => 'folder'],
        ];
    }

    public function render()
    {
        $user = auth()->user();
        $items = $this->baseItems();

        // "Tableros" (brief: "cada empleado cuente con una tarjeta
        // personalizada, al hacer click se entra al tablero de tareas del
        // empleado") — el admin ve la galería de empleados
        // (App\Livewire\Tablero\Galeria), un empleado normal sigue entrando
        // directo a su propio tablero (App\Livewire\Tablero\Index), mismo
        // ítem visual, ruta distinta según el rol. `activePattern` cubre
        // ambas rutas de tablero (galería Y tablero individual) para que
        // este ítem siga marcado como activo mientras el admin navega
        // dentro del tablero de un empleado.
        $items[] = [
            'label' => 'Tableros',
            'route' => $user?->role === 'admin' ? 'tablero.galeria' : 'tablero.index',
            'icon' => 'compass',
            'activePattern' => 'tablero.*',
        ];

        if ($user?->role === 'admin') {
            // Admin-only (brief: "los empleados con rol de usuario no deben
            // tener acceso a la pantalla de clientes de ninguna manera").
            // Insertado justo después de "Escritorio" (mismo lugar que
            // ocupaba en baseItems()) para no reordenar el resto del menú.
            array_splice($items, 1, 0, [[
                'label' => 'Clientes',
                'route' => 'clientes.index',
                'icon' => 'users',
            ]]);

            // "Finanzas" agrupa Ingresos/Egresos/Reportes/Nómina como
            // pestañas internas — admin-only (brief: "los usuarios no deben
            // tener acceso a finanzas"), así que se agrega aquí en vez de
            // en baseItems().
            $items[] = ['label' => 'Finanzas', 'route' => 'facturas.index', 'icon' => 'invoice'];
            // Costo de producción por empleado (brief: "esa calculadora de
            // gastos debe ser un apartado diferente en el sidebar, así como
            // finanzas, proyectos, etc") — admin-only, expone salarios.
            $items[] = ['label' => 'Calculadora', 'route' => 'calculadora.index', 'icon' => 'calculator'];
            // Admin-only (brief: "solo visible para el administrador").
            $items[] = ['label' => 'Contratos', 'route' => 'contratos.index', 'icon' => 'folder'];
            // Admin-only (brief: "Visualizar solo para administradores").
            $items[] = ['label' => 'Créditos y Deudas', 'route' => 'creditos.index', 'icon' => 'credit-card'];
            $items[] = ['label' => 'Usuarios', 'route' => 'usuarios.index', 'icon' => 'user-group'];
        } else {
            // "Mis pagos" es la vista personal del empleado — el admin
            // gestiona todos los pagos desde "Nómina", no necesita este
            // enlace en su propio sidebar (brief: "visible solo para el
            // usuario, no para el administrador").
            $items[] = ['label' => 'Mis pagos', 'route' => 'nomina.mis-pagos', 'icon' => 'download'];
        }

        return view('livewire.sidebar', [
            'items' => $items,
            'user' => $user,
        ]);
    }
}
