<?php

use App\Enums\RolUsuario;
use App\Livewire\Tablero\Tablero;
use App\Models\Categoria;
use App\Models\Cobro;
use App\Models\Contrato;
use App\Models\Factura;
use App\Models\Gasto;
use App\Models\Usuario;
use Database\Seeders\CatalogosBaseSeeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use PhpOffice\PhpSpreadsheet\IOFactory;

// Todas las pruebas de este archivo requieren el archivo Excel real.
// Pasarlo con: GADIT_EXCEL_REAL=/ruta/Gastos_GOG.xlsx php artisan test --filter=Conciliacion

it('QA-01: simulación no persiste y la importación real reproduce las cifras de control del TDD §15', function () {
    $ruta = (string) env('GADIT_EXCEL_REAL');
    expect(is_file($ruta))->toBeTrue('GADIT_EXCEL_REAL apunta a un archivo que no existe');

    $this->seed(CatalogosBaseSeeder::class);
    Storage::fake();

    // — Simulación: no debe persistir nada ————————————————————————
    $this->artisan('gadit:importar-excel', ['archivo' => $ruta, '--simular' => true])
        ->assertExitCode(0);
    expect(Gasto::count())->toBe(0);
    expect(Contrato::count())->toBe(0);

    // — Importación real ——————————————————————————————————————————
    $this->artisan('gadit:importar-excel', ['archivo' => $ruta])
        ->assertExitCode(0);

    // Totales globales
    expect(Gasto::count())->toBe(964);
    expect((float) Gasto::sum('importe_con_iva'))->toEqualWithDelta(16_088_222.19, 0.005);

    // Por hoja de origen
    expect(Gasto::where('origen', 'GADIT')->count())->toBe(905);
    expect((float) Gasto::where('origen', 'GADIT')->sum('importe_con_iva'))
        ->toEqualWithDelta(15_901_989.14, 0.005);

    expect(Gasto::where('origen', 'GADIT 2')->count())->toBe(59);
    expect((float) Gasto::where('origen', 'GADIT 2')->sum('importe_con_iva'))
        ->toEqualWithDelta(186_233.05, 0.005);

    // Partida sin número (GADIT fila 469)
    expect(Gasto::whereNull('numero_origen')->count())->toBe(1);

    // Categoría VARIOS: 37 partidas (5 con etiqueta VARIOS + 32 sin mapeo → IMP-09)
    $variosId = Categoria::where('nombre', 'VARIOS')->value('id');
    expect(Gasto::where('categoria_id', $variosId)->count())->toBe(37);
    expect((float) Gasto::where('categoria_id', $variosId)->sum('importe_con_iva'))
        ->toEqualWithDelta(351_186.73, 0.005);

    // CONCENTRADO: contratos
    expect(Contrato::count())->toBe(8);
    expect((float) Contrato::sum('importe'))->toEqualWithDelta(17_929_419.87, 0.005);

    // CONCENTRADO: facturas
    expect(Factura::count())->toBe(12);
    expect((float) Factura::sum('importe'))->toEqualWithDelta(17_089_286.07, 0.005);

    // CONCENTRADO: cobros (IMP-19 tolera 0.01 de diferencia en IVA)
    expect(Cobro::count())->toBe(11);
    expect((float) Cobro::sum('importe'))->toEqualWithDelta(16_789_286.07, 0.005);
    expect((float) Cobro::sum('iva'))->toEqualWithDelta(2_686_285.77, 0.01);

    // Desglose por cuenta
    $cuenta = DB::table('gastos')
        ->join('cuentas', 'cuentas.id', '=', 'gastos.cuenta_id')
        ->whereNull('gastos.deleted_at')
        ->groupBy('cuentas.nombre')
        ->selectRaw('cuentas.nombre as nombre, COUNT(*) as partidas, SUM(gastos.importe_con_iva) as importe')
        ->get()->keyBy('nombre');

    expect((int) $cuenta['Banco del Bajío (GADIT)']->partidas)->toBe(110);
    expect((float) $cuenta['Banco del Bajío (GADIT)']->importe)->toEqualWithDelta(4_464_548.31, 0.005);

    expect((int) $cuenta['Caja Alejandra']->partidas)->toBe(671);
    expect((float) $cuenta['Caja Alejandra']->importe)->toEqualWithDelta(4_738_712.23, 0.005);

    expect((int) $cuenta['Alfredo (intermediario)']->partidas)->toBe(31);
    expect((float) $cuenta['Alfredo (intermediario)']->importe)->toEqualWithDelta(5_458_913.93, 0.005);

    expect((int) $cuenta['Caja GPE']->partidas)->toBe(152);
    expect((float) $cuenta['Caja GPE']->importe)->toEqualWithDelta(1_426_047.72, 0.005);

    // v_resumen_general
    $r = DB::selectOne('SELECT utilidad_caja, utilidad_antes_reparto, reparto_pagado FROM v_resumen_general');
    expect((float) $r->utilidad_caja)->toEqualWithDelta(3_387_349.65, 0.005);
    expect((float) $r->utilidad_antes_reparto)->toEqualWithDelta(5_187_349.65, 0.005);
    expect((float) $r->reparto_pagado)->toEqualWithDelta(1_800_000.00, 0.005);

    // v_reparto_utilidad (esquema 30 / 25 / 22.5 / 22.5)
    $reparto = DB::table('v_reparto_utilidad')
        ->get()->keyBy('socio');

    expect((float) $reparto['Alejandra']->le_corresponde)->toEqualWithDelta(1_556_204.90, 0.005);
    expect((float) $reparto['Alejandra']->ya_entregado)->toEqualWithDelta(450_000.00, 0.005);

    expect((float) $reparto['Javier']->le_corresponde)->toEqualWithDelta(1_296_837.41, 0.005);
    expect((float) $reparto['Álvaro']->le_corresponde)->toEqualWithDelta(1_167_153.67, 0.005);
    expect((float) $reparto['GPE']->le_corresponde)->toEqualWithDelta(1_167_153.67, 0.005);

    // IMP-10: 121 partidas llevan nota [resp. original: ...] porque el responsable no es el propio de la cuenta
    expect(Gasto::where('observaciones', 'LIKE', '%[resp. original:%')->count())->toBe(121);

    // IMP-07: 2 filas con datos pero sin importe (GADIT filas 906 y 909) se informan, no bloquean
    $ultimo = collect(Storage::files('importaciones'))->sort()->last();
    $json = json_decode((string) Storage::get($ultimo), true);
    expect($json['errores'])->toBeEmpty();
    expect($json['gadit']['sin_importe'])->toHaveCount(2);
    expect($json['gadit']['sin_importe'][0])->toContain('Fila 906');
    expect($json['gadit']['sin_importe'][1])->toContain('Fila 909');
})->skip(fn () => ! env('GADIT_EXCEL_REAL'), 'requiere GADIT_EXCEL_REAL');

