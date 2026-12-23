<?php

namespace App\Actions\Cxp;

use App\Actions\Action;
use App\Enums\EstatusCuentaPorPagar;
use App\Exceptions\ReglaDeNegocioException;
use App\Models\CuentaPorPagar;

class CancelarCuentaPorPagar extends Action
{
    public function handle(CuentaPorPagar $cxp, string $updatedAt, string $motivo): CuentaPorPagar
    {
        return $this->transaccion(function () use ($cxp, $updatedAt, $motivo) {
            $this->verificarBloqueoOptimista($cxp, $updatedAt);

            if ($cxp->estatus === EstatusCuentaPorPagar::Cancelada) {
                throw new ReglaDeNegocioException('La cuenta por pagar ya está cancelada.');
            }

            if ($cxp->pagos()->exists()) {
                throw new ReglaDeNegocioException('No se puede cancelar una cuenta con pagos registrados.');
            }

            $motivo = trim($motivo);
            if ($motivo === '') {
                throw new ReglaDeNegocioException('El motivo de cancelación es obligatorio.');
            }

            $cxp->motivoBitacora = $motivo;
            try {
                $cxp->update(['estatus' => EstatusCuentaPorPagar::Cancelada]);
            } finally {
                $cxp->motivoBitacora = null;
            }

            return $cxp->fresh();
        });
    }
}
