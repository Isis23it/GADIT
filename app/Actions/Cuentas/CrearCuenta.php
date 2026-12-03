<?php

namespace App\Actions\Cuentas;

use App\Actions\Action;
use App\Models\Cuenta;

class CrearCuenta extends Action
{
    /** @param  array<string, mixed>  $datos */
    public function handle(array $datos): Cuenta
    {
        return $this->transaccion(fn () => Cuenta::create($datos));
    }
}
