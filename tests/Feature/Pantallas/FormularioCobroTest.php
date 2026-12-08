<?php

use App\Enums\AccionBitacora;
use App\Enums\RolUsuario;
use App\Livewire\Cobros\ListaCobros;
use App\Models\Bitacora;
use App\Models\Cobro;
use App\Models\Cuenta;
use App\Models\Factura;
use App\Models\Usuario;
use Livewire\Features\SupportLockedProperties\CannotUpdateLockedPropertyException;
use Livewire\Livewire;

function usuarioDeFormularioCobro(RolUsuario $rol): Usuario
{
    return Usuario::factory()->create(['rol' => $rol]);
}

/** Llena el modal con un cobro válido; `$cambios` pisa cualquier campo. */
function llenarCobro(mixed $componente, Factura $factura, Cuenta $cuenta, array $cambios = []): mixed
{
    $campos = [
        'facturaId' => $factura->id,
        'fecha' => '2025-04-20',
        'cuentaId' => $cuenta->id,
        'importe' => '400.00',
        'iva' => '64.00',
        'formaPago' => '03',
        ...$cambios,
    ];

    foreach ($campos as $campo => $valor) {
        $componente->set($campo, $valor);
    }

    return $componente;
}

// ── Acceso ───────────────────────────────────────────────────────────────────

it('RF-43: «Nuevo cobro» y las acciones de cada fila siguen la Policy', function (RolUsuario $rol, bool $crea, bool $edita, bool $borra) {
    $factura = Factura::factory()->create();
    Cobro::factory()->create(['factura_id' => $factura->id]);

    $c = Livewire::actingAs(usuarioDeFormularioCobro($rol))->test(ListaCobros::class);

    $crea ? $c->assertSee('Nuevo cobro') : $c->assertDontSee('Nuevo cobro');
    $edita ? $c->assertSeeHtml('wire:click="abrir(') : $c->assertDontSeeHtml('wire:click="abrir(');
    $borra ? $c->assertSeeHtml('wire:click="confirmarBorrado(') : $c->assertDontSeeHtml('wire:click="confirmarBorrado(');
})->with([
    'admin' => [RolUsuario::Admin, true, true, true],
    'captura' => [RolUsuario::Captura, true, true, false],
    'consulta' => [RolUsuario::Consulta, false, false, false],
]);

it('RF-43: consulta no puede abrir el formulario ni guardar aunque llame los métodos', function () {
    $factura = Factura::factory()->create();
    $cobro = Cobro::factory()->create(['factura_id' => $factura->id]);

    $consulta = usuarioDeFormularioCobro(RolUsuario::Consulta);

    Livewire::actingAs($consulta)->test(ListaCobros::class)->call('abrir')->assertForbidden();
    Livewire::actingAs($consulta)->test(ListaCobros::class)->call('abrir', $cobro->id)->assertForbidden();
    Livewire::actingAs($consulta)->test(ListaCobros::class)->call('guardar')->assertForbidden();
});

// ── Alta ─────────────────────────────────────────────────────────────────────

it('RF-43: al elegir la factura se propone el saldo sin IVA y su IVA', function () {
    $factura = Factura::factory()->create(['importe' => '1000.00']);
    Cuenta::factory()->banco()->create();

    Livewire::actingAs(usuarioDeFormularioCobro(RolUsuario::Captura))->test(ListaCobros::class)
        ->call('abrir')
        ->set('facturaId', $factura->id)
        ->assertSet('importe', '1000.00')
        ->assertSet('iva', '160.00');
});

it('RN-06: con un cobro previo se propone el saldo que falta y el IVA que falta', function () {
    $factura = Factura::factory()->create(['importe' => '1000.00']);
    Cobro::factory()->conImporte('400.00', '64.00')->create(['factura_id' => $factura->id]);

    Livewire::actingAs(usuarioDeFormularioCobro(RolUsuario::Captura))->test(ListaCobros::class)
        ->call('abrir')
        ->set('facturaId', $factura->id)
        ->assertSet('importe', '600.00')
        ->assertSet('iva', '96.00');
});

