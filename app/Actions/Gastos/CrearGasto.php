<?php

namespace App\Actions\Gastos;

use App\Actions\Action;
use App\Enums\EstatusRevision;
use App\Models\Gasto;
use App\Models\Usuario;

class CrearGasto extends Action
{
    /** @param  array<string, mixed>  $datos */
    public function handle(Usuario $usuario, array $datos): Gasto
    {
        $datos = ReglasDeGasto::validar($datos, $usuario);
        ReglasDeGasto::validarEstatus($datos['estatus_revision'] ?? null, EstatusRevision::SinRevisar, $usuario);

        return $this->transaccion(function () use ($usuario, $datos) {
            $gasto = new Gasto($datos);
            // creado_por, origen y numero_origen no son asignables en masa: lo capturado a mano deja origen nulo (RF-30)
            $gasto->creado_por = $usuario->id;
            $gasto->save();

            return $gasto->fresh();
        });
    }
}
