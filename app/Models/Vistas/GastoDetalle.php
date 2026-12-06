<?php

namespace App\Models\Vistas;

use App\Enums\EstatusRevision;
use App\Enums\GrupoCategoria;

/** Una fila de `v_gastos_detalle`: gasto con los nombres ya resueltos, para exportaciones y reportes (RF-31). */
class GastoDetalle extends VistaSoloLectura
{
    protected $table = 'v_gastos_detalle';

    protected $primaryKey = 'id';

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'fecha' => 'date',
            'importe_con_iva' => 'decimal:2',
            'iva_incluido' => 'decimal:2',
            'grupo' => GrupoCategoria::class,
            'estatus_revision' => EstatusRevision::class,
            'periodo_inicio' => 'date',
            'periodo_fin' => 'date',
        ];
    }
}
