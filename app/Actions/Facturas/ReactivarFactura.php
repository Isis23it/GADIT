<?php

namespace App\Actions\Facturas;

use App\Actions\Action;
use App\Enums\EstatusFactura;
use App\Models\Factura;

class ReactivarFactura extends Action
{
    public function handle(Factura $factura, string $updatedAt): Factura
    {
        return $this->transaccion(function () use ($factura, $updatedAt) {
            $this->verificarBloqueoOptimista($factura, $updatedAt);
            $factura->update(['estatus' => EstatusFactura::Emitida]);

            return $factura->fresh();
        });
    }
}
