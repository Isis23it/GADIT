<?php

use App\Enums\AccionBitacora;
use App\Enums\EstatusFactura;
use App\Enums\RolUsuario;
use App\Exceptions\ExcedeContratoNeto;
use App\Livewire\Facturas\FormularioFactura;
use App\Livewire\Facturas\ListaFacturas;
use App\Models\Bitacora;
use App\Models\Cobro;
use App\Models\Contrato;
use App\Models\Factura;
use App\Models\Usuario;
use App\Models\Vistas\FacturaResumen;
use Livewire\Features\SupportLockedProperties\CannotUpdateLockedPropertyException;
use Livewire\Livewire;

function capturaDeFacturas(): Usuario
{
    return Usuario::factory()->create(['rol' => RolUsuario::Captura]);
}

/** Llena el formulario con una factura válida; `$cambios` pisa cualquier campo. */
function llenarFactura(mixed $componente, Contrato $contrato, array $cambios = []): mixed
{
    $campos = [
        'contratoId' => $contrato->id,
        'folio' => 'F-100',
        'uuid' => 'a1b2c3d4-0000-4000-8000-000000000001',
        'metodoPago' => 'PUE',
        'formaPago' => '03',
        'tipo' => 'estimacion',
        'concepto' => 'Estimación 1',
        'importe' => '1000.00',
        'retencionPct' => '0',
        ...$cambios,
    ];

    foreach ($campos as $campo => $valor) {
        $componente->set($campo, $valor);
    }

    return $componente;
}

it('RF-42: un invitado que pide /facturas/crear va al inicio de sesión', function () {
    $this->get('/facturas/crear')->assertRedirect(route('login'));
});

it('RF-42: admin y captura abren el formulario; consulta recibe 403', function () {
    $this->actingAs(Usuario::factory()->admin()->create())->get('/facturas/crear')->assertOk();
    $this->actingAs(capturaDeFacturas())->get('/facturas/crear')->assertOk();
    $this->actingAs(Usuario::factory()->create(['rol' => RolUsuario::Consulta]))->get('/facturas/crear')->assertForbidden();
});

it('RF-42: consulta recibe 403 en la ruta de edición de cualquier factura', function () {
    $factura = Factura::factory()->create();

    $this->actingAs(Usuario::factory()->create(['rol' => RolUsuario::Consulta]))
        ->get(route('facturas.editar', $factura))->assertForbidden();
});

it('RF-42: la fecha de emisión viene con hoy', function () {
    Livewire::actingAs(capturaDeFacturas())->test(FormularioFactura::class)
        ->assertSet('fechaEmision', now('America/Mexico_City')->toDateString());
});

it('RN-02: el panel recalcula retención, subtotal, IVA y total en vivo', function () {
    $contrato = Contrato::factory()->create();

    llenarFactura(Livewire::actingAs(capturaDeFacturas())->test(FormularioFactura::class), $contrato, ['importe' => '1000.00', 'retencionPct' => '5'])
        ->assertSeeHtml('data-campo="retencion">−$50.00</dd>')
        ->assertSeeHtml('data-campo="subtotal">$950.00</dd>')
        ->assertSeeHtml('data-campo="iva">$152.00</dd>')
        ->assertSeeHtml('data-campo="total">$1,102.00</dd>');
});

it('RN-02: lo que muestra el panel es lo mismo que calcula la vista al guardar', function () {
    $contrato = Contrato::factory()->create();

    $componente = llenarFactura(Livewire::actingAs(capturaDeFacturas())->test(FormularioFactura::class), $contrato, ['importe' => '1234.57', 'retencionPct' => '3.5'])
        ->assertSeeHtml('data-campo="retencion">−$43.21</dd>')
        ->assertSeeHtml('data-campo="subtotal">$1,191.36</dd>')
        ->assertSeeHtml('data-campo="iva">$190.62</dd>')
        ->assertSeeHtml('data-campo="total">$1,381.98</dd>')
        ->call('guardar');

    $vista = FacturaResumen::query()->findOrFail($componente->get('facturaId'));
    expect((string) $vista->retencion)->toBe('43.21')
        ->and((string) $vista->subtotal)->toBe('1191.36')
        ->and((string) $vista->iva)->toBe('190.62')
        ->and((string) $vista->total)->toBe('1381.98');
});

