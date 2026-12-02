<?php

namespace App\Models\Vistas;

use App\Enums\EstatusFactura;
use App\Enums\MetodoPago;
use App\Enums\SituacionFactura;
use App\Enums\TipoFactura;

/** Una fila de `v_facturas`: retención, subtotal, IVA, total, cobrado, saldo y situación (RF-42, RN-02, RN-07). */
class FacturaResumen extends VistaSoloLectura
{
    protected $table = 'v_facturas';

    protected $primaryKey = 'id';

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'metodo_pago' => MetodoPago::class,
            'tipo' => TipoFactura::class,
            'estatus' => EstatusFactura::class,
            'situacion' => SituacionFactura::class,
            'fecha_emision' => 'date',
            'fecha_vencimiento' => 'date',
            'importe' => 'decimal:2',
            'retencion' => 'decimal:2',
            'subtotal' => 'decimal:2',
            'iva' => 'decimal:2',
            'total' => 'decimal:2',
            'cobrado_sin_iva' => 'decimal:2',
            'cobrado_iva' => 'decimal:2',
            'cobrado_total' => 'decimal:2',
            'saldo' => 'decimal:2',
        ];
    }
}
