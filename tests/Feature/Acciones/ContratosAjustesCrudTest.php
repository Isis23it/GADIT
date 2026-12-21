<?php

use App\Actions\ContratoAjustes\CrearAjuste;
use App\Actions\ContratoAjustes\EditarAjuste;
use App\Actions\ContratoAjustes\EliminarAjuste;
use App\Actions\Contratos\CrearAdenda;
use App\Actions\Contratos\CrearContrato;
use App\Actions\Contratos\EditarContrato;
use App\Enums\AccionBitacora;
use App\Enums\TipoContrato;
use App\Exceptions\ReglaDeNegocioException;
use App\Models\Bitacora;
use App\Models\Contrato;
use App\Models\ContratoAjuste;
use App\Models\Proyecto;

// ── RN-21: las acciones Crear* dejan su fila en la bitácora ──────────────────

it('RN-21: CrearContrato deja su fila en la bitácora', function () {
    $proyecto = Proyecto::factory()->create();
    $contrato = (new CrearContrato)->handle([
        'proyecto_id' => $proyecto->id,
        'tipo' => TipoContrato::Contrato,
        'concepto' => 'Contrato prueba',
        'importe' => '50000.00',
        'iva_pct' => '16.00',
        'estatus' => 'vigente',
    ]);

    expect(Bitacora::where('tabla', 'contratos')->where('registro_id', $contrato->id)
        ->where('accion', AccionBitacora::Crear)->exists())->toBeTrue();
});

it('RN-21: CrearAdenda deja su fila en la bitácora', function () {
    $padre = Contrato::factory()->create();
    $adenda = (new CrearAdenda)->handle($padre, [
        'proyecto_id' => $padre->proyecto_id,
        'concepto' => 'Adenda prueba',
        'importe' => '5000.00',
        'iva_pct' => '16.00',
        'estatus' => 'vigente',
    ]);

    expect(Bitacora::where('tabla', 'contratos')->where('registro_id', $adenda->id)
        ->where('accion', AccionBitacora::Crear)->exists())->toBeTrue();
});

it('RN-21: CrearAjuste deja su fila en la bitácora', function () {
    $contrato = Contrato::factory()->create();
    $ajuste = (new CrearAjuste)->handle($contrato, [
        'tipo' => 'no_ejecutado',
        'importe' => '1000.00',
    ]);

    expect(Bitacora::where('tabla', 'contrato_ajustes')->where('registro_id', $ajuste->id)
        ->where('accion', AccionBitacora::Crear)->exists())->toBeTrue();
});

it('RN-21: EliminarAjuste deja su fila en la bitácora', function () {
    $ajuste = ContratoAjuste::factory()->create();
    $id = $ajuste->id;

    (new EliminarAjuste)->handle($ajuste);

    expect(Bitacora::where('tabla', 'contrato_ajustes')->where('registro_id', $id)
        ->where('accion', AccionBitacora::Eliminar)->exists())->toBeTrue();
});

// ── DEC-12: las acciones Editar* actualizan con updated_at vigente ───────────

it('DEC-12: EditarContrato actualiza con updated_at vigente', function () {
    $contrato = Contrato::factory()->create(['concepto' => 'Original']);

    $editado = (new EditarContrato)->handle($contrato, (string) $contrato->updated_at, ['concepto' => 'Actualizado']);

    expect($editado->concepto)->toBe('Actualizado');
});

it('DEC-12: EditarAjuste actualiza con updated_at vigente', function () {
    $ajuste = ContratoAjuste::factory()->create(['concepto' => 'Original']);

    $editado = (new EditarAjuste)->handle($ajuste, (string) $ajuste->updated_at, ['concepto' => 'Actualizado']);

    expect($editado->concepto)->toBe('Actualizado');
});

// ── DEC-12: todas las acciones Editar* rechazan updated_at obsoleto ──────────

it('DEC-12: Editar* rechaza updated_at obsoleto', function (Closure $ejecutar) {
    expect(fn () => $ejecutar())->toThrow(ReglaDeNegocioException::class);
})->with([
    'EditarContrato' => fn () => (new EditarContrato)->handle(Contrato::factory()->create(), '2000-01-01 00:00:00', ['concepto' => 'x']),
    'EditarAjuste' => fn () => (new EditarAjuste)->handle(ContratoAjuste::factory()->create(), '2000-01-01 00:00:00', ['concepto' => 'x']),
]);

// ── RN-09 ─────────────────────────────────────────────────────────────────────

it('RN-09: CrearContrato rechaza contrato_padre_id y fuerza tipo=Contrato', function () {
    $padre = Contrato::factory()->create();
    $proyecto = Proyecto::factory()->create();

    expect(fn () => (new CrearContrato)->handle([
        'proyecto_id' => $proyecto->id,
        'contrato_padre_id' => $padre->id,
        'concepto' => 'No puede tener padre',
        'importe' => '1000.00',
        'iva_pct' => '16.00',
        'estatus' => 'vigente',
    ]))->toThrow(ReglaDeNegocioException::class, 'contrato padre');

    // tipo siempre queda forzado a 'contrato' aunque el llamador mande otro
    $contrato = (new CrearContrato)->handle([
        'proyecto_id' => $proyecto->id,
        'concepto' => 'Contrato normal',
        'importe' => '1000.00',
        'iva_pct' => '16.00',
        'estatus' => 'vigente',
        'tipo' => 'adenda',
    ]);

    expect($contrato->tipo)->toBe(TipoContrato::Contrato)
        ->and($contrato->contrato_padre_id)->toBeNull();
});

// ── CrearAdenda: fija tipo y contrato_padre_id automáticamente ───────────────

it('CrearAdenda fija tipo=Adenda y contrato_padre_id', function () {
    $padre = Contrato::factory()->create();
    $adenda = (new CrearAdenda)->handle($padre, [
        'proyecto_id' => $padre->proyecto_id,
        'concepto' => 'Adenda',
        'importe' => '1000.00',
        'iva_pct' => '16.00',
        'estatus' => 'vigente',
    ]);

    expect($adenda->tipo)->toBe(TipoContrato::Adenda)
        ->and($adenda->contrato_padre_id)->toBe($padre->id);
});

// ── EliminarAjuste: borrado físico ───────────────────────────────────────────

it('EliminarAjuste elimina el registro de la base de datos', function () {
    $ajuste = ContratoAjuste::factory()->create();
    $id = $ajuste->id;

    (new EliminarAjuste)->handle($ajuste);

    expect(ContratoAjuste::find($id))->toBeNull();
});
