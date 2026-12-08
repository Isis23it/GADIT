<?php

use App\Enums\RolUsuario;
use App\Livewire\Cobros\ComplementosPendientes;
use App\Models\Cobro;
use App\Models\Factura;
use App\Models\Usuario;
use Livewire\Livewire;

function uuidDeComplemento(): string
{
    return 'C0C0C0C0-1111-4222-8333-444455556666';
}

function usuarioDeComplementos(RolUsuario $rol = RolUsuario::Captura): Usuario
{
    return Usuario::factory()->create(['rol' => $rol]);
}

function cobroPpdPendiente(string $folio, string $fecha = '2025-04-15'): Cobro
{
    $factura = Factura::factory()->ppd()->create(['folio' => $folio]);

    return Cobro::factory()->create(['factura_id' => $factura->id, 'fecha' => $fecha, 'complemento_uuid' => null]);
}

it('RF-44: la ruta responde a todos los roles y pide sesión', function () {
    $this->get('/complementos-pendientes')->assertRedirect(route('login'));

    foreach (RolUsuario::cases() as $rol) {
        $this->actingAs(usuarioDeComplementos($rol))->get('/complementos-pendientes')->assertOk()->assertSee('Complementos pendientes');
    }
});

it('RF-44: lista solo cobros de facturas PPD sin complemento, del más antiguo al más reciente', function () {
    cobroPpdPendiente('F-NUEVO', '2025-06-01');
    cobroPpdPendiente('F-VIEJO', '2025-03-01');
    $conComplemento = Factura::factory()->ppd()->create(['folio' => 'F-YA-TIENE']);
    Cobro::factory()->conComplemento('aaaaaaaa-1111-4222-8333-444455556666')->create(['factura_id' => $conComplemento->id]);
    $pue = Factura::factory()->pue()->create(['folio' => 'F-PUE']);
    Cobro::factory()->create(['factura_id' => $pue->id]);

    Livewire::actingAs(usuarioDeComplementos())->test(ComplementosPendientes::class)
        ->assertSeeInOrder(['F-VIEJO', 'F-NUEVO'])
        ->assertDontSee('F-YA-TIENE')
        ->assertDontSee('F-PUE');
});

it('RF-44: muestra folio, UUID de la factura, cliente, fecha, monto, forma de pago y días', function () {
    $factura = Factura::factory()->ppd()->create(['folio' => 'F-DATOS', 'uuid' => '12345678-aaaa-4bbb-8ccc-1234567890ab']);
    Cobro::factory()->create(['factura_id' => $factura->id, 'fecha' => now('America/Mexico_City')->subDays(10)->toDateString()]);

    Livewire::actingAs(usuarioDeComplementos())->test(ComplementosPendientes::class)
        ->assertSee('F-DATOS')
        ->assertSee('12345678-aaaa-4bbb-8ccc-1234567890ab')
        ->assertSee('$116.00')
        ->assertSee('10 días');
});

it('RF-44: sin pendientes lo dice en el conteo', function () {
    Livewire::actingAs(usuarioDeComplementos())->test(ComplementosPendientes::class)->assertSee('0 registros');
});

it('RF-44: busca por folio y el conteo y la suma siguen lo filtrado', function () {
    cobroPpdPendiente('F-UNO');
    cobroPpdPendiente('F-DOS');

    Livewire::actingAs(usuarioDeComplementos())->test(ComplementosPendientes::class)
        ->assertSee('2 registros')
        ->assertSee('Suma: $232.00')
        ->set('buscar', 'F-UNO')
        ->assertSee('1 registro')
        ->assertSee('Suma: $116.00')
        ->assertDontSee('F-DOS');
});

it('PEN-12: sin configuración no se resalta; con ella se resaltan los de N días o más', function () {
    cobroPpdPendiente('F-ANTIGUO', now('America/Mexico_City')->subDays(40)->toDateString());

    $c = Livewire::actingAs(usuarioDeComplementos())->test(ComplementosPendientes::class);
    expect($c->html())->not->toContain('data-alerta');

    config(['gadit.complemento_alerta_dias' => 30]);
    $c = Livewire::actingAs(usuarioDeComplementos())->test(ComplementosPendientes::class);
    expect($c->html())->toContain('data-alerta="si"');

    config(['gadit.complemento_alerta_dias' => 60]);
    $c = Livewire::actingAs(usuarioDeComplementos())->test(ComplementosPendientes::class);
    expect($c->html())->not->toContain('data-alerta');
});

it('RF-44: «Registrar complemento» y las casillas solo las ven quienes pueden editar cobros', function (RolUsuario $rol, bool $ve) {
    cobroPpdPendiente('F-ROL');

    $c = Livewire::actingAs(usuarioDeComplementos($rol))->test(ComplementosPendientes::class);
    $ve ? $c->assertSee('Registrar complemento')->assertSeeHtml('type="checkbox"') : $c->assertDontSee('Registrar complemento')->assertDontSeeHtml('type="checkbox"');
})->with([
    'admin' => [RolUsuario::Admin, true],
    'captura' => [RolUsuario::Captura, true],
    'consulta' => [RolUsuario::Consulta, false],
]);

