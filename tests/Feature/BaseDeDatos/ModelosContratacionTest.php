<?php

use App\Enums\EstatusContrato;
use App\Enums\EstatusFactura;
use App\Enums\MetodoPago;
use App\Enums\TipoAjuste;
use App\Enums\TipoContrato;
use App\Enums\TipoFactura;
use App\Models\Bitacora;
use App\Models\Cobro;
use App\Models\Contrato;
use App\Models\ContratoAjuste;
use App\Models\Cuenta;
use App\Models\Factura;
use App\Models\Proyecto;

it('TDD §8: cada modelo de contratación declara su tabla', function () {
    expect((new Contrato)->getTable())->toBe('contratos')
        ->and((new ContratoAjuste)->getTable())->toBe('contrato_ajustes')
        ->and((new Factura)->getTable())->toBe('facturas')
        ->and((new Cobro)->getTable())->toBe('cobros');
});

it('TDD §8: Contrato tiene su proyecto, su padre, sus adendas, sus ajustes y sus facturas', function () {
    $contrato = Contrato::factory()->create();
    $adenda = Contrato::factory()->adendaDe($contrato)->create();
    $ajuste = ContratoAjuste::factory()->for($contrato)->create();
    $factura = Factura::factory()->for($contrato)->create();

    expect($contrato->proyecto)->toBeInstanceOf(Proyecto::class)
        ->and($contrato->padre)->toBeNull()
        ->and($adenda->padre->is($contrato))->toBeTrue()
        ->and($contrato->adendas->modelKeys())->toEqual([$adenda->id])
        ->and($contrato->ajustes->modelKeys())->toEqual([$ajuste->id])
        ->and($contrato->facturas->modelKeys())->toEqual([$factura->id])
        ->and($ajuste->contrato->is($contrato))->toBeTrue();
});

it('TDD §8: Proyecto tiene sus contratos', function () {
    $proyecto = Proyecto::factory()->create();
    $contrato = Contrato::factory()->for($proyecto)->create();

    expect($proyecto->contratos->modelKeys())->toEqual([$contrato->id]);
});

it('TDD §8: Factura tiene su contrato y sus cobros, y Cobro su factura y su cuenta', function () {
    $cobro = Cobro::factory()->create();

    expect($cobro->factura)->toBeInstanceOf(Factura::class)
        ->and($cobro->cuenta)->toBeInstanceOf(Cuenta::class)
        ->and($cobro->factura->contrato)->toBeInstanceOf(Contrato::class)
        ->and($cobro->factura->cobros->modelKeys())->toEqual([$cobro->id]);
});

it('TDD §8: los valores cerrados y las fechas se leen con su tipo', function () {
    $contrato = Contrato::factory()->create(['fecha' => '2025-02-03'])->fresh();
    $ajuste = ContratoAjuste::factory()->create()->fresh();
    $factura = Factura::factory()->create()->fresh();

    expect($contrato->tipo)->toBe(TipoContrato::Contrato)
        ->and($contrato->estatus)->toBe(EstatusContrato::Vigente)
        ->and($contrato->fecha->toDateString())->toBe('2025-02-03')
        ->and($ajuste->tipo)->toBe(TipoAjuste::NoEjecutado)
        ->and($factura->tipo)->toBe(TipoFactura::Estimacion)
        ->and($factura->estatus)->toBe(EstatusFactura::Emitida)
        ->and($factura->metodo_pago)->toBe(MetodoPago::PUE)
        ->and($factura->fecha_emision->toDateString())->toBe('2025-04-01');
});

it('DEC-03: los importes y porcentajes se leen como texto con dos decimales, nunca como float', function () {
    expect((new Contrato(['importe' => '10000.5']))->importe)->toBe('10000.50')
        ->and((new Contrato(['iva_pct' => '16']))->iva_pct)->toBe('16.00')
        ->and((new ContratoAjuste(['importe' => '250.1']))->importe)->toBe('250.10')
        ->and((new Factura(['importe' => '1000.5']))->importe)->toBe('1000.50')
        ->and((new Factura(['retencion_pct' => '10']))->retencion_pct)->toBe('10.00')
        ->and((new Factura(['iva_pct' => '16']))->iva_pct)->toBe('16.00')
        ->and((new Cobro(['importe' => '500.5']))->importe)->toBe('500.50')
        ->and((new Cobro(['iva' => '80']))->iva)->toBe('80.00');
});

it('TDD §18: las fábricas ofrecen estados con nombre', function () {
    $contrato = Contrato::factory()->conImporte('10000.00')->create();

    expect($contrato->importe)->toBe('10000.00')
        ->and(Contrato::factory()->terminado()->create()->estatus)->toBe(EstatusContrato::Terminado)
        ->and(Contrato::factory()->cancelado()->create()->estatus)->toBe(EstatusContrato::Cancelado)
        ->and(Contrato::factory()->adendaDe($contrato)->create()->tipo)->toBe(TipoContrato::Adenda)
        ->and(Factura::factory()->cancelada()->create()->estatus)->toBe(EstatusFactura::Cancelada)
        ->and(Factura::factory()->ppd()->create()->metodo_pago)->toBe(MetodoPago::PPD)
        ->and(Factura::factory()->pue()->create()->metodo_pago)->toBe(MetodoPago::PUE)
        ->and(Factura::factory()->vencida()->create()->fecha_vencimiento->toDateString())->toBe('2020-01-01')
        ->and(Cobro::factory()->conImporte('500.00', '80.00')->create()->iva)->toBe('80.00')
        ->and(Cobro::factory()->conComplemento('11111111-2222-3333-4444-555555555555')->create()->complemento_uuid)
        ->toBe('11111111-2222-3333-4444-555555555555');
});

it('RN-20: borrar un cobro es un borrado lógico y se puede restaurar', function () {
    $cobro = Cobro::factory()->create();
    $factura = $cobro->factura;

    $cobro->delete();

    expect(Cobro::find($cobro->id))->toBeNull()
        ->and(Cobro::withTrashed()->find($cobro->id)->deleted_at)->not->toBeNull()
        ->and($factura->cobros()->count())->toBe(0)
        ->and($factura->cobros()->withTrashed()->count())->toBe(1);

    $cobro->restore();

    expect($factura->cobros()->count())->toBe(1);
});

it('TDD §8: borrar un ajuste de contrato es físico y queda en la bitácora', function () {
    $ajuste = ContratoAjuste::factory()->create();
    $id = $ajuste->id;

    $ajuste->delete();

    expect(ContratoAjuste::find($id))->toBeNull()
        ->and(
            Bitacora::where('tabla', 'contrato_ajustes')
                ->where('registro_id', $id)
                ->where('accion', 'eliminar')
                ->exists()
        )->toBeTrue();
});

it('RN-21: crear un modelo de contratación deja su fila en la bitácora', function () {
    foreach ([Contrato::class, ContratoAjuste::class, Factura::class, Cobro::class] as $clase) {
        $modelo = $clase::factory()->create();

        expect(
            Bitacora::where('tabla', $modelo->getTable())
                ->where('registro_id', $modelo->id)
                ->where('accion', 'crear')
                ->exists()
        )->toBeTrue("$clase no registró en la bitácora");
    }
});
