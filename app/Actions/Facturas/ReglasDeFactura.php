<?php

namespace App\Actions\Facturas;

use App\Enums\EstatusContrato;
use App\Enums\EstatusFactura;
use App\Enums\MetodoPago;
use App\Enums\TipoFactura;
use App\Exceptions\ReglaDeNegocioException;
use App\Models\Contrato;
use App\Models\Factura;
use App\Models\Vistas\ContratoResumen;
use App\Models\Vistas\FacturaResumen;
use App\Support\Dinero;
use Brick\Math\Exception\MathException;
use Illuminate\Support\Carbon;

/** Reglas de negocio de la factura: RN-02, RN-03, RN-04, RN-08 y RN-25 (TDD §7 y RF-42). */
final class ReglasDeFactura
{
    private const ZONA = 'America/Mexico_City';

    private const PATRON_UUID = '/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/';

    /** Campos que no cambian con cobros activos (RF-42). */
    public const CAMPOS_PROTEGIDOS = ['contrato_id', 'importe', 'retencion_pct', 'iva_pct'];

    /**
     * Valida y normaliza los datos de una factura. En una alta devuelve todos los campos; en una edición,
     * solo los que llegaron (más la forma de pago cuando el método la fija). Una factura importada puede
     * no tener UUID ni método de pago (RN-03, RN-04), así que en la edición solo se exigen si se escriben.
     *
     * @param  array<string, mixed>  $datos
     * @return array<string, mixed>
     */
    public static function validar(array $datos, ?Factura $actual = null): array
    {
        $nueva = $actual === null;
        unset($datos['estatus']); // cancelar y reactivar son sus propias acciones (RN-20)

        $base = $actual === null ? [] : self::atributos($actual);
        $c = [...$base, ...$datos];

        $c['contrato_id'] = (int) ($c['contrato_id'] ?? 0);
        $c['folio'] = trim((string) ($c['folio'] ?? ''));
        $c['concepto'] = trim((string) ($c['concepto'] ?? ''));
        $c['notas'] = self::limpio($c['notas'] ?? null);
        $c['uuid'] = self::limpio($c['uuid'] ?? null);
        $c['metodo_pago'] = self::limpio($c['metodo_pago'] ?? null);
        $c['forma_pago'] = self::limpio($c['forma_pago'] ?? null);
        $c['fecha_vencimiento'] = self::limpio($c['fecha_vencimiento'] ?? null);
        $c['numero_estimacion'] = self::limpio($c['numero_estimacion'] ?? null);

        if ($nueva && self::limpio($c['tipo'] ?? null) === null) {
            $c['tipo'] = TipoFactura::Estimacion->value;
        }

        self::validarContrato($c, $actual);
        self::validarIdentidad($c, $nueva, $actual);
        self::validarPago($c, $nueva);
        self::validarTextos($c);
        self::validarFechas($c, $actual, $datos);
        self::validarImportes($c, $actual);

        if ($nueva) {
            $c['estatus'] = EstatusFactura::Emitida->value;

            return $c;
        }

        $salida = array_intersect_key($c, $datos);

        if (($c['forma_pago'] ?? null) !== ($base['forma_pago'] ?? null)) {
            $salida['forma_pago'] = $c['forma_pago'];
        }

        return $salida;
    }

    /**
     * RN-08: cuánto excede lo facturado al contrato neto si se guarda esta factura; null si no excede o
     * si el cambio no toca contrato, importe ni retención.
     *
     * @param  array<string, mixed>  $validados  la salida de validar()
     */
    public static function excesoSobreNeto(array $validados, ?Factura $actual = null): ?string
    {
        if ($actual !== null && ! self::cambiaAlgunoDe($actual, $validados, ['contrato_id', 'importe', 'retencion_pct'])) {
            return null;
        }

        $completos = $actual === null ? $validados : [...self::atributos($actual), ...$validados];
        $contratoId = (int) $completos['contrato_id'];

        $porFacturar = Dinero::of((string) (ContratoResumen::query()->find($contratoId)?->getAttribute('por_facturar') ?? '0'));

        // Al editar, lo que esta factura ya suma al facturado no cuenta dos veces
        if ($actual !== null && $actual->estatus === EstatusFactura::Emitida && (int) $actual->contrato_id === $contratoId) {
            $porFacturar = $porFacturar->plus((string) (FacturaResumen::query()->find($actual->id)?->getAttribute('subtotal') ?? '0'));
        }

        $exceso = self::subtotal($completos)->minus($porFacturar);

        return $exceso->isGreaterThan(Dinero::of('0')) ? (string) $exceso->round() : null;
    }

