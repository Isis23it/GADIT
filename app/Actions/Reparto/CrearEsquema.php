<?php

namespace App\Actions\Reparto;

use App\Actions\Action;
use App\Exceptions\ReglaDeNegocioException;
use App\Models\EsquemaReparto;
use App\Support\Dinero;

final class CrearEsquema extends Action
{
    /** @param  array<string, mixed>  $datos
     *  @param  array<int, array{persona_id: int, porcentaje: string}>  $socios
     */
    public function handle(array $datos, array $socios): EsquemaReparto
    {
        self::validarSocios($socios);

        return $this->transaccion(function () use ($datos, $socios) {
            if (($datos['vigente'] ?? true) && empty($datos['proyecto_id'])) {
                EsquemaReparto::query()
                    ->whereNull('proyecto_id')
                    ->where('vigente', true)
                    ->get()->each->update(['vigente' => false]);
            }

            $esquema = EsquemaReparto::create($datos);

            $esquema->socios()->attach(
                collect($socios)->mapWithKeys(fn ($s) => [
                    $s['persona_id'] => ['porcentaje' => $s['porcentaje']],
                ])->all()
            );

            return $esquema->load('socios');
        });
    }

    /** @param  array<int, array{persona_id: int, porcentaje: string}>  $socios */
    public static function validarSocios(array $socios): void
    {
        if (empty($socios)) {
            throw new ReglaDeNegocioException('El esquema debe tener al menos un socio.');
        }

        $personas = array_column($socios, 'persona_id');
        if (count($personas) !== count(array_unique($personas))) {
            throw new ReglaDeNegocioException('No puede haber personas duplicadas en el esquema.');
        }

        $suma = Dinero::of('0');
        foreach ($socios as $s) {
            $pct = Dinero::of((string) ($s['porcentaje'] ?? '0'));
            if (! $pct->isGreaterThan(Dinero::of('0'))) {
                throw new ReglaDeNegocioException('Cada porcentaje debe ser mayor a cero.');
            }
            $suma = $suma->plus((string) $pct);
        }

        if (! $suma->isEqualTo(Dinero::of('100'))) {
            throw new ReglaDeNegocioException('Los porcentajes deben sumar exactamente 100.');
        }
    }
}
