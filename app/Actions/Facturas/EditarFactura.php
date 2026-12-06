<?php

namespace App\Actions\Facturas;

use App\Actions\Action;
use App\Exceptions\ReglaDeNegocioException;
use App\Models\Factura;

// RN-03, RN-04, RN-08: se validan en GAD-66 (formulario de alta y edición).
class EditarFactura extends Action
{
    private const CAMPOS_PROTEGIDOS = ['contrato_id', 'importe', 'retencion_pct', 'iva_pct'];

    /** @param  array<string, mixed>  $datos */
    public function handle(Factura $factura, string $updatedAt, array $datos): Factura
    {
        return $this->transaccion(function () use ($factura, $updatedAt, $datos) {
            $this->verificarBloqueoOptimista($factura, $updatedAt);

            // RF-42: con cobros activos no se puede cambiar contrato, importe ni porcentajes.
            if (! empty(array_intersect_key($datos, array_flip(self::CAMPOS_PROTEGIDOS))) && $factura->cobros()->exists()) {
                throw new ReglaDeNegocioException('Con cobros registrados no se pueden cambiar contrato, importe ni porcentajes');
            }

            $factura->update($datos);

            return $factura->fresh();
        });
    }
}
