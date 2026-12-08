<?php

use App\Enums\AccionBitacora;
use App\Enums\EstatusFactura;
use App\Enums\RolUsuario;
use App\Livewire\Adjuntos\Adjuntos;
use App\Livewire\Facturas\DetalleFactura;
use App\Models\Adjunto;
use App\Models\Bitacora;
use App\Models\Cliente;
use App\Models\Cobro;
use App\Models\Contrato;
use App\Models\Cuenta;
use App\Models\Factura;
use App\Models\Proyecto;
use App\Models\Usuario;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Features\SupportLockedProperties\CannotUpdateLockedPropertyException;
use Livewire\Livewire;

function adminDelDetalle(): Usuario
{
    return Usuario::factory()->admin()->create();
}

it('RF-42: un invitado que pide el detalle va al inicio de sesión', function () {
    $factura = Factura::factory()->create();

    $this->get(route('facturas.ver', $factura))->assertRedirect(route('login'));
});

it('RF-42: los tres roles ven el detalle de una factura', function (RolUsuario $rol) {
    $factura = Factura::factory()->create(['folio' => 'F-0777']);

    $this->actingAs(Usuario::factory()->create(['rol' => $rol]))
        ->get(route('facturas.ver', $factura))
        ->assertOk()
        ->assertSee('Factura F-0777');
})->with([RolUsuario::Admin, RolUsuario::Captura, RolUsuario::Consulta]);

it('RF-42: una factura que no existe da 404', function () {
    $this->actingAs(adminDelDetalle())->get('/facturas/999999')->assertNotFound();
});

it('RF-42: /facturas/crear sigue siendo el formulario y no el detalle', function () {
    $this->actingAs(adminDelDetalle())->get('/facturas/crear')->assertOk()->assertSee('Desglose de la factura');
});

it('RF-42: el detalle muestra datos, desglose, cobrado, saldo y situación', function () {
    $cliente = Cliente::factory()->create(['nombre' => 'CFE Distribución']);
    $proyecto = Proyecto::factory()->create(['nombre' => 'Subestación Celaya', 'cliente_id' => $cliente->id]);
    $contrato = Contrato::factory()->create(['proyecto_id' => $proyecto->id, 'concepto' => 'Obra civil']);
    $factura = Factura::factory()->conRetencion('10')->create([
        'contrato_id' => $contrato->id,
        'folio' => 'F-0100',
        'uuid' => 'a1b2c3d4-0000-4000-8000-000000000001',
        'concepto' => 'Estimación 1',
        'fecha_emision' => '2025-04-01',
        'importe' => '1000.00',
        'notas' => 'Entregar en original',
    ]);
    Cobro::factory()->conImporte('300.00', '48.00')->create(['factura_id' => $factura->id]);

    Livewire::actingAs(adminDelDetalle())->test(DetalleFactura::class, ['factura' => $factura])
        ->assertSee('CFE Distribución')
        ->assertSee('Subestación Celaya')
        ->assertSee('Obra civil')
        ->assertSee('a1b2c3d4-0000-4000-8000-000000000001')
        ->assertSee('Estimación 1')
        ->assertSee('01/04/2025')
        ->assertSee('Entregar en original')
        ->assertSeeInOrder(['data-campo="importe"', '$1,000.00'], false)
        ->assertSeeInOrder(['data-campo="retencion"', '$100.00'], false)
        ->assertSeeInOrder(['data-campo="subtotal"', '$900.00'], false)
        ->assertSeeInOrder(['data-campo="iva"', '$144.00'], false)
        ->assertSeeInOrder(['data-campo="total"', '$1,044.00'], false)
        ->assertSeeInOrder(['data-campo="cobrado"', '$348.00'], false)
        ->assertSeeInOrder(['data-campo="saldo"', '$696.00'], false)
        ->assertSee('Parcial');
});

it('RN-07: una factura parcial con vencimiento pasado lleva también la insignia «Vencida»', function () {
    $factura = Factura::factory()->vencida()->create(['importe' => '1000.00']);
    Cobro::factory()->conImporte('100.00', '16.00')->create(['factura_id' => $factura->id]);

    Livewire::actingAs(adminDelDetalle())->test(DetalleFactura::class, ['factura' => $factura])
        ->assertSee('Parcial')
        ->assertSee('Vencida');
});

