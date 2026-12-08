<?php

use App\Enums\RolUsuario;
use App\Livewire\Contratos\DetalleContrato;
use App\Livewire\Facturas\FormularioFactura;
use App\Models\Cliente;
use App\Models\Contrato;
use App\Models\ContratoAjuste;
use App\Models\Factura;
use App\Models\Proyecto;
use App\Models\Usuario;
use App\Support\Formato;
use Livewire\Features\SupportLockedProperties\CannotUpdateLockedPropertyException;
use Livewire\Livewire;

function usuarioDeDetalleContrato(RolUsuario $rol = RolUsuario::Captura): Usuario
{
    return Usuario::factory()->create(['rol' => $rol]);
}

function contratoConProyecto(array $extra = []): Contrato
{
    $cliente = Cliente::factory()->create(['nombre' => 'Constructora Aurora']);
    $proyecto = Proyecto::factory()->create(['nombre' => 'Torre Norte', 'cliente_id' => $cliente->id]);

    return Contrato::factory()->create(['proyecto_id' => $proyecto->id, 'concepto' => 'Obra civil', 'importe' => '10000.00', ...$extra]);
}

it('RF-40: un invitado que pide el detalle va al inicio de sesión', function () {
    $this->get(route('contratos.ver', contratoConProyecto()))->assertRedirect(route('login'));
});

it('RF-40: los tres roles ven el detalle con proyecto, cliente y pedido', function (RolUsuario $rol) {
    $contrato = contratoConProyecto(['numero_pedido' => 'PED-9']);

    $this->actingAs(usuarioDeDetalleContrato($rol))->get(route('contratos.ver', $contrato))
        ->assertOk()
        ->assertSee('Obra civil')
        ->assertSee('Torre Norte')
        ->assertSee('Constructora Aurora')
        ->assertSee('Pedido PED-9')
        ->assertSee('Vigente');
})->with([RolUsuario::Admin, RolUsuario::Captura, RolUsuario::Consulta]);

it('RF-40: un contrato que no existe da 404', function () {
    $this->actingAs(usuarioDeDetalleContrato())->get('/contratos/999999')->assertNotFound();
});

it('RF-40: muestra los siete indicadores sin IVA', function () {
    $contrato = contratoConProyecto();
    ContratoAjuste::factory()->create(['contrato_id' => $contrato->id, 'importe' => '1500.00']);

    $c = Livewire::actingAs(usuarioDeDetalleContrato())->test(DetalleContrato::class, ['contrato' => $contrato]);

    expect($c->html())
        ->toContain('data-campo="contratado">$10,000.00')
        ->toContain('data-campo="ajustes">$1,500.00')
        ->toContain('data-campo="neto">$8,500.00')
        ->toContain('data-campo="facturado">$0.00')
        ->toContain('data-campo="por_facturar">$8,500.00')
        ->toContain('data-campo="cobrado">$0.00')
        ->toContain('data-campo="por_cobrar">$0.00');
});

it('RF-40: la pestaña Facturas lista las del contrato y no las de otros', function () {
    $contrato = contratoConProyecto();
    $factura = Factura::factory()->create(['contrato_id' => $contrato->id, 'folio' => 'F-DEL-CONTRATO', 'importe' => '3000.00']);
    Factura::factory()->create(['folio' => 'F-AJENA']);

    Livewire::actingAs(usuarioDeDetalleContrato())->test(DetalleContrato::class, ['contrato' => $contrato])
        ->assertSee('F-DEL-CONTRATO')
        ->assertDontSee('F-AJENA')
        ->assertSeeHtml(route('facturas.ver', $factura->id));
});

it('RF-40: un contrato sin facturas, ajustes ni adendas lo dice en cada pestaña', function () {
    $c = Livewire::actingAs(usuarioDeDetalleContrato())->test(DetalleContrato::class, ['contrato' => contratoConProyecto()])
        ->assertSee('Este contrato aún no tiene facturas');

    $c->call('elegirPestana', 'ajustes')->assertSee('Este contrato no tiene ajustes');
    $c->call('elegirPestana', 'adendas')->assertSee('Este contrato no tiene adendas');
});

