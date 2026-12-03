<?php

use App\Enums\EstatusProyecto;
use App\Enums\RolUsuario;
use App\Livewire\Catalogos\Proyectos;
use App\Models\Cliente;
use App\Models\Gasto;
use App\Models\Proyecto;
use App\Models\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;

uses(RefreshDatabase::class);

it('RF-21: un invitado que pide /proyectos va al inicio de sesión', function () {
    $this->get('/proyectos')->assertRedirect(route('login'));
});

it('RF-21: los tres roles ven la lista de proyectos', function (RolUsuario $rol) {
    Proyecto::factory()->create(['nombre' => 'Parque Solar Norte']);

    $this->actingAs(Usuario::factory()->create(['rol' => $rol]))->get('/proyectos')
        ->assertOk()
        ->assertSee('Parque Solar Norte');
})->with([RolUsuario::Admin, RolUsuario::Captura, RolUsuario::Consulta]);

it('RF-21: la lista muestra código, nombre, cliente, estatus, fechas, contratado y gastado', function () {
    $admin = Usuario::factory()->admin()->create();
    $cliente = Cliente::factory()->create(['nombre' => 'Iberdrola Bajío']);
    $proyecto = Proyecto::factory()->create([
        'cliente_id' => $cliente->id,
        'codigo' => 'IB-001',
        'nombre' => 'Subestación Celaya',
        'estatus' => EstatusProyecto::Suspendido,
        'fecha_inicio' => '2024-05-10',
        'fecha_fin' => '2024-12-31',
    ]);
    DB::table('contratos')->insert([
        ['proyecto_id' => $proyecto->id, 'tipo' => 'contrato', 'concepto' => 'Obra civil', 'importe' => '1000.00'],
        ['proyecto_id' => $proyecto->id, 'tipo' => 'contrato', 'concepto' => 'Equipo', 'importe' => '500.50'],
    ]);
    foreach (['100.00', '25.25'] as $importe) {
        $gasto = Gasto::factory()->create(['importe_con_iva' => $importe]);
        DB::table('gastos')->where('id', $gasto->id)->update(['proyecto_id' => $proyecto->id]);
    }

    Livewire::actingAs($admin)->test(Proyectos::class)
        ->assertSee('IB-001')
        ->assertSee('Subestación Celaya')
        ->assertSee('Iberdrola Bajío')
        ->assertSee('Suspendido')
        ->assertSee('10/05/2024')
        ->assertSee('31/12/2024')
        ->assertSee('$1,500.50')
        ->assertSee('$125.25');
});

it('RF-21: un proyecto sin contratos ni gastos muestra $0.00 en contratado y gastado', function () {
    Proyecto::factory()->create(['nombre' => 'Obra Vacía']);

    Livewire::actingAs(Usuario::factory()->admin()->create())->test(Proyectos::class)
        ->assertSee('Obra Vacía')
        ->assertSee('$0.00');
});

it('RF-01: la búsqueda filtra por nombre o código y el filtro de estatus por estatus', function () {
    $admin = Usuario::factory()->admin()->create();
    Proyecto::factory()->create(['nombre' => 'Solarig Uno', 'codigo' => 'SOL-1']);
    Proyecto::factory()->terminado()->create(['nombre' => 'Peren Dos', 'codigo' => 'PER-2']);

    Livewire::actingAs($admin)->test(Proyectos::class)
        ->set('buscar', 'Solarig')
        ->assertSee('Solarig Uno')
        ->assertDontSee('Peren Dos')
        ->set('buscar', 'PER-2')
        ->assertSee('Peren Dos')
        ->assertDontSee('Solarig Uno')
        ->set('buscar', '')
        ->set('filtros.estatus', 'terminado')
        ->assertSee('Peren Dos')
        ->assertDontSee('Solarig Uno');
});

