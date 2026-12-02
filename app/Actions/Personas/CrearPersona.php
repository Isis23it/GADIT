<?php

namespace App\Actions\Personas;

use App\Actions\Action;
use App\Models\Persona;

class CrearPersona extends Action
{
    /** @param  array<string, mixed>  $datos */
    public function handle(array $datos): Persona
    {
        return $this->transaccion(fn () => Persona::create($datos));
    }
}
