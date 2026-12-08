<?php

namespace App\Models\Vistas;

use Illuminate\Support\Carbon;

/**
 * Una fila de `v_complementos_pendientes`: cobros de facturas PPD sin Complemento de Pago (RF-44, RN-04).
 *
 * @property int $cobro_id
 * @property string $folio
 * @property string|null $factura_uuid
 * @property Carbon $fecha
 * @property string $monto
 * @property string|null $forma_pago
 * @property int|null $factura_id Solo cuando el listado lo une desde `cobros`.
 * @property string|null $cliente_nombre Solo cuando el listado lo une desde `clientes`.
 */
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
