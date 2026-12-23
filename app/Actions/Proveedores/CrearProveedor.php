<?php

namespace App\Actions\Proveedores;

use App\Actions\Action;
use App\Models\Proveedor;

class CrearProveedor extends Action
{
    /** @param  array<string, mixed>  $datos */
    public function handle(array $datos): Proveedor
    {
        return $this->transaccion(fn () => Proveedor::create($datos));
    }
}
