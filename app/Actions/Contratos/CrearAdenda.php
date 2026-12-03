<?php

namespace App\Actions\Contratos;

use App\Actions\Action;
use App\Enums\TipoContrato;
use App\Models\Contrato;

class CrearAdenda extends Action
{
    /** @param  array<string, mixed>  $datos */
    public function handle(Contrato $padre, array $datos): Contrato
    {
        return $this->transaccion(fn () => Contrato::create([
            ...$datos,
            'contrato_padre_id' => $padre->id,
            'tipo' => TipoContrato::Adenda,
        ]));
    }
}