it('RN-06: un cobro parcial propone el IVA por porcentaje y cambiar el importe lo recalcula', function () {
    $factura = Factura::factory()->create(['importe' => '1000.00']);

    Livewire::actingAs(usuarioDeFormularioCobro(RolUsuario::Captura))->test(ListaCobros::class)
        ->call('abrir')
        ->set('facturaId', $factura->id)
        ->set('importe', '250')
        ->assertSet('iva', '40.00')
        ->set('importe', '1,000.00')
        ->assertSet('iva', '160.00');
});

it('RF-43: el alta viene con hoy, la cuenta del cobro anterior y transferencia', function () {
    $otra = Cuenta::factory()->create();
    Cuenta::factory()->banco()->create();
    Cobro::factory()->create(['cuenta_id' => $otra->id]);

    Livewire::actingAs(usuarioDeFormularioCobro(RolUsuario::Captura))->test(ListaCobros::class)
        ->call('abrir')
        ->assertSet('fecha', now('America/Mexico_City')->toDateString())
        ->assertSet('cuentaId', $otra->id)
        ->assertSet('formaPago', '03');
});

it('RF-43: sin cobros previos se propone la cuenta de banco', function () {
    Cuenta::factory()->create();
    $banco = Cuenta::factory()->banco()->create();

    Livewire::actingAs(usuarioDeFormularioCobro(RolUsuario::Captura))->test(ListaCobros::class)
        ->call('abrir')
        ->assertSet('cuentaId', $banco->id);
});

it('RF-43: captura guarda un cobro, avisa «Guardado» y el nuevo saldo y situación de la factura', function () {
    $factura = Factura::factory()->create(['folio' => 'F-COB', 'importe' => '1000.00']);
    $cuenta = Cuenta::factory()->banco()->create();

    $c = Livewire::actingAs(usuarioDeFormularioCobro(RolUsuario::Captura))->test(ListaCobros::class)
        ->call('abrir');

    llenarCobro($c, $factura, $cuenta, ['referencia' => 'RASTREO-1', 'notas' => 'Primer pago'])
        ->call('guardar')
        ->assertHasNoErrors()
        ->assertSet('errorRegla', null)
        ->assertDispatched('aviso', tipo: 'exito', mensaje: 'Guardado')
        ->assertDispatched('aviso', tipo: 'exito', mensaje: 'Factura F-COB: saldo $696.00 · Parcial')
        ->assertDispatched('cerrar-modal', nombre: 'cobro');

    $cobro = Cobro::where('factura_id', $factura->id)->firstOrFail();
    expect($cobro->importe)->toBe('400.00')
        ->and($cobro->iva)->toBe('64.00')
        ->and($cobro->cuenta_id)->toBe($cuenta->id)
        ->and($cobro->forma_pago)->toBe('03')
        ->and($cobro->referencia)->toBe('RASTREO-1')
        ->and($cobro->notas)->toBe('Primer pago');
    expect(Bitacora::where('tabla', 'cobros')->where('registro_id', $cobro->id)->where('accion', AccionBitacora::Crear)->exists())->toBeTrue();
});

it('RF-43: el importe con comas se guarda sin ellas y el IVA vacío queda en 0', function () {
    $factura = Factura::factory()->create(['importe' => '5000.00']);
    $cuenta = Cuenta::factory()->create();

    $c = Livewire::actingAs(usuarioDeFormularioCobro(RolUsuario::Captura))->test(ListaCobros::class)->call('abrir');

    llenarCobro($c, $factura, $cuenta, ['importe' => '1,234.50', 'iva' => ''])->call('guardar')->assertHasNoErrors();

    $cobro = Cobro::where('factura_id', $factura->id)->firstOrFail();
    expect($cobro->importe)->toBe('1234.50')->and($cobro->iva)->toBe('0.00');
});

