<?php

namespace App\Actions\Reparto;

use App\Actions\Gastos\CrearGasto;
use App\Enums\GrupoCategoria;
use App\Exceptions\ReglaDeNegocioException;
use App\Models\Categoria;
use App\Models\EsquemaReparto;
use App\Models\Gasto;
use App\Models\Usuario;

final class RegistrarEntrega
{
    /** @param  array<string, mixed>  $datos  — fecha, importe_con_iva, cuenta_id, persona_id, concepto */
    public function handle(Usuario $usuario, array $datos): Gasto
    {
        $esquema = EsquemaReparto::query()
            ->whereNull('proyecto_id')
            ->where('vigente', true)
            ->first();

        if ($esquema === null) {
            throw new ReglaDeNegocioException('No hay un esquema general vigente.');
        }

        $personaId = $datos['persona_id'] ?? null;

        if (! $esquema->socios()->wherePivot('persona_id', $personaId)->exists()) {
            throw new ReglaDeNegocioException('La persona no es socio del esquema general vigente.');
        }

        $categoria = Categoria::query()
            ->where('grupo', GrupoCategoria::RepartoUtilidad)
            ->where('activa', true)
            ->first();

        if ($categoria === null) {
            throw new ReglaDeNegocioException('No hay una categoría activa de reparto de utilidad.');
        }

        $datosGasto = array_merge($datos, [
            'categoria_id'   => $categoria->id,
            'beneficiario_id' => $personaId,
            'proyecto_id'    => null,
        ]);
        unset($datosGasto['persona_id']);

        return (new CrearGasto)->handle($usuario, $datosGasto);
    }
}
