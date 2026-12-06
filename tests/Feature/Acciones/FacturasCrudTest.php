<?php

use App\Actions\Facturas\CancelarFactura;
use App\Actions\Facturas\CrearFactura;
use App\Actions\Facturas\EditarFactura;
use App\Actions\Facturas\ReactivarFactura;
use App\Enums\AccionBitacora;
use App\Enums\EstatusFactura;
use App\Exceptions\ReglaDeNegocioException;
use App\Models\Bitacora;
use App\Models\Cobro;
use App\Models\Contrato;
use App\Models\Factura;

// ── RN-21: las acciones Crear* dejan su fila en la bitácora ──────────────────

it('RN-21: CrearFactura deja su fila en la bitácora', function () {
    $contrato = Contrato::factory()->create();
    $factura = (new CrearFactura)->handle([
        'contrato_id' => $contrato->id,
        'folio' => 'A000001',
        'metodo_pago' => 'PUE',
        'forma_pago' => '03',
        'tipo' => 'estimacion',
        'concepto' => 'Estimación prueba',
        'fecha_emision' => '2025-04-01',
        'importe' => '1000.00',
        'retencion_pct' => '0.00',
        'iva_pct' => '16.00',
        'estatus' => EstatusFactura::Emitida,
    ]);

    expect(Bitacora::where('tabla', 'facturas')->where('registro_id', $factura->id)
        ->where('accion', AccionBitacora::Crear)->exists())->toBeTrue();
});

// ── DEC-12: EditarFactura actualiza con updated_at vigente ───────────────────

it('DEC-12: EditarFactura actualiza con updated_at vigente', function () {
    $factura = Factura::factory()->create(['concepto' => 'Original']);

    $editada = (new EditarFactura)->handle($factura, (string) $factura->updated_at, ['concepto' => 'Actualizado']);

    expect($editada->concepto)->toBe('Actualizado');
});

it('DEC-12: EditarFactura rechaza updated_at obsoleto', function () {
    $factura = Factura::factory()->create();

    expect(fn () => (new EditarFactura)->handle($factura, '2000-01-01 00:00:00', ['concepto' => 'x']))
        ->toThrow(ReglaDeNegocioException::class);
});

// ── CancelarFactura ───────────────────────────────────────────────────────────

it('CancelarFactura cambia estatus a Cancelada', function () {
    $factura = Factura::factory()->create();

    $cancelada = (new CancelarFactura)->handle($factura, (string) $factura->updated_at);

    expect($cancelada->estatus)->toBe(EstatusFactura::Cancelada);
});

it('RN-20: CancelarFactura lanza excepción si tiene cobros activos', function () {
    $factura = Factura::factory()->create();
    Cobro::factory()->create(['factura_id' => $factura->id]);

    expect(fn () => (new CancelarFactura)->handle($factura, (string) $factura->updated_at))
        ->toThrow(ReglaDeNegocioException::class);
});

it('CancelarFactura rechaza updated_at obsoleto', function () {
    $factura = Factura::factory()->create();

    expect(fn () => (new CancelarFactura)->handle($factura, '2000-01-01 00:00:00'))
        ->toThrow(ReglaDeNegocioException::class);
});

// ── ReactivarFactura ──────────────────────────────────────────────────────────

it('ReactivarFactura cambia estatus a Emitida', function () {
    $factura = Factura::factory()->cancelada()->create();

    $reactivada = (new ReactivarFactura)->handle($factura, (string) $factura->updated_at);

    expect($reactivada->estatus)->toBe(EstatusFactura::Emitida);
});

it('ReactivarFactura rechaza updated_at obsoleto', function () {
    $factura = Factura::factory()->cancelada()->create();

    expect(fn () => (new ReactivarFactura)->handle($factura, '2000-01-01 00:00:00'))
        ->toThrow(ReglaDeNegocioException::class);
});
