<?php

use App\Actions\Traspasos\CrearTraspaso;
use App\Actions\Traspasos\EditarTraspaso;
use App\Actions\Traspasos\EliminarTraspaso;
use App\Enums\AccionBitacora;
use App\Exceptions\ReglaDeNegocioException;
use App\Models\Bitacora;
use App\Models\Cuenta;
use App\Models\Gasto;
use App\Models\Traspaso;

// ── RN-21: las acciones Crear* dejan su fila en la bitácora ──────────────────

it('RN-21: CrearTraspaso deja su fila en la bitácora', function () {
    $traspaso = (new CrearTraspaso)->handle(datosDeTraspaso());

    expect(Bitacora::where('tabla', 'traspasos')->where('registro_id', $traspaso->id)
        ->where('accion', AccionBitacora::Crear)->exists())->toBeTrue();
});

// ── DEC-12: bloqueo optimista ─────────────────────────────────────────────────

it('DEC-12: EditarTraspaso actualiza con updated_at vigente', function () {
    $traspaso = Traspaso::factory()->create(['concepto' => 'Original']);

    $editado = (new EditarTraspaso)->handle($traspaso, (string) $traspaso->updated_at, ['concepto' => 'Actualizado']);

    expect($editado->concepto)->toBe('Actualizado');
});

it('DEC-12: EditarTraspaso rechaza updated_at obsoleto', function () {
    $traspaso = Traspaso::factory()->create();

    expect(fn () => (new EditarTraspaso)->handle($traspaso, '2000-01-01 00:00:00', ['concepto' => 'x']))
        ->toThrow(ReglaDeNegocioException::class);
});

// ── Crear: validaciones de dominio ────────────────────────────────────────────

it('CrearTraspaso rechaza cuenta inactiva', function () {
    $inactiva = Cuenta::factory()->inactiva()->create();

    expect(fn () => (new CrearTraspaso)->handle(datosDeTraspaso(['cuenta_origen_id' => $inactiva->id])))
        ->toThrow(ReglaDeNegocioException::class, 'activas');

    expect(fn () => (new CrearTraspaso)->handle(datosDeTraspaso(['cuenta_destino_id' => $inactiva->id])))
        ->toThrow(ReglaDeNegocioException::class, 'activas');
});

it('CrearTraspaso rechaza comisión fuera del rango 0-100', function () {
    expect(fn () => (new CrearTraspaso)->handle(datosDeTraspaso(['comision_pct' => '100.01'])))
        ->toThrow(ReglaDeNegocioException::class, 'comisión');

    expect(fn () => (new CrearTraspaso)->handle(datosDeTraspaso(['comision_pct' => '-0.01'])))
        ->toThrow(ReglaDeNegocioException::class, 'comisión');
});

it('CrearTraspaso sin comisión no crea gasto', function () {
    $traspaso = (new CrearTraspaso)->handle(datosDeTraspaso());

    expect(Gasto::where('traspaso_id', $traspaso->id)->exists())->toBeFalse();
});

// ── RN-15: gasto de comisión en la misma transacción ─────────────────────────

it('RN-15: CrearTraspaso con comisión crea un gasto vinculado', function () {
    categoriaComision();

    $traspaso = (new CrearTraspaso)->handle(datosDeTraspaso(['comision_pct' => '2.50']));

    expect(Gasto::where('traspaso_id', $traspaso->id)->count())->toBe(1);
});

it('RN-15: la comisión se calcula como ROUND(monto × pct / 100, 2)', function () {
    categoriaComision();

    $traspaso = (new CrearTraspaso)->handle(datosDeTraspaso(['monto' => '100000.00', 'comision_pct' => '2.50']));

    expect(Gasto::where('traspaso_id', $traspaso->id)->value('importe_con_iva'))->toBe('2500.00');
});