it('RF-21: captura crea un proyecto, avisa «Guardado» y por defecto queda en proceso', function () {
    $captura = Usuario::factory()->create(['rol' => RolUsuario::Captura]);
    $cliente = Cliente::factory()->create();

    Livewire::actingAs($captura)->test(Proyectos::class)
        ->call('abrir')
        ->assertSet('estatus', 'en_proceso')
        ->set('clienteId', $cliente->id)
        ->set('nombre', '  Parque Eólico  ')
        ->set('ubicacion', 'Guanajuato')
        ->set('fechaInicio', '2024-05-10')
        ->set('fechaFin', '2024-12-31')
        ->set('notas', 'Primera etapa')
        ->call('guardar')
        ->assertHasNoErrors()
        ->assertDispatched('aviso', tipo: 'exito', mensaje: 'Guardado')
        ->assertDispatched('cerrar-modal', nombre: 'proyecto');

    $proyecto = Proyecto::firstWhere('nombre', 'Parque Eólico');

    expect($proyecto->cliente_id)->toBe($cliente->id)
        ->and($proyecto->ubicacion)->toBe('Guanajuato')
        ->and($proyecto->estatus)->toBe(EstatusProyecto::EnProceso)
        ->and($proyecto->fecha_inicio->toDateString())->toBe('2024-05-10')
        ->and($proyecto->fecha_fin->toDateString())->toBe('2024-12-31')
        ->and($proyecto->notas)->toBe('Primera etapa');
});

it('RF-21: los campos opcionales vacíos se guardan como nulos y dos códigos vacíos no chocan', function () {
    $admin = Usuario::factory()->admin()->create();
    $cliente = Cliente::factory()->create();

    foreach (['Sin Datos Uno', 'Sin Datos Dos'] as $nombre) {
        Livewire::actingAs($admin)->test(Proyectos::class)
            ->call('abrir')
            ->set('clienteId', $cliente->id)
            ->set('nombre', $nombre)
            ->set('codigo', ' ')
            ->set('ubicacion', '')
            ->set('notas', '')
            ->call('guardar')
            ->assertHasNoErrors();
    }

    $proyecto = Proyecto::firstWhere('nombre', 'Sin Datos Uno');

    expect(Proyecto::count())->toBe(2)
        ->and($proyecto->codigo)->toBeNull()
        ->and($proyecto->ubicacion)->toBeNull()
        ->and($proyecto->fecha_inicio)->toBeNull()
        ->and($proyecto->notas)->toBeNull();
});

it('RF-21: el cliente es obligatorio, debe estar activo y solo los activos se ofrecen', function () {
    $admin = Usuario::factory()->admin()->create();
    Cliente::factory()->create(['nombre' => 'Cliente Elegible']);
    $dormido = Cliente::factory()->inactivo()->create(['nombre' => 'Cliente Dormido']);

    Livewire::actingAs($admin)->test(Proyectos::class)
        ->call('abrir')
        ->assertSee('Cliente Elegible')
        ->assertDontSee('Cliente Dormido')
        ->set('nombre', 'Sin Cliente')
        ->call('guardar')
        ->assertHasErrors(['clienteId' => 'required'])
        ->set('clienteId', $dormido->id)
        ->call('guardar')
        ->assertHasErrors(['clienteId']);

    expect(Proyecto::count())->toBe(0);
});

it('RF-21: nombre obligatorio y los textos respetan su largo máximo', function (string $campo, int $largo) {
    $admin = Usuario::factory()->admin()->create();
    $cliente = Cliente::factory()->create();

    $prueba = Livewire::actingAs($admin)->test(Proyectos::class)
        ->call('abrir')
        ->set('clienteId', $cliente->id)
        ->set('nombre', 'Proyecto Válido')
        ->set($campo, str_repeat('a', $largo))
        ->call('guardar');

    $prueba->assertHasErrors([$campo => 'max']);
    expect(Proyecto::count())->toBe(0);

    $prueba->set($campo, str_repeat('a', $largo - 1))->call('guardar')->assertHasNoErrors();
    expect(Proyecto::count())->toBe(1);
})->with([
    'código 30' => ['codigo', 31],
    'nombre 160' => ['nombre', 161],
    'ubicación 160' => ['ubicacion', 161],
    'notas 255' => ['notas', 256],
]);

it('RF-21: el nombre es obligatorio', function () {
    $cliente = Cliente::factory()->create();

    Livewire::actingAs(Usuario::factory()->admin()->create())->test(Proyectos::class)
        ->call('abrir')
        ->set('clienteId', $cliente->id)
        ->set('nombre', '   ')
        ->call('guardar')
        ->assertHasErrors(['nombre' => 'required']);
});

