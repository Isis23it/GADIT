<?php

namespace App\Actions\Traspasos;

use App\Actions\Action;
use App\Models\Gasto;
use App\Models\Traspaso;

// RN-15: borrar el traspaso borra también su gasto de comisión en la misma transacción.
class EliminarTraspaso extends Action
{
    public function handle(Traspaso $traspaso): void
    {
        $this->transaccion(function () use ($traspaso) {
            Gasto::where('traspaso_id', $traspaso->id)->get()->each->delete();
            $traspaso->delete();
        });
    }
}
