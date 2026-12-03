<?php

use App\Enums\GrupoCategoria;
use App\Enums\RolUsuario;
use App\Livewire\Catalogos\Categorias;
use App\Models\Categoria;
use App\Models\Gasto;
use App\Models\Usuario;
use App\Support\Formato;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;

uses(RefreshDatabase::class);

function gastoEnCategoria(Categoria $categoria, string $importe = '100.00'): Gasto
{
    return Gasto::factory()->create(['categoria_id' => $categoria->id, 'importe_con_iva' => $importe]);
}

it('RF-25: un invitado que pide /categorias va al inicio de sesión', function () {
    $this->get('/categorias')->assertRedirect(route('login'));
});

it('RF-25: los tres roles ven la lista de categorías', function (RolUsuario $rol) {
    Categoria::factory()->create(['nombre' => 'Cemento']);

    $this->actingAs(Usuario::factory()->create(['rol' => $rol]))->get('/categorias')
        ->assertOk()
        ->assertSee('Cemento');
})->with([RolUsuario::Admin, RolUsuario::Captura, RolUsuario::Consulta]);

it('RF-25: la lista muestra nombre, grupo, estado, número de gastos y total sin contar los eliminados', function () {
    $admin = Usuario::factory()->admin()->create();
    $cemento = Categoria::factory()->delGrupo(GrupoCategoria::Obra)->create(['nombre' => 'Cemento']);
    Categoria::factory()->delGrupo(GrupoCategoria::Nomina)->inactiva()->create(['nombre' => 'Sueldos']);
    gastoEnCategoria($cemento, '100.00');
    gastoEnCategoria($cemento, '25.25');
    gastoEnCategoria($cemento, '500.00')->delete();

    Livewire::actingAs($admin)->test(Categorias::class)
        ->assertSee('Cemento')
        ->assertSee('Sueldos')
        ->assertSee('Inactiva')
        ->assertSee(Formato::moneda('125.25'))
        ->assertDontSee(Formato::moneda('625.25'))
        ->assertSee(Formato::moneda('0.00'))
        ->assertSee('2 registros')
        ->assertViewHas('categorias', fn ($categorias) => $categorias->firstWhere('nombre', 'Cemento')->gastos_count === 2
            && $categorias->firstWhere('nombre', 'Sueldos')->gastos_count === 0);
});

it('RF-01: la búsqueda filtra por nombre y los filtros por grupo y estado', function () {
    $admin = Usuario::factory()->admin()->create();
    Categoria::factory()->delGrupo(GrupoCategoria::Obra)->create(['nombre' => 'Cemento']);
    Categoria::factory()->delGrupo(GrupoCategoria::Obra)->create(['nombre' => 'Varilla']);
    Categoria::factory()->delGrupo(GrupoCategoria::Nomina)->inactiva()->create(['nombre' => 'Sueldos']);

    Livewire::actingAs($admin)->test(Categorias::class)
        ->set('buscar', 'Cem')
        ->assertSee('Cemento')
        ->assertDontSee('Varilla')
        ->set('buscar', '')
        ->set('filtros.grupo', 'nomina')
        ->assertSee('Sueldos')
        ->assertDontSee('Cemento')
        ->set('filtros.grupo', '')
        ->set('filtros.estado', 'inactiva')
        ->assertSee('Sueldos')
        ->assertDontSee('Cemento')
        ->set('filtros.estado', 'activa')
        ->assertSee('Cemento')
        ->assertDontSee('Sueldos');
});

it('RF-25: el admin crea una categoría con el nombre sin espacios sobrantes y avisa «Guardado»', function () {
    $admin = Usuario::factory()->admin()->create();

    Livewire::actingAs($admin)->test(Categorias::class)
        ->call('abrir')
        ->set('nombre', '  Combustible  ')
        ->set('grupo', 'logistica')
        ->call('guardar')
        ->assertHasNoErrors()
        ->assertDispatched('aviso', tipo: 'exito', mensaje: 'Guardado')
        ->assertDispatched('cerrar-modal', nombre: 'categoria');

    $categoria = Categoria::firstWhere('nombre', 'Combustible');

    expect($categoria->grupo)->toBe(GrupoCategoria::Logistica);
    expect($categoria->activa)->toBeTrue();
});