it('RF-44: consulta no puede abrir ni guardar el registro aunque llame los métodos', function () {
    $cobro = cobroPpdPendiente('F-NO');
    $consulta = usuarioDeComplementos(RolUsuario::Consulta);

    Livewire::actingAs($consulta)->test(ComplementosPendientes::class)->set('seleccion', [$cobro->id])->call('abrirRegistro')->assertForbidden();
    Livewire::actingAs($consulta)->test(ComplementosPendientes::class)->set('seleccion', [$cobro->id])->set('complementoUuid', uuidDeComplemento())->call('guardar')->assertForbidden();

    expect($cobro->fresh()->complemento_uuid)->toBeNull();
});

it('RF-44: asigna el mismo UUID, en minúsculas, a varios cobros y los saca de la lista', function () {
    $a = cobroPpdPendiente('F-A');
    $b = cobroPpdPendiente('F-B');
    $c = cobroPpdPendiente('F-C');

    Livewire::actingAs(usuarioDeComplementos())->test(ComplementosPendientes::class)
        ->set('seleccion', [(string) $a->id, (string) $b->id])
        ->call('abrirRegistro')
        ->assertSet('errorRegla', null)
        ->assertDispatched('abrir-modal', nombre: 'complemento')
        ->set('complementoUuid', uuidDeComplemento())
        ->call('guardar')
        ->assertHasNoErrors()
        ->assertDispatched('aviso', tipo: 'exito', mensaje: 'Complemento registrado en 2 cobros')
        ->assertDispatched('cerrar-modal', nombre: 'complemento')
        ->assertSet('seleccion', [])
        ->assertSet('complementoUuid', '')
        ->assertDontSee('F-A')
        ->assertSee('F-C');

    expect($a->fresh()->complemento_uuid)->toBe('c0c0c0c0-1111-4222-8333-444455556666')
        ->and($b->fresh()->complemento_uuid)->toBe('c0c0c0c0-1111-4222-8333-444455556666')
        ->and($c->fresh()->complemento_uuid)->toBeNull();
});

it('RF-44: con un solo cobro el aviso va en singular', function () {
    $a = cobroPpdPendiente('F-SOLO');

    Livewire::actingAs(usuarioDeComplementos())->test(ComplementosPendientes::class)
        ->set('seleccion', [$a->id])
        ->set('complementoUuid', uuidDeComplemento())
        ->call('guardar')
        ->assertDispatched('aviso', tipo: 'exito', mensaje: 'Complemento registrado en 1 cobro');
});

it('RN-04: un UUID vacío o mal formado se rechaza bajo el campo y no guarda', function (string $uuid, string $mensaje) {
    $a = cobroPpdPendiente('F-MAL');

    Livewire::actingAs(usuarioDeComplementos())->test(ComplementosPendientes::class)
        ->set('seleccion', [$a->id])
        ->set('complementoUuid', $uuid)
        ->call('guardar')
        ->assertHasErrors(['complementoUuid'])
        ->assertSee($mensaje);

    expect($a->fresh()->complemento_uuid)->toBeNull();
})->with([
    'vacío' => ['', 'Escribe el UUID del complemento de pago'],
    'sin guiones' => ['c0c0c0c0111142228333444455556666', 'El UUID debe tener el formato'],
    'letras fuera de rango' => ['zzzzzzzz-1111-4222-8333-444455556666', 'El UUID debe tener el formato'],
]);

it('RF-44: sin cobros elegidos avisa sobre el formulario y no guarda', function () {
    cobroPpdPendiente('F-NADA');

    Livewire::actingAs(usuarioDeComplementos())->test(ComplementosPendientes::class)
        ->call('abrirRegistro')
        ->assertSet('errorRegla', 'Elige al menos un cobro pendiente.')
        ->set('complementoUuid', uuidDeComplemento())
        ->call('guardar')
        ->assertSet('errorRegla', 'Elige al menos un cobro pendiente.');
});

it('RF-44: un cobro que ya no está pendiente se ignora y no se pisa su complemento', function () {
    $pendiente = cobroPpdPendiente('F-PEND');
    $factura = Factura::factory()->ppd()->create(['folio' => 'F-LISTO']);
    $listo = Cobro::factory()->conComplemento('aaaaaaaa-1111-4222-8333-444455556666')->create(['factura_id' => $factura->id]);
    $pue = Cobro::factory()->create(['factura_id' => Factura::factory()->pue()->create()->id]);

    Livewire::actingAs(usuarioDeComplementos())->test(ComplementosPendientes::class)
        ->set('seleccion', [$pendiente->id, $listo->id, $pue->id, 999999, 'x'])
        ->set('complementoUuid', uuidDeComplemento())
        ->call('guardar')
        ->assertDispatched('aviso', tipo: 'exito', mensaje: 'Complemento registrado en 1 cobro');

    expect($listo->fresh()->complemento_uuid)->toBe('aaaaaaaa-1111-4222-8333-444455556666')
        ->and($pue->fresh()->complemento_uuid)->toBeNull()
        ->and($pendiente->fresh()->complemento_uuid)->toBe('c0c0c0c0-1111-4222-8333-444455556666');
});

it('RF-44: cambiar la búsqueda o el filtro limpia lo elegido', function () {
    $a = cobroPpdPendiente('F-SEL');

    Livewire::actingAs(usuarioDeComplementos())->test(ComplementosPendientes::class)
        ->set('seleccion', [$a->id])
        ->set('buscar', 'F-SEL')
        ->assertSet('seleccion', [])
        ->set('seleccion', [$a->id])
        ->set('filtros.cliente', '')
        ->assertSet('seleccion', []);
});