it('RN-02: sin contrato o con un importe que no es número el panel muestra guiones', function () {
    $contrato = Contrato::factory()->create();

    llenarFactura(Livewire::actingAs(capturaDeFacturas())->test(FormularioFactura::class), $contrato, ['importe' => 'abc'])
        ->assertSeeHtml('data-campo="total">—</dd>');

    Livewire::actingAs(capturaDeFacturas())->test(FormularioFactura::class)
        ->set('importe', '500')
        ->assertSeeHtml('data-campo="total">—</dd>');
});

it('RN-04: con PPD la forma de pago pasa a 99 y al volver a PUE se propone la 03', function () {
    Livewire::actingAs(capturaDeFacturas())->test(FormularioFactura::class)
        ->set('metodoPago', 'PPD')
        ->assertSet('formaPago', '99')
        ->assertSee('Con PPD la forma de pago es siempre 99.')
        ->set('metodoPago', 'PUE')
        ->assertSet('formaPago', '03');
});

it('RN-04: una factura PPD se guarda con forma de pago 99', function () {
    $contrato = Contrato::factory()->create();

    $c = llenarFactura(Livewire::actingAs(capturaDeFacturas())->test(FormularioFactura::class), $contrato, ['metodoPago' => 'PPD'])
        ->call('guardar');

    expect(Factura::findOrFail($c->get('facturaId'))->forma_pago)->toBe('99');
});

it('RF-42: captura guarda una factura y la pantalla queda en edición', function () {
    $contrato = Contrato::factory()->create();

    $c = llenarFactura(Livewire::actingAs(capturaDeFacturas())->test(FormularioFactura::class), $contrato, ['uuid' => 'A1B2C3D4-0000-4000-8000-000000000001'])
        ->call('guardar')
        ->assertDispatched('aviso', tipo: 'exito', mensaje: 'Guardado')
        ->assertSet('errorRegla', null);

    $factura = Factura::query()->where('folio', 'F-100')->firstOrFail();
    expect($factura->uuid)->toBe('a1b2c3d4-0000-4000-8000-000000000001')
        ->and($factura->estatus)->toBe(EstatusFactura::Emitida)
        ->and((string) $factura->importe)->toBe('1000.00')
        ->and($c->get('facturaId'))->toBe($factura->id);
});

it('RF-42: contrato, folio, UUID, método, concepto, emisión e importe son obligatorios', function () {
    Livewire::actingAs(capturaDeFacturas())->test(FormularioFactura::class)
        ->set('metodoPago', '')
        ->set('fechaEmision', '')
        ->call('guardar')
        ->assertHasErrors(['contratoId' => 'required', 'folio' => 'required', 'uuid' => 'required', 'metodoPago' => 'required', 'concepto' => 'required', 'fechaEmision' => 'required', 'importe' => 'required']);

    expect(Factura::count())->toBe(0);
});

it('RF-42: un importe o una retención que no son número se rechazan bajo el campo', function () {
    $contrato = Contrato::factory()->create();

    llenarFactura(Livewire::actingAs(capturaDeFacturas())->test(FormularioFactura::class), $contrato, ['importe' => 'mucho', 'retencionPct' => 'poco'])
        ->call('guardar')
        ->assertHasErrors(['importe', 'retencionPct']);
});

it('RN-03: una regla de negocio de la Action se muestra en el aviso rojo y no guarda', function () {
    $contrato = Contrato::factory()->create();
    Factura::factory()->create(['folio' => 'F-100']);

    llenarFactura(Livewire::actingAs(capturaDeFacturas())->test(FormularioFactura::class), $contrato)
        ->call('guardar')
        ->assertSet('errorRegla', 'Ya existe una factura con ese folio');

    expect(Factura::count())->toBe(1);
});

