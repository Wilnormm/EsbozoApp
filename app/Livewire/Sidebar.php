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
            ['label' => 'Clientes', 'route' => 'clientes.index', 'icon' => 'users'],
            ['label' => 'Proyectos', 'route' => 'proyectos.index', 'icon' => 'folder'],
            // No confundir con "Escritorio" de arriba (Dashboard) — este es
            // el tablero "Trello" personal de tareas (Fase 4).
            ['label' => 'Mi tablero', 'route' => 'tablero.index', 'icon' => 'compass'],
            ['label' => 'Archivo', 'route' => 'archivo.index', 'icon' => 'archive'],
        ];
    }

    public function render()
    {
        $user = auth()->user();
        $items = $this->baseItems();

        if ($user?->role === 'admin') {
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
