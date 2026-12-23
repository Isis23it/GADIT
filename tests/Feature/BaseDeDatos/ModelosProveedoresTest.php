<?php

use App\Models\Bitacora;
use App\Models\DatoBancario;
use App\Models\Persona;
use App\Models\Proveedor;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

it('TDD §8: Proveedor y DatoBancario declaran sus tablas', function () {
    expect((new Proveedor)->getTable())->toBe('proveedores')
        ->and((new DatoBancario)->getTable())->toBe('datos_bancarios');
});

it('TDD §8: Proveedor tiene sus datos bancarios', function () {
    $proveedor = Proveedor::factory()->create();
    $dato = DatoBancario::factory()->deProveedor($proveedor)->create();

    expect($proveedor->datosBancarios)->toHaveCount(1)
        ->and($proveedor->datosBancarios->first()->is($dato))->toBeTrue();
});

it('TDD §8: DatoBancario pertenece a un proveedor o a una persona', function () {
    $proveedor = Proveedor::factory()->create();
    $persona = Persona::factory()->create();

    $deProveedor = DatoBancario::factory()->deProveedor($proveedor)->create();
    $dePersona = DatoBancario::factory()->dePersona($persona)->create();

    expect($deProveedor->proveedor->is($proveedor))->toBeTrue()
        ->and($deProveedor->persona)->toBeNull()
        ->and($dePersona->persona->is($persona))->toBeTrue()
        ->and($dePersona->proveedor)->toBeNull();
});

it('RN-22: la CLABE se guarda cifrada y clabe_ultimos4 coincide con los últimos 4 dígitos', function () {
    $dato = DatoBancario::factory()->create()->fresh();

    // El campo cifrado se descifra al leer con el modelo
    expect($dato->clabe)->toBe('002180001234567896')
        ->and($dato->clabe_ultimos4)->toBe('7896');

    // La fila cruda en la BD no contiene la CLABE en texto plano
    $crudo = DB::table('datos_bancarios')->where('id', $dato->id)->value('clabe');
    expect($crudo)->not->toBe('002180001234567896');
});

it('RN-22: DatoBancario no puede pertenecer a proveedor y persona al mismo tiempo', function () {
    $proveedor = Proveedor::factory()->create();
    $persona = Persona::factory()->create();

    expect(fn () => DB::table('datos_bancarios')->insert([
        'proveedor_id' => $proveedor->id,
        'persona_id' => $persona->id,
        'banco' => 'BBVA',
        'clabe' => 'texto-cifrado',
        'clabe_ultimos4' => '0000',
    ]))->toThrow(QueryException::class);
});

it('RN-22: DatoBancario no puede quedar sin dueño', function () {
    expect(fn () => DB::table('datos_bancarios')->insert([
        'proveedor_id' => null,
        'persona_id' => null,
        'banco' => 'BBVA',
        'clabe' => 'texto-cifrado',
        'clabe_ultimos4' => '0000',
    ]))->toThrow(QueryException::class);
});

it('RN-21: crear Proveedor y DatoBancario deja su fila en la bitácora', function () {
    $proveedor = Proveedor::factory()->create();
    $dato = DatoBancario::factory()->deProveedor($proveedor)->create();

    expect(Bitacora::where('tabla', 'proveedores')->where('registro_id', $proveedor->id)->where('accion', 'crear')->exists())->toBeTrue()
        ->and(Bitacora::where('tabla', 'datos_bancarios')->where('registro_id', $dato->id)->where('accion', 'crear')->exists())->toBeTrue();
});

it('RN-21: la CLABE no aparece en la bitácora', function () {
    $dato = DatoBancario::factory()->create();

    $fila = Bitacora::where('tabla', 'datos_bancarios')->where('registro_id', $dato->id)->firstOrFail();

    expect($fila->despues)->not->toHaveKey('clabe');
});

it('RN-24: bloqueosParaDesactivar está vacío cuando no hay cuentas con saldo', function () {
    $proveedor = Proveedor::factory()->create();

    expect($proveedor->bloqueosParaDesactivar())->toBeEmpty();
});

it('RN-24: bloqueosParaDesactivar detecta cuentas por pagar con saldo', function () {
    $proveedor = Proveedor::factory()->create();

    DB::table('cuentas_por_pagar')->insert([
        'proveedor_id' => $proveedor->id,
        'fecha' => '2026-01-01',
        'importe' => '5000.00',
        'iva' => '800.00',
        'estatus' => 'vigente',
    ]);

    expect($proveedor->bloqueosParaDesactivar())->not->toBeEmpty();
});

it('RN-24: una cuenta cancelada no bloquea la desactivación del proveedor', function () {
    $proveedor = Proveedor::factory()->create();

    DB::table('cuentas_por_pagar')->insert([
        'proveedor_id' => $proveedor->id,
        'fecha' => '2026-01-01',
        'importe' => '5000.00',
        'iva' => '800.00',
        'estatus' => 'cancelada',
    ]);

    expect($proveedor->bloqueosParaDesactivar())->toBeEmpty();
});

it('TDD §18: las fábricas ofrecen estados con nombre', function () {
    expect(Proveedor::factory()->inactivo()->create()->activo)->toBeFalse()
        ->and(DatoBancario::factory()->principal()->create()->principal)->toBeTrue()
        ->and(DatoBancario::factory()->inactiva()->create()->activa)->toBeFalse();
});
