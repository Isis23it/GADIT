<?php

namespace App\Actions\Importacion;

use App\Actions\Action;
use App\Enums\EstatusContrato;
use App\Enums\EstatusFactura;
use App\Enums\EstatusProyecto;
use App\Enums\TipoContrato;
use App\Enums\TipoFactura;
use App\Models\Cliente;
use App\Models\Cobro;
use App\Models\Contrato;
use App\Models\Cuenta;
use App\Models\Factura;
use App\Models\Proyecto;
use Brick\Math\BigDecimal;
use Brick\Math\RoundingMode;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;

class ImportarConcentrado extends Action
{
    /** @var list<string> */
    private array $errores = [];

    /** @var list<string> */
    private array $advertencias = [];

    /** @var array<string, Contrato> clave => Contrato */
    private array $contratos = [];

    /** @var array<string, Factura> folio => Factura */
    private array $facturas = [];

    /** @var array<int, string> factura_id => importe acumulado (string decimal) */
    private array $sumaCobrosPorFactura = [];

    private int $importadosContratos = 0;

    private int $importadosFacturas = 0;

    private int $importadosCobros = 0;

    /**
     * @param  list<list<mixed>>  $filas
     * @return array{errores: list<string>, advertencias: list<string>, importados: int, sin_mapear: array<never>, total_excel: null, ya_existentes: int}
     */
    public function handle(array $filas): array
    {
        $this->errores = [];
        $this->advertencias = [];
        $this->contratos = [];
        $this->facturas = [];
        $this->sumaCobrosPorFactura = [];
        $this->importadosContratos = 0;
        $this->importadosFacturas = 0;
        $this->importadosCobros = 0;

        // IMP-14: skip if any of the three tables already have rows (active or deleted)
        if (Contrato::count() > 0 || Factura::count() > 0 || Cobro::withTrashed()->count() > 0) {
            $this->advertencias[] = 'CONCENTRADO omitido: contratos, facturas o cobros ya existen en la base de datos.';

            return $this->resultado();
        }

        // IMP-15: locate blocks by anchor; missing anchor = error per block.
        $bloqueContratos = $this->localizarBloque($filas, 'No PEDIDO', null);
        if ($bloqueContratos === null) {
            $this->errores[] = 'Bloque de contratos no encontrado (ancla «No PEDIDO» ausente).';
            $bloqueContratos = [];
        }

        $bloqueFacturas = $this->localizarBloque($filas, 'CLIENTE', null);
        if ($bloqueFacturas === null) {
            $this->errores[] = 'Bloque de facturas no encontrado (ancla «CLIENTE» ausente).';
            $bloqueFacturas = [];
        }

        $bloqueCobros = $this->localizarBloque($filas, 'FECHA', 'FAC');
        if ($bloqueCobros === null) {
            $this->errores[] = 'Bloque de cobros no encontrado (ancla «FECHA/FAC» ausente).';
            $bloqueCobros = [];
        }

        $this->importarContratos($bloqueContratos);
        $this->importarFacturas($bloqueFacturas);
        $this->importarCobros($bloqueCobros);

        return $this->resultado();
    }

    // ── block import methods ──────────────────────────────────────────────────

