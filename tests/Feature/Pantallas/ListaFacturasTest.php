<?php

use App\Enums\AccionBitacora;
use App\Enums\EstatusFactura;
use App\Enums\RolUsuario;
use App\Livewire\Facturas\ListaFacturas;
use App\Models\Bitacora;
use App\Models\Cliente;
use App\Models\Cobro;
use App\Models\Contrato;
use App\Models\Factura;
use App\Models\Proyecto;
use App\Models\Usuario;
use Livewire\Features\SupportLockedProperties\CannotUpdateLockedPropertyException;
use Livewire\Livewire;

function adminDeFacturas(): Usuario
{
    return Usuario::factory()->adminDeFacturas()->create();
}

it('RF-42: un invitado que pide /facturas va al inicio de sesión', function () {
    $this->get('/facturas')->assertRedirect(route('login'));
});

it('RF-42: los tres roles ven el listado de facturas', function (RolUsuario $rol) {
    Factura::factory()->create(['folio' => 'F-0001']);

    $this->actingAs(Usuario::factory()->create(['rol' => $rol]))->get('/facturas')
        ->assertOk()
        ->assertSee('F-0001');
})->with([RolUsuario::Admin, RolUsuario::Captura, RolUsuario::Consulta]);

it('RF-42: el listado muestra folio, UUID corto, cliente, proyecto, contrato, importes y situación', function () {
    $cliente = Cliente::factory()->create(['nombre' => 'CFE Distribución']);
    $proyecto = Proyecto::factory()->create(['nombre' => 'Subestación Celaya', 'cliente_id' => $cliente->id]);
    $contrato = Contrato::factory()->create(['proyecto_id' => $proyecto->id, 'concepto' => 'Obra civil']);
    $factura = Factura::factory()->create([
        'contrato_id' => $contrato->id,
        'folio' => 'F-0100',
        'uuid' => 'a1b2c3d4-0000-4000-8000-000000000001',
        'concepto' => 'Estimación 1',
        'fecha_emision' => '2025-04-01',
        'importe' => '1000.00',
    ]);
    Cobro::factory()->conImporte('500.00', '80.00')->create(['factura_id' => $factura->id]);

    Livewire::actingAs(adminDeFacturas())->test(ListaFacturas::class)
        ->assertSee('F-0100')
        ->assertSee('a1b2c3d4')
        ->assertSee('CFE Distribución')
        ->assertSee('Subestación Celaya')
        ->assertSee('Obra civil')
        ->assertSee('Estimación 1')
        ->assertSee('01/04/2025')
        ->assertSee('$1,000.00')
        ->assertSee('$160.00')
        ->assertSee('$1,160.00')
        ->assertSee('$580.00')
        ->assertSee('Parcial');
});

it('RF-42: el pie suma subtotal, IVA, total, cobrado y saldo de lo filtrado', function () {
    $a = Factura::factory()->create(['folio' => 'F-A', 'importe' => '1000.00']);
    Factura::factory()->create(['folio' => 'F-B', 'importe' => '2000.00']);
    Cobro::factory()->conImporte('500.00', '80.00')->create(['factura_id' => $a->id]);

    $componente = Livewire::actingAs(adminDeFacturas())->test(ListaFacturas::class)
        ->assertSee('$3,000.00')
        ->assertSee('$480.00')
        ->assertSee('$3,480.00')
        ->assertSee('$580.00')
        ->assertSee('$2,900.00');

    $componente->set('filtros.situacion', 'parcial')
        ->assertSee('$1,000.00')
        ->assertDontSee('$3,480.00');
});

it('RF-42: el orden por defecto es emisión descendente y luego id descendente', function () {
    Factura::factory()->create(['folio' => 'F-VIEJA', 'fecha_emision' => '2025-01-01']);
    Factura::factory()->create(['folio' => 'F-NUEVA1', 'fecha_emision' => '2025-03-01']);
    Factura::factory()->create(['folio' => 'F-NUEVA2', 'fecha_emision' => '2025-03-01']);

    Livewire::actingAs(adminDeFacturas())->test(ListaFacturas::class)
        ->assertSeeInOrder(['F-NUEVA2', 'F-NUEVA1', 'F-VIEJA']);
});

it('RF-42: se ordena por total y una columna desconocida en la URL se ignora', function () {
    Factura::factory()->create(['folio' => 'F-CHICA', 'importe' => '100.00']);
    Factura::factory()->create(['folio' => 'F-GRANDE', 'importe' => '9000.00']);

    Livewire::actingAs(adminDeFacturas())->test(ListaFacturas::class)
        ->call('ordenarPor', 'total')
        ->assertSeeInOrder(['F-CHICA', 'F-GRANDE'])
        ->call('ordenarPor', 'total')
        ->assertSeeInOrder(['F-GRANDE', 'F-CHICA']);

    Livewire::actingAs(adminDeFacturas())->test(ListaFacturas::class)
        ->set('orden', 'cualquier; drop table')
        ->assertOk();
});

