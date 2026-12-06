<?php

namespace App\Actions\Facturas;

use App\Actions\Action;
use App\Enums\EstatusFactura;
use App\Exceptions\ReglaDeNegocioException;
use App\Models\Factura;

// RN-20: las facturas no se borran, se cancelan; no se puede cancelar si tiene cobros activos.
class CancelarFactura extends Action
{
    public function handle(Factura $factura, string $updatedAt): Factura
    {
        return $this->transaccion(function () use ($factura, $updatedAt) {
            $this->verificarBloqueoOptimista($factura, $updatedAt);

            if ($factura->cobros()->exists()) {
                throw new ReglaDeNegocioException('No se puede cancelar una factura con cobros registrados');
            }

            $factura->update(['estatus' => EstatusFactura::Cancelada]);

            return $factura->fresh();
        });
    }
}
