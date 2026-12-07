<?php

namespace App\Actions\Gastos;

use App\Actions\Action;
use App\Enums\EstatusRevision;
use App\Enums\RolUsuario;
use App\Exceptions\ReglaDeNegocioException;
use App\Models\Gasto;
use App\Models\Usuario;
use Illuminate\Support\Arr;

class EditarGasto extends Action
{
    /** @param  array<string, mixed>  $datos */
    public function handle(Usuario $usuario, Gasto $gasto, string $updatedAt, array $datos): Gasto
    {
        // RN-12: un gasto revisado solo lo edita el admin
        if ($gasto->estatus_revision === EstatusRevision::Revisado && $usuario->rol !== RolUsuario::Admin) {
            throw new ReglaDeNegocioException('Un gasto revisado solo lo edita el administrador');
        }

        $datos = ReglasDeGasto::validar($datos, $usuario);
        ReglasDeGasto::validarEstatus($datos['estatus_revision'] ?? null, $gasto->estatus_revision, $usuario);

        return $this->transaccion(function () use ($gasto, $updatedAt, $datos) {
            $this->verificarBloqueoOptimista($gasto, $updatedAt);
            // el origen de un gasto importado no se reescribe desde la captura (IMP-12, IMP-13)
            $gasto->update(Arr::except($datos, ['origen', 'numero_origen']));

            return $gasto->fresh();
        });
    }
}
