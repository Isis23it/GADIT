<?php

use App\Enums\RolUsuario;
use App\Enums\TipoCuenta;
use App\Livewire\Catalogos\Cuentas;
use App\Models\Cuenta;
use App\Models\Persona;
use App\Models\Usuario;
use App\Support\Formato;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;

uses(RefreshDatabase::class);

function cuentaConSaldo(string $monto, string $nombre = 'Caja chica', string $fecha = '2026-01-01'): Cuenta
{
    return Cuenta::factory()->caja()->conSaldoInicial($monto, $fecha)->create(['nombre' => $nombre]);
}

it('RF-26: un invitado que pide /cuentas va al inicio de sesión', function () {
    $this->get('/cuentas')->assertRedirect(route('login'));
});

it('RF-26: admin y consulta ven la lista; captura no entra a la pantalla', function () {
    Cuenta::factory()->create(['nombre' => 'Caja Alejandra']);

    foreach ([RolUsuario::Admin, RolUsuario::Consulta] as $rol) {
        $this->actingAs(Usuario::factory()->create(['rol' => $rol]))->get('/cuentas')
            ->assertOk()
            ->assertSee('Caja Alejandra');
    }

    $this->actingAs(Usuario::factory()->create(['rol' => RolUsuario::Captura]))->get('/cuentas')->assertForbidden();
});

it('RF-26: la lista muestra nombre, tipo, custodio, saldo actual y estado', function () {
    $admin = Usuario::factory()->admin()->create();
    $persona = Persona::factory()->create(['nombre' => 'Alejandra Ruiz']);
    Cuenta::factory()->banco()->conSaldoInicial('2500.50', '2026-01-01')->create(['nombre' => 'Banco del Bajío', 'persona_id' => $persona->id]);
    Cuenta::factory()->caja()->inactiva()->create(['nombre' => 'Caja vieja']);

    Livewire::actingAs($admin)->test(Cuentas::class)
        ->assertSee('Banco del Bajío')
        ->assertSee('Banco')
        ->assertSee('Alejandra Ruiz')
        ->assertSee(Formato::moneda('2500.50'))
        ->assertSee('Caja vieja')
        ->assertSee('Inactiva')
        ->assertSee('2 registros');
});

it('RF-26: consulta ve los saldos pero ningún botón de escritura', function () {
    cuentaConSaldo('800.00', 'Caja visible');

    Livewire::actingAs(Usuario::factory()->create(['rol' => RolUsuario::Consulta]))->test(Cuentas::class)
        ->assertSee('Caja visible')
        ->assertSee(Formato::moneda('800.00'))
        ->assertDontSee('Nueva cuenta')
        ->assertDontSee('Editar')
        ->assertDontSee('Desactivar');

    Livewire::actingAs(Usuario::factory()->admin()->create())->test(Cuentas::class)
        ->assertSee('Nueva cuenta')
        ->assertSee('Editar')
        ->assertSee('Desactivar');
});

it('RN-14: un saldo negativo se pinta en rojo y no bloquea nada', function () {
    cuentaConSaldo('-300.00', 'Caja en rojo');
    cuentaConSaldo('300.00', 'Caja en azul');

    Livewire::actingAs(Usuario::factory()->admin()->create())->test(Cuentas::class)
        ->assertSee(Formato::moneda('-300.00'))
        ->assertSeeHtml('text-red-700');
});

it('RF-01: la búsqueda filtra por nombre y los filtros por tipo y estado', function () {
    $admin = Usuario::factory()->admin()->create();
    Cuenta::factory()->banco()->create(['nombre' => 'Banco del Bajío']);
    Cuenta::factory()->caja()->create(['nombre' => 'Caja GPE']);
    Cuenta::factory()->caja()->inactiva()->create(['nombre' => 'Caja vieja']);

    Livewire::actingAs($admin)->test(Cuentas::class)
        ->set('buscar', 'Baj')
        ->assertSee('Banco del Bajío')
        ->assertDontSee('Caja GPE')
        ->set('buscar', '')
        ->set('filtros.tipo', 'caja')
        ->assertSee('Caja GPE')
        ->assertDontSee('Banco del Bajío')
        ->set('filtros.tipo', '')
        ->set('filtros.estado', 'inactiva')
        ->assertSee('Caja vieja')
        ->assertDontSee('Caja GPE');
});

