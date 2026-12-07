<?php

namespace App\Actions\Facturas;

use App\Actions\Action;
use App\Exceptions\ExcedeContratoNeto;
use App\Models\Contrato;
use App\Models\Factura;

// RN-03, RN-04 y RN-25 se validan en ReglasDeFactura; RN-08 pide confirmar y la confirmación queda en la bitácora.
class CrearFactura extends Action
{
    /**
     * @param  array<string, mixed>  $datos
     * @param  bool  $confirmaExceso  true cuando la persona ya vio «Lo facturado excede el contrato neto…» y continuó
     *
     * @throws ExcedeContratoNeto si la factura excede el contrato neto y aún no se confirma
     */
    public function handle(array $datos, bool $confirmaExceso = false): Factura
    {
        return $this->transaccion(function () use ($datos, $confirmaExceso) {
            // Serializa las facturas del mismo contrato: dos altas a la vez no se pasan del neto sin avisar (RN-08).
            Contrato::query()->whereKey((int) ($datos['contrato_id'] ?? 0))->lockForUpdate()->first();

            $validados = ReglasDeFactura::validar($datos);
            $exceso = ReglasDeFactura::excesoSobreNeto($validados);
            $factura = new Factura($validados);

            if ($exceso !== null) {
                if (! $confirmaExceso) {
                    throw new ExcedeContratoNeto($exceso);
                }

                $factura->motivoBitacora = 'Confirmó que lo facturado excede el contrato neto en $'.$exceso;
            }

            try {
                $factura->save();
            } finally {
                $factura->motivoBitacora = null;
            }

            return $factura->fresh();
        });
    }
}
