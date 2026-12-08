<?php

use App\Enums\RolUsuario;
use App\Livewire\Cobros\ListaCobros;
use App\Models\Cliente;
use App\Models\Cobro;
use App\Models\Contrato;
use App\Models\Cuenta;
use App\Models\Factura;
use App\Models\Proyecto;
use App\Models\Usuario;
use Livewire\Livewire;

function usuarioDeCobros(RolUsuario $rol = RolUsuario::Admin): Usuario
{
    return Usuario::factory()->create(['rol' => $rol]);
}

it('RF-43: un invitado que pide /cobros va al inicio de sesión', function () {
    $this->get('/cobros')->assertRedirect(route('login'));
});

it('RF-43: los tres roles ven el listado de cobros', function (RolUsuario $rol) {
    $factura = Factura::factory()->create(['folio' => 'F-0001']);
    Cobro::factory()->create(['factura_id' => $factura->id]);

    $this->actingAs(usuarioDeCobros($rol))->get('/cobros')
        ->assertOk()
        ->assertSee('F-0001');
})->with([RolUsuario::Admin, RolUsuario::Captura, RolUsuario::Consulta]);

it('RF-43: el listado muestra fecha, folio, cliente, cuenta, importes, forma de pago, referencia y complemento', function () {
    $cliente = Cliente::factory()->create(['nombre' => 'CFE Distribución']);
    $proyecto = Proyecto::factory()->create(['cliente_id' => $cliente->id]);
    $contrato = Contrato::factory()->create(['proyecto_id' => $proyecto->id]);
    $factura = Factura::factory()->create(['contrato_id' => $contrato->id, 'folio' => 'F-0100']);
    $cuenta = Cuenta::factory()->create(['nombre' => 'Banco del Bajío']);
    Cobro::factory()->conImporte('500.00', '80.00')->create([
        'factura_id' => $factura->id,
        'cuenta_id' => $cuenta->id,
        'fecha' => '2025-04-20',
        'forma_pago' => '03',
        'referencia' => 'RASTREO-77',
    ]);

    Livewire::actingAs(usuarioDeCobros())->test(ListaCobros::class)
        ->assertSee('20/04/2025')
        ->assertSee('F-0100')
        ->assertSee('CFE Distribución')
        ->assertSee('Banco del Bajío')
        ->assertSee('$500.00')
        ->assertSee('$80.00')
        ->assertSee('$580.00')
        ->assertSee('RASTREO-77');
});

it('RN-04: el complemento dice «Sí», «Pendiente» o «No aplica» según la factura y el UUID', function () {
    $ppd = Factura::factory()->ppd()->create(['folio' => 'F-PPD']);
    $pue = Factura::factory()->pue()->create(['folio' => 'F-PUE']);
    Cobro::factory()->conComplemento('c0c0c0c0-1111-4222-8333-444455556666')->create(['factura_id' => $ppd->id, 'referencia' => 'CON-COMP']);
    Cobro::factory()->create(['factura_id' => $ppd->id, 'referencia' => 'SIN-COMP']);
    Cobro::factory()->create(['factura_id' => $pue->id, 'referencia' => 'PUE-COBRO']);

    $c = Livewire::actingAs(usuarioDeCobros())->test(ListaCobros::class)
        ->assertSee('Sí')
        ->assertSee('Pendiente')
        ->assertSee('No aplica');

    $c->set('filtros.complemento', 'pendiente')
        ->assertSee('SIN-COMP')
        ->assertDontSee('CON-COMP')
        ->assertDontSee('PUE-COBRO');
});

it('RN-20: un cobro borrado no aparece', function () {
    $factura = Factura::factory()->create();
    Cobro::factory()->create(['factura_id' => $factura->id, 'referencia' => 'VIGENTE']);
    Cobro::factory()->create(['factura_id' => $factura->id, 'referencia' => 'BORRADO'])->delete();

    Livewire::actingAs(usuarioDeCobros())->test(ListaCobros::class)
        ->assertSee('VIGENTE')
        ->assertDontSee('BORRADO');
});

it('RF-43: el orden por defecto es fecha descendente y luego id descendente', function () {
    $factura = Factura::factory()->create();
    Cobro::factory()->create(['factura_id' => $factura->id, 'fecha' => '2025-05-01', 'referencia' => 'MEDIO']);
    Cobro::factory()->create(['factura_id' => $factura->id, 'fecha' => '2025-06-01', 'referencia' => 'NUEVO']);
    Cobro::factory()->create(['factura_id' => $factura->id, 'fecha' => '2025-04-10', 'referencia' => 'VIEJO']);

    Livewire::actingAs(usuarioDeCobros())->test(ListaCobros::class)
        ->assertSeeInOrder(['NUEVO', 'MEDIO', 'VIEJO']);
});

it('RF-43: se ordena por total y una columna desconocida en la URL se ignora', function () {
    $factura = Factura::factory()->create(['importe' => '10000.00']);
    Cobro::factory()->conImporte('900.00', '144.00')->create(['factura_id' => $factura->id, 'referencia' => 'GRANDE']);
    Cobro::factory()->conImporte('100.00', '16.00')->create(['factura_id' => $factura->id, 'referencia' => 'CHICO']);

    Livewire::actingAs(usuarioDeCobros())->test(ListaCobros::class)
        ->call('ordenarPor', 'total')
        ->assertSeeInOrder(['CHICO', 'GRANDE'])
        ->set('orden', 'cualquier; drop table')
        ->assertOk();
});

