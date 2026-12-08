<?php

use App\Enums\RolUsuario;
use App\Livewire\Contratos\ListaContratos;
use App\Models\Cliente;
use App\Models\Contrato;
use App\Models\ContratoAjuste;
use App\Models\Factura;
use App\Models\Proyecto;
use App\Models\Usuario;
use App\Models\Vistas\FacturaResumen;
use App\Support\Formato;
use Livewire\Livewire;

function usuarioDeContratos(RolUsuario $rol = RolUsuario::Captura): Usuario
{
    return Usuario::factory()->create(['rol' => $rol]);
}

function contratoDe(string $proyecto, string $concepto, string $importe = '10000.00', array $extra = [], ?Cliente $cliente = null): Contrato
{
    $p = Proyecto::factory()->create(['nombre' => $proyecto, 'cliente_id' => ($cliente ?? Cliente::factory()->create())->id]);

    return Contrato::factory()->create(['proyecto_id' => $p->id, 'concepto' => $concepto, 'importe' => $importe, ...$extra]);
}

it('RF-40: un invitado que pide /contratos va al inicio de sesión', function () {
    $this->get('/contratos')->assertRedirect(route('login'));
});

it('RF-40: los tres roles ven el listado de contratos', function (RolUsuario $rol) {
    contratoDe('Torre Norte', 'Obra civil');

    $this->actingAs(usuarioDeContratos($rol))->get('/contratos')->assertOk()->assertSee('Torre Norte')->assertSee('Obra civil');
})->with([RolUsuario::Admin, RolUsuario::Captura, RolUsuario::Consulta]);

it('RF-40: muestra contratado, ajustes, neto, facturado, por facturar, cobrado y por cobrar', function () {
    $contrato = contratoDe('Torre Norte', 'Obra civil', '10000.00', ['numero_pedido' => 'PED-77']);
    ContratoAjuste::factory()->create(['contrato_id' => $contrato->id, 'importe' => '1500.00']);
    $factura = Factura::factory()->create(['contrato_id' => $contrato->id, 'importe' => '3000.00']);
    $subtotal = (string) FacturaResumen::query()->findOrFail($factura->id)->subtotal;

    $c = Livewire::actingAs(usuarioDeContratos())->test(ListaContratos::class);

    expect($c->html())
        ->toContain('PED-77')
        ->toContain('$10,000.00')
        ->toContain('$1,500.00')
        ->toContain('$8,500.00')
        ->toContain('data-suma="neto">$8,500.00');
    $c->assertSee(Formato::moneda($subtotal));
});

it('RF-40: sin contratos lo dice', function () {
    Livewire::actingAs(usuarioDeContratos())->test(ListaContratos::class)->assertSee('0 registros');
});

it('RF-40: busca por concepto, pedido, proyecto y cliente', function () {
    $cliente = Cliente::factory()->create(['nombre' => 'Constructora Aurora']);
    contratoDe('Torre Norte', 'Cimentación', '1000.00', ['numero_pedido' => 'PED-11'], $cliente);
    contratoDe('Plaza Sur', 'Acabados', '2000.00', ['numero_pedido' => 'PED-22']);

    $c = Livewire::actingAs(usuarioDeContratos())->test(ListaContratos::class);

    foreach (['Cimentación', 'PED-11', 'Torre Norte', 'Aurora'] as $texto) {
        $c->set('buscar', $texto)->assertSee('Torre Norte')->assertDontSee('Plaza Sur');
    }
});

it('RF-40: filtra por proyecto, cliente, tipo y estatus, con fichas', function () {
    $cliente = Cliente::factory()->create(['nombre' => 'Cliente Uno']);
    $vigente = contratoDe('Proyecto Vigente', 'Concepto V', '1000.00', [], $cliente);
    contratoDe('Proyecto Terminado', 'Concepto T', '2000.00', ['estatus' => 'terminado']);
    $padre = contratoDe('Proyecto Padre', 'Concepto P', '3000.00');
    Contrato::factory()->adendaDe($padre)->create(['concepto' => 'Concepto Adenda']);

    $c = Livewire::actingAs(usuarioDeContratos())->test(ListaContratos::class);

    $c->set('filtros.estatus', 'terminado')->assertSee('Proyecto Terminado')->assertDontSee('Proyecto Vigente')->assertSee('Estatus: Terminado');
    $c->set('filtros.estatus', '')->set('filtros.cliente', (string) $cliente->id)->assertSee('Proyecto Vigente')->assertDontSee('Proyecto Terminado')->assertSee('Cliente: Cliente Uno');
    $c->set('filtros.cliente', '')->set('filtros.proyecto', (string) $vigente->proyecto_id)->assertSee('Proyecto Vigente')->assertDontSee('Proyecto Padre');
    $c->set('filtros.proyecto', '')->set('filtros.tipo', 'adenda')->assertSee('Concepto Adenda')->assertDontSee('Concepto V')->assertSee('Tipo: Adenda');
});

it('RF-40: un filtro con valor inventado se ignora', function () {
    contratoDe('Torre Norte', 'Obra civil');

    Livewire::actingAs(usuarioDeContratos())->test(ListaContratos::class)
        ->set('filtros.estatus', 'inventado')
        ->set('filtros.proyecto', '999999')
        ->set('filtros.tipo', 'x')
        ->assertSee('Torre Norte');
});

it('RF-40: el pie suma lo filtrado', function () {
    contratoDe('Proyecto A', 'Uno', '1000.50');
    contratoDe('Proyecto B', 'Dos', '2000.25');
    contratoDe('Proyecto C', 'Tres', '999.00', ['estatus' => 'cancelado']);

    $c = Livewire::actingAs(usuarioDeContratos())->test(ListaContratos::class)->set('filtros.estatus', 'vigente');

    expect($c->html())->toContain('data-suma="contratado">$3,000.75');
});

it('RF-40: ordena por contratado en ambos sentidos y una columna inventada no truena', function () {
    contratoDe('Proyecto CHICO', 'Uno', '100.00');
    contratoDe('Proyecto GRANDE', 'Dos', '900.00');

    $c = Livewire::actingAs(usuarioDeContratos())->test(ListaContratos::class)->call('ordenarPor', 'contratado');
    $c->assertSeeInOrder(['Proyecto CHICO', 'Proyecto GRANDE']);

    $c->call('ordenarPor', 'contratado')->assertSeeInOrder(['Proyecto GRANDE', 'Proyecto CHICO']);

    $c->set('orden', 'cualquier; drop table')->assertOk();
});
