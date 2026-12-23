<?php

namespace App\Actions\Cxp;

use App\Actions\Action;
use App\Enums\EstatusCuentaPorPagar;
use App\Exceptions\ReglaDeNegocioException;
use App\Models\CuentaPorPagar;
use App\Models\Proveedor;
use App\Support\Dinero;

class CrearCuentaPorPagar extends Action
{
    /** @param  array<string, mixed>  $datos */
    public function handle(array $datos): CuentaPorPagar
    {
        $proveedor = Proveedor::query()->find($datos['proveedor_id'] ?? null);

        if ($proveedor === null || ! $proveedor->activo) {
            throw new ReglaDeNegocioException('El proveedor debe existir y estar activo.');
        }

        if (! Dinero::of((string) ($datos['importe'] ?? '0'))->isGreaterThan(Dinero::of('0'))) {
            throw new ReglaDeNegocioException('El importe debe ser mayor a cero.');
        }

        $datos['estatus'] = EstatusCuentaPorPagar::Vigente;

        return $this->transaccion(fn () => CuentaPorPagar::create($datos));
    }
}
