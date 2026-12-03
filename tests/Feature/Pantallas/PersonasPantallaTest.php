<?php

use App\Enums\RolUsuario;
use App\Livewire\Catalogos\Personas;
use App\Models\Cuenta;
use App\Models\Persona;
use App\Models\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;

uses(RefreshDatabase::class);

it('RF-22: un invitado que pide /personas va al inicio de sesión', function () {
    $this->get('/personas')->assertRedirect(route('login'));
});

it('RF-22: los tres roles ven la lista de personas', function (RolUsuario $rol) {
    Persona::factory()->create(['nombre' => 'Alejandra Ruiz']);

    $this->actingAs(Usuario::factory()->create(['rol' => $rol]))->get('/personas')
        ->assertOk()
        ->assertSee('Alejandra Ruiz');
})->with([RolUsuario::Admin, RolUsuario::Captura, RolUsuario::Consulta]);

it('RF-22: la lista muestra nombre, alias, teléfono, socio y estado', function () {
    $admin = Usuario::factory()->admin()->create();
    Persona::factory()->socio()->create(['nombre' => 'Javier Soto', 'alias' => 'Javo', 'telefono' => '477 123 4567']);
    Persona::factory()->inactiva()->create(['nombre' => 'Álvaro Díaz']);

    Livewire::actingAs($admin)->test(Personas::class)
        ->assertSee('Javier Soto')
        ->assertSee('Javo')
        ->assertSee('477 123 4567')
        ->assertSee('Socio')
        ->assertSee('Inactivo')
        ->assertSee('2 registros');
});

it('RF-01: la búsqueda filtra por nombre o alias y los filtros por estado y socio', function () {
    $admin = Usuario::factory()->admin()->create();
    Persona::factory()->socio()->create(['nombre' => 'Gabriela Pérez', 'alias' => 'GPE']);
    Persona::factory()->inactiva()->create(['nombre' => 'Mario Luna']);
    Persona::factory()->create(['nombre' => 'Rosa Vega']);

    Livewire::actingAs($admin)->test(Personas::class)
        ->set('buscar', 'Gabriela')
        ->assertSee('Gabriela Pérez')
        ->assertDontSee('Mario Luna')
        ->set('buscar', 'GPE')
        ->assertSee('Gabriela Pérez')
        ->assertDontSee('Rosa Vega')
        ->set('buscar', '')
        ->set('filtros.estado', 'inactivo')
        ->assertSee('Mario Luna')
        ->assertDontSee('Rosa Vega')
        ->set('filtros.estado', '')
        ->set('filtros.socio', 'si')
        ->assertSee('Gabriela Pérez')
        ->assertDontSee('Rosa Vega')
        ->set('filtros.socio', 'no')
        ->assertSee('Rosa Vega')
        ->assertDontSee('Gabriela Pérez');
});

it('RF-22: el admin crea una persona, con textos sin espacios sobrantes, y avisa «Guardado»', function () {
    $admin = Usuario::factory()->admin()->create();

    Livewire::actingAs($admin)->test(Personas::class)
        ->call('abrir')
        ->set('nombre', '  Javier Soto  ')
        ->set('alias', ' Javo ')
        ->set('telefono', ' 477 123 4567 ')
        ->set('esSocio', true)
        ->set('notas', ' Socio fundador ')
        ->call('guardar')
        ->assertHasNoErrors()
        ->assertDispatched('aviso', tipo: 'exito', mensaje: 'Guardado')
        ->assertDispatched('cerrar-modal', nombre: 'persona');

    $persona = Persona::firstWhere('nombre', 'Javier Soto');

    expect($persona->alias)->toBe('Javo');
    expect($persona->telefono)->toBe('477 123 4567');
    expect($persona->es_socio)->toBeTrue();
    expect($persona->activo)->toBeTrue();
    expect($persona->notas)->toBe('Socio fundador');
});

