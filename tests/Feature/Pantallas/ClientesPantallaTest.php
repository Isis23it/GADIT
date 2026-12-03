<?php

use App\Enums\EstatusProyecto;
use App\Enums\RolUsuario;
use App\Livewire\Catalogos\Clientes;
use App\Models\Cliente;
use App\Models\Proyecto;
use App\Models\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;

uses(RefreshDatabase::class);

it('RF-20: un invitado que pide /clientes va al inicio de sesión', function () {
    $this->get('/clientes')->assertRedirect(route('login'));
});

it('RF-20: los tres roles ven la lista de clientes', function (RolUsuario $rol) {
    Cliente::factory()->create(['nombre' => 'Constructora Norte']);

    $this->actingAs(Usuario::factory()->create(['rol' => $rol]))->get('/clientes')
        ->assertOk()
        ->assertSee('Constructora Norte');
})->with([RolUsuario::Admin, RolUsuario::Captura, RolUsuario::Consulta]);

it('RF-20: la lista muestra nombre, RFC, contacto, proyectos activos y estado', function () {
    $admin = Usuario::factory()->admin()->create();
    $cliente = Cliente::factory()->create(['nombre' => 'Iberdrola Bajío', 'rfc' => 'IBA010101AB1', 'contacto' => 'Laura Pérez']);
    Proyecto::factory()->count(2)->create(['cliente_id' => $cliente->id, 'estatus' => EstatusProyecto::EnProceso]);
    Proyecto::factory()->terminado()->create(['cliente_id' => $cliente->id]);
    Cliente::factory()->inactivo()->create(['nombre' => 'Eosol Energy']);

    Livewire::actingAs($admin)->test(Clientes::class)
        ->assertSee('Iberdrola Bajío')
        ->assertSee('IBA010101AB1')
        ->assertSee('Laura Pérez')
        ->assertSee('Inactivo')
        ->assertSee('2 registros')
        ->assertViewHas('clientes', fn ($clientes) => $clientes->firstWhere('nombre', 'Iberdrola Bajío')->proyectos_activos === 2);
});

it('RF-01: la búsqueda filtra por nombre y el filtro de estado por activo', function () {
    $admin = Usuario::factory()->admin()->create();
    Cliente::factory()->create(['nombre' => 'Solarig SA']);
    Cliente::factory()->inactivo()->create(['nombre' => 'Peren SA']);

    Livewire::actingAs($admin)->test(Clientes::class)
        ->set('buscar', 'Solarig')
        ->assertSee('Solarig SA')
        ->assertDontSee('Peren SA')
        ->set('buscar', '')
        ->set('filtros.estado', 'inactivo')
        ->assertSee('Peren SA')
        ->assertDontSee('Solarig SA');
});

it('RF-20: captura crea un cliente, el RFC se guarda en mayúsculas y avisa «Guardado»', function () {
    $captura = Usuario::factory()->create(['rol' => RolUsuario::Captura]);

    Livewire::actingAs($captura)->test(Clientes::class)
        ->call('abrir')
        ->set('nombre', 'Solarig México')
        ->set('rfc', ' sol010101ab1 ')
        ->set('contacto', 'Mario Ruiz')
        ->call('guardar')
        ->assertHasNoErrors()
        ->assertDispatched('aviso', tipo: 'exito', mensaje: 'Guardado')
        ->assertDispatched('cerrar-modal', nombre: 'cliente');

    $cliente = Cliente::firstWhere('nombre', 'Solarig México');

    expect($cliente->rfc)->toBe('SOL010101AB1');
    expect($cliente->contacto)->toBe('Mario Ruiz');
    expect($cliente->activo)->toBeTrue();
});

it('RF-20: el RFC y el contacto vacíos se guardan como nulos', function () {
    $admin = Usuario::factory()->admin()->create();

    Livewire::actingAs($admin)->test(Clientes::class)
        ->call('abrir')
        ->set('nombre', 'Sin datos')
        ->set('rfc', '  ')
        ->set('contacto', '')
        ->call('guardar')
        ->assertHasNoErrors();

    $cliente = Cliente::firstWhere('nombre', 'Sin datos');

    expect($cliente->rfc)->toBeNull();
    expect($cliente->contacto)->toBeNull();
});

it('RF-20: el nombre es obligatorio, de hasta 120 caracteres y único', function () {
    $admin = Usuario::factory()->admin()->create();
    Cliente::factory()->create(['nombre' => 'Peren']);

    Livewire::actingAs($admin)->test(Clientes::class)
        ->call('abrir')
        ->set('nombre', '')
        ->call('guardar')
        ->assertHasErrors(['nombre' => 'required'])
        ->set('nombre', str_repeat('a', 121))
        ->call('guardar')
        ->assertHasErrors(['nombre' => 'max'])
        ->set('nombre', 'PEREN')
        ->call('guardar')
        ->assertHasErrors(['nombre' => 'unique'])
        ->assertSee('Ya existe un registro con ese nombre');

    expect(Cliente::count())->toBe(1);
});

