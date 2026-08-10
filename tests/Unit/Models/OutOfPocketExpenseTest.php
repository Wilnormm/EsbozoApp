<?php

use App\Models\OutOfPocketExpense;

test('categoriaIcono maps each category to its icon', function () {
    expect(OutOfPocketExpense::categoriaIcono('tarjeta'))->toBe('credit-card')
        ->and(OutOfPocketExpense::categoriaIcono('luz'))->toBe('bolt')
        ->and(OutOfPocketExpense::categoriaIcono('internet'))->toBe('wifi')
        ->and(OutOfPocketExpense::categoriaIcono('agua'))->toBe('droplet')
        ->and(OutOfPocketExpense::categoriaIcono('software'))->toBe('layers');
});

test('categoriaIcono falls back to dots for otro/unknown categories', function () {
    expect(OutOfPocketExpense::categoriaIcono('otro'))->toBe('dots')
        ->and(OutOfPocketExpense::categoriaIcono('algo_nuevo'))->toBe('dots');
});