it('RF-26: el admin crea una cuenta con el nombre sin espacios sobrantes y avisa «Guardado»', function () {
    $admin = Usuario::factory()->admin()->create();
    $persona = Persona::factory()->create();

    Livewire::actingAs($admin)->test(Cuentas::class)
        ->call('abrir')
        ->assertSet('saldoInicial', '0.00')
        ->assertSet('activa', true)
        ->set('nombre', '  Caja Norte  ')
        ->set('tipo', 'caja')
        ->set('personaId', (string) $persona->id)
        ->set('notas', '  Para viáticos  ')
        ->call('guardar')
        ->assertHasNoErrors()
        ->assertDispatched('aviso', tipo: 'exito', mensaje: 'Guardado')
        ->assertDispatched('cerrar-modal', nombre: 'cuenta');

    $cuenta = Cuenta::firstWhere('nombre', 'Caja Norte');

    expect($cuenta->tipo)->toBe(TipoCuenta::Caja);
    expect($cuenta->persona_id)->toBe($persona->id);
    expect($cuenta->saldo_inicial)->toBe('0.00');
    expect($cuenta->fecha_saldo_inicial)->toBeNull();
    expect($cuenta->notas)->toBe('Para viáticos');
});

it('RF-26: el custodio es opcional', function () {
    Livewire::actingAs(Usuario::factory()->admin()->create())->test(Cuentas::class)
        ->call('abrir')
        ->set('nombre', 'Sin custodio')
        ->set('tipo', 'banco')
        ->call('guardar')
        ->assertHasNoErrors();

    expect(Cuenta::firstWhere('nombre', 'Sin custodio')->persona_id)->toBeNull();
});

it('RF-26: el nombre es obligatorio, de hasta 100 caracteres y único', function () {
    $admin = Usuario::factory()->admin()->create();
    Cuenta::factory()->create(['nombre' => 'Caja GPE']);

    Livewire::actingAs($admin)->test(Cuentas::class)
        ->call('abrir')
        ->set('tipo', 'caja')
        ->set('nombre', '')
        ->call('guardar')
        ->assertHasErrors(['nombre' => 'required'])
        ->set('nombre', str_repeat('a', 101))
        ->call('guardar')
        ->assertHasErrors(['nombre' => 'max'])
        ->set('nombre', 'Caja GPE')
        ->call('guardar')
        ->assertHasErrors(['nombre' => 'unique'])
        ->assertSee('Ya existe un registro con ese nombre')
        ->set('nombre', str_repeat('a', 100))
        ->call('guardar')
        ->assertHasNoErrors();
});

it('RF-26: el tipo es obligatorio y debe ser banco, caja o intermediario', function () {
    Livewire::actingAs(Usuario::factory()->admin()->create())->test(Cuentas::class)
        ->call('abrir')
        ->set('nombre', 'Sin tipo')
        ->call('guardar')
        ->assertHasErrors(['tipo' => 'required'])
        ->assertSee('Elige un tipo')
        ->set('tipo', 'inventado')
        ->call('guardar')
        ->assertHasErrors(['tipo']);

    expect(Cuenta::where('nombre', 'Sin tipo')->exists())->toBeFalse();
});

it('RF-26: el custodio debe ser una persona que existe', function () {
    Livewire::actingAs(Usuario::factory()->admin()->create())->test(Cuentas::class)
        ->call('abrir')
        ->set('nombre', 'Custodio falso')
        ->set('tipo', 'caja')
        ->set('personaId', '99999')
        ->call('guardar')
        ->assertHasErrors(['personaId']);
});

it('RF-26: el saldo inicial puede ser negativo y se guarda como texto exacto, aceptando comas', function () {
    $admin = Usuario::factory()->admin()->create();

    Livewire::actingAs($admin)->test(Cuentas::class)
        ->call('abrir')
        ->set('nombre', 'Con deuda')
        ->set('tipo', 'intermediario')
        ->set('saldoInicial', '-1,250.55')
        ->set('fechaSaldoInicial', '2026-01-31')
        ->call('guardar')
        ->assertHasNoErrors();

    $cuenta = Cuenta::firstWhere('nombre', 'Con deuda');

    expect($cuenta->saldo_inicial)->toBe('-1250.55');
    expect($cuenta->fecha_saldo_inicial->toDateString())->toBe('2026-01-31');
});

