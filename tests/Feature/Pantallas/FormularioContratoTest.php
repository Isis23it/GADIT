<?php

use App\Enums\AccionBitacora;
use App\Enums\RolUsuario;
use App\Livewire\Contratos\FormularioContrato;
use App\Models\Bitacora;
use App\Models\Contrato;
use App\Models\Proyecto;
use App\Models\Usuario;
use Livewire\Features\SupportLockedProperties\CannotUpdateLockedPropertyException;
use Livewire\Livewire;

function usuarioDeFormularioContrato(RolUsuario $rol = RolUsuario::Captura): Usuario
{
    return Usuario::factory()->create(['rol' => $rol]);
}

/** Llena el alta con un contrato válido; `$cambios` pisa cualquier campo. */
function llenarContrato(mixed $componente, Proyecto $proyecto, array $cambios = []): mixed
{
    $campos = [
        'proyectoId' => $proyecto->id,
        'concepto' => 'Obra civil',
        'importe' => '10000.00',
        'ivaPct' => '16.00',
        ...$cambios,
    ];

    foreach ($campos as $campo => $valor) {
        $componente->set($campo, $valor);
    }

    return $componente;
}

// ── Acceso ───────────────────────────────────────────────────────────────────

it('RF-40: las rutas de alta, edición y adenda piden sesión', function () {
    $contrato = Contrato::factory()->create();

    $this->get('/contratos/crear')->assertRedirect(route('login'));
    $this->get(route('contratos.editar', $contrato))->assertRedirect(route('login'));
    $this->get(route('contratos.adenda', $contrato))->assertRedirect(route('login'));
});

it('RF-40: consulta recibe 403 en alta, edición y adenda; captura y admin entran', function () {
    $contrato = Contrato::factory()->create();
    $consulta = usuarioDeFormularioContrato(RolUsuario::Consulta);

    $this->actingAs($consulta)->get('/contratos/crear')->assertForbidden();
    $this->actingAs($consulta)->get(route('contratos.editar', $contrato))->assertForbidden();
    $this->actingAs($consulta)->get(route('contratos.adenda', $contrato))->assertForbidden();

    foreach ([RolUsuario::Captura, RolUsuario::Admin] as $rol) {
        $u = usuarioDeFormularioContrato($rol);
        $this->actingAs($u)->get('/contratos/crear')->assertOk()->assertSee('Nuevo contrato');
        $this->actingAs($u)->get(route('contratos.editar', $contrato))->assertOk()->assertSee('Editar contrato');
        $this->actingAs($u)->get(route('contratos.adenda', $contrato))->assertOk()->assertSee('Nueva adenda de');
    }
});

it('RF-40: «Nuevo contrato», «Editar» y «Nueva adenda» siguen la Policy en listado y detalle', function (RolUsuario $rol, bool $ve) {
    $contrato = Contrato::factory()->create();
    $u = usuarioDeFormularioContrato($rol);

    $listado = $this->actingAs($u)->get('/contratos');
    $detalle = $this->actingAs($u)->get(route('contratos.ver', $contrato));

    if ($ve) {
        $listado->assertSee(route('contratos.crear'), false);
        $detalle->assertSee(route('contratos.editar', $contrato), false)->assertSee(route('contratos.adenda', $contrato), false);
    } else {
        $listado->assertDontSee(route('contratos.crear'), false);
        $detalle->assertDontSee(route('contratos.editar', $contrato), false)->assertDontSee(route('contratos.adenda', $contrato), false);
    }
})->with([
    'admin' => [RolUsuario::Admin, true],
    'captura' => [RolUsuario::Captura, true],
    'consulta' => [RolUsuario::Consulta, false],
]);

it('RF-40: una adenda no ofrece crear otra adenda', function () {
    $padre = Contrato::factory()->create();
    $adenda = Contrato::factory()->adendaDe($padre)->create();

    $this->actingAs(usuarioDeFormularioContrato())->get(route('contratos.ver', $adenda))
        ->assertDontSee(route('contratos.adenda', $adenda), false)
        ->assertSee(route('contratos.editar', $adenda), false);
});

