<?php

use Database\Seeders\CatalogosBaseSeeder;
use Illuminate\Support\Facades\Storage;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;

// ── helpers ──────────────────────────────────────────────────────────────────

function excelValido(string $ruta): void
{
    $spreadsheet = new Spreadsheet;
    $spreadsheet->getActiveSheet()->setTitle('GADIT');
    $spreadsheet->createSheet()->setTitle('GADIT 2');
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
