<?php

namespace App\Models\Vistas;

/** Una fila de `v_complementos_pendientes`: cobros de facturas PPD sin Complemento de Pago (RF-44, RN-04). */
class ComplementoPendiente extends VistaSoloLectura
{
    protected $table = 'v_complementos_pendientes';

    protected $primaryKey = 'cobro_id';

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'fecha' => 'date',
            'monto' => 'decimal:2',
        ];
    }
}
