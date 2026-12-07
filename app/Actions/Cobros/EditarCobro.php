<?php

namespace App\Actions\Cobros;

use App\Actions\Action;
use App\Enums\EstatusFactura;
use App\Exceptions\ReglaDeNegocioException;
use App\Models\Cobro;
use App\Models\Factura;
use Brick\Math\BigDecimal;
use Illuminate\Support\Facades\DB;

class EditarCobro extends Action
{
    /** @param  array<string, mixed>  $datos */
    public function handle(Cobro $cobro, string $updatedAt, array $datos): Cobro
    {
        return $this->transaccion(function () use ($cobro, $updatedAt, $datos) {
            $this->verificarBloqueoOptimista($cobro, $updatedAt);
            Factura::lockForUpdate()->find($cobro->factura_id);
            $vf = DB::table('v_facturas')->where('id', $cobro->factura_id)->first();

            $this->validar($datos, $vf, $cobro);

            unset($datos['factura_id']); // nunca se mueve el cobro a otra factura
            $cobro->update($datos);

            return $cobro->fresh();
        });
    }

    /** @param  array<string, mixed>  $datos */
    private function validar(array $datos, object $vf, Cobro $cobro): void
    {
        if ($vf->estatus === EstatusFactura::Cancelada->value) {
            throw new ReglaDeNegocioException('No se puede editar un cobro de una factura cancelada.');
        }

        $fecha = (string) ($datos['fecha'] ?? $cobro->fecha->toDateString());

        // RN-25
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

        // RN-04: si se envía forma_pago no puede quedar vacía ni dejar de ser 2 dígitos.
        if (array_key_exists('forma_pago', $datos)) {
            if (empty($datos['forma_pago'])) {
                throw new ReglaDeNegocioException('La forma de pago no puede quedar vacía (RN-04).');
            }
            if (! preg_match('/^\d{2}$/', (string) $datos['forma_pago'])) {
                throw new ReglaDeNegocioException('La forma de pago debe ser un código de 2 dígitos.');
            }
        }

        // RN-05: descuenta el importe actual del cobro antes de comparar con el saldo.
        $importe = BigDecimal::of((string) ($datos['importe'] ?? $cobro->importe));
        if (array_key_exists('importe', $datos) && ! $importe->isPositive()) {
            throw new ReglaDeNegocioException('El importe debe ser mayor a cero.');
        }
        $saldo = BigDecimal::of((string) $vf->subtotal)
            ->minus(BigDecimal::of((string) $vf->cobrado_sin_iva))
            ->plus(BigDecimal::of((string) $cobro->importe));
        $toleranciaSaldo = BigDecimal::of(config('gadit.tolerancia_saldo', '0.01'));

        if ($importe->minus($saldo)->isGreaterThan($toleranciaSaldo)) {
            throw new ReglaDeNegocioException(
                "El cobro excede el saldo pendiente de la factura (saldo: \${$saldo->toScale(2)})."
            );
        }

        // RN-06: descuenta el IVA actual del cobro antes de comparar con el techo.
        if (array_key_exists('iva', $datos)) {
            $iva = BigDecimal::of((string) $datos['iva']);
            if ($iva->isNegative()) {
                throw new ReglaDeNegocioException('El IVA no puede ser negativo.');
            }
            $ivaFactura = BigDecimal::of((string) $vf->iva);
            $cobradoIvaSinEste = BigDecimal::of((string) $vf->cobrado_iva)
                ->minus(BigDecimal::of((string) $cobro->iva));
            $toleranciaIva = BigDecimal::of(config('gadit.tolerancia_iva_cobro', '0.05'));

            if ($iva->isGreaterThan($ivaFactura->minus($cobradoIvaSinEste)->plus($toleranciaIva))) {
                throw new ReglaDeNegocioException('El IVA cobrado supera el IVA de la factura (tolerancia: 0.05).');
            }
        }
    }
}
