<?php

use App\Actions\Facturas\CrearFactura;
use App\Actions\Facturas\EditarFactura;
use App\Enums\AccionBitacora;
use App\Enums\EstatusFactura;
use App\Exceptions\ExcedeContratoNeto;
use App\Exceptions\ReglaDeNegocioException;
use App\Models\Bitacora;
use App\Models\Cobro;
use App\Models\Contrato;
use App\Models\ContratoAjuste;
use App\Models\Factura;

function creaFactura(array $cambios = [], bool $confirma = false): Factura
{
    return (new CrearFactura)->handle(datosDeFactura($cambios), $confirma);
}

// ── RN-03: folio y UUID ──────────────────────────────────────────────────────

it('RN-03: el folio repetido y el de 31 caracteres se rechazan', function () {
    Factura::factory()->create(['folio' => 'A5001']);

    expect(fn () => creaFactura(['folio' => 'A5001']))->toThrow(ReglaDeNegocioException::class, 'Ya existe una factura con ese folio')
        ->and(fn () => creaFactura(['folio' => str_repeat('A', 31)]))->toThrow(ReglaDeNegocioException::class, 'de 1 a 30');
    expect(creaFactura(['folio' => str_repeat('B', 30)])->folio)->toHaveLength(30);
});

it('RN-03: el UUID de 35 caracteres, con letras fuera de a-f o repetido se rechaza', function () {
    $uuid = 'a1b2c3d4-0000-4000-8000-000000000001';
    creaFactura(['uuid' => $uuid]);

    expect(fn () => creaFactura(['uuid' => substr($uuid, 0, 35)]))->toThrow(ReglaDeNegocioException::class, '8-4-4-4-12')
        ->and(fn () => creaFactura(['uuid' => 'g1b2c3d4-0000-4000-8000-000000000002']))->toThrow(ReglaDeNegocioException::class, '8-4-4-4-12')
        ->and(fn () => creaFactura(['uuid' => $uuid]))->toThrow(ReglaDeNegocioException::class, 'Ya existe una factura con ese UUID');
});

it('RN-03: el UUID en mayúsculas se guarda en minúsculas y también cuenta como repetido', function () {
    $factura = creaFactura(['uuid' => 'A1B2C3D4-0000-4000-8000-00000000000A']);

    expect($factura->uuid)->toBe('a1b2c3d4-0000-4000-8000-00000000000a')
        ->and(fn () => creaFactura(['uuid' => 'a1b2c3d4-0000-4000-8000-00000000000A']))->toThrow(ReglaDeNegocioException::class);
});

it('RN-03: una factura nueva sin UUID se rechaza, pero una importada sin UUID se puede editar', function () {
    expect(fn () => creaFactura(['uuid' => null]))->toThrow(ReglaDeNegocioException::class, 'UUID del CFDI es obligatorio');

    $importada = Factura::factory()->create(['uuid' => null, 'metodo_pago' => null, 'forma_pago' => null]);
    $editada = (new EditarFactura)->handle($importada, (string) $importada->updated_at, ['concepto' => 'Corregido']);

    expect($editada->concepto)->toBe('Corregido')->and($editada->uuid)->toBeNull();
});

it('RN-03: editar conserva el folio propio y rechaza el de otra factura', function () {
    $otra = Factura::factory()->create(['folio' => 'OTRA']);
    $factura = Factura::factory()->create(['folio' => 'MIA']);

    $igual = (new EditarFactura)->handle($factura, (string) $factura->updated_at, ['folio' => 'MIA', 'concepto' => 'x']);
    expect($igual->folio)->toBe('MIA');

    expect(fn () => (new EditarFactura)->handle($igual, (string) $igual->updated_at, ['folio' => $otra->folio]))
        ->toThrow(ReglaDeNegocioException::class, 'Ya existe una factura con ese folio');
});

// ── RN-04: método y forma de pago ────────────────────────────────────────────

it('RN-04: PPD fija la forma de pago en 99 aunque llegue otra', function () {
    expect(creaFactura(['metodo_pago' => 'PPD', 'forma_pago' => '03'])->forma_pago)->toBe('99')
        ->and(creaFactura(['metodo_pago' => 'PPD', 'forma_pago' => null])->forma_pago)->toBe('99');
});

