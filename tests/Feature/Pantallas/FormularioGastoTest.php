<?php

use App\Enums\EstatusRevision;
use App\Enums\GrupoCategoria;
use App\Livewire\Gastos\FormularioGasto;
use App\Models\Categoria;
use App\Models\Gasto;
use App\Models\Persona;
use App\Models\Proyecto;
use App\Models\Usuario;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;

it('RF-30: un invitado que pide /gastos/crear va al inicio de sesión', function () {
    $this->get('/gastos/crear')->assertRedirect(route('login'));
});

it('RF-30: admin y captura abren el formulario; consulta recibe 403', function () {
    $this->actingAs(Usuario::factory()->admin()->create())->get('/gastos/crear')->assertOk()->assertSee('Importe con IVA');
    $this->actingAs(Usuario::factory()->create())->get('/gastos/crear')->assertOk();
    $this->actingAs(Usuario::factory()->consulta()->create())->get('/gastos/crear')->assertForbidden();
});

it('RF-30: la fecha viene con hoy', function () {
    $this->actingAs(Usuario::factory()->create());

    Livewire::test(FormularioGasto::class)->assertSet('fecha', now('America/Mexico_City')->toDateString());
});

it('RF-30: captura guarda un gasto con los cinco campos y avisa «Guardado»', function () {
    $usuario = Usuario::factory()->create();
    $this->actingAs($usuario);

    llenarGasto(Livewire::test(FormularioGasto::class))
        ->call('guardar')
        ->assertHasNoErrors()
        ->assertSet('errorRegla', null)
        ->assertDispatched('aviso', tipo: 'exito', mensaje: 'Guardado');

    $gasto = Gasto::firstOrFail();

    expect($gasto->importe_con_iva)->toBe('1160.00')
        ->and($gasto->concepto)->toBe('Compra de concreto')
        ->and($gasto->creado_por)->toBe($usuario->id);
});

it('RF-30: tras guardar la pantalla queda en edición para agregar el comprobante', function () {
    $this->actingAs(Usuario::factory()->create());

    $componente = llenarGasto(Livewire::test(FormularioGasto::class))->call('guardar');

    expect($componente->get('gastoId'))->toBe(Gasto::firstOrFail()->id);
    $componente->assertSee('Comprobante');
});

it('RF-30: fecha, importe, concepto, categoría y cuenta son obligatorios', function () {
    $this->actingAs(Usuario::factory()->create());

    Livewire::test(FormularioGasto::class)
        ->set('fecha', '')
        ->call('guardar')
        ->assertHasErrors(['fecha', 'importe', 'concepto', 'categoriaId', 'cuentaId']);

    expect(Gasto::count())->toBe(0);
});

it('RF-30: un importe que no es número se rechaza bajo el campo', function () {
    $this->actingAs(Usuario::factory()->create());

    llenarGasto(Livewire::test(FormularioGasto::class), ['importe' => 'mil pesos'])
        ->call('guardar')
        ->assertHasErrors(['importe']);
});

it('RF-03: un error en «Más datos» abre el bloque y se muestra bajo el campo enlazado', function () {
    $this->actingAs(Usuario::factory()->create());

    $componente = llenarGasto(Livewire::test(FormularioGasto::class));

    expect($componente->html())->not->toMatch('/<details[^>]*\sopen\b/');

    $html = $componente->set('cfdiUuid', str_repeat('a', 37))
        ->call('guardar')
        ->assertHasErrors(['cfdiUuid'])
        ->html();

    expect($html)->toMatch('/<details[^>]*\sopen\b/')
        ->and($html)->toContain('id="cfdiUuid-error"')
        ->and($html)->toContain('aria-describedby="cfdiUuid-error"');
});

it('RN-10: una regla de negocio se muestra en el aviso rojo y no guarda', function () {
    $this->actingAs(Usuario::factory()->create());

    llenarGasto(Livewire::test(FormularioGasto::class), ['importe' => '0.00'])
        ->call('guardar')
        ->assertSet('errorRegla', 'El importe debe ser distinto de cero');

    expect(Gasto::count())->toBe(0);
});

