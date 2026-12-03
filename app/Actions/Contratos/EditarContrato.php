<?php

namespace App\Actions\Contratos;

use App\Actions\Action;
use App\Models\Contrato;

class EditarContrato extends Action
{
    /** @param  array<string, mixed>  $datos */
    public function handle(Contrato $contrato, string $updatedAt, array $datos): Contrato
    {
        return $this->transaccion(function () use ($contrato, $updatedAt, $datos) {
            $this->verificarBloqueoOptimista($contrato, $updatedAt);
            $contrato->update($datos);

            return $contrato->fresh();
        });
    }
}