it('RN-04: PUE exige forma de pago de dos dígitos y distinta de 99; sin método se rechaza', function () {
    expect(fn () => creaFactura(['metodo_pago' => 'PUE', 'forma_pago' => null]))->toThrow(ReglaDeNegocioException::class, 'forma de pago es obligatoria')
        ->and(fn () => creaFactura(['metodo_pago' => 'PUE', 'forma_pago' => '3']))->toThrow(ReglaDeNegocioException::class, 'dos dígitos')
        ->and(fn () => creaFactura(['metodo_pago' => 'PUE', 'forma_pago' => '99']))->toThrow(ReglaDeNegocioException::class, 'dos dígitos')
        ->and(fn () => creaFactura(['metodo_pago' => null]))->toThrow(ReglaDeNegocioException::class, 'método de pago es obligatorio')
        ->and(fn () => creaFactura(['metodo_pago' => 'XXX']))->toThrow(ReglaDeNegocioException::class, 'PUE o PPD');
});

it('RN-04: al editar de PUE a PPD la forma de pago pasa a 99', function () {
    $factura = Factura::factory()->pue()->create();

    $editada = (new EditarFactura)->handle($factura, (string) $factura->updated_at, ['metodo_pago' => 'PPD']);

    expect($editada->forma_pago)->toBe('99');
});

// ── Campos y fechas (RN-25, RF-42) ───────────────────────────────────────────

it('RF-42: importe, retención, IVA, fechas, concepto y contrato se validan con mensajes claros', function () {
    expect(fn () => creaFactura(['importe' => '0']))->toThrow(ReglaDeNegocioException::class, 'mayor que 0')
        ->and(fn () => creaFactura(['importe' => 'abc']))->toThrow(ReglaDeNegocioException::class, 'número válido')
        ->and(fn () => creaFactura(['retencion_pct' => '100.01']))->toThrow(ReglaDeNegocioException::class, 'entre 0 y 100')
        ->and(fn () => creaFactura(['iva_pct' => '-1']))->toThrow(ReglaDeNegocioException::class, 'entre 0 y 100')
        ->and(fn () => creaFactura(['concepto' => '  ']))->toThrow(ReglaDeNegocioException::class, 'de 1 a 200')
        ->and(fn () => creaFactura(['numero_estimacion' => '100']))->toThrow(ReglaDeNegocioException::class, '1 a 99')
        ->and(fn () => creaFactura(['contrato_id' => 999999]))->toThrow(ReglaDeNegocioException::class, 'contrato debe existir')
        ->and(fn () => creaFactura(['contrato_id' => Contrato::factory()->cancelado()->create()->id]))->toThrow(ReglaDeNegocioException::class, 'contrato cancelado');
});

it('RN-25: la emisión no es futura ni anterior a 2020 y el vencimiento no es anterior a la emisión', function () {
    expect(fn () => creaFactura(['fecha_emision' => now('America/Mexico_City')->addDay()->toDateString()]))->toThrow(ReglaDeNegocioException::class, 'posterior a hoy')
        ->and(fn () => creaFactura(['fecha_emision' => '2019-12-31']))->toThrow(ReglaDeNegocioException::class, '01/01/2020')
        ->and(fn () => creaFactura(['fecha_emision' => '2025-02-31']))->toThrow(ReglaDeNegocioException::class, 'fecha válida')
        ->and(fn () => creaFactura(['fecha_emision' => '2025-04-10', 'fecha_vencimiento' => '2025-04-09']))->toThrow(ReglaDeNegocioException::class, 'vencimiento');
    expect(creaFactura(['fecha_emision' => '2025-04-10', 'fecha_vencimiento' => '2025-04-10'])->fecha_vencimiento->toDateString())->toBe('2025-04-10');
});

it('RN-01: el importe con comas se guarda sin ellas y el IVA sale del contrato', function () {
    $contrato = Contrato::factory()->conImporte('50000.00')->create(['iva_pct' => '8.00']);

    $factura = creaFactura(['contrato_id' => $contrato->id, 'importe' => '1,234.50', 'iva_pct' => null]);

    expect((string) $factura->importe)->toBe('1234.50')->and((string) $factura->iva_pct)->toBe('8.00')
        ->and($factura->estatus)->toBe(EstatusFactura::Emitida);
});

