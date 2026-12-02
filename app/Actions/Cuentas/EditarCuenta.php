<?php

namespace App\Actions\Cuentas;

use App\Actions\Action;
use App\Models\Cuenta;

class EditarCuenta extends Action
{
    /** @param  array<string, mixed>  $datos */
    public function handle(Cuenta $cuenta, string $updatedAt, array $datos): Cuenta
    {
        return $this->transaccion(function () use ($cuenta, $updatedAt, $datos) {
            $this->verificarBloqueoOptimista($cuenta, $updatedAt);
            $cuenta->update($datos);

            return $cuenta->fresh();
        });
    }
}
