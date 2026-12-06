<?php

namespace App\Actions\Importacion;

use App\Actions\Action;
use App\Models\Categoria;
use App\Models\Cuenta;
use App\Models\Gasto;
use App\Models\Persona;
use Brick\Math\BigDecimal;
use Brick\Math\RoundingMode;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;

class ImportarGastos extends Action
{
    private const ENCABEZADOS = ['No', 'FECHA', 'SEM', 'IMPORTE C/IVA', 'CONCEPTO', 'CATEGORIA', 'RESPONSABLE', 'OBSERVACIONES'];

    // IMP-10: valores que son "el propio" de la cuenta y no llevan nota [resp. original: ...]
    private const RESPONSABLES_PROPIOS = ['ALEJANDRA', 'BAJIO', 'ALFREDO', 'CAJA GPE'];

    private const FECHA_MINIMA = '2020-01-01';

    /**
     * Importa una hoja de gastos (IMP-04 a IMP-13). Debe correr dentro de la transacción del comando.
     *
     * @param  list<list<mixed>>  $filas
     * @return array{importados: int, ya_existentes: int, errores: list<string>, total_excel: string|null, sin_mapear: array<string, int>}
     */
    public function handle(string $hoja, array $filas): array
    {
        // IMP-05: validar encabezados (hoja vacía o sin filas es válida: 0 partidas)
        if ($error = $this->validarEncabezados($hoja, $filas)) {
            return ['importados' => 0, 'ya_existentes' => 0, 'errores' => [$error], 'total_excel' => null, 'sin_mapear' => []];
        }

        // Cargar catálogos una sola vez (evita N+1)
        $cuentas = Cuenta::pluck('id', 'nombre')->all();
        $categorias = Categoria::pluck('id', 'nombre')->all();
        $personas = Persona::where('es_socio', true)->pluck('id', 'nombre')->all();
        $responsables = config('importacion.responsables');
        $categoriasMap = config('importacion.categorias');
        $sociosUtilidad = config('importacion.socios_utilidad');

        $importados = 0;
        $yaExistentes = 0;
        $totalExcel = null;
        $sinMapear = [];
        $errores = [];
        $numerosVistos = []; // IMP-13: numero_origen => excel_row (mismo lote)
        $nulosInsertados = []; // IMP-13: clave para nulos ya insertados en este lote

        foreach ($filas as $idx => $fila) {
            if ($idx < 2) {
                continue; // fila 1 (vacía/título) y fila 2 (encabezados)
            }

            $excelFila = $idx + 1;
            $no = $fila[0] ?? null;
            $fechaRaw = $fila[1] ?? null;
            $importeRaw = $fila[3] ?? null;
            $concepRaw = $fila[4] ?? null;
            $categoriaRaw = $fila[5] ?? null;
            $responsableRaw = $fila[6] ?? null;
            $obsRaw = $fila[7] ?? null;

            // IMP-06: fila TOTAL (columna B = 'TOTAL') → capturar total para IMP-19
            if (is_string($fechaRaw) && strtoupper(trim($fechaRaw)) === 'TOTAL') {
                if (is_numeric($importeRaw)) {
                    $totalExcel = (string) BigDecimal::of(sprintf('%.6F', (float) $importeRaw))
                        ->toScale(2, RoundingMode::HalfUp);
                }

                continue;
            }

            // IMP-06: fila vacía o con solo el número en columna A → silencio
            $datosPresentes = array_filter(array_slice($fila, 0, 8), fn ($v) => $v !== null && $v !== '');
            if (empty($datosPresentes) || (count($datosPresentes) === 1 && array_key_exists(0, $datosPresentes))) {
                continue;
            }

            // IMP-07: sin importe pero con otros datos → reportar
            $tieneOtros = array_filter([$fechaRaw, $concepRaw, $categoriaRaw, $responsableRaw, $obsRaw], fn ($v) => $v !== null && $v !== '');
            if (($importeRaw === null || $importeRaw === '' || $importeRaw == 0) && $tieneOtros) {
                $errores[] = "[{$hoja}] Fila {$excelFila}: sin importe — ".($concepRaw !== null && $concepRaw !== '' ? $concepRaw : '(sin concepto)');

                continue;
            }

            if ($importeRaw === null || $importeRaw === '' || $importeRaw == 0) {
                continue; // fila sin importe ni datos relevantes: ignorar
            }

            // IMP-04: importe → sprintf → BigDecimal → 2 decimales HALF_UP
            if (is_string($importeRaw) && ! is_numeric($importeRaw)) {
                $errores[] = "[{$hoja}] Fila {$excelFila}, columna D: texto donde se esperaba un número";

                continue;
            }
            $importe = (string) BigDecimal::of(sprintf('%.6F', (float) $importeRaw))
                ->toScale(2, RoundingMode::HalfUp);

            // IMP-04 / IMP-08: fecha
            if ($fechaRaw === null || $fechaRaw === '') {
                $errores[] = "[{$hoja}] Fila {$excelFila}, columna B: fecha vacía";

                continue;
            }
            if (is_string($fechaRaw)) {
                $errores[] = "[{$hoja}] Fila {$excelFila}, columna B: texto donde se esperaba una celda de fecha Excel";

                continue;
            }
            $fecha = ExcelDate::excelToDateTimeObject((float) $fechaRaw)->format('Y-m-d');
            if ($fecha < self::FECHA_MINIMA) {
                $errores[] = "[{$hoja}] Fila {$excelFila}, columna B: fecha anterior al 01/01/2020 ({$fecha})";

                continue;
            }
            if ($fecha > now()->toDateString()) {
                $errores[] = "[{$hoja}] Fila {$excelFila}, columna B: fecha futura ({$fecha})";

                continue;
            }

            // IMP-08: responsable es dato mínimo
            if ($responsableRaw === null || $responsableRaw === '') {
                $errores[] = "[{$hoja}] Fila {$excelFila}, columna G: responsable vacío";

                continue;
            }

            // IMP-10: normalizar responsable y obtener cuenta
            $respNorm = $this->normalizar((string) $responsableRaw);
            if (! isset($responsables[$respNorm])) {
                $errores[] = "[{$hoja}] Fila {$excelFila}, columna G: responsable desconocido «{$respNorm}»";

                continue;
            }
            $nombreCuenta = $responsables[$respNorm];
            if (! isset($cuentas[$nombreCuenta])) {
                $errores[] = "[{$hoja}] Fila {$excelFila}, columna G: cuenta «{$nombreCuenta}» no encontrada en BD";

                continue;
            }
            $cuentaId = $cuentas[$nombreCuenta];

            // IMP-09: normalizar categoría; sin regla → VARIOS + nota
            $catNorm = $this->normalizar((string) ($categoriaRaw ?? ''));
            $obs = ($obsRaw !== null && $obsRaw !== '') ? (string) $obsRaw : null;

            if ($catNorm !== '' && isset($categoriasMap[$catNorm])) {
                $nombreCat = $categoriasMap[$catNorm];
            } else {
                $etiqueta = $catNorm !== '' ? $catNorm : '(vacía)';
                $nombreCat = 'VARIOS';
                $nota = "[cat. original: {$etiqueta}]";
                $obs = $obs !== null ? "{$obs} {$nota}" : $nota;
                $sinMapear[$etiqueta] = ($sinMapear[$etiqueta] ?? 0) + 1;
            }
            if (! isset($categorias[$nombreCat])) {
                $errores[] = "[{$hoja}] Fila {$excelFila}: categoría «{$nombreCat}» no encontrada en BD";

                continue;
            }
            $categoriaId = $categorias[$nombreCat];

            // IMP-10: añadir nota si el responsable no es el "propio" de la cuenta
            if (! in_array($respNorm, self::RESPONSABLES_PROPIOS, true)) {
                $nota = "[resp. original: {$respNorm}]";
                $obs = $obs !== null ? "{$obs} {$nota}" : $nota;
            }

            // IMP-08: concepto vacío → '(sin concepto)'
            $concepto = ($concepRaw !== null && $concepRaw !== '') ? (string) $concepRaw : '(sin concepto)';

            // IMP-12: validar longitudes
            if (mb_strlen($concepto) > 200) {
                $errores[] = "[{$hoja}] Fila {$excelFila}, columna E: concepto supera 200 caracteres";

                continue;
            }
            if ($obs !== null && mb_strlen($obs) > 255) {
                $errores[] = "[{$hoja}] Fila {$excelFila}: observaciones superan 255 caracteres";

                continue;
            }

            // IMP-12: numero_origen
            $numero = ($no !== null && $no !== '') ? (int) $no : null;

            // IMP-13: número duplicado dentro de la misma hoja
            if ($numero !== null && isset($numerosVistos[$numero])) {
                $errores[] = "[{$hoja}] Fila {$excelFila}: número de origen {$numero} ya aparece en la fila {$numerosVistos[$numero]}";

                continue;
            }

            // IMP-13: verificar existencia en BD (incluye borrados lógicos)
            if ($numero !== null) {
                $numerosVistos[$numero] = $excelFila;
                if (Gasto::withTrashed()->where('origen', $hoja)->where('numero_origen', $numero)->exists()) {
                    $yaExistentes++;

                    continue;
                }
            } else {
                // Fila sin número: comparar por (origen, fecha, concepto, importe, cuenta)
                $clave = "{$fecha}|{$concepto}|{$importe}|{$cuentaId}";
                // in-batch check first: DB is visible within same transaction and would mask duplicates
                if (in_array($clave, $nulosInsertados, true)) {
                    $errores[] = "[{$hoja}] Fila {$excelFila}: partida sin número duplicada en este lote";

                    continue;
                }
                if (Gasto::withTrashed()
                    ->where('origen', $hoja)->whereNull('numero_origen')
                    ->where('fecha', $fecha)->where('concepto', $concepto)
                    ->where('importe_con_iva', $importe)->where('cuenta_id', $cuentaId)
                    ->exists()) {
                    $yaExistentes++;

                    continue;
                }
                $nulosInsertados[] = $clave;
            }

            // IMP-11: beneficiario solo para partidas de UTILIDAD
            $beneficiarioId = null;
            if ($nombreCat === 'UTILIDAD') {
                $conceptoNorm = $this->normalizar($concepto);
                foreach ($sociosUtilidad as $prefijo => $nombreSocio) {
                    if (str_starts_with($conceptoNorm, $prefijo)) {
                        $beneficiarioId = $personas[$nombreSocio] ?? null;
                        break;
                    }
                }
            }

            // IMP-20: no se escribe una fila por partida en bitácora
            Gasto::withoutEvents(fn () => Gasto::unguarded(fn () => Gasto::create([
                'fecha' => $fecha,
                'concepto' => $concepto,
                'importe_con_iva' => $importe,
                'categoria_id' => $categoriaId,
                'cuenta_id' => $cuentaId,
                'beneficiario_id' => $beneficiarioId,
                'observaciones' => $obs,
                'origen' => $hoja,
                'numero_origen' => $numero,
            ])));

            $importados++;
        }

        return [
            'importados' => $importados,
            'ya_existentes' => $yaExistentes,
            'errores' => $errores,
            'total_excel' => $totalExcel,
            'sin_mapear' => $sinMapear,
        ];
    }

    private function normalizar(string $valor): string
    {
        return mb_strtoupper((string) preg_replace('/\s+/', ' ', trim($valor)));
    }

    /** @param list<list<mixed>> $filas */
    private function validarEncabezados(string $hoja, array $filas): ?string
    {
        if (count($filas) < 3) {
            return null; // hoja vacía o solo encabezados: nada que importar
        }

        $fila = array_slice($filas[1], 0, 8);
        foreach (self::ENCABEZADOS as $i => $esperado) {
            $actual = $fila[$i] ?? null;
            if ($actual !== $esperado) {
                return "[{$hoja}] Encabezado en columna ".chr(65 + $i)." incorrecto: esperado «{$esperado}», encontrado «".($actual ?? 'vacío').'»';
            }
        }

        return null;
    }
}
