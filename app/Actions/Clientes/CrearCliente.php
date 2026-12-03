<?php

namespace App\Actions\Clientes;

use App\Actions\Action;
use App\Models\Cliente;

class CrearCliente extends Action
{
    /** @param  array<string, mixed>  $datos */
    public function handle(array $datos): Cliente
    {
        return $this->transaccion(fn () => Cliente::create($datos));
    }
}