    /** @param list<array{excelFila: int, cols: list<mixed>}> $bloque */
    private function importarContratos(array $bloque): void
    {
        foreach ($bloque as ['excelFila' => $nFila, 'cols' => $cols]) {
            $clave = $this->normalizarClave($cols[2] ?? null);

            if ($clave === '') {
                continue;
            }

            $def = config("importacion.contratos.{$clave}");

            if ($def === null) {
                $this->errores[] = "Fila {$nFila}: clave de contrato desconocida «{$clave}».";

                continue;
            }

            // IMP-16: firstOrCreate cliente y proyecto
            $cliente = Cliente::withoutEvents(
                fn () => Cliente::firstOrCreate(
                    ['nombre' => $def['cliente']],
                    ['activo' => true]
                )
            );

            $proyecto = Proyecto::withoutEvents(
                fn () => Proyecto::firstOrCreate(
                    ['nombre' => $def['proyecto'], 'cliente_id' => $cliente->id],
                    ['estatus' => EstatusProyecto::EnProceso]
                )
            );

            try {
                $importe = $this->parsearImporte($cols[3] ?? null);
            } catch (\InvalidArgumentException) {
                $this->errores[] = "Fila {$nFila}: importe no numérico en contrato «{$clave}».";

                continue;
            }

            $tipo = ($def['tipo'] === 'adenda') ? TipoContrato::Adenda : TipoContrato::Contrato;

            $contratoPadreId = null;
            if ($def['padre'] !== null) {
                if (! isset($this->contratos[$def['padre']])) {
                    $this->errores[] = "Fila {$nFila}: contrato padre «{$def['padre']}» no encontrado para adenda «{$clave}».";

                    continue;
                }
                $contratoPadreId = $this->contratos[$def['padre']]->id;
            }

            $contrato = Contrato::withoutEvents(fn () => Contrato::create([
                'proyecto_id' => $proyecto->id,
                'contrato_padre_id' => $contratoPadreId,
                'tipo' => $tipo,
                'numero_pedido' => $def['pedido'],
                'concepto' => $def['concepto'] ?? null,
                'importe' => $importe,
                'iva_pct' => '16.00',
                'fecha' => null,
                'estatus' => EstatusContrato::Vigente,
            ]));

            $this->contratos[$clave] = $contrato;
            $this->importadosContratos++;
        }
    }

    /** @param list<array{excelFila: int, cols: list<mixed>}> $bloque */
    private function importarFacturas(array $bloque): void
    {
        foreach ($bloque as ['excelFila' => $nFila, 'cols' => $cols]) {
            $clienteNombre = trim((string) ($cols[2] ?? ''));
            $folio = trim((string) ($cols[3] ?? ''));

            if ($folio === '') {
                continue;
            }

            // IMP-17: fecha vacía es error (columna NOT NULL).
            $fechaEmision = $this->parsearFecha($cols[4] ?? null);
            if ($fechaEmision === null) {
                $this->errores[] = "Fila {$nFila}: fecha de emisión vacía en factura «{$folio}».";

                continue;
            }
            if ($fechaEmision === false) {
                $this->errores[] = "Fila {$nFila}: fecha de emisión inválida en factura «{$folio}».";

                continue;
            }

            $fechaVencimiento = $this->parsearFecha($cols[5] ?? null);
            if ($fechaVencimiento === false) {
                $this->errores[] = "Fila {$nFila}: fecha de vencimiento inválida en factura «{$folio}».";

                continue;
            }

            $claveContrato = $this->normalizarClave($cols[6] ?? null);
            if (! isset($this->contratos[$claveContrato])) {
                $this->errores[] = "Fila {$nFila}: contrato «{$claveContrato}» no encontrado para factura «{$folio}».";

                continue;
            }
            $contrato = $this->contratos[$claveContrato];

            // IMP-17: client check — contrato's project's client must match column C
            $clienteContrato = $contrato->proyecto->cliente->nombre ?? '';
            if ($clienteContrato !== $clienteNombre) {
                $this->errores[] = "Fila {$nFila}: cliente «{$clienteNombre}» no coincide con el del contrato «{$claveContrato}» ({$clienteContrato}).";

                continue;
            }

            try {
                $importe = $this->parsearImporte($cols[7] ?? null);
            } catch (\InvalidArgumentException) {
                $this->errores[] = "Fila {$nFila}: importe no numérico en factura «{$folio}».";

                continue;
            }

            // Retención
            $retencionRaw = $cols[8] ?? null;
            $retencionImporte = (is_null($retencionRaw) || (string) $retencionRaw === '')
                ? BigDecimal::of('0')
                : BigDecimal::of(sprintf('%.6F', (float) $retencionRaw))->toScale(2, RoundingMode::HalfUp);

            $importeBD = BigDecimal::of($importe);
            $retencionPct = $retencionImporte->isZero()
                ? '0.00'
                : (string) $retencionImporte->multipliedBy('100')
                    ->dividedBy($importeBD, 4, RoundingMode::HalfUp)
                    ->toScale(2, RoundingMode::HalfUp);

            // DEC-03: IVA check con BigDecimal; sin float ni round() de PHP.
            $ivaExcel = $cols[10] ?? null;
            if (! is_null($ivaExcel) && (string) $ivaExcel !== '') {
                $ivaExcelBD = BigDecimal::of(sprintf('%.6F', (float) $ivaExcel))->toScale(2, RoundingMode::HalfUp);
                $subtotal = $importeBD->minus($retencionImporte);
                $ivaEsperado = $subtotal->multipliedBy('16')->dividedBy('100', 2, RoundingMode::HalfUp);
                $diferencia = $ivaExcelBD->minus($ivaEsperado)->abs();
                if ($diferencia->isGreaterThan(BigDecimal::of('0.01'))) {
                    $this->errores[] = "Fila {$nFila}: IVA incorrecto en factura «{$folio}» (Excel: {$ivaExcelBD}, esperado: {$ivaEsperado}).";

                    continue;
                }
            }

            $concepto = trim((string) ($cols[12] ?? ''));
            [$tipo, $numeroEstimacion] = $this->tipoYNumero($concepto);

            $factura = Factura::withoutEvents(fn () => Factura::create([
                'contrato_id' => $contrato->id,
                'folio' => $folio,
                'uuid' => null,
                'metodo_pago' => null,
                'forma_pago' => null,
                'tipo' => $tipo,
                'numero_estimacion' => $numeroEstimacion,
                'concepto' => $concepto,
                'fecha_emision' => $fechaEmision,
                'fecha_vencimiento' => $fechaVencimiento,
                'importe' => $importe,
                'retencion_pct' => $retencionPct,
                'iva_pct' => '16.00',
                'estatus' => EstatusFactura::Emitida,
            ]));

            $this->facturas[$folio] = $factura;
            $this->importadosFacturas++;
        }
    }

