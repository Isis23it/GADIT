<?php

namespace App\Actions\Contratos;

use App\Actions\Action;
use App\Enums\TipoContrato;
use App\Exceptions\ReglaDeNegocioException;
use App\Models\Contrato;

class CrearContrato extends Action
{
    /** @param  array<string, mixed>  $datos */
    public function handle(array $datos): Contrato
    {
        // RN-09: un contrato nunca tiene padre; eso es exclusivo de las adendas.
        if (! empty($datos['contrato_padre_id'])) {
            throw new ReglaDeNegocioException('Un contrato de tipo contrato no puede tener contrato padre.');
        }

        return $this->transaccion(fn () => Contrato::create([
            ...$datos,
            'tipo' => TipoContrato::Contrato,
        ]));
    }
}
