<?php

namespace App\Models\Vistas;

use App\Enums\TipoMovimiento;
use Illuminate\Support\Carbon;

/**
 * Una fila de `v_movimientos_cuenta`: estado de cuenta unificado (RF-53).
 * No tiene clave primaria de columna única; consultar siempre con ->where('cuenta_id', …).
 *
 * @property int $cuenta_id
 * @property Carbon $fecha
 * @property TipoMovimiento $tipo
 * @property int $ref_id
 * @property string $concepto
 * @property string $entrada
 * @property string $salida
 */
class MovimientoCuenta extends VistaSoloLectura
{
    protected $table = 'v_movimientos_cuenta';

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'fecha' => 'date',
            'tipo' => TipoMovimiento::class,
            'entrada' => 'decimal:2',
            'salida' => 'decimal:2',
        ];
    }
}
