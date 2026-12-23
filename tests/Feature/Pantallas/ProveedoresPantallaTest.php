<?php

use App\Enums\RolUsuario;
use App\Livewire\Catalogos\Proveedores;
use App\Models\Proveedor;
use App\Models\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;

uses(RefreshDatabase::class);

/** Inserta una cuenta por pagar del proveedor y devuelve su id (la fábrica de la cuenta llega con GAD-119). */
function insertarCuentaPorPagarDeProveedor(Proveedor $proveedor, string $importe = '5000.00', string $iva = '800.00', string $estatus = 'vigente'): int
{
    return DB::table('cuentas_por_pagar')->insertGetId([
        'proveedor_id' => $proveedor->id,
        'fecha' => '2026-01-01',
        'importe' => $importe,
        'iva' => $iva,
        'estatus' => $estatus,
    ]);
}

it('RF-23: un invitado que pide /proveedores va al inicio de sesión', function () {
    $this->get('/proveedores')->assertRedirect(route('login'));
});

it('RF-23: los tres roles ven la lista de proveedores', function (RolUsuario $rol) {
    Proveedor::factory()->create(['nombre' => 'Aceros del Bajío']);

    $this->actingAs(Usuario::factory()->create(['rol' => $rol]))->get('/proveedores')
        ->assertOk()
        ->assertSee('Aceros del Bajío');
})->with([RolUsuario::Admin, RolUsuario::Captura, RolUsuario::Consulta]);

it('RF-23: la lista muestra nombre, RFC, teléfono, días de crédito, saldo por pagar y estado', function () {
    $admin = Usuario::factory()->admin()->create();
    $proveedor = Proveedor::factory()->create([
        'nombre' => 'Cementos del Centro',
        'rfc' => 'CCE010101AB1',
        'telefono' => '474 555 0101',
        'dias_credito' => 30,
    ]);
    insertarCuentaPorPagarDeProveedor($proveedor, '10000.00', '1600.00');
    Proveedor::factory()->inactivo()->create(['nombre' => 'Fletes Rápidos']);

    Livewire::actingAs($admin)->test(Proveedores::class)
        ->assertSee('Cementos del Centro')
        ->assertSee('CCE010101AB1')
        ->assertSee('474 555 0101')
        ->assertSee('30')
        ->assertSee('11,600.00')
        ->assertSee('Inactivo')
        ->assertSee('2 registros');
});

it('RN-16: el saldo por pagar suma solo las cuentas vigentes y resta lo pagado', function () {
    $admin = Usuario::factory()->admin()->create();
    $proveedor = Proveedor::factory()->create(['nombre' => 'Con Deuda']);
    $sinDeuda = Proveedor::factory()->create(['nombre' => 'Sin Deuda']);

    $cuentaId = insertarCuentaPorPagarDeProveedor($proveedor, '5000.00', '800.00');
    insertarCuentaPorPagarDeProveedor($proveedor, '2000.00', '0.00');
    insertarCuentaPorPagarDeProveedor($proveedor, '99999.00', '0.00', 'cancelada');

    $categoriaId = DB::table('categorias')->insertGetId(['nombre' => 'TEST-prov-saldo', 'grupo' => 'otros', 'activa' => true]);
    $bancoId = DB::table('cuentas')->insertGetId(['nombre' => 'TEST-prov-caja', 'tipo' => 'caja']);
    DB::table('gastos')->insert([
        'fecha' => '2026-01-15',
        'concepto' => 'Pago parcial',
        'importe_con_iva' => '1000.00',
        'estatus_revision' => 'sin_revisar',
        'categoria_id' => $categoriaId,
        'cuenta_id' => $bancoId,
        'cuenta_por_pagar_id' => $cuentaId,
    ]);

    Livewire::actingAs($admin)->test(Proveedores::class)
        ->assertViewHas('proveedores', function ($proveedores) {
            return (float) $proveedores->firstWhere('nombre', 'Con Deuda')->saldo_por_pagar === 6800.0
                && (float) $proveedores->firstWhere('nombre', 'Sin Deuda')->saldo_por_pagar === 0.0;
        });

    expect($sinDeuda->bloqueosParaDesactivar())->toBeEmpty();
});

