<?php

use App\Models\Bitacora;
use Database\Seeders\CatalogosBaseSeeder;
use Illuminate\Support\Facades\Storage;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;
use PhpOffice\PhpSpreadsheet\Spreadsheet;

// ── helpers ──────────────────────────────────────────────────────────────────

function excelValido(string $ruta): void
{
    $encabezados = ['No', 'FECHA', 'SEM', 'IMPORTE C/IVA', 'CONCEPTO', 'CATEGORIA', 'RESPONSABLE', 'OBSERVACIONES'];

    $spreadsheet = new Spreadsheet;

    $gadit = $spreadsheet->getActiveSheet();
    $gadit->setTitle('GADIT');
    foreach ($encabezados as $col => $h) {
        $gadit->setCellValue([$col + 1, 2], $h);
    }
    $gadit->setCellValue([2, 3], 'TOTAL');
    $gadit->setCellValue([4, 3], 0.0);

    $gadit2 = $spreadsheet->createSheet();
    $gadit2->setTitle('GADIT 2');
    foreach ($encabezados as $col => $h) {
        $gadit2->setCellValue([$col + 1, 2], $h);
    }
    $gadit2->setCellValue([2, 3], 'TOTAL');
    $gadit2->setCellValue([4, 3], 0.0);

    $c = $spreadsheet->createSheet();
    $c->setTitle('CONCENTRADO');
    anclarConcentrado($c);
    IOFactory::createWriter($spreadsheet, 'Xlsx')->save($ruta);
}

function excelSinHoja(string $ruta): void
{
    $spreadsheet = new Spreadsheet;
    $spreadsheet->getActiveSheet()->setTitle('GADIT');
    IOFactory::createWriter($spreadsheet, 'Xlsx')->save($ruta);
}

// ── pruebas ───────────────────────────────────────────────────────────────────

it('IMP-01: el comando termina con código 2 si faltan precondiciones', function () {
    $ruta = sys_get_temp_dir().'/test_gadit.xlsx';
    excelValido($ruta);

    $this->artisan('gadit:importar-excel', ['archivo' => $ruta])
        ->assertExitCode(2);

    @unlink($ruta);
});

it('RF-72: el comando falla si el archivo no existe', function () {
    $this->seed(CatalogosBaseSeeder::class);

    $this->artisan('gadit:importar-excel', ['archivo' => '/tmp/no_existe.xlsx'])
        ->assertExitCode(1);
});

it('IMP-02: el comando falla si falta una hoja requerida', function () {
    $this->seed(CatalogosBaseSeeder::class);

    $ruta = sys_get_temp_dir().'/test_sin_hoja.xlsx';
    excelSinHoja($ruta);

    $this->artisan('gadit:importar-excel', ['archivo' => $ruta])
        ->assertExitCode(1);

    @unlink($ruta);
});

it('IMP-03/IMP-20: --simular no persiste cambios y guarda JSON con sufijo -simulacro', function () {
    $this->seed(CatalogosBaseSeeder::class);
    Storage::fake();

    $ruta = sys_get_temp_dir().'/test_simular.xlsx';
    excelValido($ruta);

    $this->artisan('gadit:importar-excel', ['archivo' => $ruta, '--simular' => true])
        ->assertExitCode(0);

    $archivos = Storage::files('importaciones');
    expect($archivos)->toHaveCount(1);
    expect($archivos[0])->toEndWith('-simulacro.json');

    @unlink($ruta);
});

it('RF-72: importación real guarda JSON sin sufijo -simulacro', function () {
    $this->seed(CatalogosBaseSeeder::class);
    Storage::fake();

    $ruta = sys_get_temp_dir().'/test_real.xlsx';
    excelValido($ruta);

    $this->artisan('gadit:importar-excel', ['archivo' => $ruta])
        ->assertExitCode(0);

    $archivos = Storage::files('importaciones');
    expect($archivos)->toHaveCount(1);
    expect($archivos[0])->not->toEndWith('-simulacro.json');

    @unlink($ruta);
});