it('RN-15: el gasto se registra en la cuenta destino si es intermediario', function () {
    categoriaComision();
    $origen = Cuenta::factory()->banco()->create();
    $destino = Cuenta::factory()->intermediario()->create();

    $traspaso = (new CrearTraspaso)->handle([
        'fecha' => '2026-01-15',
        'cuenta_origen_id' => $origen->id,
        'cuenta_destino_id' => $destino->id,
        'monto' => '10000.00',
        'comision_pct' => '2.50',
    ]);

    $gasto = Gasto::where('traspaso_id', $traspaso->id)->firstOrFail();
    expect($gasto->cuenta_id)->toBe($destino->id);
});

it('RN-15: el gasto se registra en la cuenta origen si destino no es intermediario', function () {
    categoriaComision();
    $origen = Cuenta::factory()->banco()->create();
    $destino = Cuenta::factory()->banco()->create();

    $traspaso = (new CrearTraspaso)->handle([
        'fecha' => '2026-01-15',
        'cuenta_origen_id' => $origen->id,
        'cuenta_destino_id' => $destino->id,
        'monto' => '10000.00',
        'comision_pct' => '2.50',
    ]);

    $gasto = Gasto::where('traspaso_id', $traspaso->id)->firstOrFail();
    expect($gasto->cuenta_id)->toBe($origen->id);
});

it('RN-15: EditarTraspaso actualiza importe y cuenta del gasto de comisión', function () {
    categoriaComision();
    $traspaso = (new CrearTraspaso)->handle(datosDeTraspaso(['comision_pct' => '1.00']));
    $gasto = Gasto::where('traspaso_id', $traspaso->id)->firstOrFail();

    (new EditarTraspaso)->handle($traspaso, (string) $traspaso->updated_at, [
        'monto' => '20000.00',
        'comision_pct' => '2.00',
    ]);

    // 20000 × 2 / 100 = 400.00
    expect($gasto->fresh()->importe_con_iva)->toBe('400.00');
});

it('RN-15: EditarTraspaso elimina el gasto cuando se quita la comisión', function () {
    categoriaComision();
    $traspaso = (new CrearTraspaso)->handle(datosDeTraspaso(['comision_pct' => '2.50']));
    $gastoId = Gasto::where('traspaso_id', $traspaso->id)->value('id');

    (new EditarTraspaso)->handle($traspaso, (string) $traspaso->updated_at, ['comision_pct' => null]);

    expect(Gasto::find($gastoId))->toBeNull();
});

it('RN-15: EditarTraspaso crea el gasto cuando se añade comisión a un traspaso sin ella', function () {
    categoriaComision();
    $traspaso = (new CrearTraspaso)->handle(datosDeTraspaso());

    (new EditarTraspaso)->handle($traspaso, (string) $traspaso->updated_at, ['comision_pct' => '1.50']);

    expect(Gasto::where('traspaso_id', $traspaso->id)->count())->toBe(1);
});

// ── EliminarTraspaso ──────────────────────────────────────────────────────────

it('EliminarTraspaso hace borrado lógico del traspaso', function () {
    $traspaso = Traspaso::factory()->create();
    $id = $traspaso->id;

    (new EliminarTraspaso)->handle($traspaso);

    expect(Traspaso::find($id))->toBeNull()
        ->and(Traspaso::withTrashed()->find($id))->not->toBeNull();
});

it('RN-15: EliminarTraspaso borra el gasto de comisión en la misma transacción', function () {
    categoriaComision();
    $traspaso = (new CrearTraspaso)->handle(datosDeTraspaso(['comision_pct' => '2.50']));
    $gastoId = Gasto::where('traspaso_id', $traspaso->id)->value('id');

    (new EliminarTraspaso)->handle($traspaso);

    expect(Gasto::find($gastoId))->toBeNull()
        ->and(Gasto::withTrashed()->find($gastoId))->not->toBeNull();
});

it('RN-21: EliminarTraspaso deja bitácora Eliminar', function () {
    $traspaso = Traspaso::factory()->create();
    $id = $traspaso->id;

    (new EliminarTraspaso)->handle($traspaso);

    expect(Bitacora::where('tabla', 'traspasos')->where('registro_id', $id)
        ->where('accion', AccionBitacora::Eliminar)->exists())->toBeTrue();
});
