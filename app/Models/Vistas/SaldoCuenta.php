<?php

namespace App\Models\Vistas;

use App\Enums\TipoCuenta;
use Illuminate\Support\Carbon;

/**
 * Una fila de `v_saldo_cuentas`: «Dónde está el dinero» (RF-60, RN-14).
 *
 * @property int $cuenta_id
 * @property string $nombre
 * @property TipoCuenta $tipo
 * @property string $saldo_inicial
 * @property Carbon|null $fecha_saldo_inicial
 * @property string $entradas
 * @property string $salidas
 * @property string $saldo
 */
class SaldoCuenta extends VistaSoloLectura
{
    protected $table = 'v_saldo_cuentas';

    protected $primaryKey = 'cuenta_id';

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'tipo' => TipoCuenta::class,
            'saldo_inicial' => 'decimal:2',
            'fecha_saldo_inicial' => 'date',
            'entradas' => 'decimal:2',
            'salidas' => 'decimal:2',
            'saldo' => 'decimal:2',
        ];
    }
}