it('RN-09: intentar crear una adenda de una adenda directamente devuelve 404', function () {
    $padre = Contrato::factory()->create();
    $adenda = Contrato::factory()->adendaDe($padre)->create();

    $this->actingAs(usuarioDeFormularioContrato())->get(route('contratos.adenda', $adenda))
        ->assertNotFound();
});

// ── Alta ─────────────────────────────────────────────────────────────────────

it('RF-40: el alta propone el IVA por defecto y estatus vigente', function () {
    Livewire::actingAs(usuarioDeFormularioContrato())->test(FormularioContrato::class)
        ->assertSet('modo', 'crear')
        ->assertSet('ivaPct', '16.00')
        ->assertSet('estatus', 'vigente');
});

it('RF-40: captura da de alta un contrato, queda en edición y en bitácora', function () {
    $proyecto = Proyecto::factory()->create();

    $c = llenarContrato(Livewire::actingAs(usuarioDeFormularioContrato())->test(FormularioContrato::class), $proyecto, [
        'numeroPedido' => ' PED-77 ',
        'concepto' => '  Obra civil  ',
        'importe' => '1,234,567.80',
        'fecha' => '2025-04-01',
        'notas' => 'Primera etapa',
    ])->call('guardar')
        ->assertHasNoErrors()
        ->assertSet('errorRegla', null)
        ->assertSet('modo', 'editar')
        ->assertDispatched('aviso', tipo: 'exito', mensaje: 'Guardado');

    $contrato = Contrato::firstOrFail();
    expect($contrato->proyecto_id)->toBe($proyecto->id)
        ->and($contrato->tipo->value)->toBe('contrato')
        ->and($contrato->estatus->value)->toBe('vigente')
        ->and($contrato->numero_pedido)->toBe('PED-77')
        ->and($contrato->concepto)->toBe('Obra civil')
        ->and($contrato->importe)->toBe('1234567.80')
        ->and($contrato->iva_pct)->toBe('16.00')
        ->and($contrato->fecha->toDateString())->toBe('2025-04-01')
        ->and($contrato->notas)->toBe('Primera etapa');
    expect(Bitacora::where('tabla', 'contratos')->where('registro_id', $contrato->id)->where('accion', AccionBitacora::Crear)->exists())->toBeTrue();

    // guardar otra vez edita el mismo contrato, no crea uno nuevo
    $c->set('concepto', 'Obra civil fase 2')->call('guardar')->assertHasNoErrors();
    expect(Contrato::count())->toBe(1)->and($contrato->fresh()->concepto)->toBe('Obra civil fase 2');
});

it('RF-40: pedido, fecha y notas son opcionales y lo vacío se guarda como nulo', function () {
    $proyecto = Proyecto::factory()->create();

    llenarContrato(Livewire::actingAs(usuarioDeFormularioContrato())->test(FormularioContrato::class), $proyecto, ['numeroPedido' => '  ', 'fecha' => '', 'notas' => ''])
        ->call('guardar')->assertHasNoErrors();

    $contrato = Contrato::firstOrFail();
    expect($contrato->numero_pedido)->toBeNull()->and($contrato->fecha)->toBeNull()->and($contrato->notas)->toBeNull();
});

it('RF-40: proyecto, concepto, importe e IVA son obligatorios', function () {
    Livewire::actingAs(usuarioDeFormularioContrato())->test(FormularioContrato::class)
        ->set('ivaPct', '')
        ->call('guardar')
        ->assertHasErrors(['proyectoId' => 'required', 'concepto' => 'required', 'importe' => 'required', 'ivaPct' => 'required']);

    expect(Contrato::count())->toBe(0);
});