it('DEC-03: el saldo inicial solo acepta importes válidos con dos decimales como máximo', function (string $valor) {
    Livewire::actingAs(Usuario::factory()->admin()->create())->test(Cuentas::class)
        ->call('abrir')
        ->set('nombre', 'Importe malo')
        ->set('tipo', 'caja')
        ->set('saldoInicial', $valor)
        ->set('fechaSaldoInicial', '2026-01-01')
        ->call('guardar')
        ->assertHasErrors(['saldoInicial']);

    expect(Cuenta::where('nombre', 'Importe malo')->exists())->toBeFalse();
})->with(['', 'abc', '10.999', '1e5', '1,000,000,000,000.00']);

it('RF-26: la fecha del saldo es obligatoria solo si el saldo no es 0', function () {
    Livewire::actingAs(Usuario::factory()->admin()->create())->test(Cuentas::class)
        ->call('abrir')
        ->set('nombre', 'Con saldo')
        ->set('tipo', 'caja')
        ->set('saldoInicial', '500.00')
        ->set('fechaSaldoInicial', '')
        ->call('guardar')
        ->assertHasErrors(['fechaSaldoInicial' => 'required'])
        ->set('fechaSaldoInicial', 'no-es-fecha')
        ->call('guardar')
        ->assertHasErrors(['fechaSaldoInicial'])
        ->set('fechaSaldoInicial', '2026-02-01')
        ->call('guardar')
        ->assertHasNoErrors();

    Livewire::actingAs(Usuario::factory()->admin()->create())->test(Cuentas::class)
        ->call('abrir')
        ->set('nombre', 'Saldo cero')
        ->set('tipo', 'caja')
        ->set('saldoInicial', '0.00')
        ->set('fechaSaldoInicial', '')
        ->call('guardar')
        ->assertHasNoErrors();
});

it('RF-26: las notas son de hasta 255 caracteres', function () {
    Livewire::actingAs(Usuario::factory()->admin()->create())->test(Cuentas::class)
        ->call('abrir')
        ->set('nombre', 'Con notas')
        ->set('tipo', 'caja')
        ->set('notas', str_repeat('n', 256))
        ->call('guardar')
        ->assertHasErrors(['notas' => 'max'])
        ->set('notas', str_repeat('n', 255))
        ->call('guardar')
        ->assertHasNoErrors();
});

it('RF-26: editar sin tocar el saldo guarda directo y conserva su propio nombre', function () {
    $admin = Usuario::factory()->admin()->create();
    $cuenta = cuentaConSaldo('1000.00', 'Caja GPE');

    Livewire::actingAs($admin)->test(Cuentas::class)
        ->call('abrir', $cuenta->id)
        ->assertSet('nombre', 'Caja GPE')
        ->assertSet('tipo', 'caja')
        ->assertSet('saldoInicial', '1000.00')
        ->assertSet('fechaSaldoInicial', '2026-01-01')
        ->set('notas', 'Actualizada')
        ->call('guardar')
        ->assertHasNoErrors()
        ->assertSet('confirmandoSaldo', false)
        ->assertDispatched('aviso', tipo: 'exito', mensaje: 'Guardado');

    expect($cuenta->fresh()->notas)->toBe('Actualizada');
});

it('RF-26: escribir el mismo importe de otra forma no cuenta como cambio y no pide confirmar', function () {
    $cuenta = cuentaConSaldo('1000.00');

    Livewire::actingAs(Usuario::factory()->admin()->create())->test(Cuentas::class)
        ->call('abrir', $cuenta->id)
        ->set('saldoInicial', '1,000')
        ->call('guardar')
        ->assertSet('confirmandoSaldo', false)
        ->assertDispatched('aviso', tipo: 'exito', mensaje: 'Guardado');
});

