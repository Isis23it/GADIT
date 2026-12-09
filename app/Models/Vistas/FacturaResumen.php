<?php

namespace App\Models\Vistas;

use App\Enums\EstatusFactura;
use App\Enums\MetodoPago;
use App\Enums\SituacionFactura;
use App\Enums\TipoFactura;
use Illuminate\Support\Carbon;

/**
 * Una fila de `v_facturas`: retención, subtotal, IVA, total, cobrado, saldo y situación (RF-42, RN-02, RN-07).
 *
 * @property string $folio
 * @property string|null $uuid
 * @property string $concepto
 * @property TipoFactura $tipo
 * @property MetodoPago|null $metodo_pago
 * @property Carbon $fecha_emision
 * @property string $subtotal
 * @property string $iva
 * @property string $total
 * @property string $cobrado_sin_iva
 * @property string $cobrado_iva
 * @property string $cobrado_total
 * @property string $saldo
 * @property SituacionFactura $situacion
 * @property Carbon|null $fecha_vencimiento
 */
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
