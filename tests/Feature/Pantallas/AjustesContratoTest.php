<?php

use App\Enums\AccionBitacora;
use App\Enums\RolUsuario;
use App\Livewire\Contratos\DetalleContrato;
use App\Models\Bitacora;
use App\Models\Contrato;
use App\Models\ContratoAjuste;
use App\Models\Usuario;
use Livewire\Features\SupportLockedProperties\CannotUpdateLockedPropertyException;
use Livewire\Livewire;

function usuarioDeAjustes(RolUsuario $rol = RolUsuario::Captura): Usuario
{
    return Usuario::factory()->create(['rol' => $rol]);
}

function pantallaDeAjustes(Contrato $contrato, RolUsuario $rol = RolUsuario::Captura): mixed
{
    return Livewire::actingAs(usuarioDeAjustes($rol))->test(DetalleContrato::class, ['contrato' => $contrato])->call('elegirPestana', 'ajustes');
}

it('RF-41: «Nuevo ajuste», Editar y Eliminar siguen la Policy', function (RolUsuario $rol, bool $crea, bool $edita, bool $borra) {
    $contrato = Contrato::factory()->create();
    ContratoAjuste::factory()->create(['contrato_id' => $contrato->id]);

    $c = pantallaDeAjustes($contrato, $rol);

    $crea ? $c->assertSee('Nuevo ajuste') : $c->assertDontSee('Nuevo ajuste');
    $edita ? $c->assertSeeHtml('wire:click="abrirAjuste(') : $c->assertDontSeeHtml('wire:click="abrirAjuste(');
    $borra ? $c->assertSeeHtml('wire:click="confirmarBorradoAjuste(') : $c->assertDontSeeHtml('wire:click="confirmarBorradoAjuste(');
})->with([
    'admin' => [RolUsuario::Admin, true, true, true],
    'captura' => [RolUsuario::Captura, true, true, false],
    'consulta' => [RolUsuario::Consulta, false, false, false],
]);

it('RF-41: consulta no puede abrir, guardar ni borrar aunque llame los métodos', function () {
    $contrato = Contrato::factory()->create();
    $ajuste = ContratoAjuste::factory()->create(['contrato_id' => $contrato->id]);
    $consulta = usuarioDeAjustes(RolUsuario::Consulta);

    Livewire::actingAs($consulta)->test(DetalleContrato::class, ['contrato' => $contrato])->call('abrirAjuste')->assertForbidden();
    Livewire::actingAs($consulta)->test(DetalleContrato::class, ['contrato' => $contrato])->call('abrirAjuste', $ajuste->id)->assertForbidden();
    Livewire::actingAs($consulta)->test(DetalleContrato::class, ['contrato' => $contrato])->set('importeAjuste', '10')->call('guardarAjuste')->assertForbidden();
    Livewire::actingAs($consulta)->test(DetalleContrato::class, ['contrato' => $contrato])->call('confirmarBorradoAjuste', $ajuste->id)->assertForbidden();

    expect(ContratoAjuste::count())->toBe(1);
});

it('RF-41: captura da de alta un ajuste y el neto del contrato baja', function () {
    $contrato = Contrato::factory()->create(['importe' => '10000.00']);

    $c = pantallaDeAjustes($contrato)
        ->call('abrirAjuste')
        ->assertDispatched('abrir-modal', nombre: 'ajuste')
        ->set('tipoAjuste', 'deductiva')
        ->set('conceptoAjuste', 'Muro no construido')
        ->set('importeAjuste', '1,234.50')
        ->set('fechaAjuste', '2025-05-10')
        ->call('guardarAjuste')
        ->assertHasNoErrors()
        ->assertSet('errorRegla', null)
        ->assertDispatched('aviso', tipo: 'exito', mensaje: 'Guardado')
        ->assertDispatched('cerrar-modal', nombre: 'ajuste');

    $ajuste = ContratoAjuste::firstOrFail();
    expect($ajuste->contrato_id)->toBe($contrato->id)
        ->and($ajuste->tipo->value)->toBe('deductiva')
        ->and($ajuste->concepto)->toBe('Muro no construido')
        ->and($ajuste->importe)->toBe('1234.50')
        ->and($ajuste->fecha->toDateString())->toBe('2025-05-10');
    expect($c->html())->toContain('data-campo="neto">$8,765.50');
    expect(Bitacora::where('tabla', 'contrato_ajustes')->where('registro_id', $ajuste->id)->where('accion', AccionBitacora::Crear)->exists())->toBeTrue();
});