it('RF-21: el código es único y el mensaje lo dice', function () {
    $admin = Usuario::factory()->admin()->create();
    $cliente = Cliente::factory()->create();
    Proyecto::factory()->create(['codigo' => 'DUP-1']);

    Livewire::actingAs($admin)->test(Proyectos::class)
        ->call('abrir')
        ->set('clienteId', $cliente->id)
        ->set('nombre', 'Otro Proyecto')
        ->set('codigo', 'DUP-1')
        ->call('guardar')
        ->assertHasErrors(['codigo' => 'unique'])
        ->assertSee('Ya existe un registro con ese código');

    expect(Proyecto::count())->toBe(1);
});

it('RF-21: la fecha de fin no puede ser menor que la de inicio pero sí igual', function () {
    $admin = Usuario::factory()->admin()->create();
    $cliente = Cliente::factory()->create();

    Livewire::actingAs($admin)->test(Proyectos::class)
        ->call('abrir')
        ->set('clienteId', $cliente->id)
        ->set('nombre', 'Fechas')
        ->set('fechaInicio', '2024-05-10')
        ->set('fechaFin', '2024-05-09')
        ->call('guardar')
        ->assertHasErrors(['fechaFin' => 'after_or_equal'])
        ->assertSee('La fecha de fin no puede ser menor que la de inicio')
        ->set('fechaFin', '2024-05-10')
        ->call('guardar')
        ->assertHasNoErrors();

    expect(Proyecto::where('nombre', 'Fechas')->exists())->toBeTrue();
});

it('RF-21: el estatus solo admite los tres valores del TDD', function () {
    $cliente = Cliente::factory()->create();

    Livewire::actingAs(Usuario::factory()->admin()->create())->test(Proyectos::class)
        ->call('abrir')
        ->set('clienteId', $cliente->id)
        ->set('nombre', 'Estatus')
        ->set('estatus', 'cancelado')
        ->call('guardar')
        ->assertHasErrors(['estatus']);
});

it('RF-21: editar carga el proyecto, conserva su propio código y guarda los cambios', function () {
    $admin = Usuario::factory()->admin()->create();
    $proyecto = Proyecto::factory()->create(['codigo' => 'ED-1', 'nombre' => 'Original', 'notas' => 'Vieja']);

    Livewire::actingAs($admin)->test(Proyectos::class)
        ->call('abrir', $proyecto->id)
        ->assertSet('proyectoId', $proyecto->id)
        ->assertSet('clienteId', $proyecto->cliente_id)
        ->assertSet('codigo', 'ED-1')
        ->assertSet('nombre', 'Original')
        ->assertSet('estatus', 'en_proceso')
        ->set('estatus', 'terminado')
        ->set('notas', 'Nueva')
        ->call('guardar')
        ->assertHasNoErrors()
        ->assertDispatched('aviso', tipo: 'exito', mensaje: 'Guardado');

    $proyecto->refresh();

    expect($proyecto->estatus)->toBe(EstatusProyecto::Terminado)
        ->and($proyecto->notas)->toBe('Nueva')
        ->and($proyecto->codigo)->toBe('ED-1');
});

it('RF-21: un proyecto cuyo cliente ya se desactivó se puede seguir editando', function () {
    $admin = Usuario::factory()->admin()->create();
    $proyecto = Proyecto::factory()->create();
    Cliente::whereKey($proyecto->cliente_id)->update(['activo' => false]);

    Livewire::actingAs($admin)->test(Proyectos::class)
        ->call('abrir', $proyecto->id)
        ->set('notas', 'Sigue vivo')
        ->call('guardar')
        ->assertHasNoErrors();

    expect($proyecto->fresh()->notas)->toBe('Sigue vivo');
});

it('DEC-12: si otra persona modificó el proyecto, avisa y no guarda', function () {
    $admin = Usuario::factory()->admin()->create();
    $proyecto = Proyecto::factory()->create(['notas' => 'Original']);

    $prueba = Livewire::actingAs($admin)->test(Proyectos::class)
        ->call('abrir', $proyecto->id)
        ->set('notas', 'Mía');

    Proyecto::whereKey($proyecto->id)->update(['updated_at' => now()->addMinute()]);

    $prueba->call('guardar')
        ->assertSet('errorRegla', 'Otra persona modificó este registro mientras lo editabas. Recarga para ver los cambios')
        ->assertNotDispatched('aviso');

    expect($proyecto->fresh()->notas)->toBe('Original');
});

