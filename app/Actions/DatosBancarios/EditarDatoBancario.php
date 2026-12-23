<?php

namespace App\Actions\DatosBancarios;

use App\Actions\Action;
use App\Exceptions\ReglaDeNegocioException;
use App\Models\DatoBancario;
use App\Support\Clabe;

class EditarDatoBancario extends Action
{
    /** @param  array<string, mixed>  $datos */
    public function handle(DatoBancario $dato, string $updatedAt, array $datos): DatoBancario
    {
        // El dueño (proveedor_id/persona_id) no cambia nunca en edición.
        unset($datos['proveedor_id'], $datos['persona_id']);

        if (isset($datos['clabe'])) {
            $datos['clabe'] = Clabe::limpiar($datos['clabe']);

            if (! Clabe::esValida($datos['clabe'])) {
                throw new ReglaDeNegocioException('La CLABE no es válida. Revisa los 18 dígitos.');
            }

            $datos['clabe_ultimos4'] = Clabe::ultimos4($datos['clabe']);
        }

        if (isset($datos['banco']) && strlen($datos['banco']) > 50) {
            throw new ReglaDeNegocioException('El banco no puede exceder 50 caracteres.');
        }

        return $this->transaccion(function () use ($dato, $updatedAt, $datos) {
            $this->verificarBloqueoOptimista($dato, $updatedAt);

            if ($datos['principal'] ?? false) {
                $this->desmarcarPrincipalAnterior($dato->proveedor_id, $dato->persona_id, $dato->id);
            }

            $dato->update($datos);

            return $dato->fresh();
        });
    }

    private function desmarcarPrincipalAnterior(?int $proveedorId, ?int $personaId, int $exceptId): void
    {
        $q = DatoBancario::where('principal', true)->whereKeyNot($exceptId);

        $proveedorId !== null
            ? $q->where('proveedor_id', $proveedorId)
            : $q->where('persona_id', $personaId);

        $q->get()->each->update(['principal' => false]);
    }
}
