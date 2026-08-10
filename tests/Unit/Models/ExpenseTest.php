<?php

use App\Models\Expense;

test('categoriaEsFija clasifica hosting, servicios y nomina como fijos', function () {
    expect(Expense::categoriaEsFija('hosting_servidores'))->toBeTrue()
        ->and(Expense::categoriaEsFija('servicios'))->toBeTrue()
        ->and(Expense::categoriaEsFija('nomina'))->toBeTrue();
});

test('categoriaEsFija clasifica herramientas, marketing y otros como variables', function () {
    expect(Expense::categoriaEsFija('herramientas'))->toBeFalse()
        ->and(Expense::categoriaEsFija('marketing'))->toBeFalse()
        ->and(Expense::categoriaEsFija('otros'))->toBeFalse();
});