it('RN-07: una factura cancelada muestra su situación y no ofrece Cancelar', function () {
    $factura = Factura::factory()->cancelada()->create();

    Livewire::actingAs(adminDelDetalle())->test(DetalleFactura::class, ['factura' => $factura])
        ->assertSee('Cancelada')
        ->assertDontSee('wire:click="confirmarCancelacion"', false);
});

// ── Cobros y complementos ────────────────────────────────────────────────────

it('RF-42: sin cobros dice que aún no hay', function () {
    $factura = Factura::factory()->create();

    Livewire::actingAs(adminDelDetalle())->test(DetalleFactura::class, ['factura' => $factura])
        ->assertSee('Aún no hay cobros');
});

it('RF-42: lista los cobros con fecha, cuenta, forma de pago, referencia e importes, del más antiguo al más nuevo', function () {
    $factura = Factura::factory()->create(['importe' => '2000.00']);
    $cuenta = Cuenta::factory()->create(['nombre' => 'Banco del Bajío']);
    Cobro::factory()->conImporte('200.00', '32.00')->create(['factura_id' => $factura->id, 'cuenta_id' => $cuenta->id, 'fecha' => '2025-06-10', 'referencia' => 'SEGUNDO']);
    Cobro::factory()->conImporte('100.00', '16.00')->create(['factura_id' => $factura->id, 'cuenta_id' => $cuenta->id, 'fecha' => '2025-05-02', 'forma_pago' => '03', 'referencia' => 'PRIMERO']);

    Livewire::actingAs(adminDelDetalle())->test(DetalleFactura::class, ['factura' => $factura])
        ->assertSeeInOrder(['02/05/2025', 'Banco del Bajío', '03', 'PRIMERO', '$100.00', '$16.00', '$116.00'])
        ->assertSeeInOrder(['PRIMERO', 'SEGUNDO']);
});

it('RN-20: un cobro borrado lógicamente no aparece', function () {
    $factura = Factura::factory()->create();
    Cobro::factory()->create(['factura_id' => $factura->id, 'referencia' => 'VIGENTE']);
    Cobro::factory()->create(['factura_id' => $factura->id, 'referencia' => 'BORRADO'])->delete();

    Livewire::actingAs(adminDelDetalle())->test(DetalleFactura::class, ['factura' => $factura])
        ->assertSee('VIGENTE')
        ->assertDontSee('BORRADO');
});

it('RN-04: en una PPD los cobros sin complemento se avisan y los que lo tienen se agrupan por UUID', function () {
    $factura = Factura::factory()->ppd()->create(['importe' => '3000.00']);
    $uuid = 'c0c0c0c0-1111-4222-8333-444455556666';
    Cobro::factory()->conImporte('100.00', '16.00')->conComplemento($uuid)->create(['factura_id' => $factura->id]);
    Cobro::factory()->conImporte('200.00', '32.00')->conComplemento($uuid)->create(['factura_id' => $factura->id]);
    Cobro::factory()->conImporte('50.00', '8.00')->create(['factura_id' => $factura->id]);

    Livewire::actingAs(adminDelDetalle())->test(DetalleFactura::class, ['factura' => $factura])
        ->assertSee($uuid)
        ->assertSee('2 cobros')
        ->assertSee('$348.00')
        ->assertSee('1 cobro está sin Complemento de Pago');
});

it('RN-04: una PPD sin cobros dice que aún no hay complementos y no avisa nada', function () {
    $factura = Factura::factory()->ppd()->create();

    Livewire::actingAs(adminDelDetalle())->test(DetalleFactura::class, ['factura' => $factura])
        ->assertSee('Aún no hay complementos registrados')
        ->assertDontSee('sin Complemento de Pago');
});