it('RN-24: el nombre es obligatorio, de hasta 80 caracteres y único', function () {
    $admin = Usuario::factory()->admin()->create();
    Categoria::factory()->create(['nombre' => 'Cemento']);

    Livewire::actingAs($admin)->test(Categorias::class)
        ->call('abrir')
        ->set('grupo', 'obra')
        ->set('nombre', '')
        ->call('guardar')
        ->assertHasErrors(['nombre' => 'required'])
        ->set('nombre', str_repeat('a', 81))
        ->call('guardar')
        ->assertHasErrors(['nombre' => 'max'])
        ->set('nombre', 'Cemento')
        ->call('guardar')
        ->assertHasErrors(['nombre' => 'unique'])
        ->assertSee('Ya existe un registro con ese nombre')
        ->set('nombre', str_repeat('a', 80))
        ->call('guardar')
        ->assertHasNoErrors();
});

it('RF-25: el grupo es obligatorio y debe ser uno de los nueve', function () {
    $admin = Usuario::factory()->admin()->create();

    Livewire::actingAs($admin)->test(Categorias::class)
        ->call('abrir')
        ->set('nombre', 'Sin grupo')
        ->call('guardar')
        ->assertHasErrors(['grupo' => 'required'])
        ->assertSee('Elige un grupo')
        ->set('grupo', 'inventado')
        ->call('guardar')
        ->assertHasErrors(['grupo']);

    expect(Categoria::where('nombre', 'Sin grupo')->exists())->toBeFalse();
});

it('RF-25: editar sin cambiar el grupo guarda directo y conserva su propio nombre', function () {
    $admin = Usuario::factory()->admin()->create();
    $categoria = Categoria::factory()->delGrupo(GrupoCategoria::Obra)->create(['nombre' => 'Cemento']);

    Livewire::actingAs($admin)->test(Categorias::class)
        ->call('abrir', $categoria->id)
        ->assertSet('nombre', 'Cemento')
        ->assertSet('grupo', 'obra')
        ->assertSet('activa', true)
        ->set('nombre', 'Cemento gris')
        ->call('guardar')
        ->assertHasNoErrors()
        ->assertSet('confirmandoGrupo', false)
        ->assertDispatched('aviso', tipo: 'exito', mensaje: 'Guardado');

    expect($categoria->fresh()->nombre)->toBe('Cemento gris');
});

it('RF-25: cambiar el grupo al editar pide confirmar y solo guarda al confirmar', function () {
    $admin = Usuario::factory()->admin()->create();
    $categoria = Categoria::factory()->delGrupo(GrupoCategoria::Obra)->create();
    gastoEnCategoria($categoria);
    gastoEnCategoria($categoria);

    $prueba = Livewire::actingAs($admin)->test(Categorias::class)
        ->call('abrir', $categoria->id)
        ->set('grupo', 'nomina')
        ->call('guardar')
        ->assertSet('confirmandoGrupo', true)
        ->assertNotDispatched('aviso')
        ->assertNotDispatched('cerrar-modal')
        ->assertSee('Cambiar el grupo cambia los reportes anteriores: esta categoría tiene 2 gastos. ¿Continuar?');

    expect($categoria->fresh()->grupo)->toBe(GrupoCategoria::Obra);

    $prueba->call('confirmarCambioDeGrupo')
        ->assertHasNoErrors()
        ->assertDispatched('aviso', tipo: 'exito', mensaje: 'Guardado')
        ->assertDispatched('cerrar-modal', nombre: 'categoria');

    expect($categoria->fresh()->grupo)->toBe(GrupoCategoria::Nomina);
});

it('RF-25: el aviso de cambio de grupo dice cuántos gastos tiene la categoría, en singular y plural', function (int $gastos, string $frase) {
    $admin = Usuario::factory()->admin()->create();
    $categoria = Categoria::factory()->delGrupo(GrupoCategoria::Obra)->create();
    foreach (range(1, $gastos) as $i) {
        if ($gastos > 0) {
            gastoEnCategoria($categoria);
        }
    }

    Livewire::actingAs($admin)->test(Categorias::class)
        ->call('abrir', $categoria->id)
        ->set('grupo', 'otros')
        ->call('guardar')
        ->assertSee("esta categoría {$frase}. ¿Continuar?");
})->with([
    'sin gastos' => [0, 'no tiene gastos'],
    'un gasto' => [1, 'tiene 1 gasto'],
    'varios' => [3, 'tiene 3 gastos'],
]);

