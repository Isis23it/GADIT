<?php

namespace App\Models\Vistas;

use App\Enums\EstatusCuentaPorPagar;

/**
 * Una fila de `v_cuentas_por_pagar`: saldo y datos bancarios del proveedor (RF-50, RN-16).
 *
 * @property int $id
 * @property int $proveedor_id
 * @property string $proveedor
 * @property int|null $proyecto_id
 * @property string $fecha
 * @property string|null $fecha_vencimiento
 * @property string|null $concepto
 * @property string $importe
 * @property string $iva
 * @property string $total
 * @property string $pagado
 * @property string $saldo
 * @property EstatusCuentaPorPagar $estatus
 * @property int|null $datos_bancarios_id
 * @property string|null $banco
 * @property string|null $clabe_ultimos4
 * @property string|null $titular_cuenta
 */
class CuentaPorPagarResumen extends VistaSoloLectura
{
    protected $table = 'v_cuentas_por_pagar';

    protected $primaryKey = 'id';

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'fecha' => 'date',
            'fecha_vencimiento' => 'date',
            'importe' => 'decimal:2',
            'iva' => 'decimal:2',
            'total' => 'decimal:2',
            'pagado' => 'decimal:2',
            'saldo' => 'decimal:2',
            'estatus' => EstatusCuentaPorPagar::class,
        ];
    }
}
