<?php

use App\Actions\Gastos\CrearGasto;
use App\Actions\Gastos\EditarGasto;
use App\Enums\AccionBitacora;
use App\Enums\EstatusRevision;
use App\Enums\GrupoCategoria;
use App\Exceptions\ReglaDeNegocioException;
use App\Models\Bitacora;
use App\Models\Categoria;
use App\Models\Cuenta;
use App\Models\Gasto;
use App\Models\Persona;
use App\Models\Usuario;

it('RF-30: CrearGasto guarda el gasto con quien lo captura y sin origen', function () {
    $usuario = Usuario::factory()->create();

    $gasto = (new CrearGasto)->handle($usuario, datosDeGasto());

    expect($gasto->creado_por)->toBe($usuario->id)
        ->and($gasto->origen)->toBeNull()
        ->and($gasto->numero_origen)->toBeNull()
        ->and($gasto->estatus_revision)->toBe(EstatusRevision::SinRevisar);
});

it('RN-21: CrearGasto deja su fila en la bitácora', function () {
    $gasto = (new CrearGasto)->handle(Usuario::factory()->create(), datosDeGasto());

    expect(Bitacora::where('tabla', 'gastos')->where('registro_id', $gasto->id)
        ->where('accion', AccionBitacora::Crear)->exists())->toBeTrue();
});

it('RN-10: el concepto se recorta y debe tener de 1 a 200 caracteres', function () {
    $usuario = Usuario::factory()->create();

    expect((new CrearGasto)->handle($usuario, datosDeGasto(['concepto' => '  Diésel  ']))->concepto)->toBe('Diésel');

    expect(fn () => (new CrearGasto)->handle($usuario, datosDeGasto(['concepto' => '   '])))
        ->toThrow(ReglaDeNegocioException::class);
    expect(fn () => (new CrearGasto)->handle($usuario, datosDeGasto(['concepto' => str_repeat('a', 201)])))
        ->toThrow(ReglaDeNegocioException::class);
});

it('RN-10: el importe no puede ser cero', function () {
    expect(fn () => (new CrearGasto)->handle(Usuario::factory()->create(), datosDeGasto(['importe_con_iva' => '0.00'])))
        ->toThrow(ReglaDeNegocioException::class, 'distinto de cero');
});

it('RN-10: un importe negativo lo captura solo el admin y con observaciones', function () {
    $negativo = datosDeGasto(['importe_con_iva' => '-100.00']);

    expect(fn () => (new CrearGasto)->handle(Usuario::factory()->create(), $negativo))
        ->toThrow(ReglaDeNegocioException::class, 'administrador');
    expect(fn () => (new CrearGasto)->handle(Usuario::factory()->admin()->create(), $negativo))
        ->toThrow(ReglaDeNegocioException::class, 'observaciones');

    $gasto = (new CrearGasto)->handle(Usuario::factory()->admin()->create(), [...$negativo, 'observaciones' => 'Reembolso del proveedor']);

    expect($gasto->importe_con_iva)->toBe('-100.00');
});

it('RN-10: el IVA incluido no puede exceder el importe', function () {
    expect(fn () => (new CrearGasto)->handle(Usuario::factory()->create(), datosDeGasto(['iva_incluido' => '1200.00'])))
        ->toThrow(ReglaDeNegocioException::class, 'IVA');

    $gasto = (new CrearGasto)->handle(Usuario::factory()->create(), datosDeGasto(['iva_incluido' => '160.00']));

    expect($gasto->iva_incluido)->toBe('160.00');
});

it('RN-10: la categoría y la cuenta deben estar activas', function () {
    $usuario = Usuario::factory()->create();

    expect(fn () => (new CrearGasto)->handle($usuario, datosDeGasto(['categoria_id' => Categoria::factory()->inactiva()->create()->id])))
        ->toThrow(ReglaDeNegocioException::class, 'categoría');
    expect(fn () => (new CrearGasto)->handle($usuario, datosDeGasto(['cuenta_id' => Cuenta::factory()->inactiva()->create()->id])))
        ->toThrow(ReglaDeNegocioException::class, 'cuenta');
});

