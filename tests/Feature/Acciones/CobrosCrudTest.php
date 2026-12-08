<?php

use App\Actions\Cobros\CrearCobro;
use App\Actions\Cobros\EditarCobro;
use App\Actions\Cobros\EliminarCobro;
use App\Actions\Cobros\RegistrarComplemento;
use App\Enums\AccionBitacora;
use App\Exceptions\ReglaDeNegocioException;
use App\Models\Bitacora;
use App\Models\Cobro;
use App\Models\Cuenta;
use App\Models\Factura;
use Illuminate\Support\Facades\DB;

// ── helpers ───────────────────────────────────────────────────────────────────

/** Datos mínimos válidos para un cobro nuevo. */
function datosCobro(Factura $factura, array $override = []): array
{
    return array_merge([
        'cuenta_id' => Cuenta::factory()->create()->id,
        'fecha' => $factura->fecha_emision->toDateString(),
        'importe' => '100.00',
        'iva' => '16.00',
        'forma_pago' => '03',
    ], $override);
}

// ── RN-21: bitácora ───────────────────────────────────────────────────────────

it('RN-21: CrearCobro deja su fila en la bitácora', function () {
    $factura = Factura::factory()->create(['importe' => '100.00', 'fecha_emision' => '2024-01-01']);

    $cobro = (new CrearCobro)->handle($factura, datosCobro($factura));

    expect(Bitacora::where('tabla', 'cobros')->where('registro_id', $cobro->id)
        ->where('accion', AccionBitacora::Crear)->exists())->toBeTrue();
});

it('RN-21: EliminarCobro deja su fila en la bitácora', function () {
    $cobro = Cobro::factory()->create();
    $id = $cobro->id;

    (new EliminarCobro)->handle($cobro);

    expect(Bitacora::where('tabla', 'cobros')->where('registro_id', $id)
        ->where('accion', AccionBitacora::Eliminar)->exists())->toBeTrue();
});

it('RN-21: EditarCobro deja su fila en la bitácora', function () {
    $cobro = Cobro::factory()->create(['referencia' => null]);

    (new EditarCobro)->handle($cobro, (string) $cobro->updated_at, ['referencia' => 'REF-001']);

    expect(Bitacora::where('tabla', 'cobros')->where('registro_id', $cobro->id)
        ->where('accion', AccionBitacora::Editar)->exists())->toBeTrue();
});

// ── RN-20: borrado lógico ─────────────────────────────────────────────────────

it('RN-20: EliminarCobro hace borrado lógico (deleted_at)', function () {
    $cobro = Cobro::factory()->create();
    $id = $cobro->id;

    (new EliminarCobro)->handle($cobro);

    expect(DB::table('cobros')->where('id', $id)->whereNotNull('deleted_at')->exists())->toBeTrue();
    expect(Cobro::find($id))->toBeNull();
    expect(Cobro::withTrashed()->find($id))->not->toBeNull();
});

// ── DEC-12: bloqueo optimista ─────────────────────────────────────────────────

it('DEC-12: EditarCobro actualiza con updated_at vigente', function () {
    $cobro = Cobro::factory()->create(['referencia' => null]);

    $editado = (new EditarCobro)->handle($cobro, (string) $cobro->updated_at, ['referencia' => 'REF-X']);

    expect($editado->referencia)->toBe('REF-X');
});

it('DEC-12: EditarCobro rechaza updated_at obsoleto', function () {
    $cobro = Cobro::factory()->create();

    expect(fn () => (new EditarCobro)->handle($cobro, '2000-01-01 00:00:00', ['referencia' => 'x']))
        ->toThrow(ReglaDeNegocioException::class);
});

// ── RN-04: forma de pago y complemento ───────────────────────────────────────

it('RN-04: cobro nuevo sin forma_pago se rechaza', function () {
    $factura = Factura::factory()->create(['importe' => '100.00', 'fecha_emision' => '2024-01-01']);

    expect(fn () => (new CrearCobro)->handle($factura, datosCobro($factura, ['forma_pago' => null])))
        ->toThrow(ReglaDeNegocioException::class, 'forma de pago');
});

