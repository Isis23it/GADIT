<?php

use App\Enums\EstatusCuentaPorPagar;

it('TDD §9: EstatusCuentaPorPagar tiene los valores y etiquetas del TDD', function () {
    $etiquetas = collect(EstatusCuentaPorPagar::cases())
        ->mapWithKeys(fn ($caso) => [$caso->value => $caso->label()])
        ->all();

    expect($etiquetas)->toBe([
        'vigente' => 'Vigente',
        'cancelada' => 'Cancelada',
    ]);
});
