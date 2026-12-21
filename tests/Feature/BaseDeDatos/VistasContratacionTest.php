<?php

use App\Enums\SituacionFactura;
use App\Models\Cobro;
use App\Models\Contrato;
use App\Models\ContratoAjuste;
use App\Models\Factura;
use App\Models\Vistas\ComplementoPendiente;
use App\Models\Vistas\ContratoResumen;
use App\Models\Vistas\FacturaResumen;

it('RN-02: la vista calcula retención, subtotal, IVA y total de la factura', function () {
    $factura = Factura::factory()->conImporte('1000.00')->conRetencion('10.00')->create();

    $fila = FacturaResumen::findOrFail($factura->id);

    expect($fila->importe)->toBe('1000.00')
        ->and($fila->retencion)->toBe('100.00')
        ->and($fila->subtotal)->toBe('900.00')
        ->and($fila->iva)->toBe('144.00')
        ->and($fila->total)->toBe('1044.00')
        ->and($fila->cobrado_total)->toBe('0.00')
        ->and($fila->saldo)->toBe('1044.00');
});

it('RN-02 B1: factura A5001 (5,029,866.82 sin retención, IVA 16 %)', function () {
    $factura = Factura::factory()->conImporte('5029866.82')->create();

    $fila = FacturaResumen::findOrFail($factura->id);

    expect($fila->retencion)->toBe('0.00')
        ->and($fila->subtotal)->toBe('5029866.82')
        ->and($fila->iva)->toBe('804778.69')
        ->and($fila->total)->toBe('5834645.51');
});

it('RN-02 B2: retención del 5 % — el IVA se calcula sobre el subtotal', function () {
    $factura = Factura::factory()->conImporte('100000.00')->conRetencion('5.00')->create();

    $fila = FacturaResumen::findOrFail($factura->id);

    expect($fila->retencion)->toBe('5000.00')
        ->and($fila->subtotal)->toBe('95000.00')
        ->and($fila->iva)->toBe('15200.00')
        ->and($fila->total)->toBe('110200.00');
});

it('RN-02: retención del 100 % deja subtotal, IVA y total en cero', function () {
    $factura = Factura::factory()->conImporte('1000.00')->conRetencion('100.00')->create();

    $fila = FacturaResumen::findOrFail($factura->id);

    expect($fila->retencion)->toBe('1000.00')
        ->and($fila->subtotal)->toBe('0.00')
        ->and($fila->iva)->toBe('0.00')
        ->and($fila->total)->toBe('0.00');
});

it('RN-02: IVA del 0 % deja el total igual al subtotal', function () {
    $factura = Factura::factory()->conImporte('1000.00')->create(['iva_pct' => '0.00']);

    $fila = FacturaResumen::findOrFail($factura->id);

    expect($fila->retencion)->toBe('0.00')
        ->and($fila->subtotal)->toBe('1000.00')
        ->and($fila->iva)->toBe('0.00')
        ->and($fila->total)->toBe('1000.00');
});

it('RN-07: la vista da las cinco situaciones de la factura', function () {
    $porCobrar = Factura::factory()->create();
    $vencida = Factura::factory()->vencida()->create();
    $cancelada = Factura::factory()->cancelada()->create();

    // Total de cada una: 1,000.00 + 160.00 de IVA = 1,160.00
    $parcial = Factura::factory()->create();
    Cobro::factory()->for($parcial)->conImporte('500.00', '80.00')->create();

    $cobrada = Factura::factory()->create();
    Cobro::factory()->for($cobrada)->conImporte('1000.00', '160.00')->create();

    $situacion = fn (Factura $factura) => FacturaResumen::findOrFail($factura->id)->situacion;

    expect($situacion($porCobrar))->toBe(SituacionFactura::PorCobrar)
        ->and($situacion($vencida))->toBe(SituacionFactura::Vencida)
        ->and($situacion($cancelada))->toBe(SituacionFactura::Cancelada)
        ->and($situacion($parcial))->toBe(SituacionFactura::Parcial)
        ->and($situacion($cobrada))->toBe(SituacionFactura::Cobrada)
        ->and(FacturaResumen::findOrFail($parcial->id)->saldo)->toBe('580.00')
        ->and(FacturaResumen::findOrFail($cobrada->id)->saldo)->toBe('0.00');
});

it('RN-20: un cobro borrado deja de contar en el saldo de la factura', function () {
    $factura = Factura::factory()->create();
    $cobro = Cobro::factory()->for($factura)->conImporte('500.00', '80.00')->create();

    expect(FacturaResumen::findOrFail($factura->id)->saldo)->toBe('580.00');

    $cobro->delete();

    expect(FacturaResumen::findOrFail($factura->id)->saldo)->toBe('1160.00');
});

it('RN-08: el resumen del contrato da sus cuatro cifras y una factura cancelada no cuenta', function () {
    $contrato = Contrato::factory()->conImporte('10000.00')->create();
    ContratoAjuste::factory()->for($contrato)->create(['importe' => '1000.00']);
    $factura = Factura::factory()->for($contrato)->conImporte('2000.00')->create();
    Cobro::factory()->for($factura)->conImporte('500.00', '80.00')->create();
    Factura::factory()->for($contrato)->cancelada()->conImporte('3000.00')->create();

    $fila = ContratoResumen::findOrFail($contrato->id);

    expect($fila->contratado)->toBe('10000.00')
        ->and($fila->ajustes)->toBe('1000.00')
        ->and($fila->neto)->toBe('9000.00')
        ->and($fila->facturado)->toBe('2000.00')
        ->and($fila->por_facturar)->toBe('7000.00')
        ->and($fila->cobrado)->toBe('500.00')
        ->and($fila->por_cobrar)->toBe('1500.00');
});

it('RN-08: un contrato sin ajustes ni facturas tiene todo por facturar', function () {
    $contrato = Contrato::factory()->conImporte('10000.00')->create();

    $fila = ContratoResumen::findOrFail($contrato->id);

    expect($fila->ajustes)->toBe('0.00')
        ->and($fila->facturado)->toBe('0.00')
        ->and($fila->por_facturar)->toBe('10000.00')
        ->and($fila->por_cobrar)->toBe('0.00');
});

it('RN-04: un cobro de factura PPD sin complemento aparece como pendiente', function () {
    $ppd = Factura::factory()->ppd()->create();
    $pendiente = Cobro::factory()->for($ppd)->conImporte('500.00', '80.00')->create();

    // Los que no deben salir: con complemento, borrado y de una factura PUE.
    Cobro::factory()->for($ppd)->conComplemento('11111111-2222-3333-4444-555555555555')->create();
    Cobro::factory()->for($ppd)->create()->delete();
    Cobro::factory()->for(Factura::factory()->pue())->create();

    $filas = ComplementoPendiente::all();

    expect($filas)->toHaveCount(1)
        ->and($filas->first()->cobro_id)->toEqual($pendiente->id)
        ->and($filas->first()->folio)->toBe($ppd->folio)
        ->and($filas->first()->monto)->toBe('580.00');
});

it('TDD §8: los modelos de las vistas de contratación son de solo lectura', function (string $clase) {
    expect(fn () => (new $clase)->save())->toThrow(LogicException::class)
        ->and(fn () => (new $clase)->delete())->toThrow(LogicException::class);
})->with([
    ContratoResumen::class,
    FacturaResumen::class,
    ComplementoPendiente::class,
]);