it('RN-04: cobro PPD sin complemento_uuid se guarda y aparece en v_complementos_pendientes', function () {
    $factura = Factura::factory()->ppd()->create(['importe' => '100.00', 'fecha_emision' => '2024-01-01']);

    $cobro = (new CrearCobro)->handle($factura, datosCobro($factura, [
        'complemento_uuid' => null,
        'importe' => '100.00',
        'iva' => '16.00',
    ]));

    expect($cobro->complemento_uuid)->toBeNull();
    expect(DB::table('v_complementos_pendientes')->where('cobro_id', $cobro->id)->exists())->toBeTrue();
});

it('RN-04: cobro PPD con complemento_uuid no aparece en v_complementos_pendientes', function () {
    $factura = Factura::factory()->ppd()->create(['importe' => '100.00', 'fecha_emision' => '2024-01-01']);

    $cobro = (new CrearCobro)->handle($factura, datosCobro($factura, [
        'complemento_uuid' => 'a1b2c3d4-e5f6-7890-abcd-ef1234567890',
        'importe' => '100.00',
        'iva' => '16.00',
    ]));

    expect(DB::table('v_complementos_pendientes')->where('cobro_id', $cobro->id)->exists())->toBeFalse();
});

// ── RN-05: validaciones de importe ───────────────────────────────────────────

it('RN-05: importe igual al saldo más tolerancia de 0.01 se acepta', function () {
    $factura = Factura::factory()->create(['importe' => '100.00', 'fecha_emision' => '2024-01-01']);

    $cobro = (new CrearCobro)->handle($factura, datosCobro($factura, [
        'importe' => '100.01',  // saldo=100.00, diff=0.01 ≤ tolerancia
        'iva' => '0.00',
    ]));

    expect($cobro->exists)->toBeTrue();
});

it('RN-05: importe que excede el saldo en 0.02 se rechaza', function () {
    $factura = Factura::factory()->create(['importe' => '100.00', 'fecha_emision' => '2024-01-01']);

    expect(fn () => (new CrearCobro)->handle($factura, datosCobro($factura, [
        'importe' => '100.02',  // diff=0.02 > tolerancia
        'iva' => '0.00',
    ])))->toThrow(ReglaDeNegocioException::class, 'saldo');
});

it('RN-05: cobro anterior a la fecha de emisión se rechaza', function () {
    $factura = Factura::factory()->create(['importe' => '100.00', 'fecha_emision' => '2024-06-01']);

    expect(fn () => (new CrearCobro)->handle($factura, datosCobro($factura, [
        'fecha' => '2024-05-31',  // día anterior a la emisión
    ])))->toThrow(ReglaDeNegocioException::class, 'emisión');
});

it('RN-05: cobro a factura cancelada se rechaza', function () {
    $factura = Factura::factory()->cancelada()->create(['importe' => '100.00', 'fecha_emision' => '2024-01-01']);

    expect(fn () => (new CrearCobro)->handle($factura, datosCobro($factura)))
        ->toThrow(ReglaDeNegocioException::class, 'cancelada');
});

// ── RN-06: validaciones de IVA ────────────────────────────────────────────────

it('RN-06: IVA que excede la tolerancia de 0.05 se acepta exactamente', function () {
    // factura 100.05 → iva_factura = ROUND(100.05×16/100,2) = 16.01
    $factura = Factura::factory()->create([
        'importe' => '100.05',
        'iva_pct' => '16.00',
        'fecha_emision' => '2024-01-01',
    ]);
    // primer cobro: 50.02 / 8.00
    (new CrearCobro)->handle($factura, datosCobro($factura, [
        'importe' => '50.02',
        'iva' => '8.00',
    ]));
    $factura->refresh();

    // segundo cobro: iva = 16.01 - 8.00 + 0.05 = 8.06 (exactamente en la tolerancia → aceptado)
    $cobro = (new CrearCobro)->handle($factura, datosCobro($factura, [
        'importe' => '50.03',
        'iva' => '8.06',
    ]));

    expect($cobro->exists)->toBeTrue();
});

