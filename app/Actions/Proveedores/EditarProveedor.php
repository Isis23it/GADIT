<?php

namespace App\Actions\Proveedores;

use App\Actions\Action;
use App\Models\Proveedor;

class EditarProveedor extends Action
{
    /** @param  array<string, mixed>  $datos */
    public function handle(Proveedor $proveedor, string $updatedAt, array $datos): Proveedor
    {
        return $this->transaccion(function () use ($proveedor, $updatedAt, $datos) {
            $this->verificarBloqueoOptimista($proveedor, $updatedAt);
            $proveedor->update($datos);

            return $proveedor->fresh();
        });
    }
}
