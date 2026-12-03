<?php

namespace App\Actions\Categorias;

use App\Actions\Action;
use App\Models\Categoria;

class EditarCategoria extends Action
{
    /** @param  array<string, mixed>  $datos */
    public function handle(Categoria $categoria, string $updatedAt, array $datos): Categoria
    {
        return $this->transaccion(function () use ($categoria, $updatedAt, $datos) {
            $this->verificarBloqueoOptimista($categoria, $updatedAt);
            $categoria->update($datos);

            return $categoria->fresh();
        });
    }
}