it('RN-06: IVA que excede la tolerancia en 0.06 se rechaza', function () {
    $factura = Factura::factory()->create([
        'importe' => '100.05',
        'iva_pct' => '16.00',
        'fecha_emision' => '2024-01-01',
    ]);
    (new CrearCobro)->handle($factura, datosCobro($factura, [
        'importe' => '50.02',
        'iva' => '8.00',
    ]));
    $factura->refresh();

    // iva = 8.07 → cobrado_iva + 8.07 = 16.07 > 16.01 + 0.05 = 16.06 → rechazado
    expect(fn () => (new CrearCobro)->handle($factura, datosCobro($factura, [
        'importe' => '50.03',
        'iva' => '8.07',
    ])))->toThrow(ReglaDeNegocioException::class, 'IVA');
});

it('RN-06 B4: dos cobros parciales no pierden centavos de IVA', function () {
    // Factura 100.05 con iva_pct=16 → iva_factura=16.01 (ROUND(16.008,2))
    $factura = Factura::factory()->create([
        'importe' => '100.05',
        'iva_pct' => '16.00',
        'fecha_emision' => '2024-01-01',
    ]);

    // Cobro 1: 50.02 / 8.00  (ROUND(50.02×0.16,2)=8.00)
    (new CrearCobro)->handle($factura, datosCobro($factura, ['importe' => '50.02', 'iva' => '8.00']));
    $factura->refresh();

    // Cobro 2: 50.03 / 8.01  (propuesto como iva_factura − cobrado_iva = 16.01 − 8.00)
    (new CrearCobro)->handle($factura, datosCobro($factura, ['importe' => '50.03', 'iva' => '8.01']));

    $vf = DB::table('v_facturas')->where('id', $factura->id)->first();
    expect($vf->situacion)->toBe('cobrada');
    expect((string) $vf->cobrado_iva)->toBe('16.01');
});

// ── RN-25: fecha futura ───────────────────────────────────────────────────────

it('RN-25: cobro con fecha futura se rechaza', function () {
    $factura = Factura::factory()->create(['importe' => '100.00', 'fecha_emision' => '2024-01-01']);

    expect(fn () => (new CrearCobro)->handle($factura, datosCobro($factura, [
        'fecha' => now()->addDay()->toDateString(),
    ])))->toThrow(ReglaDeNegocioException::class, 'posterior a hoy');
});

// ── RegistrarComplemento ──────────────────────────────────────────────────────

it('RegistrarComplemento asigna el mismo UUID a varios cobros', function () {
    $factura = Factura::factory()->ppd()->create(['importe' => '500.00', 'fecha_emision' => '2024-01-01']);
    $uuid = 'aaaaaaaa-bbbb-cccc-dddd-eeeeeeeeeeee';

    $c1 = (new CrearCobro)->handle($factura, datosCobro($factura, ['importe' => '250.00', 'iva' => '40.00']));
    $factura->refresh();
    $c2 = (new CrearCobro)->handle($factura, datosCobro($factura, ['importe' => '250.00', 'iva' => '40.00']));

    $actualizados = (new RegistrarComplemento)->handle([$c1, $c2], $uuid);

    expect($actualizados)->toBe(2);
    expect(Cobro::find($c1->id)->complemento_uuid)->toBe($uuid);
    expect(Cobro::find($c2->id)->complemento_uuid)->toBe($uuid);
    expect(DB::table('v_complementos_pendientes')->whereIn('cobro_id', [$c1->id, $c2->id])->count())->toBe(0);
});

it('RegistrarComplemento acepta UUID en mayúsculas y lo guarda en minúsculas', function () {
    $factura = Factura::factory()->ppd()->create(['importe' => '100.00', 'fecha_emision' => '2024-01-01']);
    $cobro = Cobro::factory()->create(['factura_id' => $factura->id, 'complemento_uuid' => null]);
    $uuid = 'AAAAAAAA-BBBB-CCCC-DDDD-EEEEEEEEEEEE';

    (new RegistrarComplemento)->handle([$cobro], $uuid);

    expect(Cobro::find($cobro->id)->complemento_uuid)->toBe(strtolower($uuid));
});

