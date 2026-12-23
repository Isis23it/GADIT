<?php

use App\Actions\Cxp\BorrarCuentaPorPagar;
use App\Actions\Cxp\CancelarCuentaPorPagar;
use App\Actions\Cxp\CrearCuentaPorPagar;
use App\Actions\Cxp\EditarCuentaPorPagar;
use App\Enums\AccionBitacora;
use App\Enums\EstatusCuentaPorPagar;
use App\Exceptions\ReglaDeNegocioException;
use App\Models\Bitacora;
use App\Models\CuentaPorPagar;
use App\Models\Gasto;
use App\Models\Proveedor;

// ── RN-21: las acciones Crear* dejan su fila en la bitácora ──────────────────

it('RN-21: CrearCuentaPorPagar deja su fila en la bitácora', function () {
    $cxp = (new CrearCuentaPorPagar)->handle(datosDeCxp());

    expect(Bitacora::where('tabla', 'cuentas_por_pagar')
        ->where('registro_id', $cxp->id)
        ->where('accion', AccionBitacora::Crear)->exists())->toBeTrue();
});

// ── DEC-12: bloqueo optimista ─────────────────────────────────────────────────

it('DEC-12: EditarCuentaPorPagar actualiza con updated_at vigente', function () {
    $cxp = CuentaPorPagar::factory()->create(['concepto' => 'Original']);

    $editada = (new EditarCuentaPorPagar)->handle($cxp, (string) $cxp->updated_at, ['concepto' => 'Actualizado']);

    expect($editada->concepto)->toBe('Actualizado');
});

it('DEC-12: EditarCuentaPorPagar rechaza updated_at obsoleto', function () {
    $cxp = CuentaPorPagar::factory()->create();

    expect(fn () => (new EditarCuentaPorPagar)->handle($cxp, '2000-01-01 00:00:00', ['concepto' => 'x']))
        ->toThrow(ReglaDeNegocioException::class);
});

it('DEC-12: CancelarCuentaPorPagar rechaza updated_at obsoleto', function () {
    $cxp = CuentaPorPagar::factory()->create();

    expect(fn () => (new CancelarCuentaPorPagar)->handle($cxp, '2000-01-01 00:00:00', 'Motivo'))
        ->toThrow(ReglaDeNegocioException::class);
});

// ── Crear: proveedor activo e importe > 0 ─────────────────────────────────────

it('CrearCuentaPorPagar rechaza proveedor inactivo', function () {
    $proveedor = Proveedor::factory()->create(['activo' => false]);

    expect(fn () => (new CrearCuentaPorPagar)->handle(datosDeCxp(['proveedor_id' => $proveedor->id])))
        ->toThrow(ReglaDeNegocioException::class, 'activo');
});

it('CrearCuentaPorPagar rechaza proveedor inexistente', function () {
    expect(fn () => (new CrearCuentaPorPagar)->handle(datosDeCxp(['proveedor_id' => 99999])))
        ->toThrow(ReglaDeNegocioException::class, 'activo');
});

it('CrearCuentaPorPagar siempre crea con estatus vigente', function () {
    $cxp = (new CrearCuentaPorPagar)->handle(datosDeCxp(['estatus' => EstatusCuentaPorPagar::Cancelada]));

    expect($cxp->estatus)->toBe(EstatusCuentaPorPagar::Vigente);
});

it('CrearCuentaPorPagar rechaza importe cero o negativo', function () {
    expect(fn () => (new CrearCuentaPorPagar)->handle(datosDeCxp(['importe' => '0.00'])))
        ->toThrow(ReglaDeNegocioException::class, 'importe');

    expect(fn () => (new CrearCuentaPorPagar)->handle(datosDeCxp(['importe' => '-500.00'])))
        ->toThrow(ReglaDeNegocioException::class, 'importe');
});

// ── Editar: protecciones ──────────────────────────────────────────────────────

it('EditarCuentaPorPagar rechaza editar una cuenta cancelada', function () {
    $cxp = CuentaPorPagar::factory()->cancelada()->create();

    expect(fn () => (new EditarCuentaPorPagar)->handle($cxp, (string) $cxp->updated_at, ['concepto' => 'x']))
        ->toThrow(ReglaDeNegocioException::class, 'cancelada');
});