it('RF-26: cambiar el saldo inicial al editar pide confirmar y solo guarda al confirmar', function () {
    $cuenta = cuentaConSaldo('1000.00');

    $prueba = Livewire::actingAs(Usuario::factory()->admin()->create())->test(Cuentas::class)
        ->call('abrir', $cuenta->id)
        ->set('saldoInicial', '1500.00')
        ->call('guardar')
        ->assertSet('confirmandoSaldo', true)
        ->assertNotDispatched('aviso')
        ->assertNotDispatched('cerrar-modal')
        ->assertSee('Cambiar el saldo inicial o su fecha cambia el saldo actual de esta cuenta, que hoy es $1,000.00. ¿Continuar?');

    expect($cuenta->fresh()->saldo_inicial)->toBe('1000.00');

    $prueba->call('confirmarCambioDeSaldo')
        ->assertHasNoErrors()
        ->assertDispatched('aviso', tipo: 'exito', mensaje: 'Guardado')
        ->assertDispatched('cerrar-modal', nombre: 'cuenta');

    expect($cuenta->fresh()->saldo_inicial)->toBe('1500.00');
});

it('RF-26: cambiar solo la fecha del saldo también pide confirmar', function () {
    $cuenta = cuentaConSaldo('1000.00');

    Livewire::actingAs(Usuario::factory()->admin()->create())->test(Cuentas::class)
        ->call('abrir', $cuenta->id)
        ->set('fechaSaldoInicial', '2026-03-01')
        ->call('guardar')
        ->assertSet('confirmandoSaldo', true)
        ->assertNotDispatched('aviso');

    expect($cuenta->fresh()->fecha_saldo_inicial->toDateString())->toBe('2026-01-01');
});

it('RF-26: «Guardar y capturar otro» tampoco se salta la confirmación al editar', function () {
    $cuenta = cuentaConSaldo('1000.00');

    Livewire::actingAs(Usuario::factory()->admin()->create())->test(Cuentas::class)
        ->call('abrir', $cuenta->id)
        ->set('saldoInicial', '1.00')
        ->call('guardarYCapturarOtro')
        ->assertSet('confirmandoSaldo', true)
        ->assertNotDispatched('aviso');

    expect($cuenta->fresh()->saldo_inicial)->toBe('1000.00');
});

it('RF-26: tocar el saldo o la fecha después del aviso invalida la confirmación', function () {
    $cuenta = cuentaConSaldo('1000.00');

    Livewire::actingAs(Usuario::factory()->admin()->create())->test(Cuentas::class)
        ->call('abrir', $cuenta->id)
        ->set('saldoInicial', '1500.00')
        ->call('guardar')
        ->assertSet('confirmandoSaldo', true)
        ->set('saldoInicial', '1600.00')
        ->assertSet('confirmandoSaldo', false)
        ->call('guardar')
        ->assertSet('confirmandoSaldo', true)
        ->set('fechaSaldoInicial', '2026-04-01')
        ->assertSet('confirmandoSaldo', false);

    expect($cuenta->fresh()->saldo_inicial)->toBe('1000.00');
});

it('RF-26: si el formulario tiene errores, se muestran antes de pedir la confirmación', function () {
    $cuenta = cuentaConSaldo('1000.00');

    Livewire::actingAs(Usuario::factory()->admin()->create())->test(Cuentas::class)
        ->call('abrir', $cuenta->id)
        ->set('nombre', '')
        ->set('saldoInicial', '1500.00')
        ->call('guardar')
        ->assertHasErrors(['nombre' => 'required'])
        ->assertSet('confirmandoSaldo', false);
});

it('RF-26: «Volver» cierra el aviso sin guardar y conserva lo capturado', function () {
    $cuenta = cuentaConSaldo('1000.00');

    Livewire::actingAs(Usuario::factory()->admin()->create())->test(Cuentas::class)
        ->call('abrir', $cuenta->id)
        ->set('saldoInicial', '1500.00')
        ->call('guardar')
        ->call('cancelarCambioDeSaldo')
        ->assertSet('confirmandoSaldo', false)
        ->assertSet('saldoInicial', '1500.00')
        ->assertNotDispatched('aviso');

    expect($cuenta->fresh()->saldo_inicial)->toBe('1000.00');
});

