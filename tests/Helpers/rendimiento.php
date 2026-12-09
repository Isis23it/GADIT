<?php

use App\Models\Categoria;
use App\Models\Cuenta;
use App\Models\Gasto;

/** Inserta 100 000 gastos sintéticos en lotes de 1 000 para medir RNF-01 y RNF-02. */
function sembrar100kGastos(): void
{
    $catId = Categoria::value('id');
    $cuentaId = Cuenta::value('id');
    $now = now()->toDateTimeString();
    $lote = [];

    for ($i = 0; $i < 100_000; $i++) {
        // Fechas distribuidas en 5 años (2020-2024) para poblar v_gastos_semana con variedad.
        $lote[] = [
            'fecha' => sprintf('%04d-%02d-%02d', 2020 + ($i % 5), ($i % 12) + 1, ($i % 28) + 1),
            'concepto' => 'Gasto de rendimiento',
            'importe_con_iva' => '100.00',
            'estatus_revision' => 'sin_revisar',
            'categoria_id' => $catId,
            'cuenta_id' => $cuentaId,
            'created_at' => $now,
            'updated_at' => $now,
        ];

        if (count($lote) === 1_000) {
            Gasto::insert($lote);
            $lote = [];
        }
    }

    if ($lote) {
        Gasto::insert($lote);
    }
}