it('RF-30: «Guardar y capturar otro» conserva fecha, cuenta, proyecto y categoría y limpia lo demás', function () {
    $this->actingAs(Usuario::factory()->create());
    $proyecto = Proyecto::factory()->create();

    $componente = llenarGasto(Livewire::test(FormularioGasto::class), ['proyectoId' => $proyecto->id, 'observaciones' => 'Nota'])
        ->call('guardarYCapturarOtro')
        ->assertHasNoErrors();

    $gasto = Gasto::firstOrFail();

    $componente
        ->assertSet('fecha', $gasto->fecha->toDateString())
        ->assertSet('cuentaId', $gasto->cuenta_id)
        ->assertSet('proyectoId', $proyecto->id)
        ->assertSet('categoriaId', $gasto->categoria_id)
        ->assertSet('importe', null)
        ->assertSet('concepto', '')
        ->assertSet('observaciones', null)
        ->assertSet('gastoId', null);
});

it('RF-30: un gasto igual a otro activo avisa «Parece duplicado» y solo guarda si se confirma', function () {
    $this->actingAs(Usuario::factory()->create());
    $existente = Gasto::factory()->conImporte('1160.00')->create([
        'fecha' => now('America/Mexico_City')->toDateString(),
        'concepto' => 'COMPRA DE CONCRETO',
    ]);

    $componente = llenarGasto(Livewire::test(FormularioGasto::class), ['cuentaId' => $existente->cuenta_id])
        ->call('guardar')
        ->assertSet('duplicadoId', $existente->id)
        ->assertSee('Parece duplicado');

    expect(Gasto::count())->toBe(1);

    $componente->call('guardarDeTodosModos');

    expect(Gasto::count())->toBe(2);
});

it('RF-30: el beneficiario solo aparece en comisiones y reparto de utilidad', function () {
    $this->actingAs(Usuario::factory()->create());
    $comision = Categoria::factory()->delGrupo(GrupoCategoria::Comisiones)->create();
    $otra = Categoria::factory()->create();

    Livewire::test(FormularioGasto::class)
        ->set('categoriaId', $otra->id)
        ->assertDontSee('Beneficiario')
        ->set('categoriaId', $comision->id)
        ->assertSee('Beneficiario');
});

it('RN-10: guarda un gasto de comisión con su beneficiario', function () {
    $this->actingAs(Usuario::factory()->create());
    $comision = Categoria::factory()->delGrupo(GrupoCategoria::Comisiones)->create();
    $persona = Persona::factory()->create();

    llenarGasto(Livewire::test(FormularioGasto::class), ['categoriaId' => $comision->id, 'beneficiarioId' => $persona->id])
        ->call('guardar')
        ->assertSet('errorRegla', null);

    expect(Gasto::firstOrFail()->beneficiario_id)->toBe($persona->id);
});

it('RN-13: una categoría de obra sin proyecto avisa «Este gasto no tiene proyecto» pero guarda', function () {
    $this->actingAs(Usuario::factory()->create());
    $obra = Categoria::factory()->delGrupo(GrupoCategoria::Obra)->create();

    llenarGasto(Livewire::test(FormularioGasto::class), ['categoriaId' => $obra->id])
        ->assertSee('Este gasto no tiene proyecto')
        ->call('guardar')
        ->assertSet('errorRegla', null);

    expect(Gasto::count())->toBe(1);
});

it('RN-13: una categoría que no es de obra sin proyecto no avisa', function () {
    $this->actingAs(Usuario::factory()->create());
    $nomina = Categoria::factory()->delGrupo(GrupoCategoria::Nomina)->create();

    llenarGasto(Livewire::test(FormularioGasto::class), ['categoriaId' => $nomina->id])
        ->assertDontSee('Este gasto no tiene proyecto');
});

it('RF-30: editar carga el gasto y guarda los cambios', function () {
    $this->actingAs(Usuario::factory()->create());
    $gasto = Gasto::factory()->create(['concepto' => 'Concepto viejo']);

    Livewire::test(FormularioGasto::class, ['gasto' => $gasto])
        ->assertSet('concepto', 'Concepto viejo')
        ->assertSet('gastoId', $gasto->id)
        ->set('concepto', 'Concepto nuevo')
        ->call('guardar')
        ->assertSet('errorRegla', null);

    expect($gasto->fresh()->concepto)->toBe('Concepto nuevo');
});