it('QA-02: segunda corrida no duplica partidas ni registros de CONCENTRADO', function () {
    $ruta = (string) env('GADIT_EXCEL_REAL');

    $this->seed(CatalogosBaseSeeder::class);
    Storage::fake();

    // Primera importación
    $this->artisan('gadit:importar-excel', ['archivo' => $ruta])->assertExitCode(0);
    expect(Gasto::count())->toBe(964);
    expect(Contrato::count())->toBe(8);
    expect(Factura::count())->toBe(12);
    expect(Cobro::count())->toBe(11);

    // Segunda importación (IMP-13: ya existentes → se omiten, no se duplican)
    $this->artisan('gadit:importar-excel', ['archivo' => $ruta])->assertExitCode(0);
    expect(Gasto::count())->toBe(964);
    expect(Contrato::count())->toBe(8);  // IMP-14: CONCENTRADO se omite si ya tiene filas
    expect(Factura::count())->toBe(12);
    expect(Cobro::count())->toBe(11);
})->skip(fn () => ! env('GADIT_EXCEL_REAL'), 'requiere GADIT_EXCEL_REAL');

it('QA-03: Excel con TOTAL alterado falla con código 1 y no guarda nada', function () {
    $ruta = (string) env('GADIT_EXCEL_REAL');

    $this->seed(CatalogosBaseSeeder::class);
    Storage::fake();

    // Copia el archivo real y cambia el TOTAL de GADIT a un valor incorrecto
    $tmp = sys_get_temp_dir().'/gadit_dañado_'.uniqid().'.xlsx';
    $wb = IOFactory::load($ruta);
    $gadit = $wb->getSheetByName('GADIT');
    expect($gadit)->not->toBeNull();

    // Busca la fila TOTAL (columna B = 'TOTAL') y altera su importe (columna D)
    $filaTotal = null;
    foreach ($gadit->getRowIterator() as $row) {
        $b = $gadit->getCell([2, $row->getRowIndex()])->getValue();
        if ($b === 'TOTAL') {
            $filaTotal = $row->getRowIndex();
            break;
        }
    }
    expect($filaTotal)->not->toBeNull('No se encontró la fila TOTAL en hoja GADIT');

    $totalOriginal = (float) $gadit->getCell([4, $filaTotal])->getCalculatedValue();
    $gadit->setCellValue([4, $filaTotal], $totalOriginal + 1.00);  // IMP-19: 1 peso de diferencia basta
    IOFactory::createWriter($wb, 'Xlsx')->save($tmp);

    // Debe fallar: IMP-19 detecta discrepancia
    $this->artisan('gadit:importar-excel', ['archivo' => $tmp])->assertExitCode(1);
    expect(Gasto::count())->toBe(0);  // IMP-03: todo o nada

    // El JSON de reporte existe y documenta el error IMP-19
    $archivos = Storage::files('importaciones');
    expect($archivos)->toHaveCount(1);
    $json = json_decode(Storage::get($archivos[0]), true);
    $errores = collect($json['errores'] ?? []);
    expect($errores->some(fn ($e) => str_contains($e, 'IMP-19')))->toBeTrue();

    @unlink($tmp);
})->skip(fn () => ! env('GADIT_EXCEL_REAL'), 'requiere GADIT_EXCEL_REAL');

