<?php

namespace App\Actions\Cobros;

use App\Actions\Action;
use App\Enums\EstatusFactura;
use App\Exceptions\ReglaDeNegocioException;
use App\Models\Cobro;
use App\Models\Factura;
use Brick\Math\BigDecimal;
use Illuminate\Support\Facades\DB;

class CrearCobro extends Action
{
    /** @param  array<string, mixed>  $datos */
    public function handle(Factura $factura, array $datos): Cobro
    {
        return $this->transaccion(function () use ($factura, $datos) {
            // Serializa cobros concurrentes sobre la misma factura (RN-05).
            Factura::lockForUpdate()->find($factura->id);
            $vf = DB::table('v_facturas')->where('id', $factura->id)->first();

            $this->validar($datos, $vf);

            return Cobro::create([...$datos, 'factura_id' => $factura->id]);
        });
    }

    /** @param  array<string, mixed>  $datos */
    private function validar(array $datos, object $vf): void
    {
        // RN-05: factura no cancelada.
        if ($vf->estatus === EstatusFactura::Cancelada->value) {
            throw new ReglaDeNegocioException('No se puede registrar un cobro en una factura cancelada.');
        }

        $fecha = (string) ($datos['fecha'] ?? '');

        // RN-25: no futura, no anterior al 01/01/2020.
        if ($fecha > now()->toDateString()) {
            throw new ReglaDeNegocioException('La fecha no puede ser posterior a hoy.');
        }
        if ($fecha < '2020-01-01') {
            throw new ReglaDeNegocioException('La fecha no puede ser anterior al 01/01/2020.');
        }

        // RN-05: no anterior a la fecha de emisión.
        if ($fecha < (string) $vf->fecha_emision) {
            throw new ReglaDeNegocioException('La fecha del cobro no puede ser anterior a la fecha de emisión de la factura.');
        }

        // RN-04: forma_pago obligatoria en cobros nuevos y debe ser 2 dígitos.
        if (empty($datos['forma_pago'])) {
            throw new ReglaDeNegocioException('La forma de pago es obligatoria en cobros nuevos (RN-04).');
        }
        if (! preg_match('/^\d{2}$/', (string) $datos['forma_pago'])) {
            throw new ReglaDeNegocioException('La forma de pago debe ser un código de 2 dígitos.');
        }

        // RN-05: importe no puede superar el saldo pendiente (tolerancia 0.01).
        $importe = BigDecimal::of((string) ($datos['importe'] ?? 0));
        if (! $importe->isPositive()) {
            throw new ReglaDeNegocioException('El importe debe ser mayor a cero.');
        }
        $saldo = BigDecimal::of((string) $vf->subtotal)->minus(BigDecimal::of((string) $vf->cobrado_sin_iva));
        $toleranciaSaldo = BigDecimal::of(config('gadit.tolerancia_saldo', '0.01'));

        if ($importe->minus($saldo)->isGreaterThan($toleranciaSaldo)) {
            throw new ReglaDeNegocioException(
                "El cobro excede el saldo pendiente de la factura (saldo: \${$saldo->toScale(2)})."
            );
        }

        // RN-06: IVA cobrado no puede superar el IVA de la factura en más de 0.05.
        $iva = BigDecimal::of((string) ($datos['iva'] ?? 0));
        if ($iva->isNegative()) {
            throw new ReglaDeNegocioException('El IVA no puede ser negativo.');
        }
        $ivaFactura = BigDecimal::of((string) $vf->iva);
        $cobradoIva = BigDecimal::of((string) $vf->cobrado_iva);
        $toleranciaIva = BigDecimal::of(config('gadit.tolerancia_iva_cobro', '0.05'));

        if ($iva->isGreaterThan($ivaFactura->minus($cobradoIva)->plus($toleranciaIva))) {
            throw new ReglaDeNegocioException('El IVA cobrado supera el IVA de la factura (tolerancia: 0.05).');
        }
    }
}