it('RF-72: el JSON de reporte contiene sha256 y modo', function () {
    $this->seed(CatalogosBaseSeeder::class);
    Storage::fake();

    $ruta = sys_get_temp_dir().'/test_json.xlsx';
    excelValido($ruta);

    $this->artisan('gadit:importar-excel', ['archivo' => $ruta])
        ->assertExitCode(0);

    $json = json_decode(Storage::get(Storage::files('importaciones')[0]), true);

    expect($json['sha256'])->toBe(hash_file('sha256', $ruta));
    expect($json['modo'])->toBe('real');
    expect($json['errores'])->toBeEmpty();

    @unlink($ruta);
});

// ── IMP-19: autocomprobación ──────────────────────────────────────────────────

it('IMP-19: suma leída difiere del TOTAL Excel → error y rollback', function () {
    $this->seed(CatalogosBaseSeeder::class);
    Storage::fake();

    $ruta = sys_get_temp_dir().'/test_imp19_falla.xlsx';

    // Hoja GADIT con 1 partida de 1500 pero TOTAL incorrecto (2000)
    $s = new Spreadsheet;
    $gadit = $s->getActiveSheet()->setTitle('GADIT');
    foreach (['No', 'FECHA', 'SEM', 'IMPORTE C/IVA', 'CONCEPTO', 'CATEGORIA', 'RESPONSABLE', 'OBSERVACIONES'] as $col => $h) {
        $gadit->setCellValue([$col + 1, 2], $h);
    }
    $gadit->setCellValue([1, 3], 1);
    $gadit->setCellValue([2, 3], ExcelDate::PHPToExcel(new DateTime('2024-03-15')));
    $gadit->setCellValue([4, 3], 1500.00);
    $gadit->setCellValue([5, 3], 'Combustible');
    $gadit->setCellValue([6, 3], 'COMBUSTIBLE');
    $gadit->setCellValue([7, 3], 'BAJIO');
    // TOTAL incorrecto: 2000 ≠ 1500
    $gadit->setCellValue([2, 4], 'TOTAL');
    $gadit->setCellValue([4, 4], 2000.00);

    $s->createSheet()->setTitle('GADIT 2');
    $c = $s->createSheet();
    $c->setTitle('CONCENTRADO');
    anclarConcentrado($c);
    IOFactory::createWriter($s, 'Xlsx')->save($ruta);

    $this->artisan('gadit:importar-excel', ['archivo' => $ruta])->assertExitCode(1);

    $json = json_decode(Storage::get(Storage::files('importaciones')[0]), true);
    expect($json['errores'])->not->toBeEmpty();
    expect(collect($json['errores'])->first())->toContain('IMP-19');

    @unlink($ruta);
});

it('IMP-19: suma leída coincide con TOTAL Excel → importación exitosa', function () {
    $this->seed(CatalogosBaseSeeder::class);
    Storage::fake();

    $ruta = sys_get_temp_dir().'/test_imp19_ok.xlsx';

    $s = new Spreadsheet;
    $gadit = $s->getActiveSheet()->setTitle('GADIT');
    foreach (['No', 'FECHA', 'SEM', 'IMPORTE C/IVA', 'CONCEPTO', 'CATEGORIA', 'RESPONSABLE', 'OBSERVACIONES'] as $col => $h) {
        $gadit->setCellValue([$col + 1, 2], $h);
    }
    $gadit->setCellValue([1, 3], 1);
    $gadit->setCellValue([2, 3], ExcelDate::PHPToExcel(new DateTime('2024-03-15')));
    $gadit->setCellValue([4, 3], 1500.00);
    $gadit->setCellValue([5, 3], 'Combustible');
    $gadit->setCellValue([6, 3], 'COMBUSTIBLE');
    $gadit->setCellValue([7, 3], 'BAJIO');
    // TOTAL correcto
    $gadit->setCellValue([2, 4], 'TOTAL');
    $gadit->setCellValue([4, 4], 1500.00);

    $s->createSheet()->setTitle('GADIT 2');
    $c = $s->createSheet();
    $c->setTitle('CONCENTRADO');
    anclarConcentrado($c);
    IOFactory::createWriter($s, 'Xlsx')->save($ruta);

    $this->artisan('gadit:importar-excel', ['archivo' => $ruta])->assertExitCode(0);

    $json = json_decode(Storage::get(Storage::files('importaciones')[0]), true);
    expect($json['errores'])->toBeEmpty();
    expect($json['gadit']['autocomprobaciones'][0]['ok'])->toBeTrue();

    @unlink($ruta);
});

