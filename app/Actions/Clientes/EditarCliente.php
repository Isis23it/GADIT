<?php

namespace App\Actions\Clientes;

use App\Actions\Action;
use App\Models\Cliente;

class EditarCliente extends Action
{
    /** @param  array<string, mixed>  $datos */
    public function handle(Cliente $cliente, string $updatedAt, array $datos): Cliente
    {
        return $this->transaccion(function () use ($cliente, $updatedAt, $datos) {
            $this->verificarBloqueoOptimista($cliente, $updatedAt);
            $cliente->update($datos);

            return $cliente->fresh();
        });
    }
}
