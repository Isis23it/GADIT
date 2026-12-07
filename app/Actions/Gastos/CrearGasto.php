<?php

namespace App\Actions\Gastos;

use App\Actions\Action;
use App\Enums\EstatusRevision;
use App\Models\Gasto;
use App\Models\Usuario;
use Illuminate\Support\Arr;

class CrearGasto extends Action
{
    /** @param  array<string, mixed>  $datos */
    public function handle(Usuario $usuario, array $datos): Gasto
    {
        $datos = ReglasDeGasto::validar($datos, $usuario);
        ReglasDeGasto::validarEstatus($datos['estatus_revision'] ?? null, EstatusRevision::SinRevisar, $usuario);

        return $this->transaccion(function () use ($usuario, $datos) {
            // origen y numero_origen son del importador (IMP-12): lo capturado a mano los deja nulos (RF-30)
            $gasto = new Gasto(Arr::except($datos, ['origen', 'numero_origen']));
            // creado_por no es asignable en masa
            $gasto->creado_por = $usuario->id;
            $gasto->save();

            return $gasto->fresh();
        });
    }
}