it('RF-43: factura, fecha, cuenta, importe y forma de pago son obligatorios', function () {
    Livewire::actingAs(usuarioDeFormularioCobro(RolUsuario::Captura))->test(ListaCobros::class)
        ->call('abrir')
        ->set('facturaId', null)
        ->set('fecha', '')
        ->set('cuentaId', null)
        ->set('importe', '')
        ->set('formaPago', '')
        ->call('guardar')
        ->assertHasErrors(['facturaId' => 'required', 'fecha' => 'required', 'cuentaId' => 'required', 'importe' => 'required', 'formaPago' => 'required']);

    expect(Cobro::count())->toBe(0);
});

it('RF-43: importe, IVA, forma de pago, UUID, referencia y notas se validan bajo el campo', function () {
    $factura = Factura::factory()->create();
    $cuenta = Cuenta::factory()->create();

    $c = Livewire::actingAs(usuarioDeFormularioCobro(RolUsuario::Captura))->test(ListaCobros::class)->call('abrir');

    llenarCobro($c, $factura, $cuenta, [
        'importe' => 'mucho',
        'iva' => 'poco',
        'formaPago' => '77',
        'complementoUuid' => 'no-es-uuid',
        'referencia' => str_repeat('x', 81),
        'notas' => str_repeat('y', 256),
    ])->call('guardar')
        ->assertHasErrors(['importe', 'iva', 'formaPago', 'complementoUuid', 'referencia', 'notas']);

    expect(Cobro::count())->toBe(0);
});

it('RF-43: una cuenta inactiva se rechaza', function () {
    $factura = Factura::factory()->create();
    $inactiva = Cuenta::factory()->create(['activa' => false]);

    $c = Livewire::actingAs(usuarioDeFormularioCobro(RolUsuario::Captura))->test(ListaCobros::class)->call('abrir');

    llenarCobro($c, $factura, $inactiva)->call('guardar')->assertHasErrors(['cuentaId']);
});

it('RN-05: un cobro que excede el saldo muestra la regla sobre el formulario y no guarda', function () {
    $factura = Factura::factory()->create(['importe' => '1000.00']);
    $cuenta = Cuenta::factory()->create();

    $c = Livewire::actingAs(usuarioDeFormularioCobro(RolUsuario::Captura))->test(ListaCobros::class)->call('abrir');

    llenarCobro($c, $factura, $cuenta, ['importe' => '2000.00', 'iva' => '0'])
        ->call('guardar')
        ->assertSet('errorRegla', 'El cobro excede el saldo pendiente de la factura (saldo: $1000.00).')
        ->assertNotDispatched('cerrar-modal');

    expect(Cobro::count())->toBe(0);
});

it('RN-05: un cobro anterior a la emisión o a una factura cancelada no se guarda', function () {
    $factura = Factura::factory()->create(['fecha_emision' => '2025-04-01']);
    $cancelada = Factura::factory()->cancelada()->create();
    $cuenta = Cuenta::factory()->create();

    $c = Livewire::actingAs(usuarioDeFormularioCobro(RolUsuario::Captura))->test(ListaCobros::class)->call('abrir');

    llenarCobro($c, $factura, $cuenta, ['fecha' => '2025-03-15'])->call('guardar');
    $c->assertSet('errorRegla', 'La fecha del cobro no puede ser anterior a la fecha de emisión de la factura.');

    llenarCobro($c, $cancelada, $cuenta)->call('guardar');
    $c->assertSet('errorRegla', 'No se puede registrar un cobro en una factura cancelada.');

    expect(Cobro::count())->toBe(0);
});

