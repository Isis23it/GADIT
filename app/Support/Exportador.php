<?php

namespace App\Support;

use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Exportar un listado a CSV o XLSX (RF-07). Solo arma el archivo; quien lo llama decide
 * qué filas y columnas salen, porque ya aplicó los filtros y los permisos.
 * Las columnas de dinero van como número en XLSX y como texto con dos decimales en CSV (DEC-03).
 */
final class Exportador
{
    public const LIMITE_FILAS = 20000;

    public const FORMATOS = ['csv', 'xlsx'];

    /**
     * Tope de filas por exportación. Sale de LIMITE_FILAS; la clave de configuración solo existe para que
     * una prueba pueda bajarlo a unas pocas filas en vez de crear 20,001 registros.
     */
    public static function limite(): int
    {
        return (int) config('gadit.limite_exportacion', self::LIMITE_FILAS);
    }

    /** gadit_<módulo>_<AAAAMMDD>.<extensión>, con la fecha de hoy en hora de México. */
    public static function nombreArchivo(string $modulo, string $formato): string
    {
        return 'gadit_'.$modulo.'_'.now('America/Mexico_City')->format('Ymd').'.'.$formato;
    }

    /**
     * @param  list<string>  $encabezados
     * @param  list<list<scalar|null>>  $filas
     * @param  list<int>  $columnasDinero  posiciones (desde 0) de las columnas de dinero
     */
    public static function descargar(string $modulo, string $formato, array $encabezados, array $filas, array $columnasDinero = []): StreamedResponse
    {
        if (! in_array($formato, self::FORMATOS, true)) {
            throw new \InvalidArgumentException('Formato de exportación desconocido.');
        }

        $nombre = self::nombreArchivo($modulo, $formato);

        return $formato === 'csv'
            ? self::csv($nombre, $encabezados, $filas)
            : self::xlsx($nombre, $encabezados, $filas, $columnasDinero);
    }

    /**
     * Una celda de texto que empieza con = + - @ la tomaría Excel como fórmula: se antepone una comilla.
     * Los números (incluidos los negativos) se dejan tal cual.
     */
    public static function textoSeguro(mixed $valor): mixed
    {
        if (! is_string($valor) || $valor === '' || is_numeric($valor)) {
            return $valor;
        }

        return in_array($valor[0], ['=', '+', '-', '@', "\t", "\r"], true) ? "'".$valor : $valor;
    }

    /**
     * @param  list<string>  $encabezados
     * @param  list<list<scalar|null>>  $filas
     */
    private static function csv(string $nombre, array $encabezados, array $filas): StreamedResponse
    {
        return response()->streamDownload(function () use ($encabezados, $filas): void {
            $salida = fopen('php://output', 'w');
            if ($salida === false) {
                return;
            }

            // BOM para que Excel abra los acentos en UTF-8
            fwrite($salida, "\xEF\xBB\xBF");
            fputcsv($salida, $encabezados, ',', '"', '\\');
            foreach ($filas as $fila) {
                fputcsv($salida, array_map(fn ($v) => self::textoSeguro($v), $fila), ',', '"', '\\');
            }
            fclose($salida);
        }, $nombre, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /**
     * @param  list<string>  $encabezados
     * @param  list<list<scalar|null>>  $filas
     * @param  list<int>  $columnasDinero
     */
    private static function xlsx(string $nombre, array $encabezados, array $filas, array $columnasDinero): StreamedResponse
    {
        return response()->streamDownload(function () use ($encabezados, $filas, $columnasDinero): void {
            $libro = new Spreadsheet;
            $hoja = $libro->getActiveSheet();

            foreach ($encabezados as $i => $texto) {
                $hoja->setCellValueExplicit([$i + 1, 1], $texto, DataType::TYPE_STRING);
            }
            $hoja->getStyle([1, 1, max(1, count($encabezados)), 1])->getFont()->setBold(true);

            foreach ($filas as $r => $fila) {
                foreach ($fila as $c => $valor) {
                    $celda = [$c + 1, $r + 2];
                    if ($valor === null || $valor === '') {
                        continue;
                    }
                    if (in_array($c, $columnasDinero, true) && is_numeric($valor)) {
                        $hoja->setCellValueExplicit($celda, (string) $valor, DataType::TYPE_NUMERIC);
                        $hoja->getStyle($celda)->getNumberFormat()->setFormatCode('#,##0.00');
                    } else {
                        // Texto explícito: nada se evalúa como fórmula
                        $hoja->setCellValueExplicit($celda, (string) $valor, DataType::TYPE_STRING);
                    }
                }
            }

            $hoja->freezePane('A2');
            foreach (range(1, count($encabezados)) as $col) {
                $hoja->getColumnDimensionByColumn($col)->setAutoSize(true);
            }

            (new Xlsx($libro))->save('php://output');
            $libro->disconnectWorksheets();
        }, $nombre, ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet']);
    }
}