it('EditarCuentaPorPagar ignora cambios al proveedor', function () {
    $cxp = CuentaPorPagar::factory()->create();
    $proveedorOriginal = $cxp->proveedor_id;
    $otroProveedor = Proveedor::factory()->create();

    (new EditarCuentaPorPagar)->handle($cxp, (string) $cxp->updated_at, [
        'proveedor_id' => $otroProveedor->id,
        'concepto' => 'Editado',
    ]);

    expect($cxp->fresh()->proveedor_id)->toBe($proveedorOriginal);
});

// ── Cancelar ──────────────────────────────────────────────────────────────────

it('CancelarCuentaPorPagar cambia estatus a cancelada', function () {
    $cxp = CuentaPorPagar::factory()->create();

    (new CancelarCuentaPorPagar)->handle($cxp, (string) $cxp->updated_at, 'Duplicada');

    expect($cxp->fresh()->estatus)->toBe(EstatusCuentaPorPagar::Cancelada);
});

it('CancelarCuentaPorPagar exige motivo no vacío', function () {
    $cxp = CuentaPorPagar::factory()->create();

    expect(fn () => (new CancelarCuentaPorPagar)->handle($cxp, (string) $cxp->updated_at, '   '))
        ->toThrow(ReglaDeNegocioException::class, 'motivo');
});

it('CancelarCuentaPorPagar guarda el motivo en la bitácora', function () {
    $cxp = CuentaPorPagar::factory()->create();

    (new CancelarCuentaPorPagar)->handle($cxp, (string) $cxp->updated_at, 'Pago directo al proveedor');

    $fila = Bitacora::where('tabla', 'cuentas_por_pagar')
        ->where('registro_id', $cxp->id)
        ->where('accion', AccionBitacora::Editar)
        ->firstOrFail();

    expect($fila->despues['motivo'])->toBe('Pago directo al proveedor');
});

it('CancelarCuentaPorPagar rechaza cuenta ya cancelada', function () {
    $cxp = CuentaPorPagar::factory()->cancelada()->create();

    expect(fn () => (new CancelarCuentaPorPagar)->handle($cxp, (string) $cxp->updated_at, 'Motivo'))
        ->toThrow(ReglaDeNegocioException::class, 'cancelada');
});

it('CancelarCuentaPorPagar rechaza cuenta con pagos activos', function () {
    $cxp = CuentaPorPagar::factory()->create();
    Gasto::factory()->create(['cuenta_por_pagar_id' => $cxp->id]);

    expect(fn () => (new CancelarCuentaPorPagar)->handle($cxp, (string) $cxp->updated_at, 'Motivo'))
        ->toThrow(ReglaDeNegocioException::class, 'pagos');
});

// ── Borrar ────────────────────────────────────────────────────────────────────

it('BorrarCuentaPorPagar hace borrado lógico', function () {
    $cxp = CuentaPorPagar::factory()->create();
    $id = $cxp->id;

    (new BorrarCuentaPorPagar)->handle($cxp);

    expect(CuentaPorPagar::find($id))->toBeNull()
        ->and(CuentaPorPagar::withTrashed()->find($id))->not->toBeNull();
});

it('BorrarCuentaPorPagar deja bitácora Eliminar', function () {
    $cxp = CuentaPorPagar::factory()->create();
    $id = $cxp->id;

    (new BorrarCuentaPorPagar)->handle($cxp);

    expect(Bitacora::where('tabla', 'cuentas_por_pagar')
        ->where('registro_id', $id)
        ->where('accion', AccionBitacora::Eliminar)->exists())->toBeTrue();
});

it('BorrarCuentaPorPagar rechaza cuenta con pagos activos', function () {
    $cxp = CuentaPorPagar::factory()->create();
    Gasto::factory()->create(['cuenta_por_pagar_id' => $cxp->id]);

    expect(fn () => (new BorrarCuentaPorPagar)->handle($cxp))
        ->toThrow(ReglaDeNegocioException::class, 'pagos');
});