it('RN-04: el UUID del complemento se guarda en minúsculas y en una PPD se explica cuándo registrarlo', function () {
    $factura = Factura::factory()->ppd()->create(['importe' => '1000.00']);
    $cuenta = Cuenta::factory()->create();

    $c = Livewire::actingAs(usuarioDeFormularioCobro(RolUsuario::Captura))->test(ListaCobros::class)
        ->call('abrir')
        ->set('facturaId', $factura->id)
        ->assertSeeHtml('data-campo="aviso-ppd"');

    llenarCobro($c, $factura, $cuenta, ['complementoUuid' => 'C0C0C0C0-1111-4222-8333-444455556666'])->call('guardar')->assertHasNoErrors();

    expect(Cobro::firstOrFail()->complemento_uuid)->toBe('c0c0c0c0-1111-4222-8333-444455556666');
});

it('RN-04: un cobro PPD sin complemento se guarda y queda pendiente', function () {
    $factura = Factura::factory()->ppd()->create(['importe' => '1000.00']);
    $cuenta = Cuenta::factory()->create();

    $c = Livewire::actingAs(usuarioDeFormularioCobro(RolUsuario::Captura))->test(ListaCobros::class)->call('abrir');

    llenarCobro($c, $factura, $cuenta)->call('guardar')->assertHasNoErrors();

    expect(Cobro::firstOrFail()->complemento_uuid)->toBeNull();
    $c->set('filtros.complemento', 'pendiente')->assertSee($factura->folio);
});

it('RF-43: el saldo de la factura elegida se muestra en el formulario', function () {
    $factura = Factura::factory()->create(['importe' => '1000.00']);
    Cobro::factory()->conImporte('400.00', '64.00')->create(['factura_id' => $factura->id]);

    Livewire::actingAs(usuarioDeFormularioCobro(RolUsuario::Captura))->test(ListaCobros::class)
        ->call('abrir')
        ->set('facturaId', $factura->id)
        ->assertSeeHtml('data-campo="saldo-factura"')
        ->assertSee('Saldo pendiente sin IVA: $600.00')
        ->assertSee('Total pendiente: $696.00');
});

it('RF-43: solo se ofrecen facturas emitidas con saldo', function () {
    Factura::factory()->create(['folio' => 'F-CON-SALDO']);
    Factura::factory()->cancelada()->create(['folio' => 'F-CANCELADA']);
    $pagada = Factura::factory()->create(['folio' => 'F-PAGADA', 'importe' => '100.00']);
    Cobro::factory()->conImporte('100.00', '16.00')->create(['factura_id' => $pagada->id]);

    Livewire::actingAs(usuarioDeFormularioCobro(RolUsuario::Captura))->test(ListaCobros::class)
        ->call('abrir')
        ->assertSeeHtml('F-CON-SALDO ·')
        ->assertDontSeeHtml('F-CANCELADA ·')
        ->assertDontSeeHtml('F-PAGADA ·');
});

it('RF-43: el id del cobro en edición no se puede alterar desde el navegador', function () {
    $c = Livewire::actingAs(usuarioDeFormularioCobro(RolUsuario::Captura))->test(ListaCobros::class)->call('abrir');

    expect(fn () => $c->set('cobroId', 5))->toThrow(CannotUpdateLockedPropertyException::class);
});

// ── Cobrar desde la factura ──────────────────────────────────────────────────

it('RF-43: /cobros?factura=ID abre el alta con esa factura y lo propuesto', function () {
    $factura = Factura::factory()->create(['importe' => '1000.00']);

    Livewire::actingAs(usuarioDeFormularioCobro(RolUsuario::Captura))
        ->withQueryParams(['factura' => (string) $factura->id])
        ->test(ListaCobros::class)
        ->assertSet('facturaId', $factura->id)
        ->assertSet('importe', '1000.00')
        ->assertSet('iva', '160.00')
        ->assertSet('abrirAlCargar', true)
        ->assertSeeHtml("nombre: 'cobro'");
});

it('RF-43: consulta o una factura que no existe no abren el alta desde el enlace', function () {
    $factura = Factura::factory()->create();

    Livewire::actingAs(usuarioDeFormularioCobro(RolUsuario::Consulta))
        ->withQueryParams(['factura' => (string) $factura->id])
        ->test(ListaCobros::class)
        ->assertSet('abrirAlCargar', false);

    Livewire::actingAs(usuarioDeFormularioCobro(RolUsuario::Captura))
        ->withQueryParams(['factura' => '999999'])
        ->test(ListaCobros::class)
        ->assertSet('abrirAlCargar', false)
        ->assertSet('facturaId', null);
});