    /**
     * RN-02: subtotal = importe − ROUND(importe × retención % / 100, 2).
     *
     * @param  array<string, mixed>  $datos
     */
    public static function subtotal(array $datos): Dinero
    {
        $importe = Dinero::of((string) $datos['importe']);
        $retencion = $importe->times((string) ($datos['retencion_pct'] ?? '0'))->dividedBy('100')->round();

        return $importe->minus($retencion)->round();
    }

    /**
     * RN-02: retención, subtotal, IVA y total de una factura, con el mismo redondeo que `v_facturas`.
     * Lo usa el panel en vivo del formulario; lo que se guarda lo vuelve a calcular la vista.
     *
     * @return array{retencion: Dinero, subtotal: Dinero, iva: Dinero, total: Dinero}
     */
    public static function desglose(string $importe, string $retencionPct, string $ivaPct): array
    {
        $base = Dinero::of($importe);
        $retencion = $base->times($retencionPct)->dividedBy('100')->round();
        $subtotal = $base->minus($retencion)->round();
        $iva = $subtotal->times($ivaPct)->dividedBy('100')->round();

        return ['retencion' => $retencion, 'subtotal' => $subtotal, 'iva' => $iva, 'total' => $subtotal->plus($iva)->round()];
    }

    /**
     * ¿Alguno de esos campos de la factura cambia con estos datos? Compara valores, no llaves: mandar el
     * mismo importe escrito de otra forma («1,000» y «1000.00») no es un cambio.
     *
     * @param  array<string, mixed>  $datos
     * @param  list<string>  $campos
     */
    public static function cambiaAlgunoDe(Factura $factura, array $datos, array $campos): bool
    {
        $actual = self::atributos($factura);

        foreach ($campos as $campo) {
            if (! array_key_exists($campo, $datos)) {
                continue;
            }

            $nuevo = $datos[$campo];

            if ($campo === 'contrato_id') {
                if ((int) $nuevo !== (int) $actual[$campo]) {
                    return true;
                }

                continue;
            }

            if (! Dinero::of((string) $nuevo)->isEqualTo(Dinero::of((string) $actual[$campo]))) {
                return true;
            }
        }

        return false;
    }

    /** @return array<string, mixed> */
    private static function atributos(Factura $f): array
    {
        return [
            'contrato_id' => $f->contrato_id,
            'folio' => $f->folio,
            'uuid' => $f->uuid,
            'metodo_pago' => $f->metodo_pago?->value,
            'forma_pago' => $f->forma_pago,
            'tipo' => $f->tipo->value,
            'numero_estimacion' => $f->numero_estimacion,
            'concepto' => $f->concepto,
            'fecha_emision' => $f->fecha_emision->toDateString(),
            'fecha_vencimiento' => $f->fecha_vencimiento?->toDateString(),
            'importe' => (string) $f->importe,
            'retencion_pct' => (string) $f->retencion_pct,
            'iva_pct' => (string) $f->iva_pct,
            'notas' => $f->notas,
        ];
    }

    private static function limpio(mixed $valor): ?string
    {
        if ($valor instanceof \BackedEnum) {
            $valor = $valor->value;
        }

        $valor = trim((string) $valor);

        return $valor === '' ? null : $valor;
    }