it('RN-14: confirmar el cambio de saldo inicial deja en la bitácora el antes y el después', function () {
    $admin = Usuario::factory()->admin()->create();
    $cuenta = cuentaConSaldo('1000.00');

    Livewire::actingAs($admin)->test(Cuentas::class)
        ->call('abrir', $cuenta->id)
        ->set('saldoInicial', '1500.00')
        ->set('fechaSaldoInicial', '2026-03-01')
        ->call('guardar')
        ->call('confirmarCambioDeSaldo');

    $fila = DB::table('bitacora')->where('tabla', 'cuentas')->where('registro_id', $cuenta->id)->where('accion', 'editar')->first();

    expect($fila)->not->toBeNull();
    expect($fila->usuario_id)->toBe($admin->id);
    $antes = json_decode($fila->antes, true);
    $despues = json_decode($fila->despues, true);

    expect($antes['saldo_inicial'])->toBe('1000.00');
    expect($antes['fecha_saldo_inicial'])->toStartWith('2026-01-01');
    expect($despues['saldo_inicial'])->toBe('1500.00');
    expect($despues['fecha_saldo_inicial'])->toStartWith('2026-03-01');
});

it('RF-26: captura y consulta no pueden abrir el formulario ni guardar', function (RolUsuario $rol) {
    $cuenta = Cuenta::factory()->create(['nombre' => 'Intacta']);

    Livewire::actingAs(Usuario::factory()->create(['rol' => $rol]))->test(Cuentas::class)->call('abrir')->assertForbidden();
    Livewire::actingAs(Usuario::factory()->create(['rol' => $rol]))->test(Cuentas::class)->call('abrir', $cuenta->id)->assertForbidden();
    Livewire::actingAs(Usuario::factory()->create(['rol' => $rol]))->test(Cuentas::class)->set('nombre', 'Colada')->set('tipo', 'caja')->call('guardar')->assertForbidden();

    expect(Cuenta::where('nombre', 'Colada')->exists())->toBeFalse();
})->with([RolUsuario::Captura, RolUsuario::Consulta]);

it('RN-24: el admin desactiva y reactiva una cuenta con saldo 0', function () {
    $cuenta = Cuenta::factory()->create();

    $prueba = Livewire::actingAs(Usuario::factory()->admin()->create())->test(Cuentas::class);

    $prueba->call('alternarActivo', $cuenta->id)
        ->assertDispatched('aviso', tipo: 'exito', mensaje: 'Cuenta desactivada');
    expect($cuenta->fresh()->activa)->toBeFalse();

    $prueba->call('alternarActivo', $cuenta->id)
        ->assertDispatched('aviso', tipo: 'exito', mensaje: 'Cuenta reactivada');
    expect($cuenta->fresh()->activa)->toBeTrue();
});

it('RN-24: no se desactiva una cuenta con saldo distinto de 0 y el mensaje dice por qué', function (string $saldo) {
    $cuenta = cuentaConSaldo($saldo);

    Livewire::actingAs(Usuario::factory()->admin()->create())->test(Cuentas::class)
        ->call('alternarActivo', $cuenta->id)
        ->assertDispatched('aviso', tipo: 'error', mensaje: 'No se puede desactivar: la cuenta tiene un saldo de '.Formato::moneda($saldo).'. Déjala en $0.00 antes de desactivarla');

    expect($cuenta->fresh()->activa)->toBeTrue();
})->with(['positivo' => '250.00', 'negativo' => '-75.50']);

it('RN-24: tampoco se desactiva con la casilla «Activa» del formulario si tiene saldo', function () {
    $cuenta = cuentaConSaldo('250.00');

    Livewire::actingAs(Usuario::factory()->admin()->create())->test(Cuentas::class)
        ->call('abrir', $cuenta->id)
        ->set('activa', false)
        ->call('guardar')
        ->assertHasErrors(['activa'])
        ->assertNotDispatched('aviso', tipo: 'exito', mensaje: 'Guardado');

    expect($cuenta->fresh()->activa)->toBeTrue();
});

it('RN-24: una cuenta con saldo 0 se desactiva desde la casilla del formulario', function () {
    $cuenta = Cuenta::factory()->create();

    Livewire::actingAs(Usuario::factory()->admin()->create())->test(Cuentas::class)
        ->call('abrir', $cuenta->id)
        ->set('activa', false)
        ->call('guardar')
        ->assertHasNoErrors();

    expect($cuenta->fresh()->activa)->toBeFalse();
});

it('RN-24: reactivar una cuenta inactiva con saldo sí se permite', function () {
    $cuenta = Cuenta::factory()->inactiva()->conSaldoInicial('90.00', '2026-01-01')->create();

    Livewire::actingAs(Usuario::factory()->admin()->create())->test(Cuentas::class)
        ->call('alternarActivo', $cuenta->id)
        ->assertDispatched('aviso', tipo: 'exito', mensaje: 'Cuenta reactivada');

    expect($cuenta->fresh()->activa)->toBeTrue();
});

