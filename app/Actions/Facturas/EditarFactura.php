<?php

namespace App\Actions\Facturas;

use App\Actions\Action;
use App\Exceptions\ExcedeContratoNeto;
use App\Exceptions\ReglaDeNegocioException;
use App\Models\Contrato;
use App\Models\Factura;

// RN-03, RN-04 y RN-25 se validan en ReglasDeFactura; RN-08 pide confirmar si el cambio sube lo facturado por encima del neto.
class EditarFactura extends Action
{
    /**
     * @param  array<string, mixed>  $datos
     *
     * @throws ExcedeContratoNeto si el cambio excede el contrato neto y aún no se confirma
     */
    public function handle(Factura $factura, string $updatedAt, array $datos, bool $confirmaExceso = false): Factura
    {
        return $this->transaccion(function () use ($factura, $updatedAt, $datos, $confirmaExceso) {
            Contrato::query()->whereKey((int) ($datos['contrato_id'] ?? $factura->contrato_id))->lockForUpdate()->first();
            $this->verificarBloqueoOptimista($factura, $updatedAt);

            $validados = ReglasDeFactura::validar($datos, $factura);

            // RF-42: con cobros activos no cambian contrato, importe ni porcentajes. Se comparan valores, no llaves:
            // un formulario que reenvía lo mismo que ya tiene la factura no es un cambio.
            if (ReglasDeFactura::cambiaAlgunoDe($factura, $validados, ReglasDeFactura::CAMPOS_PROTEGIDOS) && $factura->cobros()->exists()) {
                throw new ReglaDeNegocioException('Con cobros registrados no se pueden cambiar contrato, importe ni porcentajes');
            }

            $exceso = ReglasDeFactura::excesoSobreNeto($validados, $factura);

            if ($exceso !== null) {
                if (! $confirmaExceso) {
                    throw new ExcedeContratoNeto($exceso);
                }

                $factura->motivoBitacora = 'Confirmó que lo facturado excede el contrato neto en $'.$exceso;
            }

            try {
                $factura->update($validados);
            } finally {
                $factura->motivoBitacora = null;
            }

            return $factura->fresh();
        });
    }
}