    /** @param  array<string, mixed>  $c */
    private static function validarContrato(array &$c, ?Factura $actual): void
    {
        $contrato = Contrato::query()->find($c['contrato_id']);

        if ($contrato === null) {
            throw new ReglaDeNegocioException('El contrato debe existir');
        }

        $cambiaContrato = $actual === null || (int) $actual->contrato_id !== $contrato->id;

        if ($cambiaContrato && $contrato->estatus === EstatusContrato::Cancelado) {
            throw new ReglaDeNegocioException('No se puede facturar un contrato cancelado');
        }

        // El IVA de la factura nueva es el del contrato, salvo que se indique otro
        if (self::limpio($c['iva_pct'] ?? null) === null) {
            $c['iva_pct'] = (string) $contrato->iva_pct;
        }
    }

    /** @param  array<string, mixed>  $c */
    private static function validarIdentidad(array &$c, bool $nueva, ?Factura $actual): void
    {
        // RN-03: folio único de hasta 30 caracteres
        if ($c['folio'] === '' || mb_strlen($c['folio']) > 30) {
            throw new ReglaDeNegocioException('El folio debe tener de 1 a 30 caracteres');
        }

        if (Factura::query()->where('folio', $c['folio'])->when($actual, fn ($q) => $q->whereKeyNot($actual?->id))->exists()) {
            throw new ReglaDeNegocioException('Ya existe una factura con ese folio');
        }

        // RN-03: el UUID es obligatorio en facturas nuevas; las importadas pueden no tenerlo
        if ($c['uuid'] === null) {
            if ($nueva) {
                throw new ReglaDeNegocioException('El UUID del CFDI es obligatorio');
            }

            return;
        }

        $c['uuid'] = mb_strtolower((string) $c['uuid']);

        if (preg_match(self::PATRON_UUID, $c['uuid']) !== 1) {
            throw new ReglaDeNegocioException('El UUID debe tener el formato 8-4-4-4-12 en hexadecimal');
        }

        if (Factura::query()->where('uuid', $c['uuid'])->when($actual, fn ($q) => $q->whereKeyNot($actual?->id))->exists()) {
            throw new ReglaDeNegocioException('Ya existe una factura con ese UUID');
        }
    }

    /**
     * RN-04: método de pago obligatorio en facturas nuevas; PPD fija la forma en 99 y PUE la exige.
     *
     * @param  array<string, mixed>  $c
     */
    private static function validarPago(array &$c, bool $nueva): void
    {
        if ($c['metodo_pago'] === null) {
            if ($nueva) {
                throw new ReglaDeNegocioException('El método de pago es obligatorio');
            }

            return;
        }

        $metodo = MetodoPago::tryFrom((string) $c['metodo_pago']);

        if ($metodo === null) {
            throw new ReglaDeNegocioException('El método de pago debe ser PUE o PPD');
        }

        if ($metodo === MetodoPago::PPD) {
            $c['forma_pago'] = '99';

            return;
        }

        if ($c['forma_pago'] === null) {
            throw new ReglaDeNegocioException('Con PUE la forma de pago es obligatoria');
        }

        if (preg_match('/^[0-9]{2}$/', (string) $c['forma_pago']) !== 1 || $c['forma_pago'] === '99') {
            throw new ReglaDeNegocioException('La forma de pago debe ser una clave de dos dígitos distinta de 99');
        }
    }

    /** @param  array<string, mixed>  $c */
    private static function validarTextos(array $c): void
    {
        if ($c['concepto'] === '' || mb_strlen($c['concepto']) > 200) {
            throw new ReglaDeNegocioException('El concepto debe tener de 1 a 200 caracteres');
        }

        if ($c['notas'] !== null && mb_strlen((string) $c['notas']) > 255) {
            throw new ReglaDeNegocioException('Las notas no pueden pasar de 255 caracteres');
        }

        if (TipoFactura::tryFrom((string) ($c['tipo'] instanceof \BackedEnum ? $c['tipo']->value : ($c['tipo'] ?? ''))) === null) {
            throw new ReglaDeNegocioException('El tipo de factura no es válido');
        }

        $numero = $c['numero_estimacion'];

        if ($numero !== null && (filter_var($numero, FILTER_VALIDATE_INT) === false || (int) $numero < 1 || (int) $numero > 99)) {
            throw new ReglaDeNegocioException('El número de estimación debe ser un entero de 1 a 99');
        }
    }

