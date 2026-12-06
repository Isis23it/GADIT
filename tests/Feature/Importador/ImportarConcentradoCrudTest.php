<?php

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
 * Builds an .xlsx with 3 sheets: GADIT (empty), GADIT 2 (empty), CONCENTRADO.
 *
 * $contrataRows: list of [string $clave, float $importe]
 * $facturaRows:  list of [string $cliente, string $folio, DateTimeInterface $fechaEmision,
 *                          DateTimeInterface|null $fechaVenc, string $contratoKey,
 *                          float $importe, float $retencion, float $iva, string $concepto]
 * $cobroRows:    list of [DateTimeInterface $fecha, string $folio, float $importe, float $iva]
 */
function crearConcentrado(
    string $ruta,
    array $contrataRows = [],
    array $facturaRows = [],
    array $cobroRows = []
): void {
    $spreadsheet = new Spreadsheet;

    // Sheet 0: GADIT (minimal — empty)
    $spreadsheet->getActiveSheet()->setTitle('GADIT');

    // Sheet 1: GADIT 2 (minimal — empty)
    $spreadsheet->createSheet()->setTitle('GADIT 2');

    // Sheet 2: CONCENTRADO
    $sheet = $spreadsheet->createSheet();
    $sheet->setTitle('CONCENTRADO');

    $row = 1;

    // ── Contratos block ───────────────────────────────────────────────────────
    $sheet->setCellValue([3, $row], 'No PEDIDO'); // anchor C
    $row++;

    foreach ($contrataRows as [$clave, $importe]) {
        $sheet->setCellValue([3, $row], $clave);
        $sheet->setCellValue([4, $row], $importe);
        $row++;
    }

    $row++; // empty terminator row

    // ── Facturas block ────────────────────────────────────────────────────────
    $sheet->setCellValue([3, $row], 'CLIENTE'); // anchor C
    $row++;

    foreach ($facturaRows as [$cliente, $folio, $fechaEmision, $fechaVenc, $contratoKey, $importe, $retencion, $iva, $concepto]) {
        $sheet->setCellValue([3, $row], $cliente);
        $sheet->setCellValue([4, $row], $folio);
        $sheet->setCellValue([5, $row], ExcelDate::PHPToExcel($fechaEmision));
        $sheet->setCellValue([6, $row], $fechaVenc !== null ? ExcelDate::PHPToExcel($fechaVenc) : null);
        $sheet->setCellValue([7, $row], $contratoKey);
        $sheet->setCellValue([8, $row], $importe);
        $sheet->setCellValue([9, $row], $retencion > 0 ? $retencion : null);
        // column J (10) skipped
        $sheet->setCellValue([11, $row], $iva);
        // column L (12) skipped
        $sheet->setCellValue([13, $row], $concepto);
        $row++;
    }

    $row++; // empty terminator row (col D empty)

    // ── Cobros block ──────────────────────────────────────────────────────────
    $sheet->setCellValue([3, $row], 'FECHA'); // anchor C
    $sheet->setCellValue([4, $row], 'FAC');   // anchor D
    $row++;

    foreach ($cobroRows as [$fecha, $folio, $importe, $iva]) {
        $sheet->setCellValue([3, $row], ExcelDate::PHPToExcel($fecha));
        $sheet->setCellValue([4, $row], $folio);
        $sheet->setCellValue([5, $row], $importe);
        $sheet->setCellValue([6, $row], $iva);
        $row++;
    }

    IOFactory::createWriter($spreadsheet, 'Xlsx')->save($ruta);
}

// ── tests ─────────────────────────────────────────────────────────────────────

it('IMP-14 a IMP-18: importa contratos, facturas y cobros de CONCENTRADO', function () {
    $this->seed(CatalogosBaseSeeder::class);

    $ruta = sys_get_temp_dir().'/concentrado_happy.xlsx';

    // importe=500000, retencion=0, iva=80000 => (500000-0)*0.16=80000
    crearConcentrado(
        $ruta,
        contrataRows: [['4506816475', 500000.00]],
        facturaRows: [[
            'IBERDROLA BAJIO',           // cliente
            'FACT-001',                  // folio
            new DateTimeImmutable('2024-01-15'), // fechaEmision
            null,                        // fechaVenc
            '4506816475',               // contratoKey
            500000.00,                   // importe
            0.0,                         // retencion
            80000.00,                    // iva (500000*0.16)
            'ESTIMACION I',              // concepto
        ]],
        cobroRows: [[
            new DateTimeImmutable('2024-02-01'), // fecha
            'FACT-001',                          // folio
            500000.00,                           // importe
            80000.00,                            // iva
        ]]
    );

    $this->artisan('gadit:importar-excel', ['archivo' => $ruta])
        ->assertExitCode(0);

    expect(Contrato::count())->toBe(1);
    expect(Factura::count())->toBe(1);
    expect(Cobro::count())->toBe(1);

    @unlink($ruta);
});