it('RN-08: una factura que excede el contrato neto pide confirmar y no se guarda todavía', function () {
    $contrato = Contrato::factory()->conImporte('10000.00')->create();

    llenarFactura(Livewire::actingAs(capturaDeFacturas())->test(FormularioFactura::class), $contrato, ['importe' => '20000.00'])
        ->assertSee('Al guardar se te pedirá confirmar.')
        ->call('guardar')
        ->assertSet('excesoPendiente', '10000.00')
        ->assertSet('errorRegla', null)
        ->assertSee('Lo facturado excede el contrato neto en $10,000.00. ¿Continuar?');

    expect(Factura::count())->toBe(0);
});

it('RN-08: «Continuar y guardar» guarda y deja la confirmación en la bitácora', function () {
    $contrato = Contrato::factory()->conImporte('10000.00')->create();

    $c = llenarFactura(Livewire::actingAs(capturaDeFacturas())->test(FormularioFactura::class), $contrato, ['importe' => '20000.00'])
        ->call('guardar')
        ->call('guardarConExceso')
        ->assertSet('excesoPendiente', null)
        ->assertSet('excesoConfirmado', false);

    $factura = Factura::findOrFail($c->get('facturaId'));
    $fila = Bitacora::where('tabla', 'facturas')->where('registro_id', $factura->id)->where('accion', AccionBitacora::Crear)->firstOrFail();
    expect($fila->despues['motivo'] ?? null)->toBe('Confirmó que lo facturado excede el contrato neto en $10000.00');
});

it('RN-08: cambiar el importe después del aviso lo invalida y vuelve a pedir confirmar', function () {
    $contrato = Contrato::factory()->conImporte('10000.00')->create();

    llenarFactura(Livewire::actingAs(capturaDeFacturas())->test(FormularioFactura::class), $contrato, ['importe' => '20000.00'])
        ->call('guardar')
        ->assertSet('excesoPendiente', '10000.00')
        ->set('importe', '30000.00')
        ->assertSet('excesoPendiente', null)
        ->call('guardar')
        ->assertSet('excesoPendiente', '20000.00');

    expect(Factura::count())->toBe(0);
});

it('RN-08: «Volver» cierra el aviso sin guardar y conserva lo capturado', function () {
    $contrato = Contrato::factory()->conImporte('10000.00')->create();

    llenarFactura(Livewire::actingAs(capturaDeFacturas())->test(FormularioFactura::class), $contrato, ['importe' => '20000.00'])
        ->call('guardar')
        ->call('volverDelExceso')
        ->assertSet('excesoPendiente', null)
        ->assertSet('importe', '20000.00')
        ->assertSet('folio', 'F-100');

    expect(Factura::count())->toBe(0);
});

it('RN-08: confirmar sin que haya aviso no hace nada y el cliente no puede fijar la confirmación', function () {
    $contrato = Contrato::factory()->conImporte('10000.00')->create();

    llenarFactura(Livewire::actingAs(capturaDeFacturas())->test(FormularioFactura::class), $contrato, ['importe' => '20000.00'])
        ->call('guardarConExceso')
        ->assertSet('excesoConfirmado', false);

    expect(Factura::count())->toBe(0);

    expect(fn () => Livewire::actingAs(capturaDeFacturas())->test(FormularioFactura::class)->set('excesoConfirmado', true))
        ->toThrow(CannotUpdateLockedPropertyException::class);
});

it('RF-42: «Guardar y capturar otro» conserva contrato, tipo, método y emisión y limpia el resto', function () {
    $contrato = Contrato::factory()->create();

    llenarFactura(Livewire::actingAs(capturaDeFacturas())->test(FormularioFactura::class), $contrato)
        ->call('guardarYCapturarOtro')
        ->assertSet('folio', '')
        ->assertSet('uuid', null)
        ->assertSet('importe', null)
        ->assertSet('contratoId', $contrato->id)
        ->assertSet('metodoPago', 'PUE')
        ->assertSet('facturaId', null);

    expect(Factura::count())->toBe(1);
});

it('RF-42: editar carga la factura y guarda los cambios', function () {
    $factura = Factura::factory()->create(['folio' => 'F-9', 'concepto' => 'Original', 'importe' => '500.00', 'retencion_pct' => '2.00']);

    Livewire::actingAs(capturaDeFacturas())->test(FormularioFactura::class, ['factura' => $factura])
        ->assertSet('folio', 'F-9')
        ->assertSet('importe', '500.00')
        ->assertSet('retencionPct', '2.00')
        ->set('concepto', 'Cambiado')
        ->call('guardar')
        ->assertSet('errorRegla', null);

    expect($factura->fresh()->concepto)->toBe('Cambiado');
});

