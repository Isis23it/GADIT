<?php

namespace App\Actions\ContratoAjustes;

use App\Actions\Action;
use App\Models\ContratoAjuste;

class EliminarAjuste extends Action
{
    public function handle(ContratoAjuste $ajuste): void
    {
        $this->transaccion(fn () => $ajuste->delete());
    }
}