it('IMP-14: CONCENTRADO se omite si ya existen contratos', function () {
    $this->seed(CatalogosBaseSeeder::class);

    Contrato::factory()->create();

    $ruta = sys_get_temp_dir().'/concentrado_skip.xlsx';
    crearConcentrado(
        $ruta,
        contrataRows: [['4506816475', 500000.00]]
    );

    $this->artisan('gadit:importar-excel', ['archivo' => $ruta])
        ->assertExitCode(0);

    // No new contratos created
    expect(Contrato::count())->toBe(1);

    @unlink($ruta);
});

it('IMP-16: contrato con clave desconocida es error', function () {
    $this->seed(CatalogosBaseSeeder::class);

    $ruta = sys_get_temp_dir().'/concentrado_clave_desconocida.xlsx';
    crearConcentrado(
        $ruta,
        contrataRows: [['DESCONOCIDO', 100000.00]]
    );

    $this->artisan('gadit:importar-excel', ['archivo' => $ruta])
        ->assertExitCode(1);

    expect(Contrato::count())->toBe(0);

    @unlink($ruta);
});

it('IMP-17: tipo estimacion se detecta del concepto', function () {
    $this->seed(CatalogosBaseSeeder::class);

    $ruta = sys_get_temp_dir().'/concentrado_estimacion.xlsx';

    crearConcentrado(
        $ruta,
        contrataRows: [['4506816475', 500000.00]],
        facturaRows: [[
            'IBERDROLA BAJIO',
            'FACT-EST-001',
            new DateTimeImmutable('2024-01-15'),
            null,
            '4506816475',
            500000.00,
            0.0,
            80000.00, // 500000*0.16
            'ESTIMACION I',
        ]]
    );

    $this->artisan('gadit:importar-excel', ['archivo' => $ruta])
        ->assertExitCode(0);

    $factura = Factura::first();
    expect($factura->tipo)->toBe(TipoFactura::Estimacion);
    expect($factura->numero_estimacion)->toBe(1);

    @unlink($ruta);
});

it('IMP-17: IVA incorrecto es error', function () {
    $this->seed(CatalogosBaseSeeder::class);

    $ruta = sys_get_temp_dir().'/concentrado_iva_error.xlsx';

    // iva=99999 instead of 80000 — difference > 0.01
    crearConcentrado(
        $ruta,
        contrataRows: [['4506816475', 500000.00]],
        facturaRows: [[
            'IBERDROLA BAJIO',
            'FACT-IVA-ERR',
            new DateTimeImmutable('2024-01-15'),
            null,
            '4506816475',
            500000.00,
            0.0,
            99999.00, // wrong IVA
            'ESTIMACION I',
        ]]
    );

    $this->artisan('gadit:importar-excel', ['archivo' => $ruta])
        ->assertExitCode(1);

    expect(Factura::count())->toBe(0);

    @unlink($ruta);
});

it('IMP-18: cobro con folio inexistente es error', function () {
    $this->seed(CatalogosBaseSeeder::class);

    $ruta = sys_get_temp_dir().'/concentrado_cobro_folio.xlsx';

    crearConcentrado(
        $ruta,
        contrataRows: [['4506816475', 500000.00]],
        facturaRows: [[
            'IBERDROLA BAJIO',
            'FACT-001',
            new DateTimeImmutable('2024-01-15'),
            null,
            '4506816475',
            500000.00,
            0.0,
            80000.00,
            'ESTIMACION I',
        ]],
        cobroRows: [[
            new DateTimeImmutable('2024-02-01'),
            'NOEXISTE', // bad folio
            500000.00,
            80000.00,
        ]]
    );

    $this->artisan('gadit:importar-excel', ['archivo' => $ruta])
        ->assertExitCode(1);

    expect(Cobro::count())->toBe(0);

    @unlink($ruta);
});

it('IMP-18: RN-05 cobro que supera subtotal es error', function () {
    $this->seed(CatalogosBaseSeeder::class);

    $ruta = sys_get_temp_dir().'/concentrado_rn05.xlsx';

    // factura importe=500000, retencion=0 → subtotal=500000
    // cobro importe=600000 → exceeds subtotal
    crearConcentrado(
        $ruta,
        contrataRows: [['4506816475', 500000.00]],
        facturaRows: [[
            'IBERDROLA BAJIO',
            'FACT-001',
            new DateTimeImmutable('2024-01-15'),
            null,
            '4506816475',
            500000.00,
            0.0,
            80000.00,
            'ESTIMACION I',
        ]],
        cobroRows: [[
            new DateTimeImmutable('2024-02-01'),
            'FACT-001',
            600000.00, // exceeds subtotal of 500000
            96000.00,
        ]]
    );

    $this->artisan('gadit:importar-excel', ['archivo' => $ruta])
        ->assertExitCode(1);

    expect(Cobro::count())->toBe(0);

    @unlink($ruta);
});
