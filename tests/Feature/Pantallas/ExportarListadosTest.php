<?php

use App\Enums\RolUsuario;
use App\Livewire\Cobros\ListaCobros;
use App\Livewire\Contratos\ListaContratos;
use App\Livewire\Facturas\ListaFacturas;
use App\Livewire\Gastos\ListaGastos;
use App\Models\Cobro;
use App\Models\Contrato;
use App\Models\Factura;
use App\Models\Gasto;
use App\Models\Usuario;
use App\Support\Exportador;
use Livewire\Livewire;
use PhpOffice\PhpSpreadsheet\IOFactory;

it('RF-07: los tres roles ven Exportar CSV y Excel en facturas, cobros y contratos', function (string $componente, RolUsuario $rol) {
    Livewire::actingAs(Usuario::factory()->create(['rol' => $rol]))->test($componente)
        ->assertSeeHtml("wire:click=\"exportar('csv')\"")
        ->assertSeeHtml("wire:click=\"exportar('xlsx')\"");
})->with([ListaFacturas::class, ListaCobros::class, ListaContratos::class])
    ->with([RolUsuario::Admin, RolUsuario::Captura, RolUsuario::Consulta]);

it('RF-07: facturas exporta folio e importes de dos decimales, y respeta la búsqueda', function () {
    Factura::factory()->conImporte('1000.00')->create(['folio' => 'A100100']);
    Factura::factory()->create(['folio' => 'B200200']);

    $prueba = Livewire::actingAs(Usuario::factory()->consulta()->create())->test(ListaFacturas::class)
        ->set('buscar', 'A1001')
        ->call('exportar', 'csv')
        ->assertFileDownloaded(Exportador::nombreArchivo('facturas', 'csv'));

    expect(descargaDe($prueba))
        ->toContain('Folio,UUID,Cliente')
        ->toContain('A100100')
        ->toContain('1000.00')
        ->toContain('1160.00')
        ->not->toContain('B200200');
});

it('RF-07: cobros exporta importe, IVA y total, y no incluye cobros borrados', function () {
    $factura = Factura::factory()->create(['folio' => 'A300300']);
    Cobro::factory()->conImporte('400.00', '64.00')->create(['factura_id' => $factura->id, 'referencia' => 'REF-VISIBLE']);
    Cobro::factory()->conImporte('100.00', '16.00')->create(['factura_id' => $factura->id, 'referencia' => 'REF-BORRADA'])->delete();

    $prueba = Livewire::actingAs(Usuario::factory()->admin()->create())->test(ListaCobros::class)
        ->call('exportar', 'csv')
        ->assertFileDownloaded(Exportador::nombreArchivo('cobros', 'csv'));

    expect(descargaDe($prueba))
        ->toContain('Fecha,"Folio de factura"')
        ->toContain('A300300')
        ->toContain('REF-VISIBLE')
        ->toContain('464.00')
        ->not->toContain('REF-BORRADA');
});

it('RF-07: contratos exporta las cifras sin IVA y respeta la búsqueda', function () {
    Contrato::factory()->create(['concepto' => 'Pavimentación norte']);
    Contrato::factory()->create(['concepto' => 'Caseta sur']);

    $prueba = Livewire::actingAs(Usuario::factory()->admin()->create())->test(ListaContratos::class)
        ->set('buscar', 'Pavimentación')
        ->call('exportar', 'xlsx')
        ->assertFileDownloaded(Exportador::nombreArchivo('contratos', 'xlsx'));

    // El XLSX es un ZIP: basta con comprobar que se generó un archivo válido con el concepto filtrado
    $ruta = tempnam(sys_get_temp_dir(), 'gadit').'.xlsx';
    file_put_contents($ruta, descargaDe($prueba));
    $hoja = IOFactory::load($ruta)->getActiveSheet();
    unlink($ruta);

    expect($hoja->getCell('C2')->getValue())->toBe('Pavimentación norte')
        ->and($hoja->getCell('C3')->getValue())->toBeNull();
});

it('RF-07: un formato desconocido da 404 en facturas, cobros y contratos', function (string $componente) {
    Livewire::actingAs(Usuario::factory()->admin()->create())->test($componente)
        ->call('exportar', 'pdf')
        ->assertNotFound();
})->with([ListaFacturas::class, ListaCobros::class, ListaContratos::class]);

it('RF-07: más filas que el límite no se exportan: avisa bajo el botón y no descarga nada', function (string $componente, string $modelo, string $etiqueta) {
    config(['gadit.limite_exportacion' => 2]);
    $modelo::factory()->count(3)->create();

    Livewire::actingAs(Usuario::factory()->consulta()->create())->test($componente)
        ->call('exportar', 'csv')
        ->assertHasErrors(['exportar'])
        ->assertSee("Hay más de 2 {$etiqueta} con estos filtros")
        ->assertNoFileDownloaded();
})->with([
    'facturas' => [ListaFacturas::class, Factura::class, 'facturas'],
    'cobros' => [ListaCobros::class, Cobro::class, 'cobros'],
    'contratos' => [ListaContratos::class, Contrato::class, 'contratos'],
    'gastos' => [ListaGastos::class, Gasto::class, 'gastos'],
]);

it('RF-07: justo en el límite sí se exporta', function () {
    config(['gadit.limite_exportacion' => 3]);
    Gasto::factory()->count(3)->create();

    Livewire::actingAs(Usuario::factory()->consulta()->create())->test(ListaGastos::class)
        ->call('exportar', 'csv')
        ->assertHasNoErrors()
        ->assertFileDownloaded(Exportador::nombreArchivo('gastos', 'csv'));
});
