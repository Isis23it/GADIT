<?php

namespace App\Actions\Cobros;

use App\Actions\Action;
use App\Models\Cobro;

// RN-20: borrado lógico. La restricción de no restaurar hijo con padre cancelado se aplica en la papelera (RF-71).
class EliminarCobro extends Action
{
    public function handle(Cobro $cobro): void
    {
        $this->transaccion(fn () => $cobro->delete());
    }
}