it('RN-04: una PUE explica que no lleva complemento y no avisa aunque tenga cobros', function () {
    $factura = Factura::factory()->pue()->create();
    Cobro::factory()->create(['factura_id' => $factura->id]);

    Livewire::actingAs(adminDelDetalle())->test(DetalleFactura::class, ['factura' => $factura])
        ->assertSee('no es PPD, así que no lleva Complemento de Pago')
        ->assertDontSee('sin Complemento de Pago');
});

// ── Adjuntos ─────────────────────────────────────────────────────────────────

it('RF-34: el detalle incluye los adjuntos de la factura', function () {
    $factura = Factura::factory()->create();
    Adjunto::factory()->create(['entidad' => 'factura', 'entidad_id' => $factura->id, 'nombre' => 'cfdi-factura.pdf']);

    $this->actingAs(adminDelDetalle())->get(route('facturas.ver', $factura))
        ->assertOk()
        ->assertSee('Adjuntos')
        ->assertSee('cfdi-factura.pdf');
});

it('RF-34: captura sube un adjunto a la factura y consulta no puede', function () {
    Storage::fake('local');
    $factura = Factura::factory()->create();

    Livewire::actingAs(Usuario::factory()->create(['rol' => RolUsuario::Captura]))
        ->test(Adjuntos::class, ['entidad' => 'factura', 'registroId' => $factura->id])
        ->set('archivos', [UploadedFile::fake()->create('cfdi.pdf', 20, 'application/pdf')])
        ->assertHasNoErrors();

    expect(Adjunto::where('entidad', 'factura')->where('entidad_id', $factura->id)->count())->toBe(1);

    Livewire::actingAs(Usuario::factory()->create(['rol' => RolUsuario::Consulta]))
        ->test(Adjuntos::class, ['entidad' => 'factura', 'registroId' => $factura->id])
        ->set('archivos', [UploadedFile::fake()->create('otro.pdf', 20, 'application/pdf')])
        ->assertForbidden();

    expect(Adjunto::where('entidad', 'factura')->count())->toBe(1);
});

it('SEG-08: los tres roles descargan un adjunto de factura', function (RolUsuario $rol) {
    Storage::fake('local');
    $factura = Factura::factory()->create();
    Storage::disk('local')->put('adjuntos/factura/doc.pdf', 'contenido');
    $adjunto = Adjunto::factory()->create(['entidad' => 'factura', 'entidad_id' => $factura->id, 'ruta' => 'adjuntos/factura/doc.pdf']);

    $this->actingAs(Usuario::factory()->create(['rol' => $rol]))
        ->get(route('adjuntos.descargar', $adjunto))
        ->assertOk();
})->with([RolUsuario::Admin, RolUsuario::Captura, RolUsuario::Consulta]);

// ── Acciones y cancelar (RN-20) ──────────────────────────────────────────────

it('RN-20: solo el admin ve «Cancelar» en el detalle', function (RolUsuario $rol, bool $ve) {
    $factura = Factura::factory()->create();

    $respuesta = $this->actingAs(Usuario::factory()->create(['rol' => $rol]))->get(route('facturas.ver', $factura))->assertOk();

    if ($ve) {
        $respuesta->assertSee('wire:click="confirmarCancelacion"', false);
    } else {
        $respuesta->assertDontSee('wire:click="confirmarCancelacion"', false);
    }
})->with([
    'admin' => [RolUsuario::Admin, true],
    'captura' => [RolUsuario::Captura, false],
    'consulta' => [RolUsuario::Consulta, false],
]);

it('RF-42: captura ve «Editar» y consulta no', function (RolUsuario $rol, bool $ve) {
    $factura = Factura::factory()->create();

    $respuesta = $this->actingAs(Usuario::factory()->create(['rol' => $rol]))->get(route('facturas.ver', $factura))->assertOk();

    if ($ve) {
        $respuesta->assertSee(route('facturas.editar', $factura), false);
    } else {
        $respuesta->assertDontSee(route('facturas.editar', $factura), false);
    }
})->with([
    'admin' => [RolUsuario::Admin, true],
    'captura' => [RolUsuario::Captura, true],
    'consulta' => [RolUsuario::Consulta, false],
]);

