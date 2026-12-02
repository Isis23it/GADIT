<?php

namespace App\Actions\Categorias;

use App\Actions\Action;
use App\Models\Categoria;

class CrearCategoria extends Action
{
    /** @param  array<string, mixed>  $datos */
    public function handle(array $datos): Categoria
    {
        return $this->transaccion(fn () => Categoria::create($datos));
    }
}
