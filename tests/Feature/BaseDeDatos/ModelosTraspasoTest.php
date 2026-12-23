<?php

use App\Enums\TipoMovimiento;
use App\Models\Bitacora;
use App\Models\Cuenta;
use App\Models\Gasto;
use App\Models\Traspaso;
use App\Models\Vistas\MovimientoCuenta;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

it('TDD §8: Traspaso declara su tabla', function () {
    expect((new Traspaso)->getTable())->toBe('traspasos');
});

it('TDD §8: Traspaso tiene sus relaciones origen, destino y comisiones', function () {
    $traspaso = Traspaso::factory()->create();

    expect($traspaso->origen)->toBeInstanceOf(Cuenta::class)
        ->and($traspaso->destino)->toBeInstanceOf(Cuenta::class)
        ->and($traspaso->comisiones)->toHaveCount(0);
});

it('TDD §8: los casts de Traspaso devuelven los tipos correctos', function () {
    $traspaso = Traspaso::factory()->conComision('2.50')->create(['fecha' => '2026-03-10'])->fresh();

    expect($traspaso->fecha->toDateString())->toBe('2026-03-10')
        ->and($traspaso->monto)->toBe('10000.00')
        ->and($traspaso->comision_pct)->toBe('2.50');
});

it('TDD §8: Traspaso usa SoftDeletes', function () {
    $traspaso = Traspaso::factory()->create();
    $traspaso->delete();

    expect(Traspaso::find($traspaso->id))->toBeNull()
        ->and(Traspaso::withTrashed()->find($traspaso->id))->not->toBeNull();
});

it('CHECK: monto debe ser mayor que 0', function () {
    $origen = Cuenta::factory()->create();
    $destino = Cuenta::factory()->create();

    expect(fn () => DB::table('traspasos')->insert([
        'fecha' => '2026-01-15',
        'cuenta_origen_id' => $origen->id,
        'cuenta_destino_id' => $destino->id,
        'monto' => '0.00',
    ]))->toThrow(QueryException::class);
});

it('CHECK: cuenta origen y destino deben ser distintas', function () {
    $cuenta = Cuenta::factory()->create();

    expect(fn () => DB::table('traspasos')->insert([
        'fecha' => '2026-01-15',
        'cuenta_origen_id' => $cuenta->id,
        'cuenta_destino_id' => $cuenta->id,
        'monto' => '5000.00',
    ]))->toThrow(QueryException::class);
});

it('TDD §8: comisiones relaciona los gastos vinculados por traspaso_id', function () {
    $traspaso = Traspaso::factory()->create();
    $gasto = Gasto::factory()->create(['traspaso_id' => $traspaso->id]);

    expect($traspaso->comisiones)->toHaveCount(1)
        ->and($traspaso->comisiones->first()->is($gasto))->toBeTrue();
});

it('v_movimientos_cuenta: un traspaso genera una entrada y una salida', function () {
    $traspaso = Traspaso::factory()->create();

    $movimientos = MovimientoCuenta::where('ref_id', $traspaso->id)
        ->whereIn('tipo', [TipoMovimiento::TraspasoEntrada, TipoMovimiento::TraspasoSalida])
        ->get();

    expect($movimientos)->toHaveCount(2);
});

it('v_movimientos_cuenta: el tipo se convierte al enum TipoMovimiento', function () {
    $traspaso = Traspaso::factory()->create(['monto' => '8000.00']);

    $entrada = MovimientoCuenta::where('ref_id', $traspaso->id)
        ->where('cuenta_id', $traspaso->cuenta_destino_id)
        ->first();

    expect($entrada->tipo)->toBe(TipoMovimiento::TraspasoEntrada)
        ->and($entrada->entrada)->toBe('8000.00')
        ->and($entrada->salida)->toBe('0.00');
});

it('v_movimientos_cuenta: un traspaso borrado no aparece en la vista', function () {
    $traspaso = Traspaso::factory()->create();
    $traspaso->delete();

    expect(MovimientoCuenta::where('ref_id', $traspaso->id)->exists())->toBeFalse();
});

it('TDD §8: MovimientoCuenta es de solo lectura', function () {
    Traspaso::factory()->create();
    $movimiento = MovimientoCuenta::first();

    expect(fn () => $movimiento->save())->toThrow(LogicException::class)
        ->and(fn () => $movimiento->delete())->toThrow(LogicException::class);
});

it('RN-21: crear y borrar un traspaso dejan su fila en la bitácora', function () {
    $traspaso = Traspaso::factory()->create();
    $traspaso->delete();

    $acciones = Bitacora::where('tabla', 'traspasos')
        ->where('registro_id', $traspaso->id)
        ->pluck('accion')
        ->map(fn ($accion) => $accion->value)
        ->all();

    expect($acciones)->toEqualCanonicalizing(['crear', 'eliminar']);
});

it('TDD §18: la fábrica ofrece el estado conComision', function () {
    $traspaso = Traspaso::factory()->conComision('1.50')->create();

    expect($traspaso->comision_pct)->toBe('1.50');
});
