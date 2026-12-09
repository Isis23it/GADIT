<?php

use App\Actions\Importacion\ImportarGastos;
use App\Actions\Importacion\LeerHojasExcel;
use App\Models\Gasto;
use Database\Seeders\CatalogosBaseSeeder;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

// ── helpers ───────────────────────────────────────────────────────────────────

function crearExcelConGastos(string $ruta, array $gaditRows = [], array $gadit2Rows = []): void
{
    $s = new Spreadsheet;

    $gadit = $s->getActiveSheet();
    $gadit->setTitle('GADIT');
    setHeadersGastos($gadit);
    setRowsGastos($gadit, $gaditRows);
    setTotalGastos($gadit, $gaditRows);

    $gadit2 = $s->createSheet();
    $gadit2->setTitle('GADIT 2');
    setHeadersGastos($gadit2);
    setRowsGastos($gadit2, $gadit2Rows);
    setTotalGastos($gadit2, $gadit2Rows);

    $c = $s->createSheet();
    $c->setTitle('CONCENTRADO');
    anclarConcentrado($c);

    IOFactory::createWriter($s, 'Xlsx')->save($ruta);
}

function setHeadersGastos(Worksheet $ws): void
{
    foreach (['No', 'FECHA', 'SEM', 'IMPORTE C/IVA', 'CONCEPTO', 'CATEGORIA', 'RESPONSABLE', 'OBSERVACIONES'] as $col => $h) {
        $ws->setCellValue([$col + 1, 2], $h);
    }
}

/**
 * Agrega la fila TOTAL con la suma de los importes numéricos (col D).
 * Si alguna fila del array ya contiene 'TOTAL' en col B, no se agrega otra.
 */
function setTotalGastos(Worksheet $ws, array $rows): void
{
    foreach ($rows as $cols) {
        if (isset($cols[1]) && is_string($cols[1]) && strtoupper(trim($cols[1])) === 'TOTAL') {
            return;
        }
    }

    $nextRow = 3 + count($rows);
    $sum = (float) array_sum(array_filter(array_column($rows, 3), 'is_numeric'));
    $ws->setCellValue([2, $nextRow], 'TOTAL');
    $ws->setCellValue([4, $nextRow], $sum);
}

/** @param array<int, mixed> $cols  col 0=No, 1=FECHA (DateTime=celda fecha / string=texto), 2=SEM, 3=IMPORTE, 4=CONCEPTO, 5=CATEGORIA, 6=RESPONSABLE, 7=OBS */
function setRowsGastos(Worksheet $ws, array $rows): void
{
    foreach ($rows as $r => $cols) {
        $excelRow = 3 + $r;
        foreach ($cols as $col => $val) {
            if ($val === null) {
                continue;
            }
            $ws->setCellValue(
                [$col + 1, $excelRow],
                ($col === 1 && $val instanceof DateTime) ? ExcelDate::PHPToExcel($val) : $val
            );
        }
    }
}

function tmpXlsx(): string
{
    return sys_get_temp_dir().'/gadit_test_'.uniqid().'.xlsx';
}

// ── IMP-04 / happy path ───────────────────────────────────────────────────────

it('IMP-04 a IMP-13: importa partidas válidas de GADIT y GADIT 2', function () {
    $this->seed(CatalogosBaseSeeder::class);
    $ruta = tmpXlsx();

    crearExcelConGastos($ruta,
        [[1, new DateTime('2024-03-15'), null, 1500.00, 'Combustible obra', 'COMBUSTIBLE', 'BAJIO', null]],
        [[1, new DateTime('2024-04-10'), null,  800.00, 'Flete material',   'FLETE',       'ALEJANDRA', null]]
    );

    $this->artisan('gadit:importar-excel', ['archivo' => $ruta])->assertExitCode(0);

    expect(Gasto::where('origen', 'GADIT')->where('numero_origen', 1)->exists())->toBeTrue();
    expect(Gasto::where('origen', 'GADIT 2')->where('numero_origen', 1)->exists())->toBeTrue();
    expect(Gasto::count())->toBe(2);

    @unlink($ruta);
});