it('DEC-12: si otra persona modificó el gasto, avisa y no guarda', function () {
    $this->actingAs(Usuario::factory()->create());
    $gasto = Gasto::factory()->create(['concepto' => 'Concepto viejo']);

    $componente = Livewire::test(FormularioGasto::class, ['gasto' => $gasto])->set('concepto', 'Mi cambio');

    DB::table('gastos')->where('id', $gasto->id)->update(['updated_at' => '2030-01-01 00:00:00']);

    $componente->call('guardar');

    expect($componente->get('errorRegla'))->toContain('Otra persona')
        ->and($gasto->fresh()->concepto)->toBe('Concepto viejo');
});

it('RN-12: captura no abre un gasto revisado; el admin sí', function () {
    $gasto = Gasto::factory()->conEstatus(EstatusRevision::Revisado)->create();

    $this->actingAs(Usuario::factory()->create())->get("/gastos/{$gasto->id}/editar")->assertForbidden();
    $this->actingAs(Usuario::factory()->admin()->create())->get("/gastos/{$gasto->id}/editar")->assertOk();
});

it('RF-30: «Revisar» descarta el aviso de duplicado y no guarda nada', function () {
    $this->actingAs(Usuario::factory()->create());
    $existente = Gasto::factory()->conImporte('1160.00')->create([
        'fecha' => now('America/Mexico_City')->toDateString(),
        'concepto' => 'COMPRA DE CONCRETO',
    ]);

    llenarGasto(Livewire::test(FormularioGasto::class), ['cuentaId' => $existente->cuenta_id])
        ->call('guardar')
        ->assertSet('duplicadoId', $existente->id)
        ->call('descartarDuplicado')
        ->assertSet('duplicadoId', null)
        ->assertSet('confirmarDuplicado', false);

    expect(Gasto::count())->toBe(1);
});

it('RF-30: «Guardar y capturar otro» también avisa «Parece duplicado» y no guarda hasta confirmar', function () {
    $this->actingAs(Usuario::factory()->create());
    $existente = Gasto::factory()->conImporte('1160.00')->create([
        'fecha' => now('America/Mexico_City')->toDateString(),
        'concepto' => 'COMPRA DE CONCRETO',
    ]);

    llenarGasto(Livewire::test(FormularioGasto::class), ['cuentaId' => $existente->cuenta_id])
        ->call('guardarYCapturarOtro')
        ->assertSet('duplicadoId', $existente->id)
        ->assertSee('Parece duplicado');

    expect(Gasto::count())->toBe(1);
});

it('RF-30: un beneficiario que no existe muestra el error bajo su campo', function () {
    $this->actingAs(Usuario::factory()->create());
    $comision = Categoria::factory()->delGrupo(GrupoCategoria::Comisiones)->create();

    llenarGasto(Livewire::test(FormularioGasto::class), ['categoriaId' => $comision->id, 'beneficiarioId' => 999999])
        ->call('guardar')
        ->assertHasErrors(['beneficiarioId'])
        ->assertSeeHtml('id="beneficiarioId-error"');

    expect(Gasto::count())->toBe(0);
});

it('RF-30: un proyecto que no existe muestra el error bajo su campo', function () {
    $this->actingAs(Usuario::factory()->create());

    llenarGasto(Livewire::test(FormularioGasto::class), ['proyectoId' => 999999])
        ->call('guardar')
        ->assertHasErrors(['proyectoId'])
        ->assertSeeHtml('id="proyectoId-error"');

    expect(Gasto::count())->toBe(0);
});

it('RN-12: consulta recibe 403 en la ruta de edición de cualquier gasto', function () {
    $gasto = Gasto::factory()->create();

    $this->actingAs(Usuario::factory()->consulta()->create())->get("/gastos/{$gasto->id}/editar")->assertForbidden();
});
