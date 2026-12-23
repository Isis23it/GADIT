<?php

namespace App\Actions\DatosBancarios;

use App\Actions\Action;
use App\Models\DatoBancario;
use App\Support\Clabe;

class EditarDatoBancario extends Action
{
    /** @param  array<string, mixed>  $datos */
    public function handle(DatoBancario $dato, string $updatedAt, array $datos): DatoBancario
    {
        if (isset($datos['clabe'])) {
            $datos['clabe'] = Clabe::limpiar($datos['clabe']);
            $datos['clabe_ultimos4'] = Clabe::ultimos4($datos['clabe']);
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

        $q->update(['principal' => false]);
    }
}
