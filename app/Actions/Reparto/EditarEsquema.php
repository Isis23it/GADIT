<?php

namespace App\Actions\Reparto;

use App\Actions\Action;
use App\Models\EsquemaReparto;

final class EditarEsquema extends Action
{
    /** @param  array<string, mixed>  $datos
     *  @param  array<int, array{persona_id: int, porcentaje: string}>  $socios
     */
    public function handle(EsquemaReparto $esquema, string $updatedAt, array $datos, array $socios): EsquemaReparto
    {
        CrearEsquema::validarSocios($socios);

        return $this->transaccion(function () use ($esquema, $updatedAt, $datos, $socios) {
            $this->verificarBloqueoOptimista($esquema, $updatedAt);

            $activando = ($datos['vigente'] ?? $esquema->vigente) && ! $esquema->vigente;

            if ($activando && empty($datos['proyecto_id'] ?? $esquema->proyecto_id)) {
                EsquemaReparto::query()
                    ->whereNull('proyecto_id')
                    ->where('vigente', true)
                    ->get()->each->update(['vigente' => false]);
            }

            $esquema->update($datos);

            $esquema->socios()->sync(
                collect($socios)->mapWithKeys(fn ($s) => [
                    $s['persona_id'] => ['porcentaje' => $s['porcentaje']],
                ])->all()
            );

            return $esquema->load('socios');
        });
    }
}
