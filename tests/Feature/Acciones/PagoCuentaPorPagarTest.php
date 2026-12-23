<?php

use App\Actions\Gastos\CrearGasto;
use App\Actions\Gastos\EditarGasto;
use App\Exceptions\ReglaDeNegocioException;
use App\Models\CuentaPorPagar;
use App\Models\Gasto;
use App\Models\Usuario;

// ── RN-16: vincular un gasto a una CxP registra el pago ──────────────────────

it('RN-16: CrearGasto con cuenta_por_pagar_id vincula el pago a la CxP', function () {
    $usuario = Usuario::factory()->create();
    $cxp = CuentaPorPagar::factory()->create();

    $gasto = (new CrearGasto)->handle($usuario, datosDeGasto(['cuenta_por_pagar_id' => $cxp->id]));

    expect($gasto->cuenta_por_pagar_id)->toBe($cxp->id)
        ->and(Gasto::where('cuenta_por_pagar_id', $cxp->id)->exists())->toBeTrue();
});

it('RN-16: CrearGasto rechaza cuenta_por_pagar inexistente', function () {
    expect(fn () => (new CrearGasto)->handle(
        Usuario::factory()->create(),
        datosDeGasto(['cuenta_por_pagar_id' => 99999])
    ))->toThrow(ReglaDeNegocioException::class, 'vigente');
});

it('RN-16: CrearGasto rechaza cuenta_por_pagar cancelada', function () {
    $cxp = CuentaPorPagar::factory()->cancelada()->create();

    expect(fn () => (new CrearGasto)->handle(
        Usuario::factory()->create(),
        datosDeGasto(['cuenta_por_pagar_id' => $cxp->id])
    ))->toThrow(ReglaDeNegocioException::class, 'vigente');
});

it('RN-16: EditarGasto rechaza vincular a cuenta_por_pagar cancelada', function () {
    $usuario = Usuario::factory()->create();
    $gasto = Gasto::factory()->create();
    $cxp = CuentaPorPagar::factory()->cancelada()->create();

    expect(fn () => (new EditarGasto)->handle(
        $usuario,
        $gasto,
        (string) $gasto->updated_at,
        datosDeGasto(['cuenta_por_pagar_id' => $cxp->id, 'categoria_id' => $gasto->categoria_id, 'cuenta_id' => $gasto->cuenta_id])
    ))->toThrow(ReglaDeNegocioException::class, 'vigente');
});

it('RN-16: EditarGasto acepta desvincular (cuenta_por_pagar_id = null)', function () {
    $usuario = Usuario::factory()->create();
    $cxp = CuentaPorPagar::factory()->create();
    $gasto = Gasto::factory()->create(['cuenta_por_pagar_id' => $cxp->id]);

    $editado = (new EditarGasto)->handle(
        $usuario,
        $gasto,
        (string) $gasto->updated_at,
        datosDeGasto(['cuenta_por_pagar_id' => null, 'categoria_id' => $gasto->categoria_id, 'cuenta_id' => $gasto->cuenta_id])
    );

    expect($editado->cuenta_por_pagar_id)->toBeNull();
});