it('RF-43: «Cobrar» aparece en facturas y en el detalle solo si el rol puede y hay saldo', function () {
    $conSaldo = Factura::factory()->create(['folio' => 'F-SALDO']);
    $pagada = Factura::factory()->create(['folio' => 'F-LIQUIDADA', 'importe' => '100.00']);
    Cobro::factory()->conImporte('100.00', '16.00')->create(['factura_id' => $pagada->id]);
    $cancelada = Factura::factory()->cancelada()->create();

    $captura = usuarioDeFormularioCobro(RolUsuario::Captura);
    $this->actingAs($captura)->get('/facturas')
        ->assertSee(route('cobros', ['factura' => $conSaldo->id]), false)
        ->assertDontSee(route('cobros', ['factura' => $pagada->id]), false)
        ->assertDontSee(route('cobros', ['factura' => $cancelada->id]), false);

    $this->actingAs($captura)->get(route('facturas.ver', $conSaldo))->assertSee(route('cobros', ['factura' => $conSaldo->id]), false);
    $this->actingAs($captura)->get(route('facturas.ver', $pagada))->assertDontSee('Cobrar');

    $consulta = usuarioDeFormularioCobro(RolUsuario::Consulta);
    $this->actingAs($consulta)->get('/facturas')->assertDontSee(route('cobros', ['factura' => $conSaldo->id]), false);
    $this->actingAs($consulta)->get(route('facturas.ver', $conSaldo))->assertDontSee('Cobrar');
});

// ── Edición ──────────────────────────────────────────────────────────────────

it('RF-43: editar carga el cobro y guarda los cambios, con la factura fija', function () {
    $factura = Factura::factory()->create(['importe' => '1000.00']);
    $otra = Factura::factory()->create();
    $cobro = Cobro::factory()->conImporte('400.00', '64.00')->create(['factura_id' => $factura->id, 'referencia' => 'ANTES', 'fecha' => '2025-04-20']);

    $c = Livewire::actingAs(usuarioDeFormularioCobro(RolUsuario::Captura))->test(ListaCobros::class)
        ->call('abrir', $cobro->id)
        ->assertSet('cobroId', $cobro->id)
        ->assertSet('facturaId', $factura->id)
        ->assertSet('fecha', '2025-04-20')
        ->assertSet('importe', '400.00')
        ->assertSet('iva', '64.00')
        ->assertSet('referencia', 'ANTES');

    $c->set('referencia', 'DESPUES')->set('importe', '500.00')->set('iva', '80.00')
        ->set('facturaId', $otra->id)
        ->call('guardar')
        ->assertHasNoErrors()
        ->assertDispatched('aviso', tipo: 'exito', mensaje: 'Guardado');

    $cobro->refresh();
    expect($cobro->referencia)->toBe('DESPUES')
        ->and($cobro->importe)->toBe('500.00')
        ->and($cobro->factura_id)->toBe($factura->id);
    expect(Bitacora::where('tabla', 'cobros')->where('registro_id', $cobro->id)->where('accion', AccionBitacora::Editar)->exists())->toBeTrue();
});

it('RN-05: al editar no se cuenta dos veces el importe del propio cobro', function () {
    $factura = Factura::factory()->create(['importe' => '1000.00']);
    $cobro = Cobro::factory()->conImporte('1000.00', '160.00')->create(['factura_id' => $factura->id]);

    Livewire::actingAs(usuarioDeFormularioCobro(RolUsuario::Captura))->test(ListaCobros::class)
        ->call('abrir', $cobro->id)
        ->set('referencia', 'SIN-CAMBIO-DE-IMPORTE')
        ->call('guardar')
        ->assertHasNoErrors()
        ->assertSet('errorRegla', null);

    expect($cobro->fresh()->referencia)->toBe('SIN-CAMBIO-DE-IMPORTE');
});

