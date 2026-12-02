<?php

use App\Enums\TipoCuenta;
use App\Models\Cuenta;
use App\Models\Gasto;
use App\Models\Vistas\SaldoCuenta;

it('RN-14: el saldo parte del saldo contado y solo suma movimientos posteriores a la fecha', function () {
    $cuenta = Cuenta::factory()->conSaldoInicial('100000.00', '2025-03-31')->create();

    // El del mismo día del saldo contado ya está incluido en él: no suma.
    Gasto::factory()->create(['cuenta_id' => $cuenta->id, 'fecha' => '2025-03-31', 'importe_con_iva' => '700.00']);
    Gasto::factory()->create(['cuenta_id' => $cuenta->id, 'fecha' => '2025-04-10', 'importe_con_iva' => '1500.00']);

    $saldo = SaldoCuenta::findOrFail($cuenta->id);

    expect($saldo->saldo)->toBe('98500.00')
        ->and($saldo->entradas)->toBe('0.00')
        ->and($saldo->salidas)->toBe('1500.00')
        ->and($saldo->saldo_inicial)->toBe('100000.00')
        ->and($saldo->tipo)->toBe(TipoCuenta::Caja);
});

it('RN-14: sin fecha de saldo inicial suman todos los movimientos', function () {
    $cuenta = Cuenta::factory()->create();

    Gasto::factory()->create(['cuenta_id' => $cuenta->id, 'fecha' => '2024-01-15', 'importe_con_iva' => '100.00']);

    expect(SaldoCuenta::findOrFail($cuenta->id)->saldo)->toBe('-100.00');
});

it('TDD §8: el modelo de la vista es de solo lectura', function () {
    $cuenta = Cuenta::factory()->create();
    $saldo = SaldoCuenta::findOrFail($cuenta->id);

    expect(fn () => $saldo->save())->toThrow(LogicException::class)
        ->and(fn () => $saldo->delete())->toThrow(LogicException::class)
        ->and(fn () => (new SaldoCuenta)->save())->toThrow(LogicException::class);
});
