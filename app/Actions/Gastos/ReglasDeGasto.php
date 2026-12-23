<?php

namespace App\Actions\Gastos;

use App\Enums\EstatusCuentaPorPagar;
use App\Enums\EstatusRevision;
use App\Enums\GrupoCategoria;
use App\Enums\RolUsuario;
use App\Exceptions\ReglaDeNegocioException;
use App\Models\Categoria;
use App\Models\Cuenta;
use App\Models\CuentaPorPagar;
use App\Models\Persona;
use App\Models\Proyecto;
use App\Models\Usuario;
use App\Support\Dinero;
use Illuminate\Support\Carbon;

/** Reglas de negocio del gasto: RN-03, RN-10, RN-12 y RN-25 (TDD §7 y RF-30). */
final class ReglasDeGasto
{
    private const ZONA = 'America/Mexico_City';

    private const PATRON_UUID = '/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/';

    /**
     * Valida y normaliza los datos de un gasto (concepto sin espacios sobrantes, UUID en minúsculas).
     *
     * @param  array<string, mixed>  $datos
     * @return array<string, mixed>
     */
    public static function validar(array $datos, Usuario $usuario): array
    {
        $datos['concepto'] = trim((string) ($datos['concepto'] ?? ''));

        if ($datos['concepto'] === '' || mb_strlen($datos['concepto']) > 200) {
            throw new ReglaDeNegocioException('El concepto debe tener de 1 a 200 caracteres');
        }

        self::validarFecha($datos['fecha'] ?? null, 'La fecha');
        self::validarImporte($datos, $usuario);
        self::validarCatalogos($datos);
        self::validarPeriodo($datos);

        if (! empty($datos['cfdi_uuid'])) {
            $uuid = mb_strtolower(trim((string) $datos['cfdi_uuid']));

            if (preg_match(self::PATRON_UUID, $uuid) !== 1) {
                throw new ReglaDeNegocioException('El UUID del CFDI debe tener el formato 8-4-4-4-12 en hexadecimal');
            }

            $datos['cfdi_uuid'] = $uuid;
        }

        return $datos;
    }

    /** RN-12: Captura solo marca «falta comprobante»; revisar o regresar a «sin revisar» es del admin. */
    public static function validarEstatus(mixed $nuevo, ?EstatusRevision $actual, Usuario $usuario): void
    {
        if ($nuevo === null) {
            return;
        }

        $nuevo = $nuevo instanceof EstatusRevision ? $nuevo : EstatusRevision::tryFrom((string) $nuevo);

        // Un valor que no es un estatus no se ignora: llegaría a la base como basura (o fallaría ahí)
        if ($nuevo === null) {
            throw new ReglaDeNegocioException('El estatus de revisión no es válido');
        }

        if ($nuevo === $actual || $usuario->rol === RolUsuario::Admin) {
            return;
        }

        if ($nuevo !== EstatusRevision::FaltaComprobante) {
            throw new ReglaDeNegocioException('Solo el administrador puede marcar un gasto como revisado o sin revisar');
        }
    }

    private static function validarFecha(mixed $fecha, string $nombre): void
    {
        // Carbon::parse('') devuelve «ahora»: una fecha ausente no debe pasar por «hoy»
        if ($fecha === null || trim((string) $fecha) === '') {
            throw new ReglaDeNegocioException($nombre.' es obligatoria');
        }

        $dia = Carbon::parse((string) $fecha, self::ZONA)->startOfDay();

        if ($dia->gt(Carbon::now(self::ZONA)->startOfDay())) {
            throw new ReglaDeNegocioException('La fecha no puede ser posterior a hoy');
        }

        if ($dia->lt(Carbon::create(2020, 1, 1, 0, 0, 0, self::ZONA))) {
            throw new ReglaDeNegocioException($nombre.' no puede ser anterior al 01/01/2020');
        }
    }

    /** @param  array<string, mixed>  $datos */
    private static function validarImporte(array $datos, Usuario $usuario): void
    {
        $importe = Dinero::of($datos['importe_con_iva'] ?? null);
        $cero = Dinero::of('0');

        if ($importe->isEqualTo($cero)) {
            throw new ReglaDeNegocioException('El importe debe ser distinto de cero');
        }

        if ($importe->isLessThan($cero)) {
            if ($usuario->rol !== RolUsuario::Admin) {
                throw new ReglaDeNegocioException('Solo el administrador puede capturar importes negativos');
            }

            if (trim((string) ($datos['observaciones'] ?? '')) === '') {
                throw new ReglaDeNegocioException('Un importe negativo exige observaciones');
            }
        }

        $iva = $datos['iva_incluido'] ?? null;

        if ($iva !== null && $iva !== '') {
            $iva = Dinero::of($iva);
            $tope = $importe->isLessThan($cero) ? Dinero::of('0')->minus($importe) : $importe;

            if ($iva->isLessThan($cero) || $iva->isGreaterThan($tope)) {
                throw new ReglaDeNegocioException('El IVA incluido no puede exceder el importe');
            }
        }
    }

    /** @param  array<string, mixed>  $datos */
    private static function validarCatalogos(array $datos): void
    {
        $categoria = Categoria::query()->find($datos['categoria_id'] ?? null);
        $cuenta = Cuenta::query()->find($datos['cuenta_id'] ?? null);

        if ($categoria === null || ! $categoria->activa) {
            throw new ReglaDeNegocioException('La categoría debe existir y estar activa');
        }

        if ($cuenta === null || ! $cuenta->activa) {
            throw new ReglaDeNegocioException('La cuenta debe existir y estar activa');
        }

        if (filled($datos['proyecto_id'] ?? null) && ! Proyecto::query()->whereKey($datos['proyecto_id'])->exists()) {
            throw new ReglaDeNegocioException('El proyecto debe existir');
        }

        if (filled($datos['beneficiario_id'] ?? null) && ! Persona::query()->whereKey($datos['beneficiario_id'])->exists()) {
            throw new ReglaDeNegocioException('El beneficiario debe existir');
        }

        if (filled($datos['cuenta_por_pagar_id'] ?? null)) {
            $cxp = CuentaPorPagar::query()->find($datos['cuenta_por_pagar_id']);

            if ($cxp === null || $cxp->estatus === EstatusCuentaPorPagar::Cancelada) {
                throw new ReglaDeNegocioException('La cuenta por pagar debe existir y estar vigente.');
            }
        }

        $pideBeneficiario = in_array($categoria->grupo, [GrupoCategoria::Comisiones, GrupoCategoria::RepartoUtilidad], true);

        if ($pideBeneficiario && empty($datos['beneficiario_id'])) {
            throw new ReglaDeNegocioException('El beneficiario es obligatorio en categorías de comisiones y reparto de utilidad');
        }
    }

    /** @param  array<string, mixed>  $datos */
    private static function validarPeriodo(array $datos): void
    {
        $inicio = $datos['periodo_inicio'] ?? null;
        $fin = $datos['periodo_fin'] ?? null;

        if (trim((string) $inicio) === '' || trim((string) $fin) === '') {
            return;
        }

        if (Carbon::parse((string) $fin, self::ZONA)->lt(Carbon::parse((string) $inicio, self::ZONA))) {
            throw new ReglaDeNegocioException('El fin del periodo no puede ser menor que el inicio');
        }
    }
}
