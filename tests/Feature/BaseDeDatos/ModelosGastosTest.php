<?php

use App\Enums\EstatusRevision;
use App\Models\Adjunto;
use App\Models\Bitacora;
use App\Models\Categoria;
use App\Models\Cuenta;
use App\Models\Gasto;
use App\Models\Persona;
use App\Models\Proyecto;
use App\Models\Vistas\GastoDetalle;

it('TDD §8: Gasto declara su tabla y sus relaciones', function () {
    $proyecto = Proyecto::factory()->create();
    $persona = Persona::factory()->create();
    $gasto = Gasto::factory()->deProyecto($proyecto)->paraBeneficiario($persona)->create();

    expect((new Gasto)->getTable())->toBe('gastos')
        ->and($gasto->categoria)->toBeInstanceOf(Categoria::class)
        ->and($gasto->cuenta)->toBeInstanceOf(Cuenta::class)
        ->and($gasto->proyecto->is($proyecto))->toBeTrue()
        ->and($gasto->beneficiario->is($persona))->toBeTrue();
});

it('TDD §8: un gasto sin proyecto es un gasto general de la empresa', function () {
    $gasto = Gasto::factory()->create();

    expect($gasto->proyecto)->toBeNull()
        ->and($gasto->beneficiario)->toBeNull();
});

it('TDD §8: los importes y las fechas se leen con su tipo', function () {
    $gasto = Gasto::factory()->conImporte('1160.00', '160.00')->create(['fecha' => '2026-11-03'])->fresh();

    expect($gasto->fecha->toDateString())->toBe('2026-11-03')
        ->and($gasto->importe_con_iva)->toBe('1160.00')
        ->and($gasto->iva_incluido)->toBe('160.00')
        ->and($gasto->estatus_revision)->toBe(EstatusRevision::SinRevisar);
});

it('RN-11: la semana ISO la calcula MySQL desde la fecha', function () {
    $gasto = Gasto::factory()->create(['fecha' => '2026-11-03'])->fresh();

    expect((int) $gasto->semana_iso)->toBe(202645);
});

it('RF-34: un gasto tiene sus adjuntos', function () {
    $gasto = Gasto::factory()->create();
    $adjunto = Adjunto::factory()->create(['entidad_id' => $gasto->id]);

    expect($gasto->adjuntos->modelKeys())->toEqual([$adjunto->id]);
});

it('RF-31: v_gastos_detalle trae los nombres ya resueltos y no muestra los borrados', function () {
    $proyecto = Proyecto::factory()->create();
    $gasto = Gasto::factory()->deProyecto($proyecto)->conEstatus(EstatusRevision::Revisado)->create();
    $borrado = Gasto::factory()->create();
    $borrado->delete();

    $fila = GastoDetalle::query()->findOrFail($gasto->id);

    expect($fila->categoria)->toBe($gasto->categoria->nombre)
        ->and($fila->cuenta)->toBe($gasto->cuenta->nombre)
        ->and($fila->proyecto)->toBe($proyecto->nombre)
        ->and($fila->estatus_revision)->toBe(EstatusRevision::Revisado)
        ->and(GastoDetalle::query()->whereKey($borrado->id)->exists())->toBeFalse();
});

it('RN-12: subir un adjunto no cambia el estatus de revisión del gasto', function () {
    $gasto = Gasto::factory()->create();
    Adjunto::factory()->create(['entidad_id' => $gasto->id]);

    expect($gasto->fresh()->estatus_revision)->toBe(EstatusRevision::SinRevisar);
});

it('TDD §8: la vista de gastos es de solo lectura', function () {
    $gasto = Gasto::factory()->create();

    GastoDetalle::query()->findOrFail($gasto->id)->save();
})->throws(LogicException::class);

it('RN-21: crear, editar y borrar un gasto dejan su fila en la bitácora', function () {
    $gasto = Gasto::factory()->create();
    $gasto->update(['concepto' => 'Concepto corregido']);
    $gasto->delete();

    $acciones = Bitacora::where('tabla', 'gastos')
        ->where('registro_id', $gasto->id)
        ->pluck('accion')
        ->map(fn ($accion) => $accion->value)
        ->all();

    expect($acciones)->toEqualCanonicalizing(['crear', 'editar', 'eliminar']);
});
