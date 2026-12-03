<?php

namespace App\Actions\ContratoAjustes;

use App\Actions\Action;
use App\Models\Contrato;
use App\Models\ContratoAjuste;

class CrearAjuste extends Action
{
    /** @param  array<string, mixed>  $datos */
    public function handle(Contrato $contrato, array $datos): ContratoAjuste
    {
        return $this->transaccion(fn () => ContratoAjuste::create([
            ...$datos,
            'contrato_id' => $contrato->id,
        ]));
    }
}
