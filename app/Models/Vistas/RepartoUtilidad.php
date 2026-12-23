<?php

namespace App\Models\Vistas;

/**
 * Una fila de `v_reparto_utilidad`: lo que le corresponde a cada socio (RF-54, RN-19).
 *
 * @property int $esquema_id
 * @property string $esquema
 * @property int $persona_id
 * @property string $socio
 * @property string $porcentaje
 * @property string $le_corresponde
 * @property string $ya_entregado
 * @property string $pendiente
 */
class RepartoUtilidad extends VistaSoloLectura
{
    protected $table = 'v_reparto_utilidad';

    protected $primaryKey = 'persona_id';

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'porcentaje' => 'decimal:2',
            'le_corresponde' => 'decimal:2',
            'ya_entregado' => 'decimal:2',
            'pendiente' => 'decimal:2',
        ];
    }
}