it('RF-01: la búsqueda filtra por nombre y el filtro de estado por activo', function () {
    $admin = Usuario::factory()->admin()->create();
    Proveedor::factory()->create(['nombre' => 'Grava y Arena']);
    Proveedor::factory()->inactivo()->create(['nombre' => 'Maderas Lagos']);

    Livewire::actingAs($admin)->test(Proveedores::class)
        ->set('buscar', 'Grava')
        ->assertSee('Grava y Arena')
        ->assertDontSee('Maderas Lagos')
        ->set('buscar', '')
        ->set('filtros.estado', 'inactivo')
        ->assertSee('Maderas Lagos')
        ->assertDontSee('Grava y Arena');
});

it('RF-23: se ordena por saldo por pagar y por días de crédito', function () {
    $admin = Usuario::factory()->admin()->create();
    $a = Proveedor::factory()->create(['nombre' => 'Proveedor A', 'dias_credito' => 60]);
    $b = Proveedor::factory()->create(['nombre' => 'Proveedor B', 'dias_credito' => 15]);
    insertarCuentaPorPagarDeProveedor($a, '100.00', '0.00');
    insertarCuentaPorPagarDeProveedor($b, '900.00', '0.00');

    Livewire::actingAs($admin)->test(Proveedores::class)
        ->call('ordenarPor', 'saldo')
        ->assertSeeInOrder(['Proveedor A', 'Proveedor B'])
        ->call('ordenarPor', 'saldo')
        ->assertSeeInOrder(['Proveedor B', 'Proveedor A'])
        ->call('ordenarPor', 'credito')
        ->assertSeeInOrder(['Proveedor B', 'Proveedor A']);
});

it('RF-23: captura crea un proveedor, el RFC se guarda en mayúsculas y avisa «Guardado»', function () {
    $captura = Usuario::factory()->create(['rol' => RolUsuario::Captura]);

    Livewire::actingAs($captura)->test(Proveedores::class)
        ->call('abrir')
        ->set('nombre', '  Ferretería Lagos  ')
        ->set('rfc', ' fla010101ab1 ')
        ->set('telefono', '474 555 0202')
        ->set('diasCredito', '45')
        ->set('notas', 'Entrega en obra')
        ->call('guardar')
        ->assertHasNoErrors()
        ->assertDispatched('aviso', tipo: 'exito', mensaje: 'Guardado')
        ->assertDispatched('cerrar-modal', nombre: 'proveedor');

    $proveedor = Proveedor::firstWhere('nombre', 'Ferretería Lagos');

    expect($proveedor->rfc)->toBe('FLA010101AB1')
        ->and($proveedor->telefono)->toBe('474 555 0202')
        ->and($proveedor->dias_credito)->toBe(45)
        ->and($proveedor->notas)->toBe('Entrega en obra')
        ->and($proveedor->activo)->toBeTrue();
});

it('RF-23: RFC, teléfono, días de crédito y notas vacíos se guardan como nulos', function () {
    $admin = Usuario::factory()->admin()->create();

    Livewire::actingAs($admin)->test(Proveedores::class)
        ->call('abrir')
        ->set('nombre', 'Solo nombre')
        ->set('rfc', '  ')
        ->set('telefono', '')
        ->set('diasCredito', '')
        ->set('notas', ' ')
        ->call('guardar')
        ->assertHasNoErrors();

    $proveedor = Proveedor::firstWhere('nombre', 'Solo nombre');

    expect($proveedor->rfc)->toBeNull()
        ->and($proveedor->telefono)->toBeNull()
        ->and($proveedor->dias_credito)->toBeNull()
        ->and($proveedor->notas)->toBeNull();
});

it('RF-23: el nombre es obligatorio, de hasta 140 caracteres y único', function () {
    $admin = Usuario::factory()->admin()->create();
    Proveedor::factory()->create(['nombre' => 'Peña Hermanos']);

    Livewire::actingAs($admin)->test(Proveedores::class)
        ->call('abrir')
        ->set('nombre', '')
        ->call('guardar')
        ->assertHasErrors(['nombre' => 'required'])
        ->set('nombre', str_repeat('a', 141))
        ->call('guardar')
        ->assertHasErrors(['nombre' => 'max'])
        ->set('nombre', 'PEÑA HERMANOS')
        ->call('guardar')
        ->assertHasErrors(['nombre' => 'unique'])
        ->assertSee('Ya existe un registro con ese nombre');

    expect(Proveedor::count())->toBe(1);
});