it('RF-40: importe, IVA, fecha, estatus y largos se validan bajo el campo', function (string $campo, string $valor, string $mensaje) {
    $proyecto = Proyecto::factory()->create();

    llenarContrato(Livewire::actingAs(usuarioDeFormularioContrato())->test(FormularioContrato::class), $proyecto, [$campo => $valor])
        ->call('guardar')
        ->assertHasErrors([$campo])
        ->assertSee($mensaje);

    expect(Contrato::count())->toBe(0);
})->with([
    'importe con letras' => ['importe', 'mucho', 'El importe no es válido'],
    'importe cero' => ['importe', '0', 'El importe debe ser mayor a cero'],
    'importe negativo' => ['importe', '-100', 'El importe debe ser mayor a cero'],
    'IVA con letras' => ['ivaPct', 'x', 'El IVA no es válido'],
    'IVA negativo' => ['ivaPct', '-1', 'El IVA debe estar entre 0 y 100'],
    'IVA mayor a 100' => ['ivaPct', '100.01', 'El IVA debe estar entre 0 y 100'],
    'fecha futura' => ['fecha', '2999-01-01', 'La fecha no puede ser posterior a hoy'],
    'fecha anterior a 2020' => ['fecha', '2019-12-31', 'La fecha no puede ser anterior al 01/01/2020'],
    'pedido largo' => ['numeroPedido', str_repeat('x', 61), 'El número de pedido no puede pasar de 60 caracteres'],
    'concepto largo' => ['concepto', str_repeat('x', 201), 'El concepto no puede pasar de 200 caracteres'],
    'notas largas' => ['notas', str_repeat('x', 256), 'Las notas no pueden pasar de 255 caracteres'],
]);

it('RF-40: un proyecto que no existe se rechaza', function () {
    Livewire::actingAs(usuarioDeFormularioContrato())->test(FormularioContrato::class)
        ->set('proyectoId', 999999)
        ->set('concepto', 'X')->set('importe', '10')->set('ivaPct', '16')
        ->call('guardar')
        ->assertHasErrors(['proyectoId']);
});

it('RF-40: el IVA 0 y el 100 son válidos y el IVA se guarda con dos decimales', function () {
    $proyecto = Proyecto::factory()->create();

    foreach (['0' => '0.00', '100' => '100.00', '8.5' => '8.50'] as $entrada => $guardado) {
        Contrato::query()->delete();

        llenarContrato(Livewire::actingAs(usuarioDeFormularioContrato())->test(FormularioContrato::class), $proyecto, ['ivaPct' => (string) $entrada])
            ->call('guardar')->assertHasNoErrors();

        expect(Contrato::firstOrFail()->iva_pct)->toBe($guardado);
    }
});

// ── Edición ──────────────────────────────────────────────────────────────────

it('RF-40: editar carga el contrato, guarda los cambios (incluido el estatus) y no cambia el proyecto', function () {
    $contrato = Contrato::factory()->create(['concepto' => 'ANTES', 'importe' => '5000.00', 'iva_pct' => '8.00', 'numero_pedido' => 'P-1', 'fecha' => '2025-03-01']);
    $otro = Proyecto::factory()->create();

    Livewire::actingAs(usuarioDeFormularioContrato())->test(FormularioContrato::class, ['contrato' => $contrato])
        ->assertSet('modo', 'editar')
        ->assertSet('contratoId', $contrato->id)
        ->assertSet('proyectoId', $contrato->proyecto_id)
        ->assertSet('concepto', 'ANTES')
        ->assertSet('importe', '5000.00')
        ->assertSet('ivaPct', '8.00')
        ->assertSet('numeroPedido', 'P-1')
        ->assertSet('fecha', '2025-03-01')
        ->assertSet('estatus', 'vigente')
        ->set('concepto', 'DESPUES')
        ->set('importe', '6000')
        ->set('estatus', 'terminado')
        ->set('proyectoId', $otro->id)
        ->call('guardar')
        ->assertHasNoErrors()
        ->assertDispatched('aviso', tipo: 'exito', mensaje: 'Guardado');

    $contrato->refresh();
    expect($contrato->concepto)->toBe('DESPUES')
        ->and($contrato->importe)->toBe('6000.00')
        ->and($contrato->estatus->value)->toBe('terminado')
        ->and($contrato->proyecto_id)->not->toBe($otro->id);
    expect(Bitacora::where('tabla', 'contratos')->where('registro_id', $contrato->id)->where('accion', AccionBitacora::Editar)->exists())->toBeTrue();
});

