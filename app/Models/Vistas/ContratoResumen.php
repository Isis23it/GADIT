<?php

namespace App\Models\Vistas;

use App\Enums\TipoContrato;

/**
 * Una fila de `v_contratos_resumen`: contratado, facturado y cobrado por contrato, sin IVA (RF-40, RN-08).
 *
 * @property string $concepto
 * @property string|null $numero_pedido
 * @property TipoContrato $tipo
 * @property string $contratado
 * @property string $ajustes
 * @property string $neto
 * @property string $facturado
 * @property string $por_facturar
 * @property string $cobrado
 * @property string $por_cobrar
 */
class ContratoResumen extends VistaSoloLectura
{
    protected $table = 'v_contratos_resumen';

    protected $primaryKey = 'contrato_id';

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'tipo' => TipoContrato::class,
            'contratado' => 'decimal:2',
            'ajustes' => 'decimal:2',
            'neto' => 'decimal:2',
            'facturado' => 'decimal:2',
            'por_facturar' => 'decimal:2',
            'cobrado' => 'decimal:2',
            'por_cobrar' => 'decimal:2',
        ];
    }
}
