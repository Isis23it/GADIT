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
        'uuid' => 'a1b2c3d4-0000-4000-8000-000000000001',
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

// ── DEC-12: bloqueo optimista ─────────────────────────────────────────────────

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

it('DEC-12: CancelarFactura rechaza updated_at obsoleto', function () {
    $factura = Factura::factory()->create();

    expect(fn () => (new CancelarFactura)->handle($factura, '2000-01-01 00:00:00', 'Motivo'))
        ->toThrow(ReglaDeNegocioException::class);
});

it('DEC-12: ReactivarFactura rechaza updated_at obsoleto', function () {
    $factura = Factura::factory()->cancelada()->create();

    expect(fn () => (new ReactivarFactura)->handle($factura, '2000-01-01 00:00:00'))
        ->toThrow(ReglaDeNegocioException::class);
});

// ── RF-42: restricciones al editar con cobros activos ─────────────────────────

it('RF-42: EditarFactura con cobros activos no puede cambiar contrato, importe ni porcentajes', function () {
    $factura = Factura::factory()->create();
    Cobro::factory()->create(['factura_id' => $factura->id]);
    $otroContrato = Contrato::factory()->create();

    expect(fn () => (new EditarFactura)->handle($factura, (string) $factura->updated_at, ['importe' => '2000.00']))
        ->toThrow(ReglaDeNegocioException::class);
    expect(fn () => (new EditarFactura)->handle($factura, (string) $factura->updated_at, ['retencion_pct' => '10.00']))
        ->toThrow(ReglaDeNegocioException::class);
    expect(fn () => (new EditarFactura)->handle($factura, (string) $factura->updated_at, ['iva_pct' => '8.00']))
        ->toThrow(ReglaDeNegocioException::class);
    expect(fn () => (new EditarFactura)->handle($factura, (string) $factura->updated_at, ['contrato_id' => $otroContrato->id]))
        ->toThrow(ReglaDeNegocioException::class);
});

it('RF-42: EditarFactura con cobros activos puede cambiar concepto y otros campos no protegidos', function () {
    $factura = Factura::factory()->create(['concepto' => 'Original']);
    Cobro::factory()->create(['factura_id' => $factura->id]);

    $editada = (new EditarFactura)->handle($factura, (string) $factura->updated_at, ['concepto' => 'Actualizado']);

    expect($editada->concepto)->toBe('Actualizado');
});

// ── RN-20 / RF-42 / RF-06: CancelarFactura ───────────────────────────────────

it('RN-20: CancelarFactura cambia estatus a Cancelada', function () {
    $factura = Factura::factory()->create();

    $cancelada = (new CancelarFactura)->handle($factura, (string) $factura->updated_at, 'No se necesita');

    expect($cancelada->estatus)->toBe(EstatusFactura::Cancelada);
});

it('RN-20: CancelarFactura lanza excepción si tiene cobros activos', function () {
    $factura = Factura::factory()->create();
    Cobro::factory()->create(['factura_id' => $factura->id]);

    expect(fn () => (new CancelarFactura)->handle($factura, (string) $factura->updated_at, 'Motivo'))
        ->toThrow(ReglaDeNegocioException::class);
});

it('RN-20: CancelarFactura permite cancelar si el cobro está borrado', function () {
    $factura = Factura::factory()->create();
    Cobro::factory()->create(['factura_id' => $factura->id])->delete();

    $cancelada = (new CancelarFactura)->handle($factura, (string) $factura->updated_at, 'Sin cobros activos');

    expect($cancelada->estatus)->toBe(EstatusFactura::Cancelada);
});

it('RF-42: CancelarFactura exige motivo no vacío', function () {
    $factura = Factura::factory()->create();

    expect(fn () => (new CancelarFactura)->handle($factura, (string) $factura->updated_at, ''))
        ->toThrow(ReglaDeNegocioException::class, 'motivo');
    expect(fn () => (new CancelarFactura)->handle($factura, (string) $factura->updated_at, '   '))
        ->toThrow(ReglaDeNegocioException::class, 'motivo');
});

// ── RN-20: ReactivarFactura ───────────────────────────────────────────────────

it('RN-20: ReactivarFactura cambia estatus a Emitida', function () {
    $factura = Factura::factory()->cancelada()->create();

    $reactivada = (new ReactivarFactura)->handle($factura, (string) $factura->updated_at);

    expect($reactivada->estatus)->toBe(EstatusFactura::Emitida);
});

it('RN-20: ReactivarFactura no reactiva si el contrato está cancelado', function () {
    $contrato = Contrato::factory()->cancelado()->create();
    $factura = Factura::factory()->cancelada()->create(['contrato_id' => $contrato->id]);

    expect(fn () => (new ReactivarFactura)->handle($factura, (string) $factura->updated_at))
        ->toThrow(ReglaDeNegocioException::class);
});

// ── RN-21: bitácora en editar, cancelar y reactivar ──────────────────────────

it('RN-21: EditarFactura deja su fila en la bitácora', function () {
    $factura = Factura::factory()->create(['concepto' => 'Original']);

    (new EditarFactura)->handle($factura, (string) $factura->updated_at, ['concepto' => 'Actualizado']);

    expect(Bitacora::where('tabla', 'facturas')->where('registro_id', $factura->id)
        ->where('accion', AccionBitacora::Editar)->exists())->toBeTrue();
});

it('RF-06: CancelarFactura guarda el motivo en la bitácora', function () {
    $factura = Factura::factory()->create();

    (new CancelarFactura)->handle($factura, (string) $factura->updated_at, 'Duplicada por error');

    expect(Bitacora::where('tabla', 'facturas')->where('registro_id', $factura->id)
        ->where('accion', AccionBitacora::Editar)
        ->where('despues->motivo', 'Duplicada por error')
        ->exists())->toBeTrue();
});

it('RN-21: ReactivarFactura deja su fila en la bitácora', function () {
    $factura = Factura::factory()->cancelada()->create();

    (new ReactivarFactura)->handle($factura, (string) $factura->updated_at);

    expect(Bitacora::where('tabla', 'facturas')->where('registro_id', $factura->id)
        ->where('accion', AccionBitacora::Editar)->exists())->toBeTrue();
});