it('RF-22: alias, teléfono y notas vacíos se guardan como nulos y socio queda en no', function () {
    $admin = Usuario::factory()->admin()->create();

    Livewire::actingAs($admin)->test(Personas::class)
        ->call('abrir')
        ->set('nombre', 'Sin datos')
        ->set('alias', '  ')
        ->set('telefono', '')
        ->set('notas', ' ')
        ->call('guardar')
        ->assertHasNoErrors();

    $persona = Persona::firstWhere('nombre', 'Sin datos');

    expect($persona->alias)->toBeNull();
    expect($persona->telefono)->toBeNull();
    expect($persona->notas)->toBeNull();
    expect($persona->es_socio)->toBeFalse();
});

it('RF-22: el nombre es obligatorio, de hasta 120 caracteres y único', function () {
    $admin = Usuario::factory()->admin()->create();
    Persona::factory()->create(['nombre' => 'Rosa Vega']);

    Livewire::actingAs($admin)->test(Personas::class)
        ->call('abrir')
        ->set('nombre', '')
        ->call('guardar')
        ->assertHasErrors(['nombre' => 'required'])
        ->set('nombre', str_repeat('a', 121))
        ->call('guardar')
        ->assertHasErrors(['nombre' => 'max'])
        ->set('nombre', 'Rosa Vega')
        ->call('guardar')
        ->assertHasErrors(['nombre' => 'unique'])
        ->assertSee('Ya existe un registro con ese nombre');

    expect(Persona::where('nombre', 'Rosa Vega')->count())->toBe(1);
});

it('RF-22: alias admite 60 caracteres, teléfono 30 y notas 255', function () {
    $admin = Usuario::factory()->admin()->create();

    Livewire::actingAs($admin)->test(Personas::class)
        ->call('abrir')
        ->set('nombre', 'Límites')
        ->set('alias', str_repeat('a', 61))
        ->set('telefono', str_repeat('1', 31))
        ->set('notas', str_repeat('n', 256))
        ->call('guardar')
        ->assertHasErrors(['alias' => 'max', 'telefono' => 'max', 'notas' => 'max'])
        ->set('alias', str_repeat('a', 60))
        ->set('telefono', str_repeat('1', 30))
        ->set('notas', str_repeat('n', 255))
        ->call('guardar')
        ->assertHasNoErrors();

    expect(Persona::where('nombre', 'Límites')->exists())->toBeTrue();
});

it('RF-22: editar carga la persona, conserva su propio nombre y guarda los cambios', function () {
    $admin = Usuario::factory()->admin()->create();
    $persona = Persona::factory()->create(['nombre' => 'Gabriela', 'alias' => 'Gabi']);

    Livewire::actingAs($admin)->test(Personas::class)
        ->call('abrir', $persona->id)
        ->assertSet('nombre', 'Gabriela')
        ->assertSet('alias', 'Gabi')
        ->assertSet('esSocio', false)
        ->set('alias', 'GPE')
        ->set('esSocio', true)
        ->call('guardar')
        ->assertHasNoErrors()
        ->assertDispatched('aviso', tipo: 'exito', mensaje: 'Guardado');

    expect($persona->fresh()->alias)->toBe('GPE');
    expect($persona->fresh()->es_socio)->toBeTrue();
});

it('DEC-12: si otra persona modificó el registro, avisa y no guarda', function () {
    $admin = Usuario::factory()->admin()->create();
    $persona = Persona::factory()->create(['alias' => 'Original']);

    $prueba = Livewire::actingAs($admin)->test(Personas::class)
        ->call('abrir', $persona->id)
        ->set('alias', 'Mío');

    Persona::whereKey($persona->id)->update(['updated_at' => now()->addMinute()]);

    $prueba->call('guardar')
        ->assertSet('errorRegla', 'Otra persona modificó este registro mientras lo editabas. Recarga para ver los cambios')
        ->assertNotDispatched('aviso');

    expect($persona->fresh()->alias)->toBe('Original');
});