it('RN-10: el beneficiario es obligatorio en comisiones y reparto de utilidad', function (GrupoCategoria $grupo) {
    $usuario = Usuario::factory()->create();
    $categoria = Categoria::factory()->delGrupo($grupo)->create();

    expect(fn () => (new CrearGasto)->handle($usuario, datosDeGasto(['categoria_id' => $categoria->id])))
        ->toThrow(ReglaDeNegocioException::class, 'beneficiario');

    $gasto = (new CrearGasto)->handle($usuario, datosDeGasto([
        'categoria_id' => $categoria->id,
        'beneficiario_id' => Persona::factory()->create()->id,
    ]));

    expect($gasto->beneficiario_id)->not->toBeNull();
})->with([GrupoCategoria::Comisiones, GrupoCategoria::RepartoUtilidad]);

it('RN-25: la fecha no es futura ni anterior al 01/01/2020', function () {
    $usuario = Usuario::factory()->create();

    expect(fn () => (new CrearGasto)->handle($usuario, datosDeGasto(['fecha' => now('America/Mexico_City')->addDay()->toDateString()])))
        ->toThrow(ReglaDeNegocioException::class, 'posterior a hoy');
    expect(fn () => (new CrearGasto)->handle($usuario, datosDeGasto(['fecha' => '2019-12-31'])))
        ->toThrow(ReglaDeNegocioException::class, '2020');
});

it('RN-25: el fin del periodo no es menor que el inicio', function () {
    expect(fn () => (new CrearGasto)->handle(Usuario::factory()->create(), datosDeGasto([
        'periodo_inicio' => '2026-11-10',
        'periodo_fin' => '2026-11-01',
    ])))->toThrow(ReglaDeNegocioException::class, 'periodo');
});

it('RN-03: el UUID del CFDI tiene formato 8-4-4-4-12 y se guarda en minúsculas', function () {
    $usuario = Usuario::factory()->create();

    expect(fn () => (new CrearGasto)->handle($usuario, datosDeGasto(['cfdi_uuid' => 'no-es-uuid'])))
        ->toThrow(ReglaDeNegocioException::class, 'UUID');

    $gasto = (new CrearGasto)->handle($usuario, datosDeGasto(['cfdi_uuid' => '3F2A1B4C-5D6E-4F70-8A9B-0C1D2E3F4A5B']));

    expect($gasto->cfdi_uuid)->toBe('3f2a1b4c-5d6e-4f70-8a9b-0c1d2e3f4a5b');
});

it('RN-12: Captura solo marca «falta comprobante»; revisar es del admin', function () {
    $captura = Usuario::factory()->create();

    expect(fn () => (new CrearGasto)->handle($captura, datosDeGasto(['estatus_revision' => 'revisado'])))
        ->toThrow(ReglaDeNegocioException::class, 'administrador');

    $pendiente = (new CrearGasto)->handle($captura, datosDeGasto(['estatus_revision' => 'falta_comprobante']));
    $revisado = (new CrearGasto)->handle(Usuario::factory()->admin()->create(), datosDeGasto(['estatus_revision' => 'revisado']));

    expect($pendiente->estatus_revision)->toBe(EstatusRevision::FaltaComprobante)
        ->and($revisado->estatus_revision)->toBe(EstatusRevision::Revisado);
});

it('RF-30: EditarGasto cambia el gasto con bloqueo optimista', function () {
    $usuario = Usuario::factory()->create();
    $gasto = Gasto::factory()->create();

    $editado = (new EditarGasto)->handle($usuario, $gasto, (string) $gasto->updated_at, [
        ...datosDeGasto(['categoria_id' => $gasto->categoria_id, 'cuenta_id' => $gasto->cuenta_id]),
        'concepto' => 'Concepto corregido',
    ]);

    expect($editado->concepto)->toBe('Concepto corregido');

    expect(fn () => (new EditarGasto)->handle($usuario, $gasto, '2000-01-01 00:00:00', datosDeGasto([
        'categoria_id' => $gasto->categoria_id,
        'cuenta_id' => $gasto->cuenta_id,
    ])))->toThrow(ReglaDeNegocioException::class, 'Otra persona');
});

it('RN-21: EditarGasto deja su fila en la bitácora', function () {
    $admin = Usuario::factory()->admin()->create();
    $gasto = Gasto::factory()->create();

    (new EditarGasto)->handle($admin, $gasto, (string) $gasto->updated_at, datosDeGasto([
        'categoria_id' => $gasto->categoria_id,
        'cuenta_id' => $gasto->cuenta_id,
    ]));

    expect(Bitacora::where('tabla', 'gastos')->where('registro_id', $gasto->id)
        ->where('accion', AccionBitacora::Editar)->exists())->toBeTrue();
});