it('RF-43: el pie suma importe, IVA y total de lo filtrado', function () {
    $factura = Factura::factory()->create(['importe' => '10000.00']);
    Cobro::factory()->conImporte('1000.50', '160.08')->create(['factura_id' => $factura->id, 'fecha' => '2025-05-10']);
    Cobro::factory()->conImporte('2000.25', '320.04')->create(['factura_id' => $factura->id, 'fecha' => '2025-05-20']);
    Cobro::factory()->conImporte('999.00', '159.84')->create(['factura_id' => $factura->id, 'fecha' => '2025-07-01']);

    Livewire::actingAs(usuarioDeCobros())->test(ListaCobros::class)
        ->set('filtros.desde', '2025-05-01')
        ->set('filtros.hasta', '2025-05-31')
        ->assertSeeInOrder(['data-suma="importe"', '$3,000.75'], false)
        ->assertSeeInOrder(['data-suma="iva"', '$480.12'], false)
        ->assertSeeInOrder(['data-suma="total"', '$3,480.87'], false);
});

it('RF-43: filtra por fechas, cuenta, cliente y forma de pago', function () {
    $cliente = Cliente::factory()->create();
    $proyecto = Proyecto::factory()->create(['cliente_id' => $cliente->id]);
    $contrato = Contrato::factory()->create(['proyecto_id' => $proyecto->id]);
    $deCliente = Factura::factory()->create(['contrato_id' => $contrato->id]);
    $otra = Factura::factory()->create();
    $cuenta = Cuenta::factory()->create();

    Cobro::factory()->create(['factura_id' => $deCliente->id, 'cuenta_id' => $cuenta->id, 'fecha' => '2025-05-10', 'forma_pago' => '03', 'referencia' => 'COBRO-UNO']);
    Cobro::factory()->create(['factura_id' => $otra->id, 'fecha' => '2025-08-10', 'forma_pago' => '01', 'referencia' => 'COBRO-DOS']);

    $c = Livewire::actingAs(usuarioDeCobros())->test(ListaCobros::class);

    $c->set('filtros.desde', '2025-08-01')->assertSee('COBRO-DOS')->assertDontSee('COBRO-UNO')
        ->set('filtros', [])
        ->set('filtros.hasta', '2025-06-01')->assertSee('COBRO-UNO')->assertDontSee('COBRO-DOS')
        ->set('filtros', [])
        ->set('filtros.cuenta', (string) $cuenta->id)->assertSee('COBRO-UNO')->assertDontSee('COBRO-DOS')
        ->set('filtros', [])
        ->set('filtros.cliente', (string) $cliente->id)->assertSee('COBRO-UNO')->assertDontSee('COBRO-DOS')
        ->set('filtros', [])
        ->set('filtros.forma', '01')->assertSee('COBRO-DOS')->assertDontSee('COBRO-UNO');
});

it('RF-43: los valores inválidos de filtros en la URL se ignoran sin error', function () {
    $factura = Factura::factory()->create();
    Cobro::factory()->create(['factura_id' => $factura->id, 'referencia' => 'COBRO-OK']);

    Livewire::actingAs(usuarioDeCobros())->test(ListaCobros::class)
        ->set('filtros.desde', 'no-es-fecha')
        ->set('filtros.cuenta', '99999')
        ->set('filtros.cliente', 'abc')
        ->set('filtros.forma', 'XX')
        ->set('filtros.complemento', 'otra-cosa')
        ->assertOk()
        ->assertSee('COBRO-OK');
});

it('RF-43: busca por folio, referencia y UUID del complemento', function () {
    $a = Factura::factory()->ppd()->create(['folio' => 'F-ABC']);
    $b = Factura::factory()->create(['folio' => 'F-XYZ']);
    Cobro::factory()->conComplemento('ffffffff-0000-4000-8000-000000000009')->create(['factura_id' => $a->id, 'referencia' => 'REF-A']);
    Cobro::factory()->create(['factura_id' => $b->id, 'referencia' => 'REF-B']);

    $c = Livewire::actingAs(usuarioDeCobros())->test(ListaCobros::class);

    $c->set('buscar', 'ABC')->assertSee('REF-A')->assertDontSee('REF-B')
        ->set('buscar', 'REF-B')->assertSee('REF-B')->assertDontSee('REF-A')
        ->set('buscar', 'ffffffff-0000')->assertSee('REF-A')->assertDontSee('REF-B');
});

it('RF-43: el folio enlaza con el detalle de la factura', function () {
    $factura = Factura::factory()->create();
    Cobro::factory()->create(['factura_id' => $factura->id]);

    $this->actingAs(usuarioDeCobros())->get('/cobros')
        ->assertOk()
        ->assertSee(route('facturas.ver', $factura), false);
});

it('RF-81: el listado trae tabla para escritorio y tarjetas para móvil', function () {
    $factura = Factura::factory()->create();
    Cobro::factory()->create(['factura_id' => $factura->id]);

    Livewire::actingAs(usuarioDeCobros())->test(ListaCobros::class)
        ->assertSeeHtml('<table')
        ->assertSeeHtml('hidden overflow-x-auto')
        ->assertSeeHtml('md:hidden')
        ->assertSeeHtml('aria-label="Cobros"');
});

it('RF-84: sin cobros dice «Aún no hay cobros»', function () {
    Livewire::actingAs(usuarioDeCobros())->test(ListaCobros::class)->assertSee('Aún no hay cobros');
});
