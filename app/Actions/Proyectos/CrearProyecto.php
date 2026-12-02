<?php

namespace App\Actions\Proyectos;

use App\Actions\Action;
use App\Models\Proyecto;

class CrearProyecto extends Action
{
    /** @param  array<string, mixed>  $datos */
    public function handle(array $datos): Proyecto
    {
        return $this->transaccion(fn () => Proyecto::create($datos));
    }
}
