<?php

use App\View\Components\Badge;

/**
 * `App\View\Components\Badge` centraliza el mapeo estado→color (brief Fase 3,
 * punto 7). Debe aceptar tanto los valores ya humanizados por los accessors
 * de dominio (Project::status) como los valores crudos de columna enum
 * (Client::status, Invoice::status), y no debe romperse ante un valor nuevo.
 */
test('normaliza un status humanizado con acentos (Project::status)', function () {
    $badge = new Badge('Revisión');

    expect($badge->label)->toBe('Revisión')
        ->and($badge->classes)->toContain('amber');
});

test('normaliza un status crudo en snake_case (Client::status)', function () {
    $badge = new Badge('con_deuda');

    expect($badge->label)->toBe('Con deuda')
        ->and($badge->classes)->toContain('red');
});

test('normaliza un status crudo de factura (Invoice::status)', function () {
    $badge = new Badge('pagada');

    expect($badge->label)->toBe('Pagado')
        ->and($badge->classes)->toContain('emerald');
});

test('normaliza un status de egreso (Expense::status)', function () {
    $badge = new Badge('pagado');

    expect($badge->label)->toBe('Pagado')
        ->and($badge->classes)->toContain('emerald');
});

test('normaliza un status de vigencia de carpeta de contratos', function () {
    expect((new Badge('por_vencer'))->classes)->toContain('amber')
        ->and((new Badge('vencido'))->classes)->toContain('red')
        ->and((new Badge('vigente'))->classes)->toContain('emerald');
});

test('es insensible a mayúsculas y espacios sobrantes', function () {
    $badge = new Badge('  EN_PROGRESO  ');

    expect($badge->label)->toBe('En Progreso');
});

test('un status desconocido no rompe: cae a gris con una etiqueta derivada', function () {
    $badge = new Badge('algo_nuevo');

    expect($badge->label)->toBe('Algo Nuevo')
        ->and($badge->classes)->toBe('bg-gray-100 text-gray-500 dark:bg-gray-700 dark:text-gray-300');
});