// ── IMP-05 ────────────────────────────────────────────────────────────────────

it('IMP-05: encabezado incorrecto falla sin importar nada', function () {
    $this->seed(CatalogosBaseSeeder::class);
    $ruta = tmpXlsx();

    // Crear Excel con encabezado incorrecto en columna A
    $s = new Spreadsheet;
    $gadit = $s->getActiveSheet()->setTitle('GADIT');
    $gadit->setCellValue([1, 2], 'NUMERO'); // debería ser 'No'
    $gadit->setCellValue([2, 2], 'FECHA');
    $gadit->setCellValue([3, 2], 'SEM');
    $gadit->setCellValue([4, 2], 'IMPORTE C/IVA');
    $gadit->setCellValue([5, 2], 'CONCEPTO');
    $gadit->setCellValue([6, 2], 'CATEGORIA');
    $gadit->setCellValue([7, 2], 'RESPONSABLE');
    $gadit->setCellValue([8, 2], 'OBSERVACIONES');
    $gadit->setCellValue([1, 3], 1);
    $gadit->setCellValue([2, 3], ExcelDate::PHPToExcel(new DateTime('2024-01-10')));
    $gadit->setCellValue([4, 3], 500.00);
    $gadit->setCellValue([5, 3], 'concepto');
    $gadit->setCellValue([6, 3], 'COMBUSTIBLE');
    $gadit->setCellValue([7, 3], 'BAJIO');
    $s->createSheet()->setTitle('GADIT 2');
    $s->createSheet()->setTitle('CONCENTRADO');
    IOFactory::createWriter($s, 'Xlsx')->save($ruta);

    $this->artisan('gadit:importar-excel', ['archivo' => $ruta])->assertExitCode(1);
    expect(Gasto::count())->toBe(0);

    @unlink($ruta);
});

// ── IMP-07 ────────────────────────────────────────────────────────────────────

it('IMP-07: fila sin importe con otros datos se informa pero no bloquea la importación', function () {
    $this->seed(CatalogosBaseSeeder::class);
    $ruta = tmpXlsx();

    crearExcelConGastos($ruta, [
        [1, new DateTime('2024-03-15'), null, 1500.00, 'Normal',                       'COMBUSTIBLE', 'BAJIO', null],
        [2, new DateTime('2024-03-16'), null, 0,       'Sin importe pero con concepto', 'FERRETERIA',  'BAJIO', null],
    ]);

    // La fila sin importe no es un error bloqueante: la válida se importa.
    $this->artisan('gadit:importar-excel', ['archivo' => $ruta])->assertExitCode(0);
    expect(Gasto::count())->toBe(1);

    @unlink($ruta);
});

// ── IMP-08: fecha como texto ──────────────────────────────────────────────────

it('IMP-08: texto en columna FECHA es error de fila', function () {
    $this->seed(CatalogosBaseSeeder::class);
    $ruta = tmpXlsx();

    crearExcelConGastos($ruta, [
        [1, '15/03/2024', null, 500.00, 'Flete', 'FLETE', 'BAJIO', null], // texto, no celda fecha
    ]);

    $this->artisan('gadit:importar-excel', ['archivo' => $ruta])->assertExitCode(1);
    expect(Gasto::count())->toBe(0);

    @unlink($ruta);
});

it('IMP-08: fecha anterior al 01/01/2020 es error de fila', function () {
    $this->seed(CatalogosBaseSeeder::class);
    $ruta = tmpXlsx();

    crearExcelConGastos($ruta, [
        [1, new DateTime('2019-12-31'), null, 500.00, 'Flete', 'FLETE', 'BAJIO', null],
    ]);

    $this->artisan('gadit:importar-excel', ['archivo' => $ruta])->assertExitCode(1);
    expect(Gasto::count())->toBe(0);

    @unlink($ruta);
});

it('IMP-08: concepto vacío se guarda como (sin concepto)', function () {
    $this->seed(CatalogosBaseSeeder::class);
    $ruta = tmpXlsx();

    crearExcelConGastos($ruta, [
        [1, new DateTime('2024-03-15'), null, 500.00, null, 'FLETE', 'BAJIO', null],
    ]);

    $this->artisan('gadit:importar-excel', ['archivo' => $ruta])->assertExitCode(0);
    expect(Gasto::where('concepto', '(sin concepto)')->exists())->toBeTrue();

    @unlink($ruta);
});

