<?php

namespace App\Actions\Traspasos;

use App\Actions\Action;
use App\Enums\EstatusRevision;
use App\Enums\TipoCuenta;
use App\Exceptions\ReglaDeNegocioException;
use App\Models\Categoria;
use App\Models\Cuenta;
use App\Models\Gasto;
use App\Models\Traspaso;
use App\Support\Dinero;

class EditarTraspaso extends Action
{
    /** @param  array<string, mixed>  $datos */
    public function handle(Traspaso $traspaso, string $updatedAt, array $datos): Traspaso
    {
        if (isset($datos['comision_pct']) && $datos['comision_pct'] !== null) {
            $pct = Dinero::of((string) $datos['comision_pct']);
            if ($pct->isLessThan(Dinero::of('0')) || $pct->isGreaterThan(Dinero::of('100'))) {
                throw new ReglaDeNegocioException('La comisión debe estar entre 0 y 100.');
            }
        }

        return $this->transaccion(function () use ($traspaso, $updatedAt, $datos) {
            $this->verificarBloqueoOptimista($traspaso, $updatedAt);
            $traspaso->update($datos);

            $fresco = $traspaso->fresh();
            $this->sincronizarGastoComision($fresco);

            return $fresco;
        });
    }

    private function sincronizarGastoComision(Traspaso $traspaso): void
    {
        $pct = Dinero::of((string) ($traspaso->comision_pct ?? '0'));
        $gasto = Gasto::where('traspaso_id', $traspaso->id)->first();

        if ($pct->isGreaterThan(Dinero::of('0'))) {
            $origen = Cuenta::findOrFail($traspaso->cuenta_origen_id);
            $destino = Cuenta::findOrFail($traspaso->cuenta_destino_id);
            $cuenta = $destino->tipo === TipoCuenta::Intermediario ? $destino : $origen;

            $comision = Dinero::of((string) $traspaso->monto)
                ->times((string) $traspaso->comision_pct)
                ->dividedBy('100')
                ->round();

            if ($gasto !== null) {
                $gasto->update([
                    'fecha' => $traspaso->fecha,
                    'importe_con_iva' => (string) $comision,
                    'cuenta_id' => $cuenta->id,
                ]);
            } else {
                $categoria = Categoria::where('nombre', 'COMISION INTERMEDIARIO')
                    ->where('activa', true)
                    ->firstOrFail();

                Gasto::create([
                    'fecha' => $traspaso->fecha,
                    'concepto' => 'Comisión de traspaso',
                    'importe_con_iva' => (string) $comision,
                    'estatus_revision' => EstatusRevision::SinRevisar,
                    'categoria_id' => $categoria->id,
                    'cuenta_id' => $cuenta->id,
                    'traspaso_id' => $traspaso->id,
                ]);
            }
        } else {
            $gasto?->delete();
        }
    }
}
