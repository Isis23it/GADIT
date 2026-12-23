<?php

use App\Actions\DatosBancarios\CrearDatoBancario;
use App\Actions\DatosBancarios\EditarDatoBancario;
use App\Actions\DatosBancarios\EliminarDatoBancario;
use App\Actions\Proveedores\CrearProveedor;
use App\Actions\Proveedores\EditarProveedor;
use App\Enums\AccionBitacora;
use App\Exceptions\ReglaDeNegocioException;
use App\Models\Bitacora;
use App\Models\DatoBancario;
use App\Models\Persona;
use App\Models\Proveedor;

// ── RN-21: las acciones Crear* dejan su fila en la bitácora ──────────────────

it('RN-21: CrearProveedor deja su fila en la bitácora', function () {
    $proveedor = (new CrearProveedor)->handle(['nombre' => 'Proveedor ABC', 'activo' => true]);

    expect(Bitacora::where('tabla', 'proveedores')->where('registro_id', $proveedor->id)
        ->where('accion', AccionBitacora::Crear)->exists())->toBeTrue();
});

it('RN-21: CrearDatoBancario deja su fila en la bitácora', function () {
    $proveedor = Proveedor::factory()->create();
    $dato = (new CrearDatoBancario)->handle([
        'proveedor_id' => $proveedor->id,
        'banco' => 'BBVA',
        'clabe' => '002180001234567896',
        'principal' => false,
        'activa' => true,
    ]);

    expect(Bitacora::where('tabla', 'datos_bancarios')->where('registro_id', $dato->id)
        ->where('accion', AccionBitacora::Crear)->exists())->toBeTrue();
});

// ── DEC-12: acciones Editar* con bloqueo optimista ───────────────────────────

it('DEC-12: EditarProveedor actualiza con updated_at vigente', function () {
    $proveedor = Proveedor::factory()->create(['nombre' => 'Original']);

    $editado = (new EditarProveedor)->handle($proveedor, (string) $proveedor->updated_at, ['nombre' => 'Actualizado']);

    expect($editado->nombre)->toBe('Actualizado');
});

it('DEC-12: EditarProveedor rechaza updated_at obsoleto', function () {
    $proveedor = Proveedor::factory()->create();

    expect(fn () => (new EditarProveedor)->handle($proveedor, '2000-01-01 00:00:00', ['nombre' => 'x']))
        ->toThrow(ReglaDeNegocioException::class);
});

it('DEC-12: EditarDatoBancario actualiza con updated_at vigente', function () {
    $dato = DatoBancario::factory()->create(['banco' => 'BBVA']);

    $editado = (new EditarDatoBancario)->handle($dato, (string) $dato->updated_at, ['banco' => 'Banamex']);

    expect($editado->banco)->toBe('Banamex');
});

it('DEC-12: EditarDatoBancario rechaza updated_at obsoleto', function () {
    $dato = DatoBancario::factory()->create();

    expect(fn () => (new EditarDatoBancario)->handle($dato, '2000-01-01 00:00:00', ['banco' => 'x']))
        ->toThrow(ReglaDeNegocioException::class);
});

// ── RN-22: CLABE se limpia y se calcula clabe_ultimos4 ───────────────────────

it('RN-22: CrearDatoBancario limpia la CLABE y guarda clabe_ultimos4', function () {
    $proveedor = Proveedor::factory()->create();

    $dato = (new CrearDatoBancario)->handle([
        'proveedor_id' => $proveedor->id,
        'banco' => 'BBVA',
        'clabe' => '002 180 001234567896',
        'principal' => false,
        'activa' => true,
    ])->fresh();

    expect($dato->clabe)->toBe('002180001234567896')
        ->and($dato->clabe_ultimos4)->toBe('7896');
});

it('RN-22: EditarDatoBancario limpia la CLABE cuando se edita', function () {
    $dato = DatoBancario::factory()->create();

    $editado = (new EditarDatoBancario)->handle(
        $dato,
        (string) $dato->updated_at,
        ['clabe' => '002-180-001234567896']
    )->fresh();

    expect($editado->clabe)->toBe('002180001234567896')
        ->and($editado->clabe_ultimos4)->toBe('7896');
});

// ── RN-22: cuenta principal única por tercero ─────────────────────────────────

it('RN-22: CrearDatoBancario con principal=true desmarca la cuenta anterior del mismo proveedor', function () {
    $proveedor = Proveedor::factory()->create();
    $anterior = DatoBancario::factory()->deProveedor($proveedor)->principal()->create();

    (new CrearDatoBancario)->handle([
        'proveedor_id' => $proveedor->id,
        'banco' => 'Santander',
        'clabe' => '014180001234567891',
        'principal' => true,
        'activa' => true,
    ]);

    expect($anterior->fresh()->principal)->toBeFalse()
        ->and(DatoBancario::where('proveedor_id', $proveedor->id)->where('principal', true)->count())->toBe(1);
});

it('RN-22: CrearDatoBancario con principal=true desmarca la cuenta anterior de la misma persona', function () {
    $persona = Persona::factory()->create();
    $anterior = DatoBancario::factory()->dePersona($persona)->principal()->create();

    (new CrearDatoBancario)->handle([
        'persona_id' => $persona->id,
        'banco' => 'HSBC',
        'clabe' => '021180001234567897',
        'principal' => true,
        'activa' => true,
    ]);

    expect($anterior->fresh()->principal)->toBeFalse();
});

it('RN-22: EditarDatoBancario con principal=true desmarca la anterior sin tocarse a sí mismo', function () {
    $proveedor = Proveedor::factory()->create();
    $anterior = DatoBancario::factory()->deProveedor($proveedor)->principal()->create();
    $nuevo = DatoBancario::factory()->deProveedor($proveedor)->create();

    (new EditarDatoBancario)->handle($nuevo, (string) $nuevo->updated_at, ['principal' => true]);

    expect($anterior->fresh()->principal)->toBeFalse()
        ->and($nuevo->fresh()->principal)->toBeTrue();
});

it('RN-22: CrearDatoBancario con principal=false no toca las demás cuentas', function () {
    $proveedor = Proveedor::factory()->create();
    $anterior = DatoBancario::factory()->deProveedor($proveedor)->principal()->create();

    (new CrearDatoBancario)->handle([
        'proveedor_id' => $proveedor->id,
        'banco' => 'Banamex',
        'clabe' => '002180001234567896',
        'principal' => false,
        'activa' => true,
    ]);

    expect($anterior->fresh()->principal)->toBeTrue();
});

// ── EliminarDatoBancario: borrado físico ──────────────────────────────────────

it('EliminarDatoBancario borra el registro físicamente', function () {
    $dato = DatoBancario::factory()->create();
    $id = $dato->id;

    (new EliminarDatoBancario)->handle($dato);

    expect(DatoBancario::find($id))->toBeNull();
});