// ── IMP-09 ────────────────────────────────────────────────────────────────────

it('IMP-09: categoría desconocida va a VARIOS con nota en observaciones', function () {
    $this->seed(CatalogosBaseSeeder::class);
    $ruta = tmpXlsx();

    crearExcelConGastos($ruta, [
        [1, new DateTime('2024-03-15'), null, 300.00, 'Algo raro', 'ETIQUETA DESCONOCIDA', 'BAJIO', null],
    ]);

    $this->artisan('gadit:importar-excel', ['archivo' => $ruta])->assertExitCode(0);

    $gasto = Gasto::first();
    expect($gasto)->not->toBeNull();
    expect($gasto->observaciones)->toContain('[cat. original: ETIQUETA DESCONOCIDA]');

    @unlink($ruta);
});

// ── IMP-10 ────────────────────────────────────────────────────────────────────

it('IMP-10: responsable desconocido hace fallar la importación sin guardar nada', function () {
    $this->seed(CatalogosBaseSeeder::class);
    $ruta = tmpXlsx();

    crearExcelConGastos($ruta, [
        [1, new DateTime('2024-03-15'), null, 500.00, 'Normal',      'COMBUSTIBLE',  'BAJIO',    null],
        [2, new DateTime('2024-03-16'), null, 300.00, 'Responsable X', 'FERRETERIA', 'DESCONOCIDO', null],
    ]);

    $this->artisan('gadit:importar-excel', ['archivo' => $ruta])->assertExitCode(1);
    expect(Gasto::count())->toBe(0); // IMP-03: todo o nada

    @unlink($ruta);
});

it('IMP-10: PRE GPE añade nota [resp. original: PRE GPE] en observaciones', function () {
    $this->seed(CatalogosBaseSeeder::class);
    $ruta = tmpXlsx();

    crearExcelConGastos($ruta, [
        [1, new DateTime('2024-03-15'), null, 500.00, 'Flete', 'FLETE', 'PRE GPE', null],
    ]);

    $this->artisan('gadit:importar-excel', ['archivo' => $ruta])->assertExitCode(0);

    $gasto = Gasto::first();
    expect($gasto->observaciones)->toContain('[resp. original: PRE GPE]');

    @unlink($ruta);
});

// ── IMP-11 ────────────────────────────────────────────────────────────────────

it('IMP-11: partida UTILIDAD JAVIER asigna beneficiario_id', function () {
    $this->seed(CatalogosBaseSeeder::class);
    $ruta = tmpXlsx();

    crearExcelConGastos($ruta, [
        [1, new DateTime('2024-03-15'), null, 10000.00, 'UTILIDAD JAVIER MARZO', 'UTILIDAD', 'ALEJANDRA', null],
    ]);

    $this->artisan('gadit:importar-excel', ['archivo' => $ruta])->assertExitCode(0);

    $gasto = Gasto::first();
    expect($gasto->beneficiario_id)->not->toBeNull();

    @unlink($ruta);
});

// ── IMP-12 ────────────────────────────────────────────────────────────────────

it('IMP-12: concepto mayor a 200 caracteres es error de fila', function () {
    $this->seed(CatalogosBaseSeeder::class);
    $ruta = tmpXlsx();

    crearExcelConGastos($ruta, [
        [1, new DateTime('2024-03-15'), null, 500.00, str_repeat('A', 201), 'COMBUSTIBLE', 'BAJIO', null],
    ]);

    $this->artisan('gadit:importar-excel', ['archivo' => $ruta])->assertExitCode(1);
    expect(Gasto::count())->toBe(0);

    @unlink($ruta);
});

// ── IMP-13 ────────────────────────────────────────────────────────────────────

