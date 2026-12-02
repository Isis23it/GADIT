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
use App\Exceptions\ReglaDeNegocioException;
use App\Models\Categoria;
use App\Models\Cliente;
use App\Models\Cuenta;
use App\Models\Persona;
use App\Models\Proyecto;

it('CrearCliente guarda el registro en base de datos', function () {
    $cliente = (new CrearCliente)->handle(['nombre' => 'ACME', 'activo' => true]);

    expect(Cliente::find($cliente->id))->not->toBeNull();
});

it('EditarCliente actualiza y lanza excepción si updated_at cambió', function () {
    $cliente = Cliente::factory()->create(['nombre' => 'Original']);
    $updatedAt = (string) $cliente->updated_at;

    $editado = (new EditarCliente)->handle($cliente, $updatedAt, ['nombre' => 'Nuevo']);

    expect($editado->nombre)->toBe('Nuevo');
});

it('EditarCliente lanza ReglaDeNegocioException con updated_at obsoleto', function () {
    $cliente = Cliente::factory()->create();
    $updatedAtViejo = '2000-01-01 00:00:00';

    expect(fn () => (new EditarCliente)->handle($cliente, $updatedAtViejo, ['nombre' => 'x']))
        ->toThrow(ReglaDeNegocioException::class);
});

it('CrearProyecto guarda el registro en base de datos', function () {
    $cliente = Cliente::factory()->create();
    $proyecto = (new CrearProyecto)->handle([
        'cliente_id' => $cliente->id,
        'codigo' => 'PRY-001',
        'nombre' => 'Proyecto prueba',
        'estatus' => 'en_proceso',
    ]);

    expect(Proyecto::find($proyecto->id))->not->toBeNull();
});

it('EditarProyecto actualiza el registro', function () {
    $proyecto = Proyecto::factory()->create(['nombre' => 'Original']);
    $updatedAt = (string) $proyecto->updated_at;

    $editado = (new EditarProyecto)->handle($proyecto, $updatedAt, ['nombre' => 'Actualizado']);

    expect($editado->nombre)->toBe('Actualizado');
});

it('CrearPersona guarda el registro en base de datos', function () {
    $persona = (new CrearPersona)->handle(['nombre' => 'Juan Pérez', 'activo' => true]);

    expect(Persona::find($persona->id))->not->toBeNull();
});

it('EditarPersona actualiza el registro', function () {
    $persona = Persona::factory()->create(['nombre' => 'Original']);
    $updatedAt = (string) $persona->updated_at;

    $editado = (new EditarPersona)->handle($persona, $updatedAt, ['nombre' => 'Actualizado']);

    expect($editado->nombre)->toBe('Actualizado');
});

it('CrearCategoria guarda el registro en base de datos', function () {
    $categoria = (new CrearCategoria)->handle(['nombre' => 'Viáticos', 'grupo' => 'logistica', 'activa' => true]);

    expect(Categoria::find($categoria->id))->not->toBeNull();
});

it('EditarCategoria actualiza el registro', function () {
    $categoria = Categoria::factory()->create(['nombre' => 'Original']);
    $updatedAt = (string) $categoria->updated_at;

    $editado = (new EditarCategoria)->handle($categoria, $updatedAt, ['nombre' => 'Actualizado']);

    expect($editado->nombre)->toBe('Actualizado');
});

it('CrearCuenta guarda el registro en base de datos', function () {
    $persona = Persona::factory()->create();
    $cuenta = (new CrearCuenta)->handle([
        'nombre' => 'Caja chica',
        'tipo' => 'caja',
        'persona_id' => $persona->id,
        'activa' => true,
    ]);

    expect(Cuenta::find($cuenta->id))->not->toBeNull();
});

it('EditarCuenta actualiza el registro', function () {
    $cuenta = Cuenta::factory()->create(['nombre' => 'Original']);
    $updatedAt = (string) $cuenta->updated_at;

    $editado = (new EditarCuenta)->handle($cuenta, $updatedAt, ['nombre' => 'Actualizado']);

    expect($editado->nombre)->toBe('Actualizado');
});