it('DEC-12: si otra persona modificó la factura, avisa y no guarda', function () {
    $factura = Factura::factory()->create(['concepto' => 'Original']);

    $c = Livewire::actingAs(capturaDeFacturas())->test(FormularioFactura::class, ['factura' => $factura]);

    $this->travel(2)->seconds();
    $factura->update(['concepto' => 'De otra persona']);

    $c->set('concepto', 'Mío')
        ->call('guardar')
        ->assertSet('errorRegla', 'Otra persona modificó este registro mientras lo editabas. Recarga para ver los cambios');

    expect($factura->fresh()->concepto)->toBe('De otra persona');
});

it('RF-42: con cobros el contrato, el importe y la retención salen bloqueados y la Action lo respalda', function () {
    $factura = Factura::factory()->create(['importe' => '1000.00']);
    Cobro::factory()->create(['factura_id' => $factura->id]);

    Livewire::actingAs(capturaDeFacturas())->test(FormularioFactura::class, ['factura' => $factura])
        ->assertSee('Esta factura ya tiene cobros')
        ->set('importe', '2000.00')
        ->call('guardar')
        ->assertSet('errorRegla', 'Con cobros registrados no se pueden cambiar contrato, importe ni porcentajes');

    expect((string) $factura->fresh()->importe)->toBe('1000.00');
});

it('RF-42: sin cobros el formulario no avisa de bloqueo', function () {
    $factura = Factura::factory()->create();

    Livewire::actingAs(capturaDeFacturas())->test(FormularioFactura::class, ['factura' => $factura])
        ->assertDontSee('Esta factura ya tiene cobros');
});

it('RF-42: el UUID no es obligatorio al editar una factura importada sin él', function () {
    $factura = Factura::factory()->create(['uuid' => null, 'metodo_pago' => null, 'forma_pago' => null]);

    Livewire::actingAs(capturaDeFacturas())->test(FormularioFactura::class, ['factura' => $factura])
        ->set('concepto', 'Con otro texto')
        ->call('guardar')
        ->assertHasNoErrors()
        ->assertSet('errorRegla', null);

    expect($factura->fresh()->concepto)->toBe('Con otro texto');
});

it('RF-42: el listado enlaza a «Nueva factura» y a «Editar» según la Policy', function () {
    Factura::factory()->create();

    Livewire::actingAs(capturaDeFacturas())->test(ListaFacturas::class)
        ->assertSee('Nueva factura')
        ->assertSeeHtml('/editar"');

    Livewire::actingAs(Usuario::factory()->create(['rol' => RolUsuario::Consulta]))->test(ListaFacturas::class)
        ->assertDontSee('Nueva factura')
        ->assertDontSeeHtml('/editar"');
});

it('RN-20: el admin sí ve «Cancelar» en una factura emitida y «Reactivar» en una cancelada', function () {
    Factura::factory()->create(['folio' => 'F-VIVA']);
    Factura::factory()->cancelada()->create(['folio' => 'F-MUERTA']);

    Livewire::actingAs(Usuario::factory()->admin()->create())->test(ListaFacturas::class)
        ->assertSeeHtml('confirmarCancelacion(')
        ->assertSeeHtml('reactivar(');
});

it('RF-42: editar una factura histórica sin método de pago abre el formulario con el método vacío', function () {
    $factura = Factura::factory()->create(['metodo_pago' => null, 'forma_pago' => null]);

    Livewire::actingAs(capturaDeFacturas())->test(FormularioFactura::class, ['factura' => $factura])
        ->assertOk()
        ->assertSet('metodoPago', '')
        ->assertSet('formaPago', '');
});

it('DEC-03: el aviso de exceso del contrato neto formatea el importe sin pasar por float', function () {
    $e = new ExcedeContratoNeto('12345678901234.57');

    expect($e->getMessage())->toBe('Lo facturado excede el contrato neto en $12,345,678,901,234.57. ¿Continuar?');
});