it('IMP-13: partida ya existente no se duplica', function () {
    $this->seed(CatalogosBaseSeeder::class);
    $ruta = tmpXlsx();

    crearExcelConGastos($ruta, [
        [1, new DateTime('2024-03-15'), null, 500.00, 'Primera', 'COMBUSTIBLE', 'BAJIO', null],
    ]);

    $this->artisan('gadit:importar-excel', ['archivo' => $ruta])->assertExitCode(0);
    expect(Gasto::count())->toBe(1);

    // Segunda corrida con el mismo archivo → ya existente, no duplica
    $this->artisan('gadit:importar-excel', ['archivo' => $ruta])->assertExitCode(0);
    expect(Gasto::count())->toBe(1);

    @unlink($ruta);
});

it('IMP-13: número repetido en la misma hoja es error y revierte todo', function () {
    $this->seed(CatalogosBaseSeeder::class);
    $ruta = tmpXlsx();

    crearExcelConGastos($ruta, [
        [1, new DateTime('2024-03-15'), null, 500.00, 'Primera',   'COMBUSTIBLE', 'BAJIO', null],
        [1, new DateTime('2024-03-16'), null, 300.00, 'Duplicada', 'FLETE',       'BAJIO', null],
    ]);

    $this->artisan('gadit:importar-excel', ['archivo' => $ruta])->assertExitCode(1);
    expect(Gasto::count())->toBe(0);

    @unlink($ruta);
});

// ── nuevos tests del revisor ───────────────────────────────────────────────────

it('IMP-06: fila TOTAL se ignora como partida', function () {
    $this->seed(CatalogosBaseSeeder::class);
    $ruta = tmpXlsx();

    crearExcelConGastos($ruta, [
        [1, new DateTime('2024-03-15'), null, 1500.00, 'Normal', 'COMBUSTIBLE', 'BAJIO', null],
        [null, 'TOTAL', null, 1500.00], // fila TOTAL con importe
    ]);

    $this->artisan('gadit:importar-excel', ['archivo' => $ruta])->assertExitCode(0);
    expect(Gasto::count())->toBe(1);

    @unlink($ruta);
});

it('IMP-06: fila con solo número en columna A es silenciosa', function () {
    $this->seed(CatalogosBaseSeeder::class);
    $ruta = tmpXlsx();

    crearExcelConGastos($ruta, [
        [5], // solo No, todo lo demás nulo
    ]);

    $this->artisan('gadit:importar-excel', ['archivo' => $ruta])->assertExitCode(0);
    expect(Gasto::count())->toBe(0);

    @unlink($ruta);
});

it('IMP-19: fila TOTAL captura total_excel', function () {
    $filas = [
        array_fill(0, 8, null),
        ['No', 'FECHA', 'SEM', 'IMPORTE C/IVA', 'CONCEPTO', 'CATEGORIA', 'RESPONSABLE', 'OBSERVACIONES'],
        [null, 'TOTAL', null, 1800.00, null, null, null, null],
    ];

    $resultado = (new ImportarGastos)->handle('GADIT', $filas);
    expect($resultado['total_excel'])->toBe('1800.00');
});

it('IMP-04: 200.16000000000003 queda guardado como 200.16', function () {
    $this->seed(CatalogosBaseSeeder::class);
    $ruta = tmpXlsx();

    crearExcelConGastos($ruta, [
        [1, new DateTime('2024-03-15'), null, 200.16000000000003, 'Float', 'COMBUSTIBLE', 'BAJIO', null],
    ]);

    $this->artisan('gadit:importar-excel', ['archivo' => $ruta])->assertExitCode(0);
    expect(Gasto::first()->importe_con_iva)->toBe('200.16');

    @unlink($ruta);
});

it('IMP-08: fecha futura es error de fila', function () {
    $this->seed(CatalogosBaseSeeder::class);
    $ruta = tmpXlsx();

    crearExcelConGastos($ruta, [
        [1, new DateTime('2099-01-01'), null, 500.00, 'Futuro', 'COMBUSTIBLE', 'BAJIO', null],
    ]);

    $this->artisan('gadit:importar-excel', ['archivo' => $ruta])->assertExitCode(1);
    expect(Gasto::count())->toBe(0);

    @unlink($ruta);
});

