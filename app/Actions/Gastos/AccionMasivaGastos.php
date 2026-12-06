<?php

namespace App\Actions\Gastos;

use App\Actions\Action;
use App\Enums\EstatusRevision;
use App\Enums\GrupoCategoria;
use App\Enums\RolUsuario;
use App\Exceptions\ReglaDeNegocioException;
use App\Models\Categoria;
use App\Models\Gasto;
use App\Models\Proyecto;
use App\Models\Usuario;
use Illuminate\Auth\Access\AuthorizationException;

/**
 * Acciones masivas sobre gastos (RF-32): hasta 500 filas, todas en una transacción y con una fila
 * de bitácora por gasto (RN-21). Captura se salta los gastos revisados (RN-12).
 */
class AccionMasivaGastos extends Action
{
    public const MAXIMO = 500;

    public const ASIGNAR_PROYECTO = 'asignar_proyecto';

    public const CAMBIAR_CATEGORIA = 'cambiar_categoria';

    public const FALTA_COMPROBANTE = 'falta_comprobante';

    public const REVISADO = 'revisado';

    public const ELIMINAR = 'eliminar';

    /**
     * Acciones que Captura no puede aplicar sobre un gasto revisado y que por eso se omite (RN-12).
     * FALTA_COMPROBANTE entra aquí aunque parezca lo contrario: marcar un gasto ya revisado como
     * «falta comprobante» lo bajaría de estatus, y revisar o regresar un gasto es solo del admin.
     */
    private const SE_OMITE_REVISADO = [self::ASIGNAR_PROYECTO, self::CAMBIAR_CATEGORIA, self::FALTA_COMPROBANTE];

    /** Acciones que solo hace el administrador. */
    private const SOLO_ADMIN = [self::REVISADO, self::ELIMINAR];

    /**
     * @param  list<int>  $ids
     * @param  array<string, mixed>  $parametros  proyecto_id | categoria_id | motivo según la acción
     * @return array{afectados: int, omitidos: int}
     */
    public function handle(Usuario $usuario, string $accion, array $ids, array $parametros = []): array
    {
        if (! in_array($accion, [...self::SE_OMITE_REVISADO, ...self::SOLO_ADMIN], true)) {
            throw new ReglaDeNegocioException('La acción no existe');
        }

        if ($usuario->rol === RolUsuario::Consulta || (in_array($accion, self::SOLO_ADMIN, true) && $usuario->rol !== RolUsuario::Admin)) {
            throw new AuthorizationException;
        }

        $ids = array_values(array_unique(array_map('intval', $ids)));

        if ($ids === []) {
            throw new ReglaDeNegocioException('Elige al menos un gasto');
        }

        if (count($ids) > self::MAXIMO) {
            throw new ReglaDeNegocioException('Solo se pueden elegir hasta '.self::MAXIMO.' gastos a la vez');
        }

        $destino = $this->validarDestino($accion, $parametros);

        return $this->transaccion(function () use ($usuario, $accion, $ids, $parametros, $destino) {
            $gastos = Gasto::query()->whereIn('id', $ids)->orderBy('id')->lockForUpdate()->get();
            $afectados = 0;

            foreach ($gastos as $gasto) {
                if ($this->seOmite($usuario, $accion, $gasto)) {
                    continue;
                }

                $this->aplicar($accion, $gasto, $parametros, $destino);
                $afectados++;
            }

            // Los ids que ya no existen (borrados o ajenos) también cuentan como omitidos.
            return ['afectados' => $afectados, 'omitidos' => count($ids) - $afectados];
        });
    }

    private function seOmite(Usuario $usuario, string $accion, Gasto $gasto): bool
    {
        return $usuario->rol === RolUsuario::Captura
            && in_array($accion, self::SE_OMITE_REVISADO, true)
            && $gasto->estatus_revision === EstatusRevision::Revisado;
    }

    /**
     * Valida el proyecto o la categoría de destino antes de tocar nada.
     * Se acepta cualquier proyecto existente, también uno terminado o suspendido: asignar proyecto es la
     * herramienta para ordenar el historial (PEN-08). Solo el formulario de alta (RF-30) ofrece los en proceso.
     *
     * @param  array<string, mixed>  $parametros
     */
    private function validarDestino(string $accion, array $parametros): ?Categoria
    {
        if ($accion === self::ASIGNAR_PROYECTO && ! Proyecto::query()->whereKey($parametros['proyecto_id'] ?? null)->exists()) {
            throw new ReglaDeNegocioException('El proyecto debe existir');
        }

        if ($accion !== self::CAMBIAR_CATEGORIA) {
            return null;
        }

        $categoria = Categoria::query()->find($parametros['categoria_id'] ?? null);

        if ($categoria === null || ! $categoria->activa) {
            throw new ReglaDeNegocioException('La categoría debe existir y estar activa');
        }

        return $categoria;
    }

    /** @param  array<string, mixed>  $parametros */
    private function aplicar(string $accion, Gasto $gasto, array $parametros, ?Categoria $categoria): void
    {
        match ($accion) {
            self::ASIGNAR_PROYECTO => $gasto->update(['proyecto_id' => (int) $parametros['proyecto_id']]),
            self::CAMBIAR_CATEGORIA => $this->cambiarCategoria($gasto, $categoria ?? throw new ReglaDeNegocioException('La categoría debe existir y estar activa')),
            self::FALTA_COMPROBANTE => $gasto->update(['estatus_revision' => EstatusRevision::FaltaComprobante]),
            self::REVISADO => $gasto->update(['estatus_revision' => EstatusRevision::Revisado]),
            self::ELIMINAR => $gasto->eliminarConMotivo(isset($parametros['motivo']) ? (string) $parametros['motivo'] : null),
            default => throw new ReglaDeNegocioException('La acción no existe'),
        };
    }

    /** RN-10: comisiones y reparto de utilidad exigen beneficiario; si falta, no se cambia ninguno. */
    private function cambiarCategoria(Gasto $gasto, Categoria $categoria): void
    {
        $pideBeneficiario = in_array($categoria->grupo, [GrupoCategoria::Comisiones, GrupoCategoria::RepartoUtilidad], true);

        if ($pideBeneficiario && $gasto->beneficiario_id === null) {
            throw new ReglaDeNegocioException(
                'La categoría «'.$categoria->nombre.'» exige beneficiario y al menos un gasto elegido no lo tiene; no se cambió ninguno'
            );
        }

        $gasto->update(['categoria_id' => $categoria->id]);
    }
}
