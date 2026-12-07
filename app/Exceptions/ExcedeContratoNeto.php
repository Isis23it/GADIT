<?php

namespace App\Exceptions;

/** RN-08: la factura haría que lo facturado supere el contrato neto; hay que confirmar para guardar. */
class ExcedeContratoNeto extends ReglaDeNegocioException
{
    public function __construct(public readonly string $exceso)
    {
        parent::__construct('Lo facturado excede el contrato neto en $'.number_format((float) $exceso, 2).'. ¿Continuar?');
    }
}
