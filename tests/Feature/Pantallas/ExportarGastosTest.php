<?php

use App\Enums\RolUsuario;
use App\Livewire\Gastos\ListaGastos;
use App\Models\Categoria;
use App\Models\Cuenta;
use App\Models\Gasto;
use App\Models\Usuario;
use App\Support\Exportador;
use Livewire\Livewire;
use PhpOffice\PhpSpreadsheet\IOFactory;

/** Descarga que dejó el componente, ya decodificada. */
function descargaDe($prueba): string
{
    return base64_decode($prueba->effects['download']['content']);
}

it('RF-07: el archivo se llama gadit_<módulo>_<AAAAMMDD> con la fecha de hoy en México', function () {
    $this->travelTo(now('America/Mexico_City')->setDate(2026, 12, 9)->setTime(10, 0));

    expect(Exportador::nombreArchivo('gastos', 'csv'))->toBe('gadit_gastos_20261209.csv')
        ->and(Exportador::nombreArchivo('gastos', 'xlsx'))->toBe('gadit_gastos_20261209.xlsx');
});

it('RF-07: los tres roles ven los botones Exportar CSV y Excel en gastos', function (RolUsuario $rol) {
    Livewire::actingAs(Usuario::factory()->create(['rol' => $rol]))->test(ListaGastos::class)
        ->assertSeeHtml("wire:click=\"exportar('csv')\"")
        ->assertSeeHtml("wire:click=\"exportar('xlsx')\"");
})->with([RolUsuario::Admin, RolUsuario::Captura, RolUsuario::Consulta]);

it('RF-07: exporta CSV con encabezados y los gastos, con importes de dos decimales', function () {
    $categoria = Categoria::factory()->create(['nombre' => 'Materiales']);
    $cuenta = Cuenta::factory()->create(['nombre' => 'BBVA Obra']);
    Gasto::factory()->create([
        'fecha' => '2025-01-06', 'concepto' => 'Varilla', 'importe_con_iva' => '1234.50',
        'categoria_id' => $categoria->id, 'cuenta_id' => $cuenta->id,
    ]);

    $prueba = Livewire::actingAs(Usuario::factory()->consulta()->create())->test(ListaGastos::class)
        ->call('exportar', 'csv')
        ->assertFileDownloaded(Exportador::nombreArchivo('gastos', 'csv'));

    $csv = descargaDe($prueba);

    expect($csv)->toStartWith("\xEF\xBB\xBF")
        ->toContain('Fecha,Semana,Concepto,"Importe con IVA"')
        ->toContain('06/01/2025')
        ->toContain('Varilla')
        ->toContain('1234.50')
        ->toContain('Materiales')
        ->toContain('BBVA Obra');
});

it('RF-07: respeta la búsqueda y los filtros de la pantalla', function () {
    Gasto::factory()->create(['concepto' => 'Cemento gris']);
    Gasto::factory()->create(['concepto' => 'Pintura azul']);

    $prueba = Livewire::actingAs(Usuario::factory()->admin()->create())->test(ListaGastos::class)
        ->set('buscar', 'Cemento')
        ->call('exportar', 'csv');

    expect(descargaDe($prueba))->toContain('Cemento gris')->not->toContain('Pintura azul');
});

it('RF-07: no exporta gastos borrados', function () {
    Gasto::factory()->create(['concepto' => 'Visible']);
    Gasto::factory()->create(['concepto' => 'Borrado'])->delete();

    $prueba = Livewire::actingAs(Usuario::factory()->admin()->create())->test(ListaGastos::class)
        ->call('exportar', 'csv');

    expect(descargaDe($prueba))->toContain('Visible')->not->toContain('Borrado');
});

it('RF-07: exporta XLSX con el importe como número', function () {
    Gasto::factory()->create(['concepto' => 'Varilla', 'importe_con_iva' => '1234.50']);

    $prueba = Livewire::actingAs(Usuario::factory()->admin()->create())->test(ListaGastos::class)
        ->call('exportar', 'xlsx')
        ->assertFileDownloaded(Exportador::nombreArchivo('gastos', 'xlsx'));

    $ruta = tempnam(sys_get_temp_dir(), 'gadit').'.xlsx';
    file_put_contents($ruta, descargaDe($prueba));
    $hoja = IOFactory::load($ruta)->getActiveSheet();
    unlink($ruta);

    expect($hoja->getCell('A1')->getValue())->toBe('Fecha')
        ->and($hoja->getCell('C2')->getValue())->toBe('Varilla')
        ->and((float) $hoja->getCell('D2')->getValue())->toBe(1234.5);
});

it('RF-07: un concepto que empieza con = se exporta como texto y no como fórmula', function () {
    Gasto::factory()->create(['concepto' => '=SUMA(A1:A2)']);

    $prueba = Livewire::actingAs(Usuario::factory()->admin()->create())->test(ListaGastos::class)
        ->call('exportar', 'csv');

    expect(descargaDe($prueba))->toContain("'=SUMA(A1:A2)");
    expect(Exportador::textoSeguro('-150.00'))->toBe('-150.00')
        ->and(Exportador::textoSeguro('@usuario'))->toBe("'@usuario");
});

it('RF-07: un formato desconocido da 404 y no descarga nada', function () {
    Livewire::actingAs(Usuario::factory()->admin()->create())->test(ListaGastos::class)
        ->call('exportar', 'pdf')
        ->assertNotFound();
});