    /** @param list<array{excelFila: int, cols: list<mixed>}> $bloque */
    private function importarCobros(array $bloque): void
    {
        $cuentaId = Cuenta::where('nombre', config('importacion.cuenta_concentrado'))->value('id');

        foreach ($bloque as ['excelFila' => $nFila, 'cols' => $cols]) {
            $fecha = $this->parsearFecha($cols[2] ?? null);
            if ($fecha === false || $fecha === null) {
                $this->errores[] = "Fila {$nFila}: fecha inválida en cobro.";

                continue;
            }

            $folio = trim((string) ($cols[3] ?? ''));
            if (! isset($this->facturas[$folio])) {
                $this->errores[] = "Fila {$nFila}: folio de factura «{$folio}» no encontrado para cobro.";

                continue;
            }
            $factura = $this->facturas[$folio];

            try {
                $importe = $this->parsearImporte($cols[4] ?? null);
            } catch (\InvalidArgumentException) {
                $this->errores[] = "Fila {$nFila}: importe no numérico en cobro.";

                continue;
            }

            $ivaRaw = $cols[5] ?? null;
            $iva = (string) BigDecimal::of(sprintf('%.6F', (float) $ivaRaw))->toScale(2, RoundingMode::HalfUp);

            // RN-05: acumulado de cobros no debe superar el subtotal de la factura.
            // Subtotal = importe − ROUND(importe × pct / 100, 2), igual que v_facturas.
            $facturaId = $factura->id;
            $acumulado = isset($this->sumaCobrosPorFactura[$facturaId])
                ? BigDecimal::of($this->sumaCobrosPorFactura[$facturaId])
                : BigDecimal::of('0');
            $nuevoAcumulado = $acumulado->plus(BigDecimal::of($importe));

            $retencionPct = BigDecimal::of((string) $factura->retencion_pct);
            $retencionImporte = BigDecimal::of((string) $factura->importe)
                ->multipliedBy($retencionPct)->dividedBy('100', 2, RoundingMode::HalfUp);
            $subtotal = BigDecimal::of((string) $factura->importe)->minus($retencionImporte);

            if ($nuevoAcumulado->compareTo($subtotal) > 0) {
                $this->errores[] = "Fila {$nFila}: cobro supera el subtotal de la factura «{$folio}» (acumulado: {$nuevoAcumulado}, subtotal: {$subtotal}).";

                continue;
            }

            Cobro::withoutEvents(fn () => Cobro::create([
                'factura_id' => $facturaId,
                'cuenta_id' => $cuentaId,
                'fecha' => $fecha,
                'importe' => $importe,
                'iva' => $iva,
            ]));

            $this->sumaCobrosPorFactura[$facturaId] = (string) $nuevoAcumulado;
            $this->importadosCobros++;
        }
    }