it('RF-42: filtra por situación, cliente, proyecto, contrato, fechas, método y saldo', function () {
    $cliente = Cliente::factory()->create(['nombre' => 'Cliente Uno']);
    $proyecto = Proyecto::factory()->create(['cliente_id' => $cliente->id]);
    $contrato = Contrato::factory()->create(['proyecto_id' => $proyecto->id]);

    Factura::factory()->create(['folio' => 'F-UNO', 'contrato_id' => $contrato->id, 'fecha_emision' => '2025-02-10', 'fecha_vencimiento' => '2025-03-10']);
    Factura::factory()->ppd()->create(['folio' => 'F-DOS', 'fecha_emision' => '2025-05-10']);
    $pagada = Factura::factory()->create(['folio' => 'F-PAGADA', 'importe' => '100.00', 'fecha_emision' => '2025-06-10']);
    Cobro::factory()->conImporte('100.00', '16.00')->create(['factura_id' => $pagada->id]);

    $c = Livewire::actingAs(adminDeFacturas())->test(ListaFacturas::class);

    $c->set('filtros.cliente', (string) $cliente->id)->assertSee('F-UNO')->assertDontSee('F-DOS')
        ->set('filtros', [])
        ->set('filtros.proyecto', (string) $proyecto->id)->assertSee('F-UNO')->assertDontSee('F-DOS')
        ->set('filtros', [])
        ->set('filtros.contrato', (string) $contrato->id)->assertSee('F-UNO')->assertDontSee('F-DOS')
        ->set('filtros', [])
        ->set('filtros.situacion', 'cobrada')->assertSee('F-PAGADA')->assertDontSee('F-UNO')
        ->set('filtros', [])
        ->set('filtros.emision_desde', '2025-05-01')->set('filtros.emision_hasta', '2025-05-31')
        ->assertSee('F-DOS')->assertDontSee('F-UNO')->assertDontSee('F-PAGADA')
        ->set('filtros', [])
        ->set('filtros.vence_desde', '2025-03-01')->assertSee('F-UNO')->assertDontSee('F-DOS')
        ->set('filtros', [])
        ->set('filtros.metodo', 'PPD')->assertSee('F-DOS')->assertDontSee('F-UNO')
        ->set('filtros', [])
        ->set('filtros.saldo', '1')->assertSee('F-UNO')->assertDontSee('F-PAGADA');
});

it('RF-42: «solo con saldo» no incluye las facturas canceladas', function () {
    Factura::factory()->create(['folio' => 'F-VIVA']);
    Factura::factory()->cancelada()->create(['folio' => 'F-MUERTA']);

    Livewire::actingAs(adminDeFacturas())->test(ListaFacturas::class)
        ->set('filtros.saldo', '1')
        ->assertSee('F-VIVA')
        ->assertDontSee('F-MUERTA');
});

it('RF-42: los valores inválidos de filtros en la URL se ignoran sin error', function () {
    Factura::factory()->create(['folio' => 'F-OK']);

    Livewire::actingAs(adminDeFacturas())->test(ListaFacturas::class)
        ->set('filtros.situacion', 'inventada')
        ->set('filtros.cliente', '99999')
        ->set('filtros.emision_desde', 'no-es-fecha')
        ->set('filtros.metodo', 'XXX')
        ->assertOk()
        ->assertSee('F-OK');
});

it('RF-42: busca por folio, UUID y concepto', function () {
    Factura::factory()->create(['folio' => 'F-ABC', 'concepto' => 'Anticipo de obra', 'uuid' => 'ffffffff-0000-4000-8000-000000000009']);
    Factura::factory()->create(['folio' => 'F-XYZ', 'concepto' => 'Otra cosa']);

    $c = Livewire::actingAs(adminDeFacturas())->test(ListaFacturas::class);

    $c->set('buscar', 'ABC')->assertSee('F-ABC')->assertDontSee('F-XYZ')
        ->set('buscar', 'Otra')->assertSee('F-XYZ')->assertDontSee('F-ABC')
        ->set('buscar', 'ffffffff-0000')->assertSee('F-ABC')->assertDontSee('F-XYZ');
});

it('RN-07: una factura parcial con vencimiento pasado muestra además la insignia «Vencida»', function () {
    $factura = Factura::factory()->create(['folio' => 'F-ATRASADA', 'fecha_vencimiento' => '2020-01-01', 'importe' => '1000.00']);
    Cobro::factory()->conImporte('100.00', '16.00')->create(['factura_id' => $factura->id]);

    Livewire::actingAs(adminDeFacturas())->test(ListaFacturas::class)
        ->assertSee('Parcial')
        ->assertSee('Vencida');
});

it('RF-81: el listado trae tabla para escritorio y tarjetas para móvil', function () {
    Factura::factory()->create();

    Livewire::actingAs(adminDeFacturas())->test(ListaFacturas::class)
        ->assertSeeHtml('<table')
        ->assertSeeHtml('hidden overflow-x-auto')
        ->assertSeeHtml('md:hidden')
        ->assertSeeHtml('aria-label="Facturas"');
});

it('RF-81: sin facturas muestra el estado vacío', function () {
    Livewire::actingAs(adminDeFacturas())->test(ListaFacturas::class)->assertSee('Aún no hay facturas');
});