it('RF-21: consulta no puede abrir el formulario ni guardar', function () {
    $consulta = Usuario::factory()->consulta()->create();
    $proyecto = Proyecto::factory()->create(['nombre' => 'Intacto']);

    Livewire::actingAs($consulta)->test(Proyectos::class)->call('abrir')->assertForbidden();
    Livewire::actingAs($consulta)->test(Proyectos::class)->call('abrir', $proyecto->id)->assertForbidden();
    Livewire::actingAs($consulta)->test(Proyectos::class)->set('nombre', 'Colado')->call('guardar')->assertForbidden();

    expect(Proyecto::where('nombre', 'Colado')->exists())->toBeFalse();
});

it('RF-21: «Nuevo proyecto» y «Editar» solo aparecen a quien puede usarlos y nadie ve baja', function () {
    Proyecto::factory()->create(['nombre' => 'Visible']);

    Livewire::actingAs(Usuario::factory()->consulta()->create())->test(Proyectos::class)
        ->assertSee('Visible')
        ->assertDontSee('Nuevo proyecto')
        ->assertDontSee('Editar');

    foreach ([Usuario::factory()->create(['rol' => RolUsuario::Captura]), Usuario::factory()->admin()->create()] as $usuario) {
        Livewire::actingAs($usuario)->test(Proyectos::class)
            ->assertSee('Nuevo proyecto')
            ->assertSee('Editar')
            ->assertDontSee('Desactivar')
            ->assertDontSee('Eliminar');
    }
});

it('RN-21: crear y editar dejan su fila en la bitácora', function () {
    $admin = Usuario::factory()->admin()->create();
    $cliente = Cliente::factory()->create();

    $prueba = Livewire::actingAs($admin)->test(Proyectos::class)
        ->call('abrir')
        ->set('clienteId', $cliente->id)
        ->set('nombre', 'Auditado')
        ->call('guardar');

    $id = Proyecto::firstWhere('nombre', 'Auditado')->id;

    expect(DB::table('bitacora')->where('tabla', 'proyectos')->where('registro_id', $id)->where('accion', 'crear')->exists())->toBeTrue();

    $prueba->call('abrir', $id)->set('notas', 'Cambio')->call('guardar');

    expect(DB::table('bitacora')->where('tabla', 'proyectos')->where('registro_id', $id)->where('accion', 'editar')->exists())->toBeTrue();
});

it('RF-04: «Guardar y capturar otro» guarda, vacía el formulario y conserva la búsqueda', function () {
    $admin = Usuario::factory()->admin()->create();
    $cliente = Cliente::factory()->create();

    Livewire::actingAs($admin)->test(Proyectos::class)
        ->set('buscar', 'x')
        ->call('abrir')
        ->set('clienteId', $cliente->id)
        ->set('nombre', 'Primero')
        ->set('estatus', 'suspendido')
        ->call('guardarYCapturarOtro')
        ->assertHasNoErrors()
        ->assertSet('nombre', '')
        ->assertSet('clienteId', null)
        ->assertSet('estatus', 'en_proceso')
        ->assertSet('buscar', 'x')
        ->assertNotDispatched('cerrar-modal');

    expect(Proyecto::where('nombre', 'Primero')->exists())->toBeTrue();
});

it('RF-02: abrir «Nuevo» después de editar deja el formulario limpio', function () {
    $admin = Usuario::factory()->admin()->create();
    $proyecto = Proyecto::factory()->terminado()->create(['nombre' => 'Editado', 'codigo' => 'ED-9']);

    Livewire::actingAs($admin)->test(Proyectos::class)
        ->call('abrir', $proyecto->id)
        ->call('abrir')
        ->assertSet('proyectoId', null)
        ->assertSet('clienteId', null)
        ->assertSet('nombre', '')
        ->assertSet('codigo', null)
        ->assertSet('estatus', 'en_proceso');
});
