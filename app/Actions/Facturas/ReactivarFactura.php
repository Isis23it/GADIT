<?php

namespace App\Actions\Facturas;

use App\Actions\Action;
use App\Enums\EstatusContrato;
use App\Enums\EstatusFactura;
use App\Exceptions\ReglaDeNegocioException;
use App\Models\Contrato;
use App\Models\Factura;

class ReactivarFactura extends Action
{
    public function handle(Factura $factura, string $updatedAt): Factura
    {
        return $this->transaccion(function () use ($factura, $updatedAt) {
            $this->verificarBloqueoOptimista($factura, $updatedAt);

            // RN-20: no se reactiva si el contrato padre está cancelado.
            if (Contrato::query()->whereKey($factura->contrato_id)->where('estatus', EstatusContrato::Cancelado)->exists()) {
                throw new ReglaDeNegocioException('No se puede reactivar una factura cuyo contrato está cancelado');
            }

            $factura->update(['estatus' => EstatusFactura::Emitida]);

            return $factura->fresh();
        });
    }
}
