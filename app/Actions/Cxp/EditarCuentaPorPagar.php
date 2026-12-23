<?php

namespace App\Actions\Cxp;

use App\Actions\Action;
use App\Enums\EstatusCuentaPorPagar;
use App\Exceptions\ReglaDeNegocioException;
use App\Models\CuentaPorPagar;

class EditarCuentaPorPagar extends Action
{
    /** @param  array<string, mixed>  $datos */
    public function handle(CuentaPorPagar $cxp, string $updatedAt, array $datos): CuentaPorPagar
    {
        unset($datos['proveedor_id']);

        return $this->transaccion(function () use ($cxp, $updatedAt, $datos) {
            $this->verificarBloqueoOptimista($cxp, $updatedAt);

            if ($cxp->estatus === EstatusCuentaPorPagar::Cancelada) {
                throw new ReglaDeNegocioException('No se puede editar una cuenta por pagar cancelada.');
            }

            $cxp->update($datos);

            return $cxp->fresh();
        });
    }
}
