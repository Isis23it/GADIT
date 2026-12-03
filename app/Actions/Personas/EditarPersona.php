<?php

namespace App\Actions\Personas;

use App\Actions\Action;
use App\Models\Persona;

class EditarPersona extends Action
{
    /** @param  array<string, mixed>  $datos */
    public function handle(Persona $persona, string $updatedAt, array $datos): Persona
    {
        return $this->transaccion(function () use ($persona, $updatedAt, $datos) {
            $this->verificarBloqueoOptimista($persona, $updatedAt);
            $persona->update($datos);

            return $persona->fresh();
        });
    }
}
