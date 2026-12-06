<?php

use App\Models\Categoria;
use App\Models\Cuenta;

/** Llena los cinco campos obligatorios del formulario de gasto; `$cambios` pisa cualquiera. */
function llenarGasto($componente, array $cambios = [])
{
    $categoria = Categoria::factory()->create();
    $cuenta = Cuenta::factory()->create();

    $datos = [
        'fecha' => now('America/Mexico_City')->toDateString(),
        'importe' => '1,160.00',
        'concepto' => 'Compra de concreto',
        'categoriaId' => $categoria->id,
        'cuentaId' => $cuenta->id,
        ...$cambios,
    ];

    foreach ($datos as $campo => $valor) {
        $componente->set($campo, $valor);
    }

    return $componente;
}
