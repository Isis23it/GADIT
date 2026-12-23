<?php

use App\Models\Bitacora;
use App\Models\EsquemaReparto;
use App\Models\Persona;
use App\Models\Proyecto;
use App\Models\Vistas\RepartoUtilidad;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

it('TDD §8: EsquemaReparto declara su tabla', function () {
    expect((new EsquemaReparto)->getTable())->toBe('esquemas_reparto');
});

it('TDD §8: EsquemaReparto tiene socios con porcentaje en el pivote', function () {
    $esquema = EsquemaReparto::factory()->create();
    $persona = Persona::factory()->create();

    $esquema->socios()->attach($persona, ['porcentaje' => '30.00']);

    expect($esquema->socios)->toHaveCount(1)
        ->and($esquema->socios->first()->is($persona))->toBeTrue()
        ->and((float) $esquema->socios->first()->pivot->porcentaje)->toBe(30.0);
});

it('TDD §8: EsquemaReparto puede pertenecer a un proyecto', function () {
    $proyecto = Proyecto::factory()->create();
    $esquema = EsquemaReparto::factory()->deProyecto($proyecto)->create();

    expect($esquema->proyecto->is($proyecto))->toBeTrue()
        ->and(EsquemaReparto::factory()->create()->proyecto)->toBeNull();
});

it('RN-19: el pivote rechaza un porcentaje de 0', function () {
    $esquema = EsquemaReparto::factory()->create();
    $persona = Persona::factory()->create();

    expect(fn () => DB::table('esquema_reparto_socios')->insert([
        'esquema_id' => $esquema->id,
        'persona_id' => $persona->id,
        'porcentaje' => 0,
    ]))->toThrow(QueryException::class);
});

it('TDD §8: v_reparto_utilidad es de solo lectura', function () {
    $esquema = EsquemaReparto::factory()->create();
    $persona = Persona::factory()->create();
    $esquema->socios()->attach($persona, ['porcentaje' => '100.00']);

    RepartoUtilidad::query()->firstOrFail()->save();
})->throws(LogicException::class);

it('RN-19: v_reparto_utilidad solo muestra el esquema vigente general', function () {
    $vigente = EsquemaReparto::factory()->create();
    $inactivo = EsquemaReparto::factory()->inactivo()->create();
    $deProyecto = EsquemaReparto::factory()->deProyecto()->create();

    $persona = Persona::factory()->create();
    $vigente->socios()->attach($persona, ['porcentaje' => '100.00']);
    $inactivo->socios()->attach($persona, ['porcentaje' => '100.00']);
    $deProyecto->socios()->attach($persona, ['porcentaje' => '100.00']);

    $filas = RepartoUtilidad::all();

    expect($filas)->toHaveCount(1)
        ->and($filas->first()->esquema_id)->toBe($vigente->id);
});

it('RN-19: pendiente es negativo cuando ya se entregó más de lo que corresponde', function () {
    $esquema = EsquemaReparto::factory()->create();
    $persona = Persona::factory()->create();
    $esquema->socios()->attach($persona, ['porcentaje' => '30.00']);

    // Con tablas vacías utilidad_antes_reparto = 0, así que le_corresponde = 0.
    // Un gasto del grupo reparto_utilidad hace que ya_entregado > 0 → pendiente < 0.
    $categoriaId = DB::table('categorias')->insertGetId(['nombre' => 'UTILIDAD', 'grupo' => 'reparto_utilidad', 'activa' => true]);
    $cuentaId = DB::table('cuentas')->insertGetId(['nombre' => 'TEST-caja-util', 'tipo' => 'caja']);
    DB::table('gastos')->insert([
        'fecha' => '2026-01-01',
        'concepto' => 'Entrega de utilidad',
        'importe_con_iva' => '10000.00',
        'estatus_revision' => 'sin_revisar',
        'categoria_id' => $categoriaId,
        'cuenta_id' => $cuentaId,
        'beneficiario_id' => $persona->id,
    ]);

    $fila = RepartoUtilidad::query()->firstOrFail();

    expect((float) $fila->pendiente)->toBeLessThan(0.0)
        ->and((float) $fila->ya_entregado)->toBe(10000.0);
});

it('RN-21: crear EsquemaReparto deja su fila en la bitácora', function () {
    $esquema = EsquemaReparto::factory()->create();

    expect(Bitacora::where('tabla', 'esquemas_reparto')
        ->where('registro_id', $esquema->id)
        ->where('accion', 'crear')
        ->exists())->toBeTrue();
});

it('TDD §18: las fábricas ofrecen estados con nombre', function () {
    expect(EsquemaReparto::factory()->inactivo()->create()->vigente)->toBeFalse()
        ->and(EsquemaReparto::factory()->deProyecto()->create()->proyecto_id)->not->toBeNull();
});
