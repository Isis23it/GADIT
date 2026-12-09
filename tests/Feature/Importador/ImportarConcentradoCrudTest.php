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
    // Los bloques van en filas fijas y las celdas de control de IMP-19 (C6, C21, C42, F59) no deben
    // caer dentro de ningún bloque: un bloque termina en la primera fila con su columna de corte vacía.
    //   contratos: ancla fila 1, datos desde la 2, C6 es el control   → máximo 3 (el terminador queda en la fila 5)
    //   facturas:  ancla fila 10, datos desde la 11, C21 es el control → máximo 10
    //   cobros:    ancla fila 30, datos desde la 31, C42 es el control → máximo 10
    throw_if(count($contrataRows) > 3, InvalidArgumentException::class, 'crearConcentrado admite hasta 3 contratos');
    throw_if(count($facturaRows) > 10, InvalidArgumentException::class, 'crearConcentrado admite hasta 10 facturas');
    throw_if(count($cobroRows) > 10, InvalidArgumentException::class, 'crearConcentrado admite hasta 10 cobros');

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

    // Los bloques van en filas fijas (como en el Excel real) para que las celdas de control de
    // IMP-19 (C6, C21, C42, F59) nunca caigan dentro de un bloque.
    $row = 10;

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

    $row = 30;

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

    // ── Celdas de control de IMP-19: coinciden con las sumas de lo que se escribió ──────────
    $sheet->setCellValue('C6', round(array_sum(array_column($contrataRows, 1)), 2));
    $sheet->setCellValue('C21', round(array_sum(array_map(fn ($f) => $f[5] - $f[6], $facturaRows)), 2));
    $sheet->setCellValue('C42', round(array_sum(array_column($cobroRows, 2)), 2));
    $sheet->setCellValue('F59', round(array_sum(array_column($cobroRows, 3)), 2));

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

it('IMP-15: ancla No PEDIDO ausente es error', function () {
    $this->seed(CatalogosBaseSeeder::class);
    $ruta = sys_get_temp_dir().'/concentrado_sin_ancla.xlsx';

    $spreadsheet = new Spreadsheet;
    $spreadsheet->getActiveSheet()->setTitle('GADIT');
    $spreadsheet->createSheet()->setTitle('GADIT 2');
    $spreadsheet->createSheet()->setTitle('CONCENTRADO');
    IOFactory::createWriter($spreadsheet, 'Xlsx')->save($ruta);

    $this->artisan('gadit:importar-excel', ['archivo' => $ruta])
        ->assertExitCode(1);

    @unlink($ruta);
});

it('IMP-16: clave 00494 preserva ceros iniciales', function () {
    $this->seed(CatalogosBaseSeeder::class);
    $ruta = sys_get_temp_dir().'/concentrado_00494.xlsx';
    crearConcentrado($ruta, contrataRows: [['00494', 100000.00]]);

    $this->artisan('gadit:importar-excel', ['archivo' => $ruta])
        ->assertExitCode(0);

    expect(Contrato::count())->toBe(1);
    expect(Contrato::first()->numero_pedido)->toBe('00494');

    @unlink($ruta);
});

it('IMP-16: adenda se crea con contrato_padre_id', function () {
    $this->seed(CatalogosBaseSeeder::class);
    $ruta = sys_get_temp_dir().'/concentrado_adenda.xlsx';
    crearConcentrado($ruta, contrataRows: [
        ['4506816475', 500000.00],
        ['4506816475 ADENDA', 100000.00],
    ]);

    $this->artisan('gadit:importar-excel', ['archivo' => $ruta])
        ->assertExitCode(0);

    expect(Contrato::count())->toBe(2);
    $adenda = Contrato::where('tipo', TipoContrato::Adenda)->first();
    expect($adenda)->not->toBeNull();
    expect($adenda->contrato_padre_id)->not->toBeNull();

    @unlink($ruta);
});

it('IMP-17: cliente diferente al del contrato es error', function () {
    $this->seed(CatalogosBaseSeeder::class);
    $ruta = sys_get_temp_dir().'/concentrado_cliente_diff.xlsx';
    crearConcentrado(
        $ruta,
        contrataRows: [['4506816475', 500000.00]],
        facturaRows: [[
            'CLIENTE INCORRECTO',
            'FACT-001',
            new DateTimeImmutable('2024-01-15'),
            null,
            '4506816475',
            500000.00, 0.0, 80000.00,
            'ESTIMACION I',
        ]]
    );

    $this->artisan('gadit:importar-excel', ['archivo' => $ruta])
        ->assertExitCode(1);

    expect(Factura::count())->toBe(0);

    @unlink($ruta);
});