it('RF-22: captura y consulta no pueden abrir el formulario ni guardar', function (RolUsuario $rol) {
    $usuario = Usuario::factory()->create(['rol' => $rol]);
    $persona = Persona::factory()->create(['nombre' => 'Intacta']);

    Livewire::actingAs($usuario)->test(Personas::class)->call('abrir')->assertForbidden();
    Livewire::actingAs($usuario)->test(Personas::class)->call('abrir', $persona->id)->assertForbidden();
    Livewire::actingAs($usuario)->test(Personas::class)->set('nombre', 'Colada')->call('guardar')->assertForbidden();

    expect(Persona::where('nombre', 'Colada')->exists())->toBeFalse();
})->with([RolUsuario::Captura, RolUsuario::Consulta]);

it('RF-22: «Nueva persona» y las acciones de cada fila solo aparecen al admin', function () {
    Persona::factory()->create(['nombre' => 'Visible']);

    foreach ([RolUsuario::Consulta, RolUsuario::Captura] as $rol) {
        Livewire::actingAs(Usuario::factory()->create(['rol' => $rol]))->test(Personas::class)
            ->assertSee('Visible')
            ->assertDontSee('Nueva persona')
            ->assertDontSee('Editar')
            ->assertDontSee('Desactivar');
    }

    Livewire::actingAs(Usuario::factory()->admin()->create())->test(Personas::class)
        ->assertSee('Nueva persona')
        ->assertSee('Editar')
        ->assertSee('Desactivar')
        ->assertSeeHtml('id="activo"');
});

it('RN-24: el admin desactiva y reactiva una persona', function () {
    $admin = Usuario::factory()->admin()->create();
    $persona = Persona::factory()->create();

    $prueba = Livewire::actingAs($admin)->test(Personas::class);

    $prueba->call('alternarActivo', $persona->id)
        ->assertDispatched('aviso', tipo: 'exito', mensaje: 'Persona desactivada');
    expect($persona->fresh()->activo)->toBeFalse();

    $prueba->call('alternarActivo', $persona->id)
        ->assertDispatched('aviso', tipo: 'exito', mensaje: 'Persona reactivada');
    expect($persona->fresh()->activo)->toBeTrue();
});

it('RN-24: captura y consulta no pueden desactivar una persona', function (RolUsuario $rol) {
    $persona = Persona::factory()->create();

    Livewire::actingAs(Usuario::factory()->create(['rol' => $rol]))->test(Personas::class)
        ->call('alternarActivo', $persona->id)
        ->assertForbidden();

    expect($persona->fresh()->activo)->toBeTrue();
})->with([RolUsuario::Captura, RolUsuario::Consulta]);

it('RN-21: guardar y desactivar dejan su fila en la bitácora', function () {
    $admin = Usuario::factory()->admin()->create();

    $prueba = Livewire::actingAs($admin)->test(Personas::class)
        ->call('abrir')
        ->set('nombre', 'Auditada')
        ->call('guardar');

    $id = Persona::firstWhere('nombre', 'Auditada')->id;

    expect(DB::table('bitacora')->where('tabla', 'personas')->where('registro_id', $id)->where('accion', 'crear')->exists())->toBeTrue();

    $prueba->call('alternarActivo', $id);

    expect(DB::table('bitacora')->where('tabla', 'personas')->where('registro_id', $id)->where('accion', 'editar')->exists())->toBeTrue();
});

it('RF-04: «Guardar y capturar otro» guarda, vacía el formulario y conserva la búsqueda', function () {
    $admin = Usuario::factory()->admin()->create();

    Livewire::actingAs($admin)->test(Personas::class)
        ->set('buscar', 'Rosa')
        ->call('abrir')
        ->set('nombre', 'Primera')
        ->set('esSocio', true)
        ->call('guardarYCapturarOtro')
        ->assertHasNoErrors()
        ->assertSet('nombre', '')
        ->assertSet('esSocio', false)
        ->assertSet('buscar', 'Rosa');

    expect(Persona::where('nombre', 'Primera')->exists())->toBeTrue();
});

it('RF-02: abrir «Nueva» después de editar deja el formulario limpio', function () {
    $admin = Usuario::factory()->admin()->create();
    $persona = Persona::factory()->socio()->create(['nombre' => 'Editada', 'alias' => 'Ed']);

    Livewire::actingAs($admin)->test(Personas::class)
        ->call('abrir', $persona->id)
        ->call('abrir')
        ->assertSet('personaId', null)
        ->assertSet('nombre', '')
        ->assertSet('alias', null)
        ->assertSet('esSocio', false)
        ->assertSet('activo', true);
});