    // ── helpers ───────────────────────────────────────────────────────────────

    /**
     * Returns rows between the anchor row (exclusive) and the first empty terminator row,
     * or null if the anchor is not found (IMP-15).
     *
     * @param  list<list<mixed>>  $filas
     * @return list<array{excelFila: int, cols: list<mixed>}>|null
     */
    private function localizarBloque(array $filas, string $anclaC, ?string $anclaD): ?array
    {
        $anchorIdx = null;

        foreach ($filas as $i => $fila) {
            $colC = $fila[2] ?? null;
            if ($colC !== $anclaC) {
                continue;
            }
            if ($anclaD !== null && ($fila[3] ?? null) !== $anclaD) {
                continue;
            }
            $anchorIdx = $i;
            break;
        }

        if ($anchorIdx === null) {
            return null;
        }

        $resultado = [];
        $endCol = ($anclaC === 'CLIENTE') ? 3 : 2;

        for ($i = $anchorIdx + 1; $i < count($filas); $i++) {
            $fila = $filas[$i];
            $endVal = $fila[$endCol] ?? null;
            if ($endVal === null || (string) $endVal === '') {
                break;
            }
            $resultado[] = ['excelFila' => $i + 1, 'cols' => $fila];
        }

        return $resultado;
    }

    private function normalizarClave(mixed $valor): string
    {
        if ($valor === null || (string) $valor === '') {
            return '';
        }

        // Float/int from Excel numeric cell (e.g. 4506816475.0) → integer string.
        // Strings con ceros a la izquierda (e.g. '00494') se conservan como están.
        if (is_float($valor) || is_int($valor)) {
            return (string) (int) $valor;
        }

        return trim((string) $valor);
    }

    /**
     * @return array{TipoFactura, ?int}
     */
    private function tipoYNumero(string $concepto): array
    {
        $upper = mb_strtoupper($concepto);

        if (str_contains($upper, 'FINIQUITO')) {
            return [TipoFactura::Finiquito, null];
        }

        if (str_contains($upper, 'ANTICIPO')) {
            return [TipoFactura::Anticipo, null];
        }

        if (preg_match('/ESTIMACI[OÓ]N\s+(X|IX|VIII|VII|VI|IV|V|III|II|I)\b/u', $upper, $m)) {
            return [TipoFactura::Estimacion, $this->romanToInt($m[1])];
        }

        return [TipoFactura::Otro, null];
    }

    private function romanToInt(string $r): int
    {
        $map = ['I' => 1, 'II' => 2, 'III' => 3, 'IV' => 4, 'V' => 5,
            'VI' => 6, 'VII' => 7, 'VIII' => 8, 'IX' => 9, 'X' => 10];

        return $map[$r] ?? 0;
    }

    /**
     * @throws \InvalidArgumentException if value is not numeric
     */
    private function parsearImporte(mixed $val): string
    {
        if (! is_numeric($val)) {
            throw new \InvalidArgumentException("Valor no numérico: {$val}");
        }

        return (string) BigDecimal::of(sprintf('%.6F', (float) $val))->toScale(2, RoundingMode::HalfUp);
    }

    /**
     * Returns Y-m-d string, null for empty cell, false for invalid (text in date column).
     */
    private function parsearFecha(mixed $val): string|false|null
    {
        if ($val === null || (string) $val === '') {
            return null;
        }

        if (is_string($val) && ! is_numeric($val)) {
            return false;
        }

        return ExcelDate::excelToDateTimeObject((float) $val)->format('Y-m-d');
    }

    /**
     * @return array{errores: list<string>, advertencias: list<string>, importados: int, sin_mapear: array<never>, total_excel: null, ya_existentes: int}
     */
    private function resultado(): array
    {
        return [
            'errores' => $this->errores,
            'advertencias' => $this->advertencias,
            'importados' => $this->importadosContratos + $this->importadosFacturas + $this->importadosCobros,
            'sin_mapear' => [],
            'total_excel' => null,
            'ya_existentes' => 0,
        ];
    }
}
