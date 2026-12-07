<?php

namespace App\Actions\Facturas;

use App\Actions\Action;
use App\Enums\EstatusFactura;
use App\Exceptions\ReglaDeNegocioException;
use App\Models\Factura;

// RN-20: las facturas no se borran, se cancelan; no se puede cancelar si tiene cobros activos.
class CancelarFactura extends Action
{
    // RF-42 / RF-06: motivo obligatorio; queda en bitácora.despues.motivo.
    public function handle(Factura $factura, string $updatedAt, string $motivo): Factura
    {
        return $this->transaccion(function () use ($factura, $updatedAt, $motivo) {
            $this->verificarBloqueoOptimista($factura, $updatedAt);

            if ($factura->cobros()->exists()) {
                throw new ReglaDeNegocioException('No se puede cancelar una factura con cobros registrados');
            }

            $motivo = trim($motivo);
            if ($motivo === '') {
                throw new ReglaDeNegocioException('El motivo de cancelación es obligatorio');
            }

            $factura->motivoBitacora = $motivo;
            try {
                $factura->update(['estatus' => EstatusFactura::Cancelada]);
            } finally {
                $factura->motivoBitacora = null;
            }

            return $factura->fresh();
        });
    }
}