it('RF-41: concepto y fecha son opcionales', function () {
    $contrato = Contrato::factory()->create();

    pantallaDeAjustes($contrato)->call('abrirAjuste')->set('importeAjuste', '50')->set('conceptoAjuste', '   ')->call('guardarAjuste')->assertHasNoErrors();

    $ajuste = ContratoAjuste::firstOrFail();
    expect($ajuste->concepto)->toBeNull()->and($ajuste->fecha)->toBeNull()->and($ajuste->importe)->toBe('50.00');
});

it('RF-41: tipo, importe y fecha se validan bajo el campo y no guardan', function (string $campo, string $valor, string $mensaje) {
    $contrato = Contrato::factory()->create();

    pantallaDeAjustes($contrato)->call('abrirAjuste')
        ->set('importeAjuste', '100')
        ->set($campo, $valor)
        ->call('guardarAjuste')
        ->assertHasErrors([$campo])
        ->assertSee($mensaje);

    expect(ContratoAjuste::count())->toBe(0);
})->with([
    'importe vacío' => ['importeAjuste', '', 'Indica el importe'],
    'importe con letras' => ['importeAjuste', 'mucho', 'El importe no es válido'],
    'importe cero' => ['importeAjuste', '0', 'El importe debe ser mayor a cero'],
    'importe negativo' => ['importeAjuste', '-5', 'El importe debe ser mayor a cero'],
    'tipo inventado' => ['tipoAjuste', 'inventado', 'Elige un tipo de la lista'],
    'fecha futura' => ['fechaAjuste', '2999-01-01', 'La fecha no puede ser posterior a hoy'],
    'fecha anterior a 2020' => ['fechaAjuste', '2019-12-31', 'La fecha no puede ser anterior al 01/01/2020'],
]);

it('RF-41: editar carga el ajuste y guarda los cambios', function () {
    $contrato = Contrato::factory()->create();
    $ajuste = ContratoAjuste::factory()->create(['contrato_id' => $contrato->id, 'concepto' => 'ANTES', 'importe' => '100.00', 'fecha' => '2025-04-20']);

    pantallaDeAjustes($contrato)
        ->call('abrirAjuste', $ajuste->id)
        ->assertSet('ajusteId', $ajuste->id)
        ->assertSet('tipoAjuste', 'no_ejecutado')
        ->assertSet('conceptoAjuste', 'ANTES')
        ->assertSet('importeAjuste', '100.00')
        ->assertSet('fechaAjuste', '2025-04-20')
        ->set('conceptoAjuste', 'DESPUES')
        ->set('tipoAjuste', 'descuento')
        ->set('importeAjuste', '250')
        ->call('guardarAjuste')
        ->assertHasNoErrors()
        ->assertDispatched('aviso', tipo: 'exito', mensaje: 'Guardado');

    $ajuste->refresh();
    expect($ajuste->concepto)->toBe('DESPUES')->and($ajuste->tipo->value)->toBe('descuento')->and($ajuste->importe)->toBe('250.00');
    expect(Bitacora::where('tabla', 'contrato_ajustes')->where('registro_id', $ajuste->id)->where('accion', AccionBitacora::Editar)->exists())->toBeTrue();
});

