<?php

use App\Enums\EstatusCuentaPorPagar;
use App\Models\Bitacora;
use App\Models\CuentaPorPagar;
use App\Models\Proveedor;
use App\Models\Proyecto;
use App\Models\Vistas\CuentaPorPagarResumen;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

it('TDD §8: CuentaPorPagar declara su tabla', function () {
    expect((new CuentaPorPagar)->getTable())->toBe('cuentas_por_pagar');
});

it('TDD §8: CuentaPorPagar tiene proveedor y proyecto', function () {
    $proveedor = Proveedor::factory()->create();
    $proyecto = Proyecto::factory()->create();
    $cxp = CuentaPorPagar::factory()->deProyecto($proyecto)->create(['proveedor_id' => $proveedor->id]);

    expect($cxp->proveedor->is($proveedor))->toBeTrue()
        ->and($cxp->proyecto->is($proyecto))->toBeTrue()
        ->and(CuentaPorPagar::factory()->create()->proyecto)->toBeNull();
});

it('TDD §8: CuentaPorPagar tiene pagos que son Gastos', function () {
    $cxp = CuentaPorPagar::factory()->create();
    $categoriaId = DB::table('categorias')->insertGetId(['nombre' => 'TEST-pago-rel', 'grupo' => 'otros', 'activa' => true]);
    $cuentaId = DB::table('cuentas')->insertGetId(['nombre' => 'TEST-cxp-rel', 'tipo' => 'caja']);
    DB::table('gastos')->insert([
        'fecha' => '2026-01-15',
        'concepto' => 'Pago a proveedor',
        'importe_con_iva' => '5000.00',
        'estatus_revision' => 'sin_revisar',
        'categoria_id' => $categoriaId,
        'cuenta_id' => $cuentaId,
        'cuenta_por_pagar_id' => $cxp->id,
    ]);

    expect($cxp->pagos)->toHaveCount(1);
});

it('TDD §8: CuentaPorPagar usa borrado lógico', function () {
    $cxp = CuentaPorPagar::factory()->create();
    $cxp->delete();

    expect(CuentaPorPagar::find($cxp->id))->toBeNull()
        ->and(CuentaPorPagar::withTrashed()->find($cxp->id))->not->toBeNull();
});

it('TDD §8: los importes y la fecha se castean', function () {
    $cxp = CuentaPorPagar::factory()->conIva('1600.00')->create([
        'fecha' => '2026-03-15',
        'importe' => '10000.00',
    ])->fresh();

    expect($cxp->fecha->toDateString())->toBe('2026-03-15')
        ->and($cxp->importe)->toBe('10000.00')
        ->and($cxp->iva)->toBe('1600.00')
        ->and($cxp->estatus)->toBe(EstatusCuentaPorPagar::Vigente);
});

it('TDD §8: v_cuentas_por_pagar es de solo lectura', function () {
    CuentaPorPagar::factory()->create();

    CuentaPorPagarResumen::query()->firstOrFail()->save();
})->throws(LogicException::class);

it('RN-16: saldo = total − pagado y los gastos borrados no cuentan', function () {
    $cxp = CuentaPorPagar::factory()->conIva('8000.00')->create(['importe' => '50000.00']);

    $categoriaId = DB::table('categorias')->insertGetId(['nombre' => 'TEST-pago-saldo', 'grupo' => 'otros', 'activa' => true]);
    $cuentaId = DB::table('cuentas')->insertGetId(['nombre' => 'TEST-cxp-saldo', 'tipo' => 'caja']);

    DB::table('gastos')->insert([
        'fecha' => '2026-01-15',
        'concepto' => 'Pago parcial',
        'importe_con_iva' => '50000.00',
        'estatus_revision' => 'sin_revisar',
        'categoria_id' => $categoriaId,
        'cuenta_id' => $cuentaId,
        'cuenta_por_pagar_id' => $cxp->id,
    ]);

    $fila = CuentaPorPagarResumen::query()->findOrFail($cxp->id);

    expect((float) $fila->total)->toBe(58000.0)
        ->and((float) $fila->pagado)->toBe(50000.0)
        ->and((float) $fila->saldo)->toBe(8000.0);
});

it('RN-16: un gasto borrado no reduce el saldo', function () {
    $cxp = CuentaPorPagar::factory()->create(['importe' => '10000.00']);
    $categoriaId = DB::table('categorias')->insertGetId(['nombre' => 'TEST-borrado', 'grupo' => 'otros', 'activa' => true]);
    $cuentaId = DB::table('cuentas')->insertGetId(['nombre' => 'TEST-cxp-borrado', 'tipo' => 'caja']);

    $gastoId = DB::table('gastos')->insertGetId([
        'fecha' => '2026-01-15',
        'concepto' => 'Pago que se borra',
        'importe_con_iva' => '5000.00',
        'estatus_revision' => 'sin_revisar',
        'categoria_id' => $categoriaId,
        'cuenta_id' => $cuentaId,
        'cuenta_por_pagar_id' => $cxp->id,
    ]);
    DB::table('gastos')->where('id', $gastoId)->update(['deleted_at' => now()]);

    $fila = CuentaPorPagarResumen::query()->findOrFail($cxp->id);

    expect((float) $fila->saldo)->toBe(10000.0)
        ->and((float) $fila->pagado)->toBe(0.0);
});

it('RN-16: el importe no puede ser negativo (CHECK constraint)', function () {
    $proveedor = Proveedor::factory()->create();

    expect(fn () => DB::table('cuentas_por_pagar')->insert([
        'proveedor_id' => $proveedor->id,
        'fecha' => '2026-01-01',
        'importe' => '-1.00',
        'iva' => '0.00',
        'estatus' => 'vigente',
    ]))->toThrow(QueryException::class);
});

it('RN-21: crear CuentaPorPagar deja su fila en la bitácora', function () {
    $cxp = CuentaPorPagar::factory()->create();

    expect(Bitacora::where('tabla', 'cuentas_por_pagar')
        ->where('registro_id', $cxp->id)
        ->where('accion', 'crear')
        ->exists())->toBeTrue();
});

it('TDD §18: las fábricas ofrecen estados con nombre', function () {
    expect(CuentaPorPagar::factory()->cancelada()->create()->estatus)->toBe(EstatusCuentaPorPagar::Cancelada)
        ->and(CuentaPorPagar::factory()->deProyecto()->create()->proyecto_id)->not->toBeNull()
        ->and(CuentaPorPagar::factory()->conIva('1600.00')->create()->iva)->toBe('1600.00');
});