it('RF-20: el RFC admite 12 o 13 caracteres con formato SAT y rechaza lo demás', function (string $rfc, bool $valido) {
    $admin = Usuario::factory()->admin()->create();

    $prueba = Livewire::actingAs($admin)->test(Clientes::class)
        ->call('abrir')
        ->set('nombre', 'Cliente RFC')
        ->set('rfc', $rfc)
        ->call('guardar');

    $valido ? $prueba->assertHasNoErrors() : $prueba->assertHasErrors(['rfc']);
})->with([
    'persona moral de 12' => ['ABC010101AB1', true],
    'persona física de 13' => ['ABCD010101AB1', true],
    'en minúsculas' => ['abc010101ab1', true],
    'con Ñ y &' => ['Ñ&C010101AB1', true],
    'muy corto' => ['ABC0101', false],
    'muy largo' => ['ABCD010101AB12', false],
    'sin fecha' => ['ABCDEFGHIJKL', false],
]);

it('RF-20: editar carga el cliente, conserva su propio nombre y guarda los cambios', function () {
    $admin = Usuario::factory()->admin()->create();
    $cliente = Cliente::factory()->create(['nombre' => 'Eosol', 'contacto' => 'Ana']);

    Livewire::actingAs($admin)->test(Clientes::class)
        ->call('abrir', $cliente->id)
        ->assertSet('nombre', 'Eosol')
        ->assertSet('contacto', 'Ana')
        ->set('contacto', 'Beto')
        ->call('guardar')
        ->assertHasNoErrors()
        ->assertDispatched('aviso', tipo: 'exito', mensaje: 'Guardado');

    expect($cliente->fresh()->contacto)->toBe('Beto');
});

it('DEC-12: si otra persona modificó el cliente, avisa y no guarda', function () {
    $admin = Usuario::factory()->admin()->create();
    $cliente = Cliente::factory()->create(['contacto' => 'Original']);

    $prueba = Livewire::actingAs($admin)->test(Clientes::class)
        ->call('abrir', $cliente->id)
        ->set('contacto', 'Mío');

    Cliente::whereKey($cliente->id)->update(['updated_at' => now()->addMinute()]);

    $prueba->call('guardar')
        ->assertSet('errorRegla', 'Otra persona modificó este registro mientras lo editabas. Recarga para ver los cambios')
        ->assertNotDispatched('aviso');

    expect($cliente->fresh()->contacto)->toBe('Original');
});

it('RF-20: consulta no puede abrir el formulario ni guardar', function () {
    $consulta = Usuario::factory()->consulta()->create();
    $cliente = Cliente::factory()->create(['nombre' => 'Intacto']);

    Livewire::actingAs($consulta)->test(Clientes::class)->call('abrir')->assertForbidden();
    Livewire::actingAs($consulta)->test(Clientes::class)->call('abrir', $cliente->id)->assertForbidden();
    Livewire::actingAs($consulta)->test(Clientes::class)->set('nombre', 'Colado')->call('guardar')->assertForbidden();

    expect(Cliente::where('nombre', 'Colado')->exists())->toBeFalse();
});

it('RF-20: «Nuevo cliente» y las acciones de cada fila solo aparecen a quien puede usarlas', function () {
    Cliente::factory()->create(['nombre' => 'Visible']);

    Livewire::actingAs(Usuario::factory()->consulta()->create())->test(Clientes::class)
        ->assertSee('Visible')
        ->assertDontSee('Nuevo cliente')
        ->assertDontSee('Editar')
        ->assertDontSee('Desactivar');

    Livewire::actingAs(Usuario::factory()->create(['rol' => RolUsuario::Captura]))->test(Clientes::class)
        ->assertSee('Nuevo cliente')
        ->assertSee('Editar')
        ->assertDontSee('Desactivar')
        ->assertDontSeeHtml('id="activo"');

    Livewire::actingAs(Usuario::factory()->admin()->create())->test(Clientes::class)
        ->assertSee('Nuevo cliente')
        ->assertSee('Editar')
        ->assertSee('Desactivar')
        ->assertSeeHtml('id="activo"');
});

