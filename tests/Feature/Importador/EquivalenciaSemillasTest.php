<?php

use App\Enums\TipoContrato;
use App\Enums\TipoFactura;
use App\Models\Cobro;
use App\Models\Contrato;
use App\Models\Factura;
use Database\Seeders\CatalogosBaseSeeder;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;
use PhpOffice\PhpSpreadsheet\Spreadsheet;

// ── fixture builder ───────────────────────────────────────────────────────────

/**
 * Genera el CONCENTRADO completo equivalente a gadit_semillas.sql:
 * 8 contratos, 12 facturas, 11 cobros (A5020 sin cobro).
 *
 * $contrataRows: list of [string $clave, float $importe]
 * $facturaRows:  list of [string $cliente, string $folio, DateTimeInterface $fechaEmision,
 *                          DateTimeInterface|null $fechaVenc, string $contratoKey,
 *                          float $importe, float $retencion, float $iva, string $concepto]
 * $cobroRows:    list of [DateTimeInterface $fecha, string $folio, float $importe, float $iva]
 */
function crearConcentradoCompleto(string $ruta): void
{
    $spreadsheet = new Spreadsheet;
    $spreadsheet->getActiveSheet()->setTitle('GADIT');
    $spreadsheet->createSheet()->setTitle('GADIT 2');

    $sheet = $spreadsheet->createSheet();
    $sheet->setTitle('CONCENTRADO');

    // Celdas de control para IMP-19 (posiciones fijas leídas por autocomprobar).
    // C6=sumaContratos, C21=sumaSubtotales, C42=sumaCobros, F59=sumaIva.
    $sheet->setCellValue([3, 6], 17929419.87);
    $sheet->setCellValue([3, 21], 17089286.07);
    $sheet->setCellValue([3, 42], 16789286.07);
    $sheet->setCellValue([6, 59], 2686285.77);

    // ── Contratos (ancla fila 7, datos filas 8-15, terminador fila 16 vacía) ──
    $sheet->setCellValue([3, 7], 'No PEDIDO');

    // La adenda debe ir después de su padre 4506816475
    $contratos = [
        ['4506816475',                    8099620.57],
        ['4506813047',                     448439.32],
        ['4506893670',                     116680.00],
        ['00494',                          700044.00],
        ['DC-PR-479_IN-DI-CA-PG-02-R01',  154700.00],
        ['CAMINOS SLP',                   2953284.98],
        ['4506816475 ADENDA',             5156651.00],
        ['VIAJES',                         300000.00],
    ];

    $row = 8;
    foreach ($contratos as [$clave, $importe]) {
        $sheet->setCellValue([3, $row], $clave);
        $sheet->setCellValue([4, $row], $importe);
        $row++;
    }

    // ── Facturas (ancla fila 22, datos filas 23-34, terminador fila 35 vacía) ─
    $sheet->setCellValue([3, 22], 'CLIENTE');

    // IVA = round(importe * 0.16, 2)
    $facturas = [
        ['IBERDROLA BAJIO',  'A5001', '2024-11-04', '2024-11-12', '4506816475',               5029866.82, 0.0,  804778.69, 'ESTIMACION I PAVIMENTACION CAMINO DE ACCESO'],
        ['IBERDROLA BAJIO',  'A5005', '2024-11-11', '2024-11-25', '4506816475',               2176976.85, 0.0,  348316.30, 'ESTIMACION II PAVIMENTACION CAMINO DE ACCESO'],
        ['IBERDROLA BAJIO',  'A5006', '2024-11-11', '2024-11-25', '4506816475',                892776.90, 0.0,  142844.30, 'ESTIMACION III PAVIMENTACION CAMINO DE ACCESO'],
        ['IBERDROLA BAJIO',  'A5007', '2024-11-11', '2024-11-25', '4506893670',                116680.00, 0.0,   18668.80, 'RENTA MAQUINARIA'],
        ['IBERDROLA CENTRO', 'A5008', '2024-11-11', '2024-11-25', '4506813047',                448439.32, 0.0,   71750.29, 'CIERRE ECONOMICO CASETA'],
        ['SOLARIG',          'A5010', '2024-11-14', '2024-11-28', '00494',                     700044.00, 0.0,  112007.04, 'SOLARIG'],
        ['EOSOL ENERGY',     'A5012', '2024-12-05', '2025-01-05', 'DC-PR-479_IN-DI-CA-PG-02-R01', 154700.00, 0.0, 24752.00, 'EOSOL ENERGY'],
        ['PEREN',            'A5014', '2024-12-11', '2025-01-11', 'CAMINOS SLP',               738321.24, 0.0,  118131.40, 'PEREN CAMINOS SLP ANTICIPO'],
        ['PEREN',            'A5016', '2025-02-15', '2025-02-15', 'CAMINOS SLP',               885985.49, 0.0,  141757.68, 'PEREN CAMINOS SLP ESTIMACION I'],
        ['PEREN',            'A5017', '2025-03-14', '2025-03-14', 'CAMINOS SLP',               488844.45, 0.0,   78215.11, 'PEREN CAMINOS SLP ESTIMACION II FINIQUITO'],
        ['SOLARIG',          'A5020', '2025-03-21', '2025-04-21', 'VIAJES',                    300000.00, 0.0,   48000.00, 'VIAJES'],
        ['IBERDROLA BAJIO',  'A5018', '2025-03-27', '2025-03-28', '4506816475 ADENDA',        5156651.00, 0.0,  825064.16, 'ADENDA PAVIMENTACION CAMINO DE ACCESO'],
    ];

    $row = 23;
    foreach ($facturas as [$cliente, $folio, $fechaEm, $fechaVenc, $claveC, $importe, $ret, $iva, $concepto]) {
        $sheet->setCellValue([3, $row], $cliente);
        $sheet->setCellValue([4, $row], $folio);
        $sheet->setCellValue([5, $row], ExcelDate::PHPToExcel(new DateTimeImmutable($fechaEm)));
        $sheet->setCellValue([6, $row], ExcelDate::PHPToExcel(new DateTimeImmutable($fechaVenc)));
        $sheet->setCellValue([7, $row], $claveC);
        $sheet->setCellValue([8, $row], $importe);
        // col 9 (retención) omitida — todas son 0
        $sheet->setCellValue([11, $row], $iva);
        $sheet->setCellValue([13, $row], $concepto);
        $row++;
    }

    // ── Cobros (ancla fila 43, datos filas 44-54, terminador fila 55 vacía) ───
    $sheet->setCellValue([3, 43], 'FECHA');
    $sheet->setCellValue([4, 43], 'FAC');

    // 11 cobros: todos excepto A5020 (VIAJES sin cobro)
    $cobros = [
        ['2024-11-14', 'A5001', 5029866.82, 804778.69],
        ['2024-11-27', 'A5005', 2176976.85, 348316.30],
        ['2024-11-27', 'A5008',  448439.32,  71750.29],
        ['2024-12-09', 'A5006',  892776.90, 142844.30],
        ['2024-12-10', 'A5010',  700044.00, 112007.04],
        ['2024-12-12', 'A5014',  738321.24, 118131.40],
        ['2024-12-17', 'A5012',  154700.00,  24752.00],
        ['2024-12-19', 'A5007',  116680.00,  18668.80],
        ['2025-02-15', 'A5016',  885985.49, 141757.68],
        ['2025-03-14', 'A5017',  488844.45,  78215.11],
        ['2025-03-28', 'A5018', 5156651.00, 825064.16],
    ];

    $row = 44;
    foreach ($cobros as [$fecha, $folio, $importe, $iva]) {
        $sheet->setCellValue([3, $row], ExcelDate::PHPToExcel(new DateTimeImmutable($fecha)));
        $sheet->setCellValue([4, $row], $folio);
        $sheet->setCellValue([5, $row], $importe);
        $sheet->setCellValue([6, $row], $iva);
        $row++;
    }

    IOFactory::createWriter($spreadsheet, 'Xlsx')->save($ruta);
}