it('RF-23: el RFC admite 12 o 13 caracteres con formato SAT y rechaza lo demás', function (string $rfc, bool $valido) {
    $admin = Usuario::factory()->admin()->create();

    $prueba = Livewire::actingAs($admin)->test(Proveedores::class)
        ->call('abrir')
        ->set('nombre', 'Proveedor RFC')
        ->set('rfc', $rfc)
        ->call('guardar');

    $valido ? $prueba->assertHasNoErrors() : $prueba->assertHasErrors(['rfc']);
})->with([
    'persona moral de 12' => ['ABC010101AB1', true],
    'persona física de 13' => ['ABCD010101AB1', true],
    'en minúsculas' => ['abc010101ab1', true],
    'muy corto' => ['ABC0101', false],
    'muy largo' => ['ABCD010101AB12', false],
    'sin fecha' => ['ABCDEFGHIJKL', false],
]);

it('RF-23: los días de crédito son un entero de 0 a 365', function (string $dias, bool $valido) {
    $admin = Usuario::factory()->admin()->create();

    $prueba = Livewire::actingAs($admin)->test(Proveedores::class)
        ->call('abrir')
        ->set('nombre', 'Proveedor crédito')
        ->set('diasCredito', $dias)
        ->call('guardar');

    $valido ? $prueba->assertHasNoErrors() : $prueba->assertHasErrors(['diasCredito']);
})->with([
    'cero' => ['0', true],
    'el máximo' => ['365', true],
    'vacío' => ['', true],
    'negativo' => ['-1', false],
    'más de un año' => ['366', false],
    'con letras' => ['abc', false],
    'con decimales' => ['1.5', false],
]);

it('RF-23: el teléfono admite 30 caracteres y las notas 255', function () {
    $admin = Usuario::factory()->admin()->create();

    Livewire::actingAs($admin)->test(Proveedores::class)
        ->call('abrir')
        ->set('nombre', 'Largos')
        ->set('telefono', str_repeat('1', 31))
        ->set('notas', str_repeat('n', 256))
        ->call('guardar')
        ->assertHasErrors(['telefono' => 'max', 'notas' => 'max'])
        ->set('telefono', str_repeat('1', 30))
        ->set('notas', str_repeat('n', 255))
        ->call('guardar')
        ->assertHasNoErrors();
});

it('RF-23: editar carga el proveedor, conserva su propio nombre y guarda los cambios', function () {
    $admin = Usuario::factory()->admin()->create();
    $proveedor = Proveedor::factory()->create(['nombre' => 'Eléctrica Norte', 'dias_credito' => 15]);

    Livewire::actingAs($admin)->test(Proveedores::class)
        ->call('abrir', $proveedor->id)
        ->assertSet('nombre', 'Eléctrica Norte')
        ->assertSet('diasCredito', '15')
        ->set('diasCredito', '30')
        ->call('guardar')
        ->assertHasNoErrors()
        ->assertDispatched('aviso', tipo: 'exito', mensaje: 'Guardado');

    expect($proveedor->fresh()->dias_credito)->toBe(30);
});

it('DEC-12: si otra persona modificó el proveedor, avisa y no guarda', function () {
    $admin = Usuario::factory()->admin()->create();
    $proveedor = Proveedor::factory()->create(['telefono' => 'Original']);

    $prueba = Livewire::actingAs($admin)->test(Proveedores::class)
        ->call('abrir', $proveedor->id)
        ->set('telefono', 'Mío');

    Proveedor::whereKey($proveedor->id)->update(['updated_at' => now()->addMinute()]);

    $prueba->call('guardar')
        ->assertSet('errorRegla', 'Otra persona modificó este registro mientras lo editabas. Recarga para ver los cambios')
        ->assertNotDispatched('aviso');

    expect($proveedor->fresh()->telefono)->toBe('Original');
});

it('RF-23: consulta no puede abrir el formulario ni guardar', function () {
    $consulta = Usuario::factory()->consulta()->create();
    $proveedor = Proveedor::factory()->create(['nombre' => 'Intacto']);

    Livewire::actingAs($consulta)->test(Proveedores::class)->call('abrir')->assertForbidden();
    Livewire::actingAs($consulta)->test(Proveedores::class)->call('abrir', $proveedor->id)->assertForbidden();
    Livewire::actingAs($consulta)->test(Proveedores::class)->set('nombre', 'Colado')->call('guardar')->assertForbidden();

    expect(Proveedor::where('nombre', 'Colado')->exists())->toBeFalse();
});