it('RF-40: la pestaña Ajustes lista tipo, concepto, fecha e importe', function () {
    $contrato = contratoConProyecto();
    ContratoAjuste::factory()->deductiva()->create(['contrato_id' => $contrato->id, 'concepto' => 'Muro no construido', 'importe' => '2500.50', 'fecha' => '2025-05-10']);

    Livewire::actingAs(usuarioDeDetalleContrato())->test(DetalleContrato::class, ['contrato' => $contrato])
        ->call('elegirPestana', 'ajustes')
        ->assertSee('Deductiva')
        ->assertSee('Muro no construido')
        ->assertSee('10/05/2025')
        ->assertSee('$2,500.50');
});

it('RF-40: la pestaña Adendas lista las del contrato con enlace, y la adenda enlaza a su padre', function () {
    $padre = contratoConProyecto();
    $adenda = Contrato::factory()->adendaDe($padre)->create(['concepto' => 'Adenda de muros', 'importe' => '500.00']);

    Livewire::actingAs(usuarioDeDetalleContrato())->test(DetalleContrato::class, ['contrato' => $padre])
        ->call('elegirPestana', 'adendas')
        ->assertSee('Adenda de muros')
        ->assertSeeHtml(route('contratos.ver', $adenda->id));

    Livewire::actingAs(usuarioDeDetalleContrato())->test(DetalleContrato::class, ['contrato' => $adenda])
        ->assertSee('Adenda de Obra civil')
        ->assertSeeHtml(route('contratos.ver', $padre->id));
});

it('RF-34: la pestaña Adjuntos muestra los adjuntos del contrato', function () {
    Livewire::actingAs(usuarioDeDetalleContrato())->test(DetalleContrato::class, ['contrato' => contratoConProyecto()])
        ->call('elegirPestana', 'adjuntos')
        ->assertSeeLivewire('adjuntos.adjuntos');
});

it('RF-40: una pestaña inventada vuelve a Facturas y el id del contrato no se puede alterar', function () {
    $c = Livewire::actingAs(usuarioDeDetalleContrato())->test(DetalleContrato::class, ['contrato' => contratoConProyecto()])
        ->call('elegirPestana', 'inventada')
        ->assertSet('pestana', 'facturas');

    expect(fn () => $c->set('contratoId', 5))->toThrow(CannotUpdateLockedPropertyException::class);
});

it('RF-40: «Nueva factura» solo para quien puede crear facturas y no en un contrato cancelado', function (RolUsuario $rol, bool $ve) {
    $contrato = contratoConProyecto();

    $c = Livewire::actingAs(usuarioDeDetalleContrato($rol))->test(DetalleContrato::class, ['contrato' => $contrato]);
    $ve ? $c->assertSee('Nueva factura')->assertSeeHtml(route('facturas.crear', ['contrato' => $contrato->id])) : $c->assertDontSee('Nueva factura');
})->with([
    'admin' => [RolUsuario::Admin, true],
    'captura' => [RolUsuario::Captura, true],
    'consulta' => [RolUsuario::Consulta, false],
]);

it('RF-40: un contrato cancelado no ofrece «Nueva factura»', function () {
    Livewire::actingAs(usuarioDeDetalleContrato())->test(DetalleContrato::class, ['contrato' => contratoConProyecto(['estatus' => 'cancelado'])])
        ->assertDontSee('Nueva factura')
        ->assertSee('Cancelado');
});

it('RF-40: /facturas/crear?contrato=ID llega con el contrato elegido; un id inventado se ignora', function () {
    $contrato = contratoConProyecto();

    Livewire::actingAs(usuarioDeDetalleContrato())->withQueryParams(['contrato' => (string) $contrato->id])->test(FormularioFactura::class)
        ->assertSet('contratoId', $contrato->id);

    Livewire::actingAs(usuarioDeDetalleContrato())->withQueryParams(['contrato' => '999999'])->test(FormularioFactura::class)
        ->assertSet('contratoId', null);

    Livewire::actingAs(usuarioDeDetalleContrato())->withQueryParams(['contrato' => 'abc'])->test(FormularioFactura::class)
        ->assertSet('contratoId', null);
});

it('RF-40: el listado enlaza cada contrato a su detalle', function () {
    $contrato = contratoConProyecto();

    $this->actingAs(usuarioDeDetalleContrato())->get('/contratos')->assertSee(route('contratos.ver', $contrato->id), false)->assertSee(Formato::moneda('10000.00'));
});
