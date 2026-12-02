<?php

use App\Enums\AccionBitacora;
use App\Models\Bitacora;
use App\Models\Gasto;
use Illuminate\Support\Facades\DB;

it('RN-21: borrado lógico registra entrada Eliminar en bitácora', function () {
    $gasto = Gasto::factory()->create();

    $gasto->delete();

    $bitacora = Bitacora::where('tabla', 'gastos')
        ->where('registro_id', $gasto->id)
        ->where('accion', AccionBitacora::Eliminar)
        ->first();

    expect($bitacora)->not->toBeNull()
        ->and($bitacora->despues)->toBeNull()
        ->and($bitacora->antes)->not->toBeNull();
});

it('RN-20: borrado lógico no elimina el registro físicamente', function () {
    $gasto = Gasto::factory()->create();

    $gasto->delete();

    expect(DB::table('gastos')->where('id', $gasto->id)->whereNotNull('deleted_at')->exists())
        ->toBeTrue();
});

it('RF-06: eliminar con motivo lo guarda en despues.motivo de la bitácora', function () {
    $gasto = Gasto::factory()->create();

    $gasto->eliminarConMotivo('Captura duplicada');

    $bitacora = Bitacora::where('tabla', 'gastos')
        ->where('registro_id', $gasto->id)
        ->where('accion', AccionBitacora::Eliminar)
        ->first();

    expect($bitacora->despues)->toBe(['motivo' => 'Captura duplicada'])
        ->and(DB::table('gastos')->where('id', $gasto->id)->whereNotNull('deleted_at')->exists())->toBeTrue();
});

it('RF-06: sin motivo o con motivo en blanco despues queda nulo', function (?string $motivo) {
    $gasto = Gasto::factory()->create();

    $gasto->eliminarConMotivo($motivo);

    $bitacora = Bitacora::where('tabla', 'gastos')
        ->where('registro_id', $gasto->id)
        ->where('accion', AccionBitacora::Eliminar)
        ->first();

    expect($bitacora->despues)->toBeNull();
})->with([[null], ['   '], ['']]);

it('RF-06: el motivo no se queda en el modelo después de borrar', function () {
    $gasto = Gasto::factory()->create();

    $gasto->eliminarConMotivo('Error de captura');

    expect($gasto->motivoBitacora)->toBeNull();
});