it('RF-41: un ajuste de otro contrato no se puede abrir, editar ni borrar desde este', function () {
    $contrato = Contrato::factory()->create();
    $ajeno = ContratoAjuste::factory()->create(['concepto' => 'AJENO']);

    pantallaDeAjustes($contrato, RolUsuario::Admin)->call('abrirAjuste', $ajeno->id)->assertNotFound();
    pantallaDeAjustes($contrato, RolUsuario::Admin)->call('confirmarBorradoAjuste', $ajeno->id)->assertNotFound();

    expect($ajeno->fresh()->concepto)->toBe('AJENO');
});

it('DEC-12: si otra persona modificó el ajuste, avisa y no guarda', function () {
    $contrato = Contrato::factory()->create();
    $ajuste = ContratoAjuste::factory()->create(['contrato_id' => $contrato->id, 'concepto' => 'ORIGINAL']);

    $c = pantallaDeAjustes($contrato)->call('abrirAjuste', $ajuste->id);

    $this->travel(2)->seconds();
    $ajuste->update(['importe' => '999.00']);

    $c->set('conceptoAjuste', 'MIO')
        ->call('guardarAjuste')
        ->assertSet('errorRegla', 'Otra persona modificó este registro mientras lo editabas. Recarga para ver los cambios');

    expect($ajuste->fresh()->concepto)->toBe('ORIGINAL');
});

it('RF-41: el id del ajuste en edición y el que se va a borrar no se pueden alterar desde el navegador', function () {
    $contrato = Contrato::factory()->create();
    $ajuste = ContratoAjuste::factory()->create(['contrato_id' => $contrato->id]);

    $c = pantallaDeAjustes($contrato, RolUsuario::Admin)->call('abrirAjuste', $ajuste->id)->call('confirmarBorradoAjuste', $ajuste->id);

    expect(fn () => $c->set('ajusteId', 99))->toThrow(CannotUpdateLockedPropertyException::class);
    expect(fn () => $c->set('porBorrar', 99))->toThrow(CannotUpdateLockedPropertyException::class);
});

it('RF-41: el admin borra un ajuste con confirmación, el neto sube y queda en bitácora', function () {
    $contrato = Contrato::factory()->create(['importe' => '10000.00']);
    $ajuste = ContratoAjuste::factory()->deductiva()->create(['contrato_id' => $contrato->id, 'concepto' => 'Muro', 'importe' => '1500.00']);

    $c = pantallaDeAjustes($contrato, RolUsuario::Admin)
        ->call('confirmarBorradoAjuste', $ajuste->id)
        ->assertSet('porBorrar', $ajuste->id)
        ->assertSet('resumenPorBorrar', 'Ajuste deductiva «Muro» por $1,500.00')
        ->call('borrarAjuste')
        ->assertSet('porBorrar', null)
        ->assertDispatched('aviso', tipo: 'exito', mensaje: 'Eliminado')
        ->assertDispatched('cerrar-modal', nombre: 'borrar-ajuste');

    expect(ContratoAjuste::find($ajuste->id))->toBeNull();
    expect($c->html())->toContain('data-campo="neto">$10,000.00');
    expect(Bitacora::where('tabla', 'contrato_ajustes')->where('registro_id', $ajuste->id)->where('accion', AccionBitacora::Eliminar)->exists())->toBeTrue();
});

it('RF-41: captura no puede borrar y confirmar sin preparar no hace nada', function () {
    $contrato = Contrato::factory()->create();
    $ajuste = ContratoAjuste::factory()->create(['contrato_id' => $contrato->id]);

    pantallaDeAjustes($contrato)->call('confirmarBorradoAjuste', $ajuste->id)->assertForbidden();
    pantallaDeAjustes($contrato, RolUsuario::Admin)->call('borrarAjuste')->assertNotDispatched('aviso');

    expect(ContratoAjuste::find($ajuste->id))->not->toBeNull();
});
