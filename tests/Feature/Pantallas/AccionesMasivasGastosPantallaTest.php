<?php

use App\Enums\EstatusRevision;
use App\Livewire\Gastos\ListaGastos;
use App\Models\Bitacora;
use App\Models\Categoria;
use App\Models\Gasto;
use App\Models\Proyecto;
use App\Models\Usuario;
use Livewire\Features\SupportLockedProperties\CannotUpdateLockedPropertyException;
use Livewire\Livewire;

it('RF-32: sin selección no aparece la barra de acciones', function () {
    Gasto::factory()->create();

    Livewire::actingAs(Usuario::factory()->admin()->create())->test(ListaGastos::class)
        ->assertDontSee('gastos elegidos')
        ->assertDontSee('Acciones sobre los gastos elegidos');
});

it('RF-32: al marcar una casilla aparece la barra con el conteo', function () {
    $gasto = Gasto::factory()->create();

    Livewire::actingAs(Usuario::factory()->admin()->create())->test(ListaGastos::class)
        ->set('seleccion', [(string) $gasto->id])
        ->assertSee('1 gasto elegido')
        ->assertSee('Asignar proyecto')
        ->assertSee('Cambiar categoría')
        ->assertSee('Falta comprobante')
        ->assertSee('Marcar revisado');
});

it('RF-32: «Elegir página» marca todos los gastos de la página y «Quitar selección» los suelta', function () {
    $gastos = Gasto::factory()->count(3)->create();

    Livewire::actingAs(Usuario::factory()->admin()->create())->test(ListaGastos::class)
        ->call('seleccionarPagina', $gastos->pluck('id')->all())
        ->assertSee('3 gastos elegidos')
        ->call('limpiarSeleccion')
        ->assertDontSee('gastos elegidos');
});

it('RF-32: captura ve asignar, cambiar categoría y falta comprobante, pero no revisado ni eliminar', function () {
    $gasto = Gasto::factory()->create();

    Livewire::actingAs(Usuario::factory()->create())->test(ListaGastos::class)
        ->set('seleccion', [(string) $gasto->id])
        ->assertSee('Asignar proyecto')
        ->assertSee('Falta comprobante')
        ->assertDontSee('Marcar revisado')
        ->assertDontSeeHtml("prepararAccionMasiva('eliminar')");
});

it('RF-32: consulta no ve casillas ni barra, y no puede preparar una acción', function () {
    $gasto = Gasto::factory()->create();

    $lista = Livewire::actingAs(Usuario::factory()->consulta()->create())->test(ListaGastos::class)
        ->assertDontSeeHtml('wire:model.live="seleccion"');

    $lista->call('prepararAccionMasiva', 'falta_comprobante')->assertForbidden();
});

it('RN-12: captura no puede preparar «revisado» ni «eliminar» aunque llame el método', function (string $accion) {
    $gasto = Gasto::factory()->create();

    Livewire::actingAs(Usuario::factory()->create())->test(ListaGastos::class)
        ->set('seleccion', [(string) $gasto->id])
        ->call('prepararAccionMasiva', $accion)
        ->assertForbidden();
})->with(['revisado', 'eliminar']);

it('RF-32: preparar una acción abre la confirmación que dice cuántos gastos afecta', function () {
    $gastos = Gasto::factory()->count(2)->create();

    Livewire::actingAs(Usuario::factory()->admin()->create())->test(ListaGastos::class)
        ->set('seleccion', $gastos->pluck('id')->map(fn ($id) => (string) $id)->all())
        ->call('prepararAccionMasiva', 'asignar_proyecto')
        ->assertDispatched('abrir-modal', nombre: 'accion-masiva')
        ->assertSet('accionMasiva', 'asignar_proyecto')
        ->assertSee('Esto afectará a')
        ->assertSee('<strong>2</strong>', false);
});

it('RF-32: la ventana de «Cambiar categoría» ofrece solo categorías activas y el filtro las conserva todas', function () {
    Categoria::factory()->create(['nombre' => 'Categoría vigente']);
    Categoria::factory()->inactiva()->create(['nombre' => 'Categoría retirada']);
    $gastos = Gasto::factory()->count(2)->create();

    $html = Livewire::actingAs(Usuario::factory()->admin()->create())->test(ListaGastos::class)
        ->set('seleccion', $gastos->pluck('id')->map(fn ($id) => (string) $id)->all())
        ->call('prepararAccionMasiva', 'cambiar_categoria')
        ->html();

    preg_match('/<select id="categoriaMasiva".*?<\/select>/s', $html, $ventana);

    expect($ventana[0])->toContain('Categoría vigente')->not->toContain('Categoría retirada')
        ->and($html)->toContain('Categoría retirada');
});

it('RF-32: sin gastos elegidos avisa y no abre la confirmación', function () {
    Livewire::actingAs(Usuario::factory()->admin()->create())->test(ListaGastos::class)
        ->call('prepararAccionMasiva', 'revisado')
        ->assertDispatched('aviso', tipo: 'error', mensaje: 'Elige al menos un gasto')
        ->assertNotDispatched('abrir-modal');
});

it('RF-32: con más de 500 elegidos avisa y no abre la confirmación', function () {
    Livewire::actingAs(Usuario::factory()->admin()->create())->test(ListaGastos::class)
        ->set('seleccion', array_map('strval', range(1, 501)))
        ->call('prepararAccionMasiva', 'revisado')
        ->assertDispatched('aviso', tipo: 'error', mensaje: 'Solo se pueden elegir hasta 500 gastos a la vez')
        ->assertNotDispatched('abrir-modal');
});