// ── Cancelar y reactivar (RN-20) ─────────────────────────────────────────────

it('RN-20: el admin cancela una factura con motivo y queda en bitácora', function () {
    $factura = Factura::factory()->create();

    Livewire::actingAs(adminDeFacturas())->test(ListaFacturas::class)
        ->call('confirmarCancelacion', $factura->id)
        ->set('motivoCancelacion', 'Emitida por error')
        ->call('cancelar')
        ->assertSet('errorCancelar', null)
        ->assertSet('porCancelar', null);

    expect($factura->fresh()->estatus)->toBe(EstatusFactura::Cancelada);
    $fila = Bitacora::where('tabla', 'facturas')->where('registro_id', $factura->id)
        ->where('accion', AccionBitacora::Editar)->latest('id')->first();
    expect($fila?->despues['motivo'] ?? null)->toBe('Emitida por error');
});

it('RN-20: cancelar sin motivo muestra el error y no cambia nada', function () {
    $factura = Factura::factory()->create();

    Livewire::actingAs(adminDeFacturas())->test(ListaFacturas::class)
        ->call('confirmarCancelacion', $factura->id)
        ->set('motivoCancelacion', '   ')
        ->call('cancelar')
        ->assertSet('errorCancelar', 'El motivo de cancelación es obligatorio');

    expect($factura->fresh()->estatus)->toBe(EstatusFactura::Emitida);
});

it('RN-20: no se cancela una factura con cobros y se explica en la ventana', function () {
    $factura = Factura::factory()->create();
    Cobro::factory()->create(['factura_id' => $factura->id]);

    Livewire::actingAs(adminDeFacturas())->test(ListaFacturas::class)
        ->call('confirmarCancelacion', $factura->id)
        ->set('motivoCancelacion', 'Intento')
        ->call('cancelar')
        ->assertSet('errorCancelar', 'No se puede cancelar una factura con cobros registrados');

    expect($factura->fresh()->estatus)->toBe(EstatusFactura::Emitida);
});

it('DEC-12: si alguien modifica la factura mientras se cancela, se avisa y no se cancela', function () {
    $factura = Factura::factory()->create();

    $c = Livewire::actingAs(adminDeFacturas())->test(ListaFacturas::class)
        ->call('confirmarCancelacion', $factura->id);

    $this->travel(2)->seconds();
    $factura->update(['concepto' => 'Cambiado por otra persona']);

    $c->set('motivoCancelacion', 'Tarde')
        ->call('cancelar')
        ->assertSet('errorCancelar', 'Otra persona modificó este registro mientras lo editabas. Recarga para ver los cambios');

    expect($factura->fresh()->estatus)->toBe(EstatusFactura::Emitida);
});

it('RN-20: captura y consulta no pueden cancelar ni ven el botón', function (RolUsuario $rol) {
    $factura = Factura::factory()->create();

    Livewire::actingAs(Usuario::factory()->create(['rol' => $rol]))->test(ListaFacturas::class)
        ->assertDontSee('Cancelar factura')
        ->assertDontSeeHtml('confirmarCancelacion(')
        ->call('confirmarCancelacion', $factura->id)
        ->assertForbidden();

    expect($factura->fresh()->estatus)->toBe(EstatusFactura::Emitida);
})->with([RolUsuario::Captura, RolUsuario::Consulta]);

it('RN-20: el id de la factura por cancelar no se puede alterar desde el navegador', function () {
    $factura = Factura::factory()->create();

    expect(fn () => Livewire::actingAs(adminDeFacturas())->test(ListaFacturas::class)
        ->call('confirmarCancelacion', $factura->id)
        ->set('porCancelar', 999))
        ->toThrow(CannotUpdateLockedPropertyException::class);
});

it('RN-20: el admin reactiva una factura cancelada', function () {
    $factura = Factura::factory()->cancelada()->create();

    Livewire::actingAs(adminDeFacturas())->test(ListaFacturas::class)
        ->call('reactivar', $factura->id)
        ->assertSet('errorAccion', null);

    expect($factura->fresh()->estatus)->toBe(EstatusFactura::Emitida);
});

it('RN-20: no se reactiva si el contrato está cancelado y se explica arriba del listado', function () {
    $contrato = Contrato::factory()->cancelado()->create();
    $factura = Factura::factory()->cancelada()->create(['contrato_id' => $contrato->id]);

    Livewire::actingAs(adminDeFacturas())->test(ListaFacturas::class)
        ->call('reactivar', $factura->id)
        ->assertSet('errorAccion', 'No se puede reactivar una factura cuyo contrato está cancelado');

    expect($factura->fresh()->estatus)->toBe(EstatusFactura::Cancelada);
});

it('RN-20: captura no puede reactivar', function () {
    $factura = Factura::factory()->cancelada()->create();

    Livewire::actingAs(Usuario::factory()->create(['rol' => RolUsuario::Captura]))->test(ListaFacturas::class)
        ->call('reactivar', $factura->id)
        ->assertForbidden();

    expect($factura->fresh()->estatus)->toBe(EstatusFactura::Cancelada);
});
