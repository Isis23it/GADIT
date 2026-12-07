<?php

namespace App\Actions\Cobros;

use App\Actions\Action;
use App\Enums\MetodoPago;
use App\Exceptions\ReglaDeNegocioException;
use App\Models\Cobro;
use Illuminate\Support\Collection;

// RF-44: asigna el mismo UUID de Complemento de Pago a uno o varios cobros PPD pendientes.
class RegistrarComplemento extends Action
{
    /**
     * @param  Collection<int, Cobro>|list<Cobro>  $cobros
     */
    public function handle(Collection|array $cobros, string $uuid): int
    {
        $uuid = strtolower(trim($uuid));

        if (! preg_match('/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/', $uuid)) {
            throw new ReglaDeNegocioException('El UUID del complemento de pago no tiene el formato correcto (RN-04).');
        }

        return $this->transaccion(function () use ($cobros, $uuid): int {
            $count = 0;
            foreach ($cobros as $cobro) {
                /** @var MetodoPago|null $metodoPago */
                $metodoPago = $cobro->factura->metodo_pago;
                if ($metodoPago !== MetodoPago::PPD) {
                    throw new ReglaDeNegocioException('Solo se puede registrar complemento de pago en facturas PPD (RN-04).');
                }
                $cobro->update(['complemento_uuid' => $uuid]);
                $count++;
            }

            return $count;
        });
    }
}