// ── IMP-20: bitácora ──────────────────────────────────────────────────────────

it('IMP-20: importación real exitosa escribe una fila en bitácora con tabla=importacion', function () {
    $this->seed(CatalogosBaseSeeder::class);
    Storage::fake();

    $ruta = sys_get_temp_dir().'/test_bitacora.xlsx';
    excelValido($ruta);

    $this->artisan('gadit:importar-excel', ['archivo' => $ruta])->assertExitCode(0);

    expect(Bitacora::where('tabla', 'importacion')->count())->toBe(1);

    $b = Bitacora::where('tabla', 'importacion')->first();
    expect($b->registro_id)->toBe(0);
    expect($b->accion->value)->toBe('crear');
    expect($b->usuario_id)->toBeNull();
    expect($b->despues['sha256'])->toBe(hash_file('sha256', $ruta));

    @unlink($ruta);
});

it('IMP-20: --simular NO escribe fila en bitácora', function () {
    $this->seed(CatalogosBaseSeeder::class);
    Storage::fake();

    $ruta = sys_get_temp_dir().'/test_bitacora_sim.xlsx';
    excelValido($ruta);

    $this->artisan('gadit:importar-excel', ['archivo' => $ruta, '--simular' => true])->assertExitCode(0);

    expect(Bitacora::where('tabla', 'importacion')->count())->toBe(0);

    @unlink($ruta);
});

it('IMP-20: importación con errores NO escribe fila en bitácora', function () {
    $this->seed(CatalogosBaseSeeder::class);
    Storage::fake();

    $ruta = sys_get_temp_dir().'/test_bitacora_err.xlsx';
    excelSinHoja($ruta); // falta GADIT 2 y CONCENTRADO → falla

    $this->artisan('gadit:importar-excel', ['archivo' => $ruta])->assertExitCode(1);

    expect(Bitacora::where('tabla', 'importacion')->count())->toBe(0);

    @unlink($ruta);
});

it('IMP-19: celda de control faltante en CONCENTRADO → error y rollback', function () {
    $this->seed(CatalogosBaseSeeder::class);
    Storage::fake();

    $ruta = sys_get_temp_dir().'/test_imp19_concentrado.xlsx';

    // CONCENTRADO con anclas pero sin celdas de control C6/C21/C42/F59
    $s = new Spreadsheet;
    $encabezados = ['No', 'FECHA', 'SEM', 'IMPORTE C/IVA', 'CONCEPTO', 'CATEGORIA', 'RESPONSABLE', 'OBSERVACIONES'];
    $gadit = $s->getActiveSheet()->setTitle('GADIT');
    foreach ($encabezados as $col => $h) {
        $gadit->setCellValue([$col + 1, 2], $h);
    }
    $gadit->setCellValue([2, 3], 'TOTAL');
    $gadit->setCellValue([4, 3], 0.0);
    $gadit2 = $s->createSheet();
    $gadit2->setTitle('GADIT 2');
    foreach ($encabezados as $col => $h) {
        $gadit2->setCellValue([$col + 1, 2], $h);
    }
    $gadit2->setCellValue([2, 3], 'TOTAL');
    $gadit2->setCellValue([4, 3], 0.0);
    $c = $s->createSheet()->setTitle('CONCENTRADO');
    $c->setCellValue('C1', 'No PEDIDO');
    $c->setCellValue('C3', 'CLIENTE');
    $c->setCellValue('C5', 'FECHA');
    $c->setCellValue('D5', 'FAC');
    // sin C6, C21, C42, F59
    IOFactory::createWriter($s, 'Xlsx')->save($ruta);

    $this->artisan('gadit:importar-excel', ['archivo' => $ruta])->assertExitCode(1);

    $json = json_decode(Storage::get(Storage::files('importaciones')[0]), true);
    expect(collect($json['errores'])->some(fn ($e) => str_contains($e, 'IMP-19')))->toBeTrue();

    @unlink($ruta);
});