it('RN-20: el admin cancela desde el detalle con motivo y queda en bitácora', function () {
    $factura = Factura::factory()->create();

    Livewire::actingAs(adminDelDetalle())->test(DetalleFactura::class, ['factura' => $factura])
        ->call('confirmarCancelacion')
        ->set('motivoCancelacion', 'Emitida por error')
        ->call('cancelar')
        ->assertSet('errorCancelar', null)
        ->assertSet('versionPorCancelar', null)
        ->assertSee('Cancelada');

    expect($factura->fresh()->estatus)->toBe(EstatusFactura::Cancelada);
    $fila = Bitacora::where('tabla', 'facturas')->where('registro_id', $factura->id)
        ->where('accion', AccionBitacora::Editar)->latest('id')->first();
    expect($fila?->despues['motivo'] ?? null)->toBe('Emitida por error');
});

it('RN-20: cancelar sin motivo o con cobros muestra el error y no cambia nada', function () {
    $sinMotivo = Factura::factory()->create();
    $conCobros = Factura::factory()->create();
    Cobro::factory()->create(['factura_id' => $conCobros->id]);

    Livewire::actingAs(adminDelDetalle())->test(DetalleFactura::class, ['factura' => $sinMotivo])
        ->call('confirmarCancelacion')
        ->set('motivoCancelacion', '  ')
        ->call('cancelar')
        ->assertSet('errorCancelar', 'El motivo de cancelación es obligatorio');

    Livewire::actingAs(adminDelDetalle())->test(DetalleFactura::class, ['factura' => $conCobros])
        ->call('confirmarCancelacion')
        ->set('motivoCancelacion', 'Intento')
        ->call('cancelar')
        ->assertSet('errorCancelar', 'No se puede cancelar una factura con cobros registrados');

    expect($sinMotivo->fresh()->estatus)->toBe(EstatusFactura::Emitida)
        ->and($conCobros->fresh()->estatus)->toBe(EstatusFactura::Emitida);
});

it('RN-20: captura y consulta no pueden cancelar aunque llamen al método', function (RolUsuario $rol) {
    $factura = Factura::factory()->create();

    Livewire::actingAs(Usuario::factory()->create(['rol' => $rol]))->test(DetalleFactura::class, ['factura' => $factura])
        ->call('confirmarCancelacion')
        ->assertForbidden();

    expect($factura->fresh()->estatus)->toBe(EstatusFactura::Emitida);
})->with([RolUsuario::Captura, RolUsuario::Consulta]);

it('DEC-12: si alguien modifica la factura mientras se cancela, se avisa y no se cancela', function () {
    $factura = Factura::factory()->create();

    $c = Livewire::actingAs(adminDelDetalle())->test(DetalleFactura::class, ['factura' => $factura])
        ->call('confirmarCancelacion');

    $this->travel(2)->seconds();
    $factura->update(['concepto' => 'Cambiado por otra persona']);

    $c->set('motivoCancelacion', 'Tarde')
        ->call('cancelar')
        ->assertSet('errorCancelar', 'Otra persona modificó este registro mientras lo editabas. Recarga para ver los cambios');

    expect($factura->fresh()->estatus)->toBe(EstatusFactura::Emitida);
});

it('RN-20: el id de la factura no se puede alterar desde el navegador', function () {
    $factura = Factura::factory()->create();

    expect(fn () => Livewire::actingAs(adminDelDetalle())->test(DetalleFactura::class, ['factura' => $factura])
        ->set('facturaId', 999))->toThrow(CannotUpdateLockedPropertyException::class);
});

it('RF-42: el listado enlaza el folio con el detalle', function () {
    $factura = Factura::factory()->create(['folio' => 'F-0555']);

    $this->actingAs(adminDelDetalle())->get('/facturas')
        ->assertOk()
        ->assertSee(route('facturas.ver', $factura), false);
});

it('RF-81: el detalle trae cobros en tarjetas para móvil', function () {
    $factura = Factura::factory()->create();
    Cobro::factory()->create(['factura_id' => $factura->id]);

    $this->actingAs(adminDelDetalle())->get(route('facturas.ver', $factura))
        ->assertSee('aria-label="Cobros"', false);
});
