<?php

use App\Actions\Categorias\CrearCategoria;
use App\Actions\Categorias\EditarCategoria;
use App\Actions\Clientes\CrearCliente;
use App\Actions\Clientes\EditarCliente;
use App\Actions\Cuentas\CrearCuenta;
use App\Actions\Cuentas\EditarCuenta;
use App\Actions\Personas\CrearPersona;
use App\Actions\Personas\EditarPersona;
use App\Actions\Proyectos\CrearProyecto;
use App\Actions\Proyectos\EditarProyecto;
use App\Enums\AccionBitacora;
use App\Exceptions\ReglaDeNegocioException;
use App\Models\Bitacora;
use App\Models\Categoria;
use App\Models\Cliente;
use App\Models\Cuenta;
use App\Models\Persona;
use App\Models\Proyecto;

// ── RN-21: las acciones Crear* dejan su fila en la bitácora ──────────────────

it('RN-21: CrearCliente deja su fila en la bitácora', function () {
    $cliente = (new CrearCliente)->handle(['nombre' => 'ACME', 'activo' => true]);

    expect(Bitacora::where('tabla', 'clientes')->where('registro_id', $cliente->id)
        ->where('accion', AccionBitacora::Crear)->exists())->toBeTrue();
});

it('RN-21: CrearProyecto deja su fila en la bitácora', function () {
    $cliente = Cliente::factory()->create();
    $proyecto = (new CrearProyecto)->handle([
        'cliente_id' => $cliente->id,
        'codigo' => 'PRY-001',
        'nombre' => 'Proyecto prueba',
        'estatus' => 'en_proceso',
    ]);

    expect(Bitacora::where('tabla', 'proyectos')->where('registro_id', $proyecto->id)
        ->where('accion', AccionBitacora::Crear)->exists())->toBeTrue();
});

it('RN-21: CrearPersona deja su fila en la bitácora', function () {
    $persona = (new CrearPersona)->handle(['nombre' => 'Juan Pérez', 'activo' => true]);

    expect(Bitacora::where('tabla', 'personas')->where('registro_id', $persona->id)
        ->where('accion', AccionBitacora::Crear)->exists())->toBeTrue();
});

it('RN-21: CrearCategoria deja su fila en la bitácora', function () {
    $categoria = (new CrearCategoria)->handle(['nombre' => 'Viáticos', 'grupo' => 'logistica', 'activa' => true]);

    expect(Bitacora::where('tabla', 'categorias')->where('registro_id', $categoria->id)
        ->where('accion', AccionBitacora::Crear)->exists())->toBeTrue();
});

it('RN-21: CrearCuenta deja su fila en la bitácora', function () {
    $persona = Persona::factory()->create();
    $cuenta = (new CrearCuenta)->handle([
        'nombre' => 'Caja chica',
        'tipo' => 'caja',
        'persona_id' => $persona->id,
        'activa' => true,
    ]);

    expect(Bitacora::where('tabla', 'cuentas')->where('registro_id', $cuenta->id)
        ->where('accion', AccionBitacora::Crear)->exists())->toBeTrue();
});

// ── DEC-12: las acciones Editar* actualizan con updated_at vigente ───────────

it('DEC-12: EditarCliente actualiza con updated_at vigente', function () {
    $cliente = Cliente::factory()->create(['nombre' => 'Original']);

    $editado = (new EditarCliente)->handle($cliente, (string) $cliente->updated_at, ['nombre' => 'Nuevo']);

    expect($editado->nombre)->toBe('Nuevo');
});

it('DEC-12: EditarProyecto actualiza con updated_at vigente', function () {
    $proyecto = Proyecto::factory()->create(['nombre' => 'Original']);

    $editado = (new EditarProyecto)->handle($proyecto, (string) $proyecto->updated_at, ['nombre' => 'Actualizado']);

    expect($editado->nombre)->toBe('Actualizado');
});

it('DEC-12: EditarPersona actualiza con updated_at vigente', function () {
    $persona = Persona::factory()->create(['nombre' => 'Original']);

    $editado = (new EditarPersona)->handle($persona, (string) $persona->updated_at, ['nombre' => 'Actualizado']);

    expect($editado->nombre)->toBe('Actualizado');
});

it('DEC-12: EditarCategoria actualiza con updated_at vigente', function () {
    $categoria = Categoria::factory()->create(['nombre' => 'Original']);

    $editado = (new EditarCategoria)->handle($categoria, (string) $categoria->updated_at, ['nombre' => 'Actualizado']);

    expect($editado->nombre)->toBe('Actualizado');
});

it('DEC-12: EditarCuenta actualiza con updated_at vigente', function () {
    $cuenta = Cuenta::factory()->create(['nombre' => 'Original']);

    $editado = (new EditarCuenta)->handle($cuenta, (string) $cuenta->updated_at, ['nombre' => 'Actualizado']);

    expect($editado->nombre)->toBe('Actualizado');
});

// ── DEC-12: todas las acciones Editar* rechazan updated_at obsoleto ──────────

it('DEC-12: Editar* rechaza updated_at obsoleto', function (Closure $ejecutar) {
    expect(fn () => $ejecutar())->toThrow(ReglaDeNegocioException::class);
})->with([
    'EditarCliente' => fn () => (new EditarCliente)->handle(Cliente::factory()->create(), '2000-01-01 00:00:00', ['nombre' => 'x']),
    'EditarProyecto' => fn () => (new EditarProyecto)->handle(Proyecto::factory()->create(), '2000-01-01 00:00:00', ['nombre' => 'x']),
    'EditarPersona' => fn () => (new EditarPersona)->handle(Persona::factory()->create(), '2000-01-01 00:00:00', ['nombre' => 'x']),
    'EditarCategoria' => fn () => (new EditarCategoria)->handle(Categoria::factory()->create(), '2000-01-01 00:00:00', ['nombre' => 'x']),
    'EditarCuenta' => fn () => (new EditarCuenta)->handle(Cuenta::factory()->create(), '2000-01-01 00:00:00', ['nombre' => 'x']),
]);