it('RF-25: volver al grupo original antes de guardar no pide confirmar', function () {
    $admin = Usuario::factory()->admin()->create();
    $categoria = Categoria::factory()->delGrupo(GrupoCategoria::Obra)->create();

    Livewire::actingAs($admin)->test(Categorias::class)
        ->call('abrir', $categoria->id)
        ->set('grupo', 'nomina')
        ->set('grupo', 'obra')
        ->set('nombre', 'Renombrada')
        ->call('guardar')
        ->assertSet('confirmandoGrupo', false)
        ->assertDispatched('aviso', tipo: 'exito', mensaje: 'Guardado');
});

it('RF-25: si el formulario tiene errores, se muestran antes de pedir la confirmación', function () {
    $admin = Usuario::factory()->admin()->create();
    $categoria = Categoria::factory()->delGrupo(GrupoCategoria::Obra)->create();

    Livewire::actingAs($admin)->test(Categorias::class)
        ->call('abrir', $categoria->id)
        ->set('nombre', '')
        ->set('grupo', 'nomina')
        ->call('guardar')
        ->assertHasErrors(['nombre' => 'required'])
        ->assertSet('confirmandoGrupo', false);
});

it('RF-25: «Guardar y capturar otro» tampoco se salta la confirmación al editar', function () {
    $admin = Usuario::factory()->admin()->create();
    $categoria = Categoria::factory()->delGrupo(GrupoCategoria::Obra)->create();

    Livewire::actingAs($admin)->test(Categorias::class)
        ->call('abrir', $categoria->id)
        ->set('grupo', 'nomina')
        ->call('guardarYCapturarOtro')
        ->assertSet('confirmandoGrupo', true)
        ->assertNotDispatched('aviso');

    expect($categoria->fresh()->grupo)->toBe(GrupoCategoria::Obra);
});

it('RF-25: cambiar el grupo otra vez después del aviso invalida la confirmación', function () {
    $admin = Usuario::factory()->admin()->create();
    $categoria = Categoria::factory()->delGrupo(GrupoCategoria::Obra)->create();

    Livewire::actingAs($admin)->test(Categorias::class)
        ->call('abrir', $categoria->id)
        ->set('grupo', 'nomina')
        ->call('guardar')
        ->assertSet('confirmandoGrupo', true)
        ->set('grupo', 'logistica')
        ->assertSet('confirmandoGrupo', false)
        ->call('guardar')
        ->assertSet('confirmandoGrupo', true)
        ->assertNotDispatched('aviso');

    expect($categoria->fresh()->grupo)->toBe(GrupoCategoria::Obra);
});

it('RF-25: «Volver» cierra el aviso sin guardar y conserva lo capturado', function () {
    $admin = Usuario::factory()->admin()->create();
    $categoria = Categoria::factory()->delGrupo(GrupoCategoria::Obra)->create();

    Livewire::actingAs($admin)->test(Categorias::class)
        ->call('abrir', $categoria->id)
        ->set('grupo', 'nomina')
        ->call('guardar')
        ->call('cancelarCambioDeGrupo')
        ->assertSet('confirmandoGrupo', false)
        ->assertSet('grupo', 'nomina')
        ->assertNotDispatched('aviso');

    expect($categoria->fresh()->grupo)->toBe(GrupoCategoria::Obra);
});

it('RF-25: captura y consulta no pueden abrir el formulario ni guardar', function (RolUsuario $rol) {
    $usuario = Usuario::factory()->create(['rol' => $rol]);
    $categoria = Categoria::factory()->create(['nombre' => 'Intacta']);

    Livewire::actingAs($usuario)->test(Categorias::class)->call('abrir')->assertForbidden();
    Livewire::actingAs($usuario)->test(Categorias::class)->call('abrir', $categoria->id)->assertForbidden();
    Livewire::actingAs($usuario)->test(Categorias::class)->set('nombre', 'Colada')->set('grupo', 'obra')->call('guardar')->assertForbidden();

    expect(Categoria::where('nombre', 'Colada')->exists())->toBeFalse();
})->with([RolUsuario::Captura, RolUsuario::Consulta]);

