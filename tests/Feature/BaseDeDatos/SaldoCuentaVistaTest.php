<?php

use App\Enums\TipoCuenta;
use App\Models\Cobro;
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

it('TDD B5: saldo con cobro, gasto y gasto del mismo día del corte (sin traspasos, Hito 2)', function () {
    // TDD Apéndice B, ejemplo B5. El traspaso saliente (10,000.00 el 04/04) se agrega en Hito 2.
    $cuenta = Cuenta::factory()->conSaldoInicial('100000.00', '2025-03-31')->create();

    Gasto::factory()->create(['cuenta_id' => $cuenta->id, 'fecha' => '2025-03-31', 'importe_con_iva' => '5000.00']);
    Cobro::factory()->conImporte('20000.00', '3200.00')->create(['cuenta_id' => $cuenta->id, 'fecha' => '2025-04-02']);
    Gasto::factory()->create(['cuenta_id' => $cuenta->id, 'fecha' => '2025-04-03', 'importe_con_iva' => '8000.50']);

    $saldo = SaldoCuenta::findOrFail($cuenta->id);

    // Sin traspaso: entradas 23,200.00; salidas 8,000.50; saldo = 100,000 + 23,200 − 8,000.50 = 115,199.50
    expect((float) $saldo->saldo)->toEqualWithDelta(115199.50, 0.005)
        ->and((float) $saldo->entradas)->toEqualWithDelta(23200.00, 0.005)
        ->and((float) $saldo->salidas)->toEqualWithDelta(8000.50, 0.005);
});

it('TDD §8: el modelo de la vista es de solo lectura', function () {
    $cuenta = Cuenta::factory()->create();
    $saldo = SaldoCuenta::findOrFail($cuenta->id);

    expect(fn () => $saldo->save())->toThrow(LogicException::class)
        ->and(fn () => $saldo->delete())->toThrow(LogicException::class)
        ->and(fn () => (new SaldoCuenta)->save())->toThrow(LogicException::class);
});