it('RF-23: «Nuevo proveedor» y las acciones de cada fila solo aparecen a quien puede usarlas', function () {
    Proveedor::factory()->create(['nombre' => 'Visible']);

    Livewire::actingAs(Usuario::factory()->consulta()->create())->test(Proveedores::class)
        ->assertSee('Visible')
        ->assertDontSee('Nuevo proveedor')
        ->assertDontSee('Editar')
        ->assertDontSee('Desactivar');

    Livewire::actingAs(Usuario::factory()->create(['rol' => RolUsuario::Captura]))->test(Proveedores::class)
        ->assertSee('Nuevo proveedor')
        ->assertSee('Editar')
        ->assertDontSee('Desactivar')
        ->assertDontSeeHtml('id="activo"');

    Livewire::actingAs(Usuario::factory()->admin()->create())->test(Proveedores::class)
        ->assertSee('Nuevo proveedor')
        ->assertSee('Editar')
        ->assertSee('Desactivar')
        ->assertSeeHtml('id="activo"');
});

it('RN-24: el admin desactiva y reactiva un proveedor sin tocar lo ya registrado', function () {
    $admin = Usuario::factory()->admin()->create();
    $proveedor = Proveedor::factory()->create();
    $cuentaId = insertarCuentaPorPagarDeProveedor($proveedor, '100.00', '0.00', 'cancelada');

    $prueba = Livewire::actingAs($admin)->test(Proveedores::class);

    $prueba->call('alternarActivo', $proveedor->id)
        ->assertDispatched('aviso', tipo: 'exito', mensaje: 'Proveedor desactivado');
    expect($proveedor->fresh()->activo)->toBeFalse();
    expect(DB::table('cuentas_por_pagar')->where('id', $cuentaId)->exists())->toBeTrue();

    $prueba->call('alternarActivo', $proveedor->id)
        ->assertDispatched('aviso', tipo: 'exito', mensaje: 'Proveedor reactivado');
    expect($proveedor->fresh()->activo)->toBeTrue();
});

it('RN-24: no se desactiva un proveedor con cuentas por pagar con saldo y el aviso dice por qué', function () {
    $admin = Usuario::factory()->admin()->create();
    $proveedor = Proveedor::factory()->create();
    insertarCuentaPorPagarDeProveedor($proveedor);

    Livewire::actingAs($admin)->test(Proveedores::class)
        ->call('alternarActivo', $proveedor->id)
        ->assertDispatched('aviso', tipo: 'error', mensaje: 'No se puede desactivar: tiene cuentas por pagar con saldo');

    expect($proveedor->fresh()->activo)->toBeTrue();
});

it('RN-24: tampoco se desactiva con la casilla «Activo» del formulario si tiene saldo', function () {
    $admin = Usuario::factory()->admin()->create();
    $proveedor = Proveedor::factory()->create();
    insertarCuentaPorPagarDeProveedor($proveedor);

    Livewire::actingAs($admin)->test(Proveedores::class)
        ->call('abrir', $proveedor->id)
        ->set('activo', false)
        ->call('guardar')
        ->assertHasErrors(['activo'])
        ->assertSee('No se puede desactivar: tiene cuentas por pagar con saldo');

    expect($proveedor->fresh()->activo)->toBeTrue();
});

it('RN-24: una cuenta cancelada no bloquea y reactivar nunca se bloquea', function () {
    $admin = Usuario::factory()->admin()->create();
    $proveedor = Proveedor::factory()->create();
    insertarCuentaPorPagarDeProveedor($proveedor, '5000.00', '800.00', 'cancelada');

    $prueba = Livewire::actingAs($admin)->test(Proveedores::class)
        ->call('alternarActivo', $proveedor->id)
        ->assertDispatched('aviso', tipo: 'exito', mensaje: 'Proveedor desactivado');

    insertarCuentaPorPagarDeProveedor($proveedor);

    $prueba->call('alternarActivo', $proveedor->id)
        ->assertDispatched('aviso', tipo: 'exito', mensaje: 'Proveedor reactivado');

    expect($proveedor->fresh()->activo)->toBeTrue();
});

