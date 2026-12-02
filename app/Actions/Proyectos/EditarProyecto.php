<?php

namespace App\Actions\Proyectos;

use App\Actions\Action;
use App\Models\Proyecto;

class EditarProyecto extends Action
{
    /** @param  array<string, mixed>  $datos */
    public function handle(Proyecto $proyecto, string $updatedAt, array $datos): Proyecto
    {
        return $this->transaccion(function () use ($proyecto, $updatedAt, $datos) {
            $this->verificarBloqueoOptimista($proyecto, $updatedAt);
            $proyecto->update($datos);

            return $proyecto->fresh();
        });
    }
}
