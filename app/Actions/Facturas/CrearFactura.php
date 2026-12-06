<?php

namespace App\Actions\Facturas;

use App\Actions\Action;
use App\Models\Factura;

class CrearFactura extends Action
{
    /** @param  array<string, mixed>  $datos */
    public function handle(array $datos): Factura
    {
        return $this->transaccion(fn () => Factura::create($datos));
    }
}