it('RN-24: el admin puede dar de alta un proveedor inactivo, porque aún no tiene cuentas por pagar', function () {
    $admin = Usuario::factory()->admin()->create();

    Livewire::actingAs($admin)->test(Proveedores::class)
        ->call('abrir')
        ->set('nombre', 'Proveedor en pausa')
        ->set('activo', false)
        ->call('guardar')
        ->assertHasNoErrors();

    expect(Proveedor::firstWhere('nombre', 'Proveedor en pausa')->activo)->toBeFalse();
});

it('RN-24: captura y consulta no pueden desactivar un proveedor', function (RolUsuario $rol) {
    $proveedor = Proveedor::factory()->create();

    Livewire::actingAs(Usuario::factory()->create(['rol' => $rol]))->test(Proveedores::class)
        ->call('alternarActivo', $proveedor->id)
        ->assertForbidden();

    expect($proveedor->fresh()->activo)->toBeTrue();
})->with([RolUsuario::Captura, RolUsuario::Consulta]);

it('RN-24: captura edita un proveedor pero no puede cambiar su estado desde el formulario', function () {
    $captura = Usuario::factory()->create(['rol' => RolUsuario::Captura]);
    $proveedor = Proveedor::factory()->create(['activo' => true]);

    Livewire::actingAs($captura)->test(Proveedores::class)
        ->call('abrir', $proveedor->id)
        ->set('activo', false)
        ->set('telefono', '474 000 0000')
        ->call('guardar')
        ->assertHasNoErrors();

    expect($proveedor->fresh()->activo)->toBeTrue()
        ->and($proveedor->fresh()->telefono)->toBe('474 000 0000');
});

it('RN-21: guardar y desactivar dejan su fila en la bitácora', function () {
    $admin = Usuario::factory()->admin()->create();

    $prueba = Livewire::actingAs($admin)->test(Proveedores::class)
        ->call('abrir')
        ->set('nombre', 'Auditado SA')
        ->call('guardar');

    $id = Proveedor::firstWhere('nombre', 'Auditado SA')->id;

    expect(DB::table('bitacora')->where('tabla', 'proveedores')->where('registro_id', $id)->where('accion', 'crear')->exists())->toBeTrue();

    $prueba->call('alternarActivo', $id);

    expect(DB::table('bitacora')->where('tabla', 'proveedores')->where('registro_id', $id)->where('accion', 'editar')->exists())->toBeTrue();
});

it('RF-04: «Guardar y capturar otro» guarda, vacía el formulario y conserva la búsqueda', function () {
    $admin = Usuario::factory()->admin()->create();

    Livewire::actingAs($admin)->test(Proveedores::class)
        ->set('buscar', 'x')
        ->call('abrir')
        ->set('nombre', 'Primero')
        ->set('diasCredito', '10')
        ->call('guardarYCapturarOtro')
        ->assertHasNoErrors()
        ->assertSet('nombre', '')
        ->assertSet('diasCredito', null)
        ->assertSet('activo', true)
        ->assertSet('buscar', 'x')
        ->assertNotDispatched('cerrar-modal');

    expect(Proveedor::where('nombre', 'Primero')->exists())->toBeTrue();
});

it('RF-02: abrir «Nuevo» después de editar deja el formulario limpio', function () {
    $admin = Usuario::factory()->admin()->create();
    $proveedor = Proveedor::factory()->create(['nombre' => 'Editado', 'rfc' => 'ABC010101AB1', 'dias_credito' => 20]);

    Livewire::actingAs($admin)->test(Proveedores::class)
        ->call('abrir', $proveedor->id)
        ->call('abrir')
        ->assertSet('proveedorId', null)
        ->assertSet('nombre', '')
        ->assertSet('rfc', null)
        ->assertSet('diasCredito', null)
        ->assertSet('activo', true);
});

it('RF-23: en las tarjetas de móvil «día de crédito» va en singular solo con uno', function () {
    $admin = Usuario::factory()->admin()->create();
    Proveedor::factory()->create(['nombre' => 'Sin Crédito']);
    Proveedor::factory()->create(['nombre' => 'Un Día', 'dias_credito' => 1]);
    Proveedor::factory()->create(['nombre' => 'Treinta Días', 'dias_credito' => 30]);

    Livewire::actingAs($admin)->test(Proveedores::class)
        ->assertSee('Sin crédito definido')
        ->assertSee('1 día de crédito')
        ->assertDontSee('1 días de crédito')
        ->assertSee('30 días de crédito');
});
