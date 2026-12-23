<?php

namespace App\Actions\Cxp;

use App\Actions\Action;
use App\Exceptions\ReglaDeNegocioException;
use App\Models\CuentaPorPagar;

class BorrarCuentaPorPagar extends Action
{
    public function handle(CuentaPorPagar $cxp): void
    {
        $this->transaccion(function () use ($cxp) {
            if ($cxp->pagos()->exists()) {
                throw new ReglaDeNegocioException('No se puede eliminar una cuenta con pagos registrados.');
            }

            $cxp->delete();
        });
    }
}