it('RF-25: «Nueva categoría» y las acciones de cada fila solo aparecen al admin', function () {
    Categoria::factory()->create(['nombre' => 'Visible']);

    foreach ([RolUsuario::Consulta, RolUsuario::Captura] as $rol) {
        Livewire::actingAs(Usuario::factory()->create(['rol' => $rol]))->test(Categorias::class)
            ->assertSee('Visible')
            ->assertDontSee('Nueva categoría')
            ->assertDontSee('Editar')
            ->assertDontSee('Desactivar');
    }

    Livewire::actingAs(Usuario::factory()->admin()->create())->test(Categorias::class)
        ->assertSee('Nueva categoría')
        ->assertSee('Editar')
        ->assertSee('Desactivar')
        ->assertSeeHtml('id="activa"');
});

it('RN-24: el admin desactiva y reactiva una categoría sin tocar sus gastos', function () {
    $admin = Usuario::factory()->admin()->create();
    $categoria = Categoria::factory()->create();
    $gasto = gastoEnCategoria($categoria);

    $prueba = Livewire::actingAs($admin)->test(Categorias::class);

    $prueba->call('alternarActivo', $categoria->id)
        ->assertDispatched('aviso', tipo: 'exito', mensaje: 'Categoría desactivada');
    expect($categoria->fresh()->activa)->toBeFalse();
    expect($gasto->fresh())->not->toBeNull();

    $prueba->call('alternarActivo', $categoria->id)
        ->assertDispatched('aviso', tipo: 'exito', mensaje: 'Categoría reactivada');
    expect($categoria->fresh()->activa)->toBeTrue();
});

it('RN-24: captura y consulta no pueden desactivar una categoría', function (RolUsuario $rol) {
    $categoria = Categoria::factory()->create();

    Livewire::actingAs(Usuario::factory()->create(['rol' => $rol]))->test(Categorias::class)
        ->call('alternarActivo', $categoria->id)
        ->assertForbidden();

    expect($categoria->fresh()->activa)->toBeTrue();
})->with([RolUsuario::Captura, RolUsuario::Consulta]);

it('RN-21: guardar, cambiar el grupo y desactivar dejan su fila en la bitácora', function () {
    $admin = Usuario::factory()->admin()->create();

    $prueba = Livewire::actingAs($admin)->test(Categorias::class)
        ->call('abrir')
        ->set('nombre', 'Auditada')
        ->set('grupo', 'obra')
        ->call('guardar');

    $id = Categoria::firstWhere('nombre', 'Auditada')->id;

    expect(DB::table('bitacora')->where('tabla', 'categorias')->where('registro_id', $id)->where('accion', 'crear')->exists())->toBeTrue();

    $prueba->call('alternarActivo', $id);

    expect(DB::table('bitacora')->where('tabla', 'categorias')->where('registro_id', $id)->where('accion', 'editar')->exists())->toBeTrue();
});

it('RF-04: «Guardar y capturar otro» guarda, vacía el formulario y conserva la búsqueda', function () {
    $admin = Usuario::factory()->admin()->create();

    Livewire::actingAs($admin)->test(Categorias::class)
        ->set('buscar', 'Cem')
        ->call('abrir')
        ->set('nombre', 'Primera')
        ->set('grupo', 'obra')
        ->call('guardarYCapturarOtro')
        ->assertHasNoErrors()
        ->assertSet('nombre', '')
        ->assertSet('grupo', '')
        ->assertSet('buscar', 'Cem');

    expect(Categoria::where('nombre', 'Primera')->exists())->toBeTrue();
});