    /**
     * RN-25 se exige al dar de alta o al mover la fecha; una factura importada con otra fecha no se bloquea
     * por cambiar solo su concepto.
     *
     * @param  array<string, mixed>  $c
     * @param  array<string, mixed>  $datos
     */
    private static function validarFechas(array $c, ?Factura $actual, array $datos): void
    {
        $emision = self::limpio($c['fecha_emision'] ?? null);

        if ($emision === null) {
            throw new ReglaDeNegocioException('La fecha de emisión es obligatoria');
        }

        $dia = self::fecha($emision, 'La fecha de emisión');

        if ($actual === null || (array_key_exists('fecha_emision', $datos) && $emision !== $actual->fecha_emision->toDateString())) {
            if ($dia->gt(Carbon::now(self::ZONA)->startOfDay())) {
                throw new ReglaDeNegocioException('La fecha de emisión no puede ser posterior a hoy');
            }

            if ($dia->lt(Carbon::create(2020, 1, 1, 0, 0, 0, self::ZONA))) {
                throw new ReglaDeNegocioException('La fecha de emisión no puede ser anterior al 01/01/2020');
            }
        }

        if ($c['fecha_vencimiento'] !== null && self::fecha((string) $c['fecha_vencimiento'], 'La fecha de vencimiento')->lt($dia)) {
            throw new ReglaDeNegocioException('El vencimiento no puede ser anterior a la emisión');
        }
    }

    private static function fecha(string $texto, string $nombre): Carbon
    {
        try {
            $fecha = Carbon::createFromFormat('!Y-m-d', $texto, self::ZONA);
        } catch (\Throwable) {
            $fecha = false;
        }

        // «2025-02-31» no falla al leerse: se corre a marzo, y eso tampoco es una fecha válida
        if (! $fecha instanceof Carbon || $fecha->format('Y-m-d') !== $texto) {
            throw new ReglaDeNegocioException($nombre.' no es una fecha válida');
        }

        return $fecha;
    }

    /**
     * Deja importe y porcentajes con dos decimales y sin comas, listos para guardar.
     *
     * @param  array<string, mixed>  $c
     */
    private static function validarImportes(array &$c, ?Factura $actual): void
    {
        $importe = self::numero($c['importe'] ?? null, 'El importe');

        // Una factura importada con importe 0 se puede seguir editando mientras no se toque el importe
        $intacto = $actual !== null && $importe->isEqualTo(Dinero::of((string) $actual->importe));

        if (! $intacto && ! $importe->isGreaterThan(Dinero::of('0'))) {
            throw new ReglaDeNegocioException('El importe debe ser mayor que 0');
        }

        $c['importe'] = (string) $importe->round();

        foreach (['retencion_pct' => 'La retención', 'iva_pct' => 'El IVA'] as $clave => $nombre) {
            $pct = self::numero($c[$clave] ?? '0', $nombre);

            if ($pct->isLessThan(Dinero::of('0')) || $pct->isGreaterThan(Dinero::of('100'))) {
                throw new ReglaDeNegocioException($nombre.' debe estar entre 0 y 100 %');
            }

            $c[$clave] = (string) $pct->round();
        }
    }

    private static function numero(mixed $valor, string $nombre): Dinero
    {
        try {
            return Dinero::of(is_string($valor) || is_int($valor) ? (string) $valor : $valor);
        } catch (MathException|\OverflowException|\InvalidArgumentException|\TypeError) {
            throw new ReglaDeNegocioException($nombre.' debe ser un número válido');
        }
    }
}
