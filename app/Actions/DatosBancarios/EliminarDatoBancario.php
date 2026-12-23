<?php

namespace App\Actions\DatosBancarios;

use App\Actions\Action;
use App\Models\DatoBancario;

class EliminarDatoBancario extends Action
{
    public function handle(DatoBancario $dato): void
    {
        $this->transaccion(fn () => $dato->delete());
    }
}
