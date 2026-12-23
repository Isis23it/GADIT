<?php

namespace App\Actions\Traspasos;

use App\Actions\Action;
use App\Enums\EstatusRevision;
use App\Enums\GrupoCategoria;
use App\Enums\TipoCuenta;
use App\Exceptions\ReglaDeNegocioException;
use App\Models\Categoria;
use App\Models\Cuenta;
use App\Models\Gasto;
use App\Models\Traspaso;
use App\Support\Dinero;

class CrearTraspaso extends Action
{
    /** @param  array<string, mixed>  $datos */
    public function handle(array $datos): Traspaso
    {
        if (isset($datos['comision_pct']) && $datos['comision_pct'] !== null) {
            $pct = Dinero::of((string) $datos['comision_pct']);
            if ($pct->isLessThan(Dinero::of('0')) || $pct->isGreaterThan(Dinero::of('100'))) {
                throw new ReglaDeNegocioException('La comisión debe estar entre 0 y 100.');
            }
        }

        return $this->transaccion(function () use ($datos) {
            $origen = Cuenta::findOrFail($datos['cuenta_origen_id']);
            $destino = Cuenta::findOrFail($datos['cuenta_destino_id']);

            if (! $origen->activa || ! $destino->activa) {
                throw new ReglaDeNegocioException('Las cuentas de origen y destino deben estar activas.');
            }

            $traspaso = Traspaso::create($datos);

            $pct = Dinero::of((string) ($datos['comision_pct'] ?? '0'));
            if ($pct->isGreaterThan(Dinero::of('0'))) {
                $this->crearGastoComision($traspaso, $origen, $destino);
            }

            return $traspaso->fresh();
        });
    }

    private function crearGastoComision(Traspaso $traspaso, Cuenta $origen, Cuenta $destino): void
    {
        $categoria = Categoria::where('nombre', 'COMISION INTERMEDIARIO')
            ->where('activa', true)
            ->firstOrFail();

        $cuenta = $destino->tipo === TipoCuenta::Intermediario ? $destino : $origen;

        $comision = Dinero::of((string) $traspaso->monto)
            ->times((string) $traspaso->comision_pct)
            ->dividedBy('100')
            ->round();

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
}