it('RN-24: el admin desactiva y reactiva un cliente sin tocar sus proyectos', function () {
    $admin = Usuario::factory()->admin()->create();
    $cliente = Cliente::factory()->create();
    $proyecto = Proyecto::factory()->create(['cliente_id' => $cliente->id]);

    $prueba = Livewire::actingAs($admin)->test(Clientes::class);

    $prueba->call('alternarActivo', $cliente->id)
        ->assertDispatched('aviso', tipo: 'exito', mensaje: 'Cliente desactivado');
    expect($cliente->fresh()->activo)->toBeFalse();
    expect($proyecto->fresh())->not->toBeNull();

    $prueba->call('alternarActivo', $cliente->id)
        ->assertDispatched('aviso', tipo: 'exito', mensaje: 'Cliente reactivado');
    expect($cliente->fresh()->activo)->toBeTrue();
});

it('RN-24: captura y consulta no pueden desactivar un cliente', function (RolUsuario $rol) {
    $cliente = Cliente::factory()->create();

    Livewire::actingAs(Usuario::factory()->create(['rol' => $rol]))->test(Clientes::class)
        ->call('alternarActivo', $cliente->id)
        ->assertForbidden();

    expect($cliente->fresh()->activo)->toBeTrue();
})->with([RolUsuario::Captura, RolUsuario::Consulta]);

it('RN-24: captura edita un cliente pero no puede cambiar su estado desde el formulario', function () {
    $captura = Usuario::factory()->create(['rol' => RolUsuario::Captura]);
    $cliente = Cliente::factory()->create(['activo' => true]);

    Livewire::actingAs($captura)->test(Clientes::class)
        ->call('abrir', $cliente->id)
        ->set('activo', false)
        ->set('contacto', 'Nuevo')
        ->call('guardar')
        ->assertHasNoErrors();

    expect($cliente->fresh()->activo)->toBeTrue();
    expect($cliente->fresh()->contacto)->toBe('Nuevo');
});

it('RN-21: guardar y desactivar dejan su fila en la bitácora', function () {
    $admin = Usuario::factory()->admin()->create();

    $prueba = Livewire::actingAs($admin)->test(Clientes::class)
        ->call('abrir')
        ->set('nombre', 'Auditado SA')
        ->call('guardar');

    $id = Cliente::firstWhere('nombre', 'Auditado SA')->id;

    expect(DB::table('bitacora')->where('tabla', 'clientes')->where('registro_id', $id)->where('accion', 'crear')->exists())->toBeTrue();

    $prueba->call('alternarActivo', $id);

    expect(DB::table('bitacora')->where('tabla', 'clientes')->where('registro_id', $id)->where('accion', 'editar')->exists())->toBeTrue();
});

it('RF-04: «Guardar y capturar otro» guarda, vacía el formulario y conserva la búsqueda', function () {
    $admin = Usuario::factory()->admin()->create();

    Livewire::actingAs($admin)->test(Clientes::class)
        ->set('buscar', 'x')
        ->call('abrir')
        ->set('nombre', 'Primero')
        ->call('guardarYCapturarOtro')
        ->assertHasNoErrors()
        ->assertSet('nombre', '')
        ->assertSet('activo', true)
        ->assertSet('buscar', 'x')
        ->assertNotDispatched('cerrar-modal');

    expect(Cliente::where('nombre', 'Primero')->exists())->toBeTrue();
});

it('RF-02: abrir «Nuevo» después de editar deja el formulario limpio', function () {
    $admin = Usuario::factory()->admin()->create();
    $cliente = Cliente::factory()->create(['nombre' => 'Editado', 'rfc' => 'ABC010101AB1']);

    Livewire::actingAs($admin)->test(Clientes::class)
        ->call('abrir', $cliente->id)
        ->call('abrir')
        ->assertSet('clienteId', null)
        ->assertSet('nombre', '')
        ->assertSet('rfc', null)
        ->assertSet('activo', true);
});

it('RF-20: en las tarjetas de móvil «proyecto activo» va en singular solo con uno', function () {
    $admin = Usuario::factory()->admin()->create();
    $ninguno = Cliente::factory()->create(['nombre' => 'Cliente Cero']);
    $uno = Cliente::factory()->create(['nombre' => 'Cliente Uno']);
    $dos = Cliente::factory()->create(['nombre' => 'Cliente Dos']);
    Proyecto::factory()->create(['cliente_id' => $uno->id, 'estatus' => EstatusProyecto::EnProceso]);
    Proyecto::factory()->count(2)->create(['cliente_id' => $dos->id, 'estatus' => EstatusProyecto::EnProceso]);

    Livewire::actingAs($admin)->test(Clientes::class)
        ->assertSee('0 proyectos activos')
        ->assertSee('1 proyecto activo')
        ->assertDontSee('1 proyectos activos')
        ->assertSee('2 proyectos activos');
});
