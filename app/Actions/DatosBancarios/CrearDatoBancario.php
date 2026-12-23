<?php

namespace App\Actions\DatosBancarios;

use App\Actions\Action;
use App\Exceptions\ReglaDeNegocioException;
use App\Models\DatoBancario;
use App\Support\Clabe;

class CrearDatoBancario extends Action
{
    /** @param  array<string, mixed>  $datos */
    public function handle(array $datos): DatoBancario
    {
        $datos['clabe'] = Clabe::limpiar($datos['clabe']);

        if (! Clabe::esValida($datos['clabe'])) {
            throw new ReglaDeNegocioException('La CLABE no es válida. Revisa los 18 dígitos.');
        }

        if (strlen($datos['banco']) > 50) {
            throw new ReglaDeNegocioException('El banco no puede exceder 50 caracteres.');
        }

        $datos['clabe_ultimos4'] = Clabe::ultimos4($datos['clabe']);

        return $this->transaccion(function () use ($datos) {
            if ($datos['principal'] ?? false) {
                $this->desmarcarPrincipalAnterior(
                    $datos['proveedor_id'] ?? null,
                    $datos['persona_id'] ?? null,
                );
            }

            return DatoBancario::create($datos);
        });
    }

    private function desmarcarPrincipalAnterior(?int $proveedorId, ?int $personaId): void
    {
        $q = DatoBancario::where('principal', true);

        $proveedorId !== null
            ? $q->where('proveedor_id', $proveedorId)
            : $q->where('persona_id', $personaId);

        $q->get()->each->update(['principal' => false]);
    }
}