it('RN-12: un gasto revisado solo lo edita el admin', function () {
    $gasto = Gasto::factory()->conEstatus(EstatusRevision::Revisado)->create(['concepto' => 'Concepto original']);
    $datos = datosDeGasto(['categoria_id' => $gasto->categoria_id, 'cuenta_id' => $gasto->cuenta_id]);

    expect(fn () => (new EditarGasto)->handle(Usuario::factory()->create(), $gasto, (string) $gasto->updated_at, $datos))
        ->toThrow(ReglaDeNegocioException::class, 'revisado');

    expect($gasto->fresh()->concepto)->toBe('Concepto original');

    $editado = (new EditarGasto)->handle(Usuario::factory()->admin()->create(), $gasto, (string) $gasto->updated_at, $datos);

    expect($editado->concepto)->toBe('Compra de concreto');
});

it('RN-12: el admin regresa un gasto revisado a sin_revisar', function () {
    $admin = Usuario::factory()->admin()->create();
    $gasto = Gasto::factory()->conEstatus(EstatusRevision::Revisado)->create();

    $editado = (new EditarGasto)->handle($admin, $gasto, (string) $gasto->updated_at, datosDeGasto([
        'categoria_id' => $gasto->categoria_id,
        'cuenta_id' => $gasto->cuenta_id,
        'estatus_revision' => 'sin_revisar',
    ]));

    expect($editado->estatus_revision)->toBe(EstatusRevision::SinRevisar);
});

it('RN-25: una fecha ausente se rechaza y no pasa como hoy', function () {
    $usuario = Usuario::factory()->create();

    foreach ([null, '', '   '] as $fecha) {
        expect(fn () => (new CrearGasto)->handle($usuario, datosDeGasto(['fecha' => $fecha])))
            ->toThrow(ReglaDeNegocioException::class, 'La fecha es obligatoria');
    }
});

it('RF-30: capturar o editar a mano no puede fijar ni cambiar el origen del gasto', function () {
    $usuario = Usuario::factory()->create();

    $creado = (new CrearGasto)->handle($usuario, datosDeGasto(['origen' => 'GADIT', 'numero_origen' => 7]));

    expect($creado->origen)->toBeNull()
        ->and($creado->numero_origen)->toBeNull();

    $importado = Gasto::factory()->create(['origen' => 'GADIT', 'numero_origen' => 9]);

    $editado = (new EditarGasto)->handle($usuario, $importado, (string) $importado->updated_at, datosDeGasto([
        'categoria_id' => $importado->categoria_id,
        'cuenta_id' => $importado->cuenta_id,
        'origen' => 'GADIT 2',
        'numero_origen' => 1,
    ]));

    expect($editado->origen)->toBe('GADIT')
        ->and($editado->numero_origen)->toEqual(9);
});

it('RN-12: un estatus de revisión desconocido se rechaza y no se guarda', function () {
    $admin = Usuario::factory()->admin()->create();

    expect(fn () => (new CrearGasto)->handle($admin, datosDeGasto(['estatus_revision' => 'invalido'])))
        ->toThrow(ReglaDeNegocioException::class, 'El estatus de revisión no es válido');

    $gasto = Gasto::factory()->create();

    expect(fn () => (new EditarGasto)->handle($admin, $gasto, (string) $gasto->updated_at, datosDeGasto([
        'categoria_id' => $gasto->categoria_id,
        'cuenta_id' => $gasto->cuenta_id,
        'estatus_revision' => 'invalido',
    ])))->toThrow(ReglaDeNegocioException::class, 'El estatus de revisión no es válido');

    expect(Gasto::count())->toBe(1);
});

it('RF-30: un proyecto o un beneficiario que no existe se rechaza con el mensaje de la regla', function () {
    $usuario = Usuario::factory()->create();

    expect(fn () => (new CrearGasto)->handle($usuario, datosDeGasto(['proyecto_id' => 999999])))
        ->toThrow(ReglaDeNegocioException::class, 'El proyecto debe existir');

    expect(fn () => (new CrearGasto)->handle($usuario, datosDeGasto(['beneficiario_id' => 999999])))
        ->toThrow(ReglaDeNegocioException::class, 'El beneficiario debe existir');

    expect(Gasto::count())->toBe(0);
});