// ── test ──────────────────────────────────────────────────────────────────────

it('IMP-14 a IMP-18: CONCENTRADO produce la misma BD que gadit_semillas.sql', function () {
    $this->seed(CatalogosBaseSeeder::class);

    $ruta = sys_get_temp_dir().'/concentrado_semillas.xlsx';
    crearConcentradoCompleto($ruta);

    $this->artisan('gadit:importar-excel', ['archivo' => $ruta])->assertExitCode(0);

    expect(Contrato::count())->toBe(8);
    expect(Factura::count())->toBe(12);
    expect(Cobro::count())->toBe(11);

    // A5020 (VIAJES) tiene factura pero sin cobro
    $a5020 = Factura::where('folio', 'A5020')->first();
    expect($a5020)->not->toBeNull();
    expect(Cobro::where('factura_id', $a5020->id)->count())->toBe(0);

    // La adenda existe y referencia al contrato padre
    $adenda = Contrato::where('tipo', TipoContrato::Adenda)->first();
    expect($adenda)->not->toBeNull();
    expect($adenda->contrato_padre_id)->not->toBeNull();

    // A5017 → finiquito (tipoYNumero detecta FINIQUITO primero)
    $a5017 = Factura::where('folio', 'A5017')->first();
    expect($a5017->tipo->value)->toBe(TipoFactura::Finiquito->value);

    // A5014 → anticipo
    $a5014 = Factura::where('folio', 'A5014')->first();
    expect($a5014->tipo->value)->toBe(TipoFactura::Anticipo->value);

    // A5001 → estimacion I
    $a5001 = Factura::where('folio', 'A5001')->first();
    expect($a5001->tipo->value)->toBe(TipoFactura::Estimacion->value);
    expect($a5001->numero_estimacion)->toBe(1);

    @unlink($ruta);
});
