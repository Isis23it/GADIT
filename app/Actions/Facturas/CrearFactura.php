<?php

namespace App\Actions\Facturas;

use App\Actions\Action;
use App\Models\Factura;

// RN-03, RN-04, RN-08: se validan en GAD-66 (formulario de alta y edición).
class CrearFactura extends Action
{
    /** @param  array<string, mixed>  $datos */
    public function handle(array $datos): Factura
    {
        return $this->transaccion(fn () => Factura::create($datos));
    }
}