it('RF-42: reenviar los mismos valores protegidos no es un cambio aunque haya cobros', function () {
    $factura = Factura::factory()->create(['importe' => '1000.00', 'retencion_pct' => '5.00']);
    Cobro::factory()->create(['factura_id' => $factura->id]);

    $editada = (new EditarFactura)->handle($factura, (string) $factura->updated_at, [
        'contrato_id' => $factura->contrato_id,
        'importe' => '1,000.0',
        'retencion_pct' => '5',
        'iva_pct' => '16.00',
        'concepto' => 'Solo cambia el texto',
    ]);

    expect($editada->concepto)->toBe('Solo cambia el texto')->and((string) $editada->importe)->toBe('1000.00');
});

// ── RN-08: contrato neto ─────────────────────────────────────────────────────

it('RN-08: una factura que excede el neto pide confirmar y no se guarda hasta confirmar', function () {
    $contrato = Contrato::factory()->conImporte('1000.00')->create();
    $datos = datosDeFactura(['contrato_id' => $contrato->id, 'importe' => '1500.50']);

    try {
        (new CrearFactura)->handle($datos);
        $this->fail('Debió pedir confirmación');
    } catch (ExcedeContratoNeto $e) {
        expect($e->exceso)->toBe('500.50')->and($e->getMessage())->toBe('Lo facturado excede el contrato neto en $500.50. ¿Continuar?');
    }

    expect(Factura::where('contrato_id', $contrato->id)->count())->toBe(0);

    $factura = (new CrearFactura)->handle($datos, true);

    expect(Factura::where('contrato_id', $contrato->id)->count())->toBe(1)
        ->and(Bitacora::where('tabla', 'facturas')->where('registro_id', $factura->id)->where('accion', AccionBitacora::Crear)->first()->despues['motivo'])
        ->toBe('Confirmó que lo facturado excede el contrato neto en $500.50');
});

it('RN-08: lo facturado cuenta el subtotal sin retención y los ajustes bajan el neto', function () {
    $contrato = Contrato::factory()->conImporte('1000.00')->create();
    ContratoAjuste::factory()->create(['contrato_id' => $contrato->id, 'importe' => '200.00']);

    // neto 800: 1,000 con 20 % de retención deja un subtotal de 800 y cabe justo
    creaFactura(['contrato_id' => $contrato->id, 'importe' => '1000.00', 'retencion_pct' => '20']);

    // ya no queda por facturar: cualquier otra factura excede el neto
    expect(fn () => creaFactura(['contrato_id' => $contrato->id, 'importe' => '0.01']))->toThrow(ExcedeContratoNeto::class);
});

it('RN-08: una factura cancelada no cuenta y sin exceso no hay confirmación ni motivo en bitácora', function () {
    $contrato = Contrato::factory()->conImporte('1000.00')->create();
    Factura::factory()->cancelada()->for($contrato)->conImporte('1000.00')->create();

    $factura = creaFactura(['contrato_id' => $contrato->id, 'importe' => '1000.00']);

    expect(Bitacora::where('tabla', 'facturas')->where('registro_id', $factura->id)->where('accion', AccionBitacora::Crear)->first()->despues)->not->toHaveKey('motivo');
});

it('RN-08: al editar solo se pide confirmar si el cambio sube lo facturado por encima del neto', function () {
    $contrato = Contrato::factory()->conImporte('1000.00')->create();
    $factura = creaFactura(['contrato_id' => $contrato->id, 'importe' => '900.00']);

    // cambiar el concepto o bajar el importe no pide nada
    (new EditarFactura)->handle($factura, (string) $factura->updated_at, ['concepto' => 'Otro']);
    $factura = $factura->fresh();
    $factura = (new EditarFactura)->handle($factura, (string) $factura->updated_at, ['importe' => '800.00']);

    // subirlo a 1,200 excede en 200: lo que esta factura ya sumaba no cuenta dos veces
    expect(fn () => (new EditarFactura)->handle($factura, (string) $factura->updated_at, ['importe' => '1200.00']))
        ->toThrow(ExcedeContratoNeto::class, 'en $200.00');

    $confirmada = (new EditarFactura)->handle($factura, (string) $factura->updated_at, ['importe' => '1200.00'], true);
    expect((string) $confirmada->importe)->toBe('1200.00');
});