it('RegistrarComplemento rechaza UUID con formato inválido', function (string $malUuid) {
    $cobro = Cobro::factory()->create();

    expect(fn () => (new RegistrarComplemento)->handle([$cobro], $malUuid))
        ->toThrow(ReglaDeNegocioException::class, 'UUID');
})->with([
    'demasiado corto' => ['aaaaaaaa-bbbb-cccc-dddd-eeeeeeeeeee'],
    'sin guiones' => ['aaaaaaaabbbbccccddddeeeeeeeeeeeee'],
    'vacío' => [''],
]);

// ── ajustes del revisor ───────────────────────────────────────────────────────

it('RN-04: EditarCobro ignora factura_id en $datos y no mueve el cobro', function () {
    $facturaOriginal = Factura::factory()->create(['importe' => '100.00', 'fecha_emision' => '2024-01-01']);
    $otraFactura = Factura::factory()->create(['importe' => '100.00', 'fecha_emision' => '2024-01-01']);
    $cobro = Cobro::factory()->create(['factura_id' => $facturaOriginal->id]);

    (new EditarCobro)->handle($cobro, (string) $cobro->updated_at, [
        'factura_id' => $otraFactura->id,
        'referencia' => 'REF-X',
    ]);

    expect($cobro->fresh()->factura_id)->toBe($facturaOriginal->id);
});

it('RN-05: importe igual a cero se rechaza en CrearCobro', function () {
    $factura = Factura::factory()->create(['importe' => '100.00', 'fecha_emision' => '2024-01-01']);

    expect(fn () => (new CrearCobro)->handle($factura, datosCobro($factura, ['importe' => '0.00'])))
        ->toThrow(ReglaDeNegocioException::class, 'mayor a cero');
});

it('RN-05: importe igual a cero se rechaza en EditarCobro', function () {
    $cobro = Cobro::factory()->create();

    expect(fn () => (new EditarCobro)->handle($cobro, (string) $cobro->updated_at, ['importe' => '0.00']))
        ->toThrow(ReglaDeNegocioException::class, 'mayor a cero');
});

it('RN-06: IVA negativo se rechaza en CrearCobro', function () {
    $factura = Factura::factory()->create(['importe' => '100.00', 'fecha_emision' => '2024-01-01']);

    expect(fn () => (new CrearCobro)->handle($factura, datosCobro($factura, ['iva' => '-1.00'])))
        ->toThrow(ReglaDeNegocioException::class, 'negativo');
});

it('RN-06: IVA negativo se rechaza en EditarCobro', function () {
    $cobro = Cobro::factory()->create();

    expect(fn () => (new EditarCobro)->handle($cobro, (string) $cobro->updated_at, ['iva' => '-1.00']))
        ->toThrow(ReglaDeNegocioException::class, 'negativo');
});

it('RN-04: forma_pago de 1 dígito se rechaza en CrearCobro', function () {
    $factura = Factura::factory()->create(['importe' => '100.00', 'fecha_emision' => '2024-01-01']);

    expect(fn () => (new CrearCobro)->handle($factura, datosCobro($factura, ['forma_pago' => '3'])))
        ->toThrow(ReglaDeNegocioException::class, '2 dígitos');
});

it('RN-04: forma_pago de 1 dígito se rechaza en EditarCobro', function () {
    $cobro = Cobro::factory()->create();

    expect(fn () => (new EditarCobro)->handle($cobro, (string) $cobro->updated_at, ['forma_pago' => '3']))
        ->toThrow(ReglaDeNegocioException::class, '2 dígitos');
});

it('RN-04: RegistrarComplemento rechaza cobro de factura no PPD', function () {
    $factura = Factura::factory()->create(['importe' => '100.00', 'fecha_emision' => '2024-01-01']); // PUE por defecto
    $cobro = (new CrearCobro)->handle($factura, datosCobro($factura));
    $uuid = 'aaaaaaaa-bbbb-cccc-dddd-eeeeeeeeeeee';

    expect(fn () => (new RegistrarComplemento)->handle([$cobro], $uuid))
        ->toThrow(ReglaDeNegocioException::class, 'PPD');
});