it('RF-40: un estatus inventado en edición se rechaza', function () {
    $contrato = Contrato::factory()->create();

    Livewire::actingAs(usuarioDeFormularioContrato())->test(FormularioContrato::class, ['contrato' => $contrato])
        ->set('estatus', 'inventado')
        ->call('guardar')
        ->assertHasErrors(['estatus']);
});

it('DEC-12: si otra persona modificó el contrato, avisa y no guarda', function () {
    $contrato = Contrato::factory()->create(['concepto' => 'ORIGINAL']);

    $c = Livewire::actingAs(usuarioDeFormularioContrato())->test(FormularioContrato::class, ['contrato' => $contrato]);

    $this->travel(2)->seconds();
    $contrato->update(['notas' => 'Cambiado por otra persona']);

    $c->set('concepto', 'MIO')
        ->call('guardar')
        ->assertSet('errorRegla', 'Otra persona modificó este registro mientras lo editabas. Recarga para ver los cambios');

    expect($contrato->fresh()->concepto)->toBe('ORIGINAL');
});

it('RF-40: el modo y los ids no se pueden alterar desde el navegador', function () {
    $contrato = Contrato::factory()->create();

    $c = Livewire::actingAs(usuarioDeFormularioContrato())->test(FormularioContrato::class, ['contrato' => $contrato]);

    expect(fn () => $c->set('modo', 'crear'))->toThrow(CannotUpdateLockedPropertyException::class);
    expect(fn () => $c->set('contratoId', 99))->toThrow(CannotUpdateLockedPropertyException::class);
    expect(fn () => $c->set('padreId', 99))->toThrow(CannotUpdateLockedPropertyException::class);
});

it('RF-40: editar o crear adenda de un contrato que no existe da 404', function () {
    $u = usuarioDeFormularioContrato();

    $this->actingAs($u)->get('/contratos/999999/editar')->assertNotFound();
    $this->actingAs($u)->get('/contratos/999999/adenda')->assertNotFound();
});

// ── Adenda ───────────────────────────────────────────────────────────────────

it('RF-40: la adenda llega con el proyecto y el IVA del contrato, y se guarda ligada a él', function () {
    $padre = Contrato::factory()->create(['iva_pct' => '8.00']);

    $c = Livewire::actingAs(usuarioDeFormularioContrato())->test(FormularioContrato::class, ['contrato' => $padre, 'modo' => 'adenda'])
        ->assertSet('modo', 'adenda')
        ->assertSet('padreId', $padre->id)
        ->assertSet('proyectoId', $padre->proyecto_id)
        ->assertSet('ivaPct', '8.00')
        ->assertSee('Nueva adenda de '.$padre->concepto);

    $c->set('concepto', 'Adenda de muros')->set('importe', '500')
        ->set('proyectoId', Proyecto::factory()->create()->id)
        ->call('guardar')
        ->assertHasNoErrors()
        ->assertSet('modo', 'editar');

    $adenda = Contrato::where('concepto', 'Adenda de muros')->firstOrFail();
    expect($adenda->tipo->value)->toBe('adenda')
        ->and($adenda->contrato_padre_id)->toBe($padre->id)
        ->and($adenda->proyecto_id)->toBe($padre->proyecto_id)
        ->and($adenda->estatus->value)->toBe('vigente')
        ->and($adenda->importe)->toBe('500.00');
    expect(Bitacora::where('tabla', 'contratos')->where('registro_id', $adenda->id)->where('accion', AccionBitacora::Crear)->exists())->toBeTrue();
});

it('RF-40: un modo inventado se trata como alta', function () {
    Livewire::actingAs(usuarioDeFormularioContrato())->test(FormularioContrato::class, ['modo' => 'inventado'])->assertSet('modo', 'crear');
});

it('RF-40: la adenda guardada aparece en la pestaña Adendas del contrato', function () {
    $padre = Contrato::factory()->create();

    Livewire::actingAs(usuarioDeFormularioContrato())->test(FormularioContrato::class, ['contrato' => $padre, 'modo' => 'adenda'])
        ->set('concepto', 'Adenda visible')->set('importe', '100')->call('guardar')->assertHasNoErrors();

    $this->actingAs(usuarioDeFormularioContrato())->get(route('contratos.ver', $padre).'?pestana=adendas')->assertSee('Adenda visible');
});
