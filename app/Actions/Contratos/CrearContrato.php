<?php

namespace App\Actions\Contratos;

use App\Actions\Action;
use App\Models\Contrato;

class CrearContrato extends Action
{
    /** @param  array<string, mixed>  $datos */
    public function handle(array $datos): Contrato
    {
        return $this->transaccion(fn () => Contrato::create($datos));
    }
}