it('RF-32: confirmar «Asignar proyecto» lo aplica, avisa, limpia la selección y cierra la ventana', function () {
    $proyecto = Proyecto::factory()->create();
    $gastos = Gasto::factory()->count(2)->create();

    Livewire::actingAs(Usuario::factory()->admin()->create())->test(ListaGastos::class)
        ->set('seleccion', $gastos->pluck('id')->map(fn ($id) => (string) $id)->all())
        ->call('prepararAccionMasiva', 'asignar_proyecto')
        ->set('proyectoMasivo', (string) $proyecto->id)
        ->call('confirmarAccionMasiva')
        ->assertDispatched('aviso', tipo: 'exito', mensaje: 'Se actualizaron 2 gastos')
        ->assertDispatched('cerrar-modal', nombre: 'accion-masiva')
        ->assertSet('seleccion', [])
        ->assertSet('accionMasiva', null);

    expect(Gasto::where('proyecto_id', $proyecto->id)->count())->toBe(2);
});

it('RF-32: el aviso dice cuántos se omitieron cuando captura toca gastos revisados', function () {
    $proyecto = Proyecto::factory()->create();
    $libre = Gasto::factory()->create();
    $revisado = Gasto::factory()->conEstatus(EstatusRevision::Revisado)->create();

    Livewire::actingAs(Usuario::factory()->create())->test(ListaGastos::class)
        ->set('seleccion', [(string) $libre->id, (string) $revisado->id])
        ->call('prepararAccionMasiva', 'asignar_proyecto')
        ->set('proyectoMasivo', (string) $proyecto->id)
        ->call('confirmarAccionMasiva')
        ->assertDispatched('aviso', tipo: 'exito', mensaje: 'Se actualizó 1 gasto · 1 omitido (revisados o ya no existen)');

    expect($revisado->fresh()->proyecto_id)->toBeNull();
});

it('RF-32: una regla de negocio se muestra en la ventana y no cierra ni cambia nada', function () {
    $gasto = Gasto::factory()->create();

    Livewire::actingAs(Usuario::factory()->admin()->create())->test(ListaGastos::class)
        ->set('seleccion', [(string) $gasto->id])
        ->call('prepararAccionMasiva', 'asignar_proyecto')
        ->set('proyectoMasivo', '999999')
        ->call('confirmarAccionMasiva')
        ->assertSet('errorMasivo', 'El proyecto debe existir')
        ->assertNotDispatched('cerrar-modal')
        ->assertSet('seleccion', [(string) $gasto->id]);

    expect($gasto->fresh()->proyecto_id)->toBeNull();
});

it('RF-32: confirmar «Cambiar categoría», «Falta comprobante» y «Marcar revisado» los aplica', function () {
    $categoria = Categoria::factory()->create();
    $gasto = Gasto::factory()->create();
    $lista = Livewire::actingAs(Usuario::factory()->admin()->create())->test(ListaGastos::class);

    $lista->set('seleccion', [(string) $gasto->id])
        ->call('prepararAccionMasiva', 'cambiar_categoria')
        ->set('categoriaMasiva', (string) $categoria->id)
        ->call('confirmarAccionMasiva');
    expect($gasto->fresh()->categoria_id)->toBe($categoria->id);

    $lista->set('seleccion', [(string) $gasto->id])
        ->call('prepararAccionMasiva', 'falta_comprobante')
        ->call('confirmarAccionMasiva');
    expect($gasto->fresh()->estatus_revision)->toBe(EstatusRevision::FaltaComprobante);

    $lista->set('seleccion', [(string) $gasto->id])
        ->call('prepararAccionMasiva', 'revisado')
        ->call('confirmarAccionMasiva');
    expect($gasto->fresh()->estatus_revision)->toBe(EstatusRevision::Revisado);
});

it('RF-32: el admin elimina en lote con motivo y el listado ya no los muestra', function () {
    $gastos = Gasto::factory()->count(2)->create(['concepto' => 'Para limpiar']);

    Livewire::actingAs(Usuario::factory()->admin()->create())->test(ListaGastos::class)
        ->set('seleccion', $gastos->pluck('id')->map(fn ($id) => (string) $id)->all())
        ->call('prepararAccionMasiva', 'eliminar')
        ->set('motivoMasivo', 'Duplicados del Excel')
        ->call('confirmarAccionMasiva')
        ->assertDispatched('aviso', tipo: 'exito', mensaje: 'Se actualizaron 2 gastos')
        ->assertDontSee('Para limpiar');

    expect(Gasto::count())->toBe(0)
        ->and(Bitacora::where('tabla', 'gastos')->where('despues->motivo', 'Duplicados del Excel')->count())->toBe(2);
});

it('RF-32: confirmar sin haber preparado una acción no hace nada', function () {
    $gasto = Gasto::factory()->conEstatus(EstatusRevision::SinRevisar)->create();

    Livewire::actingAs(Usuario::factory()->admin()->create())->test(ListaGastos::class)
        ->set('seleccion', [(string) $gasto->id])
        ->call('confirmarAccionMasiva')
        ->assertNotDispatched('aviso');

    expect($gasto->fresh()->estatus_revision)->toBe(EstatusRevision::SinRevisar);
});

it('RF-32: el cliente no puede escribir la acción pendiente para saltarse la preparación', function () {
    Livewire::actingAs(Usuario::factory()->create())->test(ListaGastos::class)
        ->set('accionMasiva', 'eliminar');
})->throws(CannotUpdateLockedPropertyException::class);

it('RF-81: cada casilla mide al menos 44 px y tiene su nombre accesible', function () {
    Gasto::factory()->create(['concepto' => 'Pieza X']);

    Livewire::actingAs(Usuario::factory()->admin()->create())->test(ListaGastos::class)
        ->assertSeeHtml('min-h-11 min-w-11')
        ->assertSee('Elegir el gasto Pieza X');
});
