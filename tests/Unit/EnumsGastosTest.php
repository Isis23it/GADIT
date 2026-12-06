<?php

use App\Enums\EstatusRevision;

it('TDD §9: EstatusRevision tiene los valores y etiquetas del TDD', function () {
    $etiquetas = collect(EstatusRevision::cases())
        ->mapWithKeys(fn ($caso) => [$caso->value => $caso->label()])
        ->all();

    expect($etiquetas)->toBe([
        'sin_revisar' => 'Sin revisar',
        'revisado' => 'Revisado',
        'falta_comprobante' => 'Falta comprobante',
    ]);
});