it('IMP-17: tipos finiquito, anticipo y otro se detectan del concepto', function () {
    $this->seed(CatalogosBaseSeeder::class);
    $ruta = sys_get_temp_dir().'/concentrado_tipos.xlsx';
    crearConcentrado(
        $ruta,
        contrataRows: [['4506816475', 500000.00]],
        facturaRows: [
            ['IBERDROLA BAJIO', 'F-FIN', new DateTimeImmutable('2024-01-15'), null, '4506816475', 100000.00, 0.0, 16000.00, 'FINIQUITO'],
            ['IBERDROLA BAJIO', 'F-ANT', new DateTimeImmutable('2024-01-15'), null, '4506816475', 100000.00, 0.0, 16000.00, 'ANTICIPO'],
            ['IBERDROLA BAJIO', 'F-OTR', new DateTimeImmutable('2024-01-15'), null, '4506816475', 100000.00, 0.0, 16000.00, 'SERVICIOS GENERALES'],
        ]
    );

    $this->artisan('gadit:importar-excel', ['archivo' => $ruta])
        ->assertExitCode(0);

    expect(Factura::where('tipo', TipoFactura::Finiquito)->count())->toBe(1);
    expect(Factura::where('tipo', TipoFactura::Anticipo)->count())->toBe(1);
    expect(Factura::where('tipo', TipoFactura::Otro)->count())->toBe(1);

    @unlink($ruta);
});

it('IMP-17: retencion_pct se calcula correctamente del importe bruto', function () {
    $this->seed(CatalogosBaseSeeder::class);
    $ruta = sys_get_temp_dir().'/concentrado_retencion.xlsx';
    // importe=1000, retencion=50 → pct=5.00, subtotal=950, iva=950×0.16=152
    crearConcentrado(
        $ruta,
        contrataRows: [['4506816475', 500000.00]],
        facturaRows: [[
            'IBERDROLA BAJIO',
            'FACT-RET',
            new DateTimeImmutable('2024-01-15'),
            null,
            '4506816475',
            1000.00,
            50.00,
            152.00,
            'ESTIMACION I',
        ]]
    );

    $this->artisan('gadit:importar-excel', ['archivo' => $ruta])
        ->assertExitCode(0);

    expect((float) Factura::first()->retencion_pct)->toBe(5.0);

    @unlink($ruta);
});

it('IMP-17: fecha de emisión en texto es error', function () {
    $this->seed(CatalogosBaseSeeder::class);
    $ruta = sys_get_temp_dir().'/concentrado_fecha_texto.xlsx';

    $spreadsheet = new Spreadsheet;
    $spreadsheet->getActiveSheet()->setTitle('GADIT');
    $spreadsheet->createSheet()->setTitle('GADIT 2');
    $sheet = $spreadsheet->createSheet();
    $sheet->setTitle('CONCENTRADO');

    // contratos block
    $sheet->setCellValue([3, 1], 'No PEDIDO');
    $sheet->setCellValue([3, 2], '4506816475');
    $sheet->setCellValue([4, 2], 500000.0);
    // row 3: empty terminator

    // facturas block — text date in col E
    $sheet->setCellValue([3, 4], 'CLIENTE');
    $sheet->setCellValue([3, 5], 'IBERDROLA BAJIO');
    $sheet->setCellValue([4, 5], 'FACT-TXT');
    $sheet->setCellValue([5, 5], '15/01/2024');  // text, not Excel serial number
    $sheet->setCellValue([7, 5], '4506816475');
    $sheet->setCellValue([8, 5], 500000.0);
    $sheet->setCellValue([11, 5], 80000.0);
    $sheet->setCellValue([13, 5], 'ESTIMACION I');
    // row 6: empty terminator

    // cobros block header (empty block)
    $sheet->setCellValue([3, 7], 'FECHA');
    $sheet->setCellValue([4, 7], 'FAC');
    // row 8: empty terminator

    IOFactory::createWriter($spreadsheet, 'Xlsx')->save($ruta);

    $this->artisan('gadit:importar-excel', ['archivo' => $ruta])
        ->assertExitCode(1);

    expect(Factura::count())->toBe(0);

    @unlink($ruta);
});

it('IMP-20: --simular no persiste filas de concentrado', function () {
    $this->seed(CatalogosBaseSeeder::class);
    $ruta = sys_get_temp_dir().'/concentrado_simular.xlsx';
    crearConcentrado(
        $ruta,
        contrataRows: [['4506816475', 500000.00]],
        facturaRows: [[
            'IBERDROLA BAJIO',
            'FACT-001',
            new DateTimeImmutable('2024-01-15'),
            null,
            '4506816475',
            500000.00, 0.0, 80000.00,
            'ESTIMACION I',
        ]],
        cobroRows: [[
            new DateTimeImmutable('2024-02-01'),
            'FACT-001',
            500000.00, 80000.00,
        ]]
    );

    $this->artisan('gadit:importar-excel', ['archivo' => $ruta, '--simular' => true])
        ->assertExitCode(0);

    expect(Contrato::count())->toBe(0);
    expect(Factura::count())->toBe(0);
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