function prestamoDe(Persona $persona, string $monto = '1000.00', ?string $eliminado = null): int
{
    return DB::table('prestamos')->insertGetId([
        'acreedor_id' => $persona->id,
        'cuenta_id' => Cuenta::factory()->create()->id,
        'fecha' => '2026-01-10',
        'monto' => $monto,
        'deleted_at' => $eliminado,
    ]);
}

function pagoDe(int $prestamoId, string $capital): void
{
    DB::table('prestamo_pagos')->insert([
        'prestamo_id' => $prestamoId,
        'cuenta_id' => DB::table('prestamos')->where('id', $prestamoId)->value('cuenta_id'),
        'fecha' => '2026-02-10',
        'monto_capital' => $capital,
    ]);
}

function esquemaCon(Persona $persona, bool $vigente): void
{
    $esquema = DB::table('esquemas_reparto')->insertGetId(['nombre' => 'Esquema '.fake()->unique()->numerify('####'), 'vigente' => $vigente]);

    DB::table('esquema_reparto_socios')->insert(['esquema_id' => $esquema, 'persona_id' => $persona->id, 'porcentaje' => '50.00']);
}

it('RN-24: no se desactiva una persona con préstamo con saldo y el aviso dice por qué', function () {
    $admin = Usuario::factory()->admin()->create();
    $persona = Persona::factory()->create();
    prestamoDe($persona);

    Livewire::actingAs($admin)->test(Personas::class)
        ->call('alternarActivo', $persona->id)
        ->assertDispatched('aviso', tipo: 'error', mensaje: 'No se puede desactivar: tiene préstamos con saldo')
        ->assertNotDispatched('aviso', tipo: 'exito', mensaje: 'Persona desactivada');

    expect($persona->fresh()->activo)->toBeTrue();
});

it('RN-24: un saldo de 0.01 o menos cuenta como liquidado y 0.02 todavía bloquea', function () {
    $admin = Usuario::factory()->admin()->create();
    $liquidada = Persona::factory()->create();
    $conSaldo = Persona::factory()->create();
    pagoDe(prestamoDe($liquidada), '999.99');
    pagoDe(prestamoDe($conSaldo), '999.98');

    Livewire::actingAs($admin)->test(Personas::class)
        ->call('alternarActivo', $liquidada->id)
        ->assertDispatched('aviso', tipo: 'exito', mensaje: 'Persona desactivada')
        ->call('alternarActivo', $conSaldo->id)
        ->assertDispatched('aviso', tipo: 'error', mensaje: 'No se puede desactivar: tiene préstamos con saldo');

    expect($liquidada->fresh()->activo)->toBeFalse();
    expect($conSaldo->fresh()->activo)->toBeTrue();
});

it('RN-24: un préstamo eliminado no bloquea', function () {
    $admin = Usuario::factory()->admin()->create();
    $persona = Persona::factory()->create();
    prestamoDe($persona, eliminado: '2026-03-01 10:00:00');

    Livewire::actingAs($admin)->test(Personas::class)
        ->call('alternarActivo', $persona->id)
        ->assertDispatched('aviso', tipo: 'exito', mensaje: 'Persona desactivada');

    expect($persona->fresh()->activo)->toBeFalse();
});

it('RN-24: no se desactiva una persona del esquema de reparto vigente, pero sí la de uno anterior', function () {
    $admin = Usuario::factory()->admin()->create();
    $socia = Persona::factory()->socio()->create();
    $anterior = Persona::factory()->socio()->create();
    esquemaCon($socia, vigente: true);
    esquemaCon($anterior, vigente: false);

    Livewire::actingAs($admin)->test(Personas::class)
        ->call('alternarActivo', $socia->id)
        ->assertDispatched('aviso', tipo: 'error', mensaje: 'No se puede desactivar: está en el esquema de reparto vigente')
        ->call('alternarActivo', $anterior->id)
        ->assertDispatched('aviso', tipo: 'exito', mensaje: 'Persona desactivada');

    expect($socia->fresh()->activo)->toBeTrue();
    expect($anterior->fresh()->activo)->toBeFalse();
});