it('QA-04: el tablero muestra las cifras de CONCENTRADO al centavo (criterio de éxito 6)', function () {
    $ruta = (string) env('GADIT_EXCEL_REAL');
    expect(is_file($ruta))->toBeTrue('GADIT_EXCEL_REAL apunta a un archivo que no existe');

    $this->seed(CatalogosBaseSeeder::class);
    Storage::fake();

    $this->artisan('gadit:importar-excel', ['archivo' => $ruta])->assertExitCode(0);

    $admin = Usuario::factory()->create(['rol' => RolUsuario::Admin]);
    $tablero = Livewire::actingAs($admin)->test(Tablero::class);

    // v_resumen_general vía computed resumen —————————————————————————
    $r = $tablero->get('resumen');

    // Tarjeta «Contratado» = suma de los 8 contratos de CONCENTRADO
    expect((float) $r->contratado_sin_iva)->toEqualWithDelta(17_929_419.87, 0.005);

    // Tarjeta «Facturado» = suma de subtotales de las 12 facturas
    expect((float) $r->facturado_sin_iva)->toEqualWithDelta(17_089_286.07, 0.005);

    // Tarjeta «Cobrado (con IVA)» = cobrado_sin_iva + iva_cobrado
    expect((float) $r->cobrado_sin_iva)->toEqualWithDelta(16_789_286.07, 0.005);
    expect((float) $r->iva_cobrado)->toEqualWithDelta(2_686_285.77, 0.01); // tolerancia IMP-19
    $cobradoConIva = bcadd($r->cobrado_sin_iva, $r->iva_cobrado, 2);
    expect((float) $cobradoConIva)->toEqualWithDelta(19_475_571.84, 0.015);

    // Tarjetas de utilidad
    expect((float) $r->utilidad_caja)->toEqualWithDelta(3_387_349.65, 0.005);
    expect((float) $r->utilidad_antes_reparto)->toEqualWithDelta(5_187_349.65, 0.005);
    expect((float) $r->reparto_pagado)->toEqualWithDelta(1_800_000.00, 0.005);

    // Tabla contratos: 8 registros ————————————————————————————————
    expect($tablero->get('contratos'))->toHaveCount(8);

    // Tabla «facturas con saldo»: solo A5020 no tiene cobros ———————
    $foliosConSaldo = $tablero->get('facturasConSaldo')->pluck('folio');
    expect($foliosConSaldo)->toContain('A5020');
    expect($foliosConSaldo)->toHaveCount(1);

    // Tabla reparto: esquema 30/25/22.5/22.5 de gadit_semillas.sql ——
    $reparto = $tablero->get('reparto')->keyBy('socio');
    expect((float) $reparto['Alejandra']->le_corresponde)->toEqualWithDelta(1_556_204.90, 0.005);
    expect((float) $reparto['Javier']->le_corresponde)->toEqualWithDelta(1_296_837.41, 0.005);
    expect((float) $reparto['Álvaro']->le_corresponde)->toEqualWithDelta(1_167_153.67, 0.005);
    expect((float) $reparto['GPE']->le_corresponde)->toEqualWithDelta(1_167_153.67, 0.005);
})->skip(fn () => ! env('GADIT_EXCEL_REAL'), 'requiere GADIT_EXCEL_REAL');
