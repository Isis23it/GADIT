<?php

namespace App\Actions\ContratoAjustes;

use App\Actions\Action;
use App\Models\ContratoAjuste;

class EditarAjuste extends Action
{
    /** @param  array<string, mixed>  $datos */
    public function handle(ContratoAjuste $ajuste, string $updatedAt, array $datos): ContratoAjuste
    {
        return $this->transaccion(function () use ($ajuste, $updatedAt, $datos) {
            $this->verificarBloqueoOptimista($ajuste, $updatedAt);
            $ajuste->update($datos);

            return $ajuste->fresh();
        });
    }
}