it('RN-24: si hay los dos bloqueos, el aviso los dice juntos', function () {
    $admin = Usuario::factory()->admin()->create();
    $persona = Persona::factory()->socio()->create();
    prestamoDe($persona);
    esquemaCon($persona, vigente: true);

    Livewire::actingAs($admin)->test(Personas::class)
        ->call('alternarActivo', $persona->id)
        ->assertDispatched('aviso', tipo: 'error', mensaje: 'No se puede desactivar: tiene préstamos con saldo y está en el esquema de reparto vigente');
});

it('RN-24: la casilla «Activo» del formulario tampoco se salta el bloqueo', function () {
    $admin = Usuario::factory()->admin()->create();
    $persona = Persona::factory()->create();
    prestamoDe($persona);

    Livewire::actingAs($admin)->test(Personas::class)
        ->call('abrir', $persona->id)
        ->set('activo', false)
        ->call('guardar')
        ->assertHasErrors(['activo'])
        ->assertSee('No se puede desactivar: tiene préstamos con saldo')
        ->assertNotDispatched('aviso', tipo: 'exito', mensaje: 'Guardado');

    expect($persona->fresh()->activo)->toBeTrue();
});

it('RN-24: la casilla «Activo» desactiva a una persona sin bloqueos', function () {
    $admin = Usuario::factory()->admin()->create();
    $persona = Persona::factory()->create();

    Livewire::actingAs($admin)->test(Personas::class)
        ->call('abrir', $persona->id)
        ->set('activo', false)
        ->call('guardar')
        ->assertHasNoErrors();

    expect($persona->fresh()->activo)->toBeFalse();
});

it('RN-24: reactivar no se bloquea, aunque la persona tenga préstamos con saldo', function () {
    $admin = Usuario::factory()->admin()->create();
    $persona = Persona::factory()->inactiva()->create();
    prestamoDe($persona);
    esquemaCon($persona, vigente: true);

    Livewire::actingAs($admin)->test(Personas::class)
        ->call('alternarActivo', $persona->id)
        ->assertDispatched('aviso', tipo: 'exito', mensaje: 'Persona reactivada');

    expect($persona->fresh()->activo)->toBeTrue();
});

it('RN-24: editar a una persona con préstamo con saldo, sin cambiar su estado, guarda sin error', function () {
    $admin = Usuario::factory()->admin()->create();
    $persona = Persona::factory()->create(['alias' => 'Antes']);
    prestamoDe($persona);

    Livewire::actingAs($admin)->test(Personas::class)
        ->call('abrir', $persona->id)
        ->set('alias', 'Después')
        ->call('guardar')
        ->assertHasNoErrors();

    expect($persona->fresh()->alias)->toBe('Después');
    expect($persona->fresh()->activo)->toBeTrue();
});

it('RF-22: editar carga «Es socio» y «Activo» tal como están en la persona', function () {
    $admin = Usuario::factory()->admin()->create();
    $persona = Persona::factory()->socio()->inactiva()->create();

    Livewire::actingAs($admin)->test(Personas::class)
        ->call('abrir', $persona->id)
        ->assertSet('esSocio', true)
        ->assertSet('activo', false);
});

it('RF-22: si el rol cambia con el formulario abierto, guardar una edición ya no se permite', function () {
    $admin = Usuario::factory()->admin()->create();
    $persona = Persona::factory()->create(['alias' => null]);

    $prueba = Livewire::actingAs($admin)->test(Personas::class)
        ->call('abrir', $persona->id)
        ->set('alias', 'Colado');

    $this->actingAs(Usuario::factory()->create(['rol' => RolUsuario::Captura]));

    $prueba->call('guardar')->assertForbidden();

    expect($persona->fresh()->alias)->toBeNull();
});
