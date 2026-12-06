<?php

use App\Models\Categoria;
use App\Models\Cuenta;

/** Datos válidos para CrearGasto y EditarGasto; `$cambios` pisa cualquier campo. */
function datosDeGasto(array $cambios = []): array
{
    return [
        'fecha' => now('America/Mexico_City')->toDateString(),
        'concepto' => 'Compra de concreto',
        'importe_con_iva' => '1160.00',
        'categoria_id' => Categoria::factory()->create()->id,
        'cuenta_id' => Cuenta::factory()->create()->id,
        ...$cambios,
    ];
}

/** Los ids de una lista de gastos, para pasarlos a las acciones masivas. */
function idsDe(iterable $gastos): array
{
    return collect($gastos)->pluck('id')->all();
}
