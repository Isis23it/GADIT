<?php

use App\Models\Proveedor;

/** Datos válidos para CrearCuentaPorPagar; `$cambios` pisa cualquier campo. */
function datosDeCxp(array $cambios = []): array
{
    return [
        'proveedor_id' => Proveedor::factory()->create()->id,
        'fecha' => '2026-01-15',
        'importe' => '10000.00',
        'iva' => '0.00',
        ...$cambios,
    ];
}