it('RF-02: abrir «Nueva» después de editar deja el formulario limpio', function () {
    $admin = Usuario::factory()->admin()->create();
    $categoria = Categoria::factory()->delGrupo(GrupoCategoria::Obra)->create(['nombre' => 'Editada']);

    Livewire::actingAs($admin)->test(Categorias::class)
        ->call('abrir', $categoria->id)
        ->set('grupo', 'nomina')
        ->call('guardar')
        ->assertSet('confirmandoGrupo', true)
        ->call('abrir')
        ->assertSet('categoriaId', null)
        ->assertSet('nombre', '')
        ->assertSet('grupo', '')
        ->assertSet('activa', true)
        ->assertSet('confirmandoGrupo', false);
});

it('RF-25: editar carga el grupo y el estado de una categoría inactiva', function () {
    $admin = Usuario::factory()->admin()->create();
    $categoria = Categoria::factory()->delGrupo(GrupoCategoria::Impuestos)->inactiva()->create();

    Livewire::actingAs($admin)->test(Categorias::class)
        ->call('abrir', $categoria->id)
        ->assertSet('grupo', 'impuestos')
        ->assertSet('activa', false);
});

it('RF-05: si otra persona modificó la categoría, avisa y no guarda', function () {
    $admin = Usuario::factory()->admin()->create();
    $categoria = Categoria::factory()->create(['nombre' => 'Original']);

    $prueba = Livewire::actingAs($admin)->test(Categorias::class)
        ->call('abrir', $categoria->id)
        ->set('nombre', 'Mío');

    Categoria::whereKey($categoria->id)->update(['updated_at' => now()->addMinute()]);

    $prueba->call('guardar')
        ->assertSet('errorRegla', 'Otra persona modificó este registro mientras lo editabas. Recarga para ver los cambios')
        ->assertNotDispatched('aviso');

    expect($categoria->fresh()->nombre)->toBe('Original');
});

it('RF-25: en las tarjetas de móvil «gasto» va en singular solo con uno', function () {
    $admin = Usuario::factory()->admin()->create();
    gastoEnCategoria(Categoria::factory()->create(['nombre' => 'Una']));
    gastoEnCategoria($dos = Categoria::factory()->create(['nombre' => 'Dos']));
    gastoEnCategoria($dos);

    Livewire::actingAs($admin)->test(Categorias::class)
        ->assertSee('1 gasto')
        ->assertDontSee('1 gastos')
        ->assertSee('2 gastos');
});

it('RF-25: si el rol cambia con el formulario abierto, guardar una edición ya no se permite', function () {
    $admin = Usuario::factory()->admin()->create();
    $categoria = Categoria::factory()->create(['nombre' => 'Original']);

    $prueba = Livewire::actingAs($admin)->test(Categorias::class)
        ->call('abrir', $categoria->id)
        ->set('nombre', 'Colado');

    $this->actingAs(Usuario::factory()->create(['rol' => RolUsuario::Captura]));

    $prueba->call('guardar')->assertForbidden();

    expect($categoria->fresh()->nombre)->toBe('Original');
});

it('RF-25: si guardar falla después de confirmar, cambiar el grupo vuelve a pedir confirmación', function () {
    $admin = Usuario::factory()->admin()->create();
    $categoria = Categoria::factory()->delGrupo(GrupoCategoria::Obra)->create();

    Livewire::actingAs($admin)->test(Categorias::class)
        ->call('abrir', $categoria->id)
        ->set('grupo', 'nomina')
        ->call('guardar')
        ->set('nombre', '')
        ->call('confirmarCambioDeGrupo')
        ->assertHasErrors(['nombre' => 'required'])
        ->set('nombre', 'Corregida')
        ->set('grupo', 'logistica')
        ->call('guardar')
        ->assertSet('confirmandoGrupo', true)
        ->assertNotDispatched('aviso');

    expect($categoria->fresh()->grupo)->toBe(GrupoCategoria::Obra);
});

it('RF-25: el admin desactiva una categoría desde la casilla «Activa» del formulario', function () {
    $admin = Usuario::factory()->admin()->create();
    $categoria = Categoria::factory()->create();

    Livewire::actingAs($admin)->test(Categorias::class)
        ->call('abrir', $categoria->id)
        ->set('activa', false)
        ->call('guardar')
        ->assertHasNoErrors();

    expect($categoria->fresh()->activa)->toBeFalse();
});