it('DEC-12: si otra persona modificó el cobro, avisa y no guarda', function () {
    $factura = Factura::factory()->create();
    $cobro = Cobro::factory()->create(['factura_id' => $factura->id, 'referencia' => 'ORIGINAL']);

    $c = Livewire::actingAs(usuarioDeFormularioCobro(RolUsuario::Captura))->test(ListaCobros::class)
        ->call('abrir', $cobro->id);

    $this->travel(2)->seconds();
    $cobro->update(['notas' => 'Cambiado por otra persona']);

    $c->set('referencia', 'MIO')
        ->call('guardar')
        ->assertSet('errorRegla', 'Otra persona modificó este registro mientras lo editabas. Recarga para ver los cambios');

    expect($cobro->fresh()->referencia)->toBe('ORIGINAL');
});

// ── Borrado (RN-20) ──────────────────────────────────────────────────────────

it('RN-20: el admin borra un cobro con confirmación, avisa el nuevo saldo y queda en bitácora', function () {
    $factura = Factura::factory()->create(['folio' => 'F-BORRA', 'importe' => '1000.00']);
    $cobro = Cobro::factory()->conImporte('400.00', '64.00')->create(['factura_id' => $factura->id, 'fecha' => '2025-04-20']);

    Livewire::actingAs(usuarioDeFormularioCobro(RolUsuario::Admin))->test(ListaCobros::class)
        ->call('confirmarBorrado', $cobro->id)
        ->assertSet('porBorrar', $cobro->id)
        ->assertSet('resumenPorBorrar', 'Cobro de F-BORRA del 20/04/2025 por $464.00')
        ->call('borrar')
        ->assertSet('porBorrar', null)
        ->assertDispatched('aviso', tipo: 'exito', mensaje: 'Eliminado')
        ->assertDispatched('aviso', fn (string $evento, array $params): bool => str_contains((string) ($params['mensaje'] ?? ''), 'Factura F-BORRA: saldo $1,160.00'));

    expect(Cobro::find($cobro->id))->toBeNull()
        ->and(Cobro::withTrashed()->find($cobro->id))->not->toBeNull();
    expect(Bitacora::where('tabla', 'cobros')->where('registro_id', $cobro->id)->where('accion', AccionBitacora::Eliminar)->exists())->toBeTrue();
});

it('RN-20: captura y consulta no pueden borrar aunque llamen los métodos', function (RolUsuario $rol) {
    $factura = Factura::factory()->create();
    $cobro = Cobro::factory()->create(['factura_id' => $factura->id]);

    Livewire::actingAs(usuarioDeFormularioCobro($rol))->test(ListaCobros::class)
        ->call('confirmarBorrado', $cobro->id)
        ->assertForbidden();

    expect(Cobro::find($cobro->id))->not->toBeNull();
})->with([RolUsuario::Captura, RolUsuario::Consulta]);

it('RN-20: el cobro por borrar no se puede alterar desde el navegador', function () {
    $factura = Factura::factory()->create();
    $cobro = Cobro::factory()->create(['factura_id' => $factura->id]);

    $c = Livewire::actingAs(usuarioDeFormularioCobro(RolUsuario::Admin))->test(ListaCobros::class)
        ->call('confirmarBorrado', $cobro->id);

    expect(fn () => $c->set('porBorrar', 999))->toThrow(CannotUpdateLockedPropertyException::class);
});

it('RN-20: confirmar el borrado sin haberlo preparado no hace nada', function () {
    $factura = Factura::factory()->create();
    $cobro = Cobro::factory()->create(['factura_id' => $factura->id]);

    Livewire::actingAs(usuarioDeFormularioCobro(RolUsuario::Admin))->test(ListaCobros::class)
        ->call('borrar')
        ->assertNotDispatched('aviso');

    expect(Cobro::find($cobro->id))->not->toBeNull();
});
