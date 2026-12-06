<?php

namespace App\Actions\Facturas;

use App\Actions\Action;
use App\Models\Factura;

class EditarFactura extends Action
{
    /** @param  array<string, mixed>  $datos */
    public function handle(Factura $factura, string $updatedAt, array $datos): Factura
    {
        return $this->transaccion(function () use ($factura, $updatedAt, $datos) {
            $this->verificarBloqueoOptimista($factura, $updatedAt);
            $factura->update($datos);

            return $factura->fresh();
        });
    }
}