it('RN-24: captura y consulta no pueden desactivar una cuenta', function (RolUsuario $rol) {
    $cuenta = Cuenta::factory()->create();

    Livewire::actingAs(Usuario::factory()->create(['rol' => $rol]))->test(Cuentas::class)
        ->call('alternarActivo', $cuenta->id)
        ->assertForbidden();

    expect($cuenta->fresh()->activa)->toBeTrue();
})->with([RolUsuario::Captura, RolUsuario::Consulta]);

it('RN-21: crear y desactivar una cuenta dejan su fila en la bitácora', function () {
    $prueba = Livewire::actingAs(Usuario::factory()->admin()->create())->test(Cuentas::class)
        ->call('abrir')
        ->set('nombre', 'Auditada')
        ->set('tipo', 'banco')
        ->call('guardar');

    $id = Cuenta::firstWhere('nombre', 'Auditada')->id;

    expect(DB::table('bitacora')->where('tabla', 'cuentas')->where('registro_id', $id)->where('accion', 'crear')->exists())->toBeTrue();

    $prueba->call('alternarActivo', $id);

    expect(DB::table('bitacora')->where('tabla', 'cuentas')->where('registro_id', $id)->where('accion', 'editar')->exists())->toBeTrue();
});

it('RF-04: «Guardar y capturar otro» guarda, vacía el formulario y conserva la búsqueda', function () {
    Livewire::actingAs(Usuario::factory()->admin()->create())->test(Cuentas::class)
        ->set('buscar', 'Caj')
        ->call('abrir')
        ->set('nombre', 'Primera')
        ->set('tipo', 'caja')
        ->call('guardarYCapturarOtro')
        ->assertHasNoErrors()
        ->assertSet('nombre', '')
        ->assertSet('tipo', '')
        ->assertSet('saldoInicial', '0.00')
        ->assertSet('buscar', 'Caj');

    expect(Cuenta::where('nombre', 'Primera')->exists())->toBeTrue();
});

it('RF-02: abrir «Nueva» después de editar deja el formulario limpio', function () {
    $cuenta = cuentaConSaldo('1000.00', 'Editada');

    Livewire::actingAs(Usuario::factory()->admin()->create())->test(Cuentas::class)
        ->call('abrir', $cuenta->id)
        ->set('saldoInicial', '5.00')
        ->call('guardar')
        ->assertSet('confirmandoSaldo', true)
        ->call('abrir')
        ->assertSet('cuentaId', null)
        ->assertSet('nombre', '')
        ->assertSet('tipo', '')
        ->assertSet('personaId', '')
        ->assertSet('saldoInicial', '0.00')
        ->assertSet('fechaSaldoInicial', '')
        ->assertSet('activa', true)
        ->assertSet('confirmandoSaldo', false);
});

it('DEC-12: si otra persona modificó la cuenta, avisa y no guarda', function () {
    $cuenta = Cuenta::factory()->create(['nombre' => 'Original']);

    $prueba = Livewire::actingAs(Usuario::factory()->admin()->create())->test(Cuentas::class)
        ->call('abrir', $cuenta->id)
        ->set('nombre', 'Mío');

    Cuenta::whereKey($cuenta->id)->update(['updated_at' => now()->addMinute()]);

    $prueba->call('guardar')
        ->assertSet('errorRegla', 'Otra persona modificó este registro mientras lo editabas. Recarga para ver los cambios')
        ->assertNotDispatched('aviso');

    expect($cuenta->fresh()->nombre)->toBe('Original');
});

it('RF-26: si el rol cambia con el formulario abierto, guardar una edición ya no se permite', function () {
    $cuenta = Cuenta::factory()->create(['nombre' => 'Original']);

    $prueba = Livewire::actingAs(Usuario::factory()->admin()->create())->test(Cuentas::class)
        ->call('abrir', $cuenta->id)
        ->set('nombre', 'Colada');

    $this->actingAs(Usuario::factory()->create(['rol' => RolUsuario::Captura]));

    $prueba->call('guardar')->assertForbidden();

    expect($cuenta->fresh()->nombre)->toBe('Original');
});