it('IMP-12: observaciones mayores a 255 caracteres es error de fila', function () {
    $this->seed(CatalogosBaseSeeder::class);
    $ruta = tmpXlsx();

    crearExcelConGastos($ruta, [
        [1, new DateTime('2024-03-15'), null, 500.00, 'Obs larga', 'COMBUSTIBLE', 'BAJIO', str_repeat('X', 256)],
    ]);

    $this->artisan('gadit:importar-excel', ['archivo' => $ruta])->assertExitCode(1);
    expect(Gasto::count())->toBe(0);

    @unlink($ruta);
});

it('IMP-13: dos filas sin número idénticas — segunda aparece en el reporte de errores', function () {
    $this->seed(CatalogosBaseSeeder::class);
    $ruta = tmpXlsx();

    crearExcelConGastos($ruta, [
        [null, new DateTime('2024-03-15'), null, 500.00, 'Sin número', 'COMBUSTIBLE', 'BAJIO', null],
        [null, new DateTime('2024-03-15'), null, 500.00, 'Sin número', 'COMBUSTIBLE', 'BAJIO', null],
    ]);

    $this->artisan('gadit:importar-excel', ['archivo' => $ruta])->assertExitCode(1);
    expect(Gasto::count())->toBe(0); // IMP-03: todo o nada

    @unlink($ruta);
});

it('IMP-11: UTILIDAD sin prefijo de socio queda con beneficiario_id nulo', function () {
    $this->seed(CatalogosBaseSeeder::class);
    $ruta = tmpXlsx();

    crearExcelConGastos($ruta, [
        [1, new DateTime('2024-03-15'), null, 10000.00, 'UTILIDAD DESCONOCIDO', 'UTILIDAD', 'ALEJANDRA', null],
    ]);

    $this->artisan('gadit:importar-excel', ['archivo' => $ruta])->assertExitCode(0);
    expect(Gasto::first()->beneficiario_id)->toBeNull();

    @unlink($ruta);
});

it('IMP-13: segunda corrida omite partida borrada lógicamente', function () {
    $this->seed(CatalogosBaseSeeder::class);
    $ruta = tmpXlsx();

    crearExcelConGastos($ruta, [
        [1, new DateTime('2024-03-15'), null, 500.00, 'Primera', 'COMBUSTIBLE', 'BAJIO', null],
    ]);

    $this->artisan('gadit:importar-excel', ['archivo' => $ruta])->assertExitCode(0);
    expect(Gasto::count())->toBe(1);

    Gasto::first()->delete();
    expect(Gasto::withTrashed()->count())->toBe(1);
    expect(Gasto::count())->toBe(0);

    // Segunda corrida: la partida está borrada lógicamente, IMP-13 no la restaura
    $this->artisan('gadit:importar-excel', ['archivo' => $ruta])->assertExitCode(0);
    expect(Gasto::withTrashed()->count())->toBe(1);
    expect(Gasto::count())->toBe(0);

    @unlink($ruta);
});

it('IMP-19: TOTAL en celda con fórmula: LeerHojasExcel evalúa la fórmula', function () {
    $ruta = tmpXlsx();

    $s = new Spreadsheet;
    $gadit = $s->getActiveSheet();
    $gadit->setTitle('GADIT');
    setHeadersGastos($gadit);
    $gadit->setCellValue([4, 3], 500.00);
    $gadit->setCellValue([4, 4], 300.00);
    $gadit->setCellValue([2, 5], 'TOTAL');
    $gadit->setCellValue([4, 5], '=D3+D4');
    $s->createSheet()->setTitle('GADIT 2');
    $c = $s->createSheet();
    $c->setTitle('CONCENTRADO');
    anclarConcentrado($c);
    IOFactory::createWriter($s, 'Xlsx')->save($ruta);

    $hojas = (new LeerHojasExcel)->leer($ruta);
    // índice 4 = fila 5 (0-based); columna 3 = D
    $fila = $hojas['gadit'][4];
    expect(is_numeric($fila[3]))->toBeTrue('=D3+D4 debe evaluarse como número');
    expect((float) $fila[3])->toBe(800.0);

    @unlink($ruta);
});
