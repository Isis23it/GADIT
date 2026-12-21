<?php

use App\Enums\AccionBitacora;
use App\Enums\EstatusRevision;
use App\Enums\GrupoCategoria;
use App\Enums\RolUsuario;
use App\Livewire\Gastos\ListaGastos;
use App\Models\Adjunto;
use App\Models\Bitacora;
use App\Models\Categoria;
use App\Models\Cuenta;
use App\Models\Gasto;
use App\Models\Proyecto;
use App\Models\Usuario;
use Illuminate\Support\Facades\DB;
use Livewire\Features\SupportLockedProperties\CannotUpdateLockedPropertyException;
use Livewire\Livewire;

it('RF-31: un invitado que pide /gastos va al inicio de sesión', function () {
    $this->get('/gastos')->assertRedirect(route('login'));
});

it('RF-31: los tres roles ven la lista de gastos', function (RolUsuario $rol) {
    Gasto::factory()->create(['concepto' => 'Cemento gris']);

    $this->actingAs(Usuario::factory()->create(['rol' => $rol]))->get('/gastos')
        ->assertOk()
        ->assertSee('Cemento gris');
})->with([RolUsuario::Admin, RolUsuario::Captura, RolUsuario::Consulta]);

it('RF-31: la lista muestra fecha, semana, concepto, importe, categoría, cuenta, proyecto y revisión', function () {
    $categoria = Categoria::factory()->delGrupo(GrupoCategoria::Obra)->create(['nombre' => 'Materiales']);
    $cuenta = Cuenta::factory()->create(['nombre' => 'BBVA Obra']);
    $proyecto = Proyecto::factory()->create(['nombre' => 'Subestación Celaya']);
    Gasto::factory()->deProyecto($proyecto)->conEstatus(EstatusRevision::FaltaComprobante)->create([
        'fecha' => '2025-01-06',
        'concepto' => 'Varilla del 3/8',
        'importe_con_iva' => '1234.50',
        'categoria_id' => $categoria->id,
        'cuenta_id' => $cuenta->id,
    ]);

    Livewire::actingAs(Usuario::factory()->admin()->create())->test(ListaGastos::class)
        ->assertSee('06/01/2025')
        ->assertSee('Sem 02 / 2025')
        ->assertSee('Varilla del 3/8')
        ->assertSee('$1,234.50')
        ->assertSee('Materiales')
        ->assertSee('BBVA Obra')
        ->assertSee('Subestación Celaya')
        ->assertSee('Falta comprobante');
});

it('RF-31: el orden por defecto es fecha descendente y luego id descendente', function () {
    Gasto::factory()->create(['fecha' => '2025-01-01', 'concepto' => 'Uno viejo']);
    Gasto::factory()->create(['fecha' => '2025-03-01', 'concepto' => 'Dos reciente']);
    Gasto::factory()->create(['fecha' => '2025-03-01', 'concepto' => 'Tres reciente']);

    Livewire::actingAs(Usuario::factory()->admin()->create())->test(ListaGastos::class)
        ->assertSeeInOrder(['Tres reciente', 'Dos reciente', 'Uno viejo']);
});

it('RF-31: el pie cuenta las partidas y suma el total de lo filtrado', function () {
    Gasto::factory()->conImporte('100.00')->create(['concepto' => 'Pieza A']);
    Gasto::factory()->conImporte('250.50')->create(['concepto' => 'Pieza B']);

    Livewire::actingAs(Usuario::factory()->admin()->create())->test(ListaGastos::class)
        ->assertSee('2 registros')
        ->assertSee('Suma: $350.50')
        ->set('filtros.minimo', '200')
        ->assertSee('1 registro')
        ->assertSee('Suma: $250.50');
});

it('RF-31: el total no pierde centavos con importes grandes', function () {
    Gasto::factory()->conImporte('12345678.90')->create();
    Gasto::factory()->conImporte('0.10')->create();

    Livewire::actingAs(Usuario::factory()->admin()->create())->test(ListaGastos::class)
        ->assertSee('Suma: $12,345,679.00');
});

it('RF-06: el cliente no puede escribir qué gasto se va a borrar', function () {
    $gasto = Gasto::factory()->create();

    expect(fn () => Livewire::actingAs(Usuario::factory()->admin()->create())->test(ListaGastos::class)
        ->set('porBorrar', $gasto->id))
        ->toThrow(CannotUpdateLockedPropertyException::class);
});

it('RF-31: un gasto borrado no aparece', function () {
    $gasto = Gasto::factory()->create(['concepto' => 'Ya no va']);
    $gasto->delete();

    Livewire::actingAs(Usuario::factory()->admin()->create())->test(ListaGastos::class)
        ->assertDontSee('Ya no va');
});

it('RF-31: la búsqueda filtra por concepto u observaciones y toma los comodines como texto', function () {
    Gasto::factory()->create(['concepto' => 'Pintura vinílica']);
    Gasto::factory()->create(['concepto' => 'Otro', 'observaciones' => 'incluye pintura']);
    Gasto::factory()->create(['concepto' => 'Grava']);

    Livewire::actingAs(Usuario::factory()->admin()->create())->test(ListaGastos::class)
        ->set('buscar', 'pintura')
        ->assertSee('Pintura vinílica')
        ->assertSee('Otro')
        ->assertDontSee('Grava')
        ->set('buscar', '%')
        ->assertDontSee('Pintura vinílica');
});

it('RF-31: filtra por rango de fechas', function () {
    Gasto::factory()->create(['fecha' => '2025-01-10', 'concepto' => 'Enero']);
    Gasto::factory()->create(['fecha' => '2025-02-10', 'concepto' => 'Febrero']);
    Gasto::factory()->create(['fecha' => '2025-03-10', 'concepto' => 'Marzo']);

    Livewire::actingAs(Usuario::factory()->admin()->create())->test(ListaGastos::class)
        ->set('filtros.desde', '2025-02-01')
        ->set('filtros.hasta', '2025-02-28')
        ->assertSee('Febrero')
        ->assertDontSee('Enero')
        ->assertDontSee('Marzo');
});

it('RF-31: el atajo «Hoy» deja solo los gastos de hoy y una fecha mal escrita se ignora', function () {
    Gasto::factory()->create(['fecha' => now('America/Mexico_City')->toDateString(), 'concepto' => 'De hoy']);
    Gasto::factory()->create(['fecha' => '2024-01-02', 'concepto' => 'De antes']);

    Livewire::actingAs(Usuario::factory()->admin()->create())->test(ListaGastos::class)
        ->set('filtros.atajo', 'hoy')
        ->assertSee('De hoy')
        ->assertDontSee('De antes')
        ->set('filtros.atajo', '')
        ->set('filtros.desde', 'no-es-fecha')
        ->assertSee('De antes');
});

it('RF-31: filtra por categoría, grupo, cuenta y proyecto, con la opción «Sin proyecto»', function () {
    $obra = Categoria::factory()->delGrupo(GrupoCategoria::Obra)->create();
    $nomina = Categoria::factory()->delGrupo(GrupoCategoria::Nomina)->create();
    $cuenta = Cuenta::factory()->create();
    $proyecto = Proyecto::factory()->create();
    Gasto::factory()->deProyecto($proyecto)->create(['concepto' => 'De obra', 'categoria_id' => $obra->id, 'cuenta_id' => $cuenta->id]);
    Gasto::factory()->create(['concepto' => 'De nómina', 'categoria_id' => $nomina->id]);

    $lista = Livewire::actingAs(Usuario::factory()->admin()->create())->test(ListaGastos::class);

    $lista->set('filtros.categoria', (string) $obra->id)->assertSee('De obra')->assertDontSee('De nómina')
        ->set('filtros.categoria', '')
        ->set('filtros.grupo', 'nomina')->assertSee('De nómina')->assertDontSee('De obra')
        ->set('filtros.grupo', '')
        ->set('filtros.cuenta', (string) $cuenta->id)->assertSee('De obra')->assertDontSee('De nómina')
        ->set('filtros.cuenta', '')
        ->set('filtros.proyecto', 'sin')->assertSee('De nómina')->assertDontSee('De obra')
        ->set('filtros.proyecto', (string) $proyecto->id)->assertSee('De obra')->assertDontSee('De nómina');
});

it('RF-31: filtra por estatus de revisión y por importe mínimo y máximo', function () {
    Gasto::factory()->conEstatus(EstatusRevision::Revisado)->conImporte('50.00')->create(['concepto' => 'Barato revisado']);
    Gasto::factory()->conImporte('500.00')->create(['concepto' => 'Caro pendiente']);

    $lista = Livewire::actingAs(Usuario::factory()->admin()->create())->test(ListaGastos::class);

    $lista->set('filtros.estatus', 'revisado')->assertSee('Barato revisado')->assertDontSee('Caro pendiente')
        ->set('filtros.estatus', '')
        ->set('filtros.minimo', '100')->assertSee('Caro pendiente')->assertDontSee('Barato revisado')
        ->set('filtros.minimo', '')
        ->set('filtros.maximo', '100')->assertSee('Barato revisado')->assertDontSee('Caro pendiente');
});

it('RF-31: filtra por adjunto, CFDI y origen', function () {
    $conCfdi = Gasto::factory()->create(['concepto' => 'Con factura']);
    DB::table('gastos')->where('id', $conCfdi->id)->update(['cfdi_uuid' => '8f1c2d3e-4a5b-6c7d-8e9f-0a1b2c3d4e5f']);
    $importado = Gasto::factory()->create(['concepto' => 'Del Excel']);
    DB::table('gastos')->where('id', $importado->id)->update(['origen' => 'GADIT', 'numero_origen' => 7]);
    Gasto::factory()->create(['concepto' => 'Normal']);

    $lista = Livewire::actingAs(Usuario::factory()->admin()->create())->test(ListaGastos::class);

    $lista->set('filtros.cfdi', 'con')->assertSee('Con factura')->assertDontSee('Normal')
        ->set('filtros.cfdi', '')
        ->set('filtros.origen', 'importado')->assertSee('Del Excel')->assertDontSee('Normal')
        ->set('filtros.origen', 'capturado')->assertSee('Normal')->assertDontSee('Del Excel')
        ->set('filtros.origen', '')
        ->set('filtros.adjunto', 'sin')->assertSee('Normal');
});

it('RF-31: filtra por semana ISO', function () {
    Gasto::factory()->create(['fecha' => '2025-01-06', 'concepto' => 'En semana 02']);
    Gasto::factory()->create(['fecha' => '2025-03-10', 'concepto' => 'En semana 11']);

    Livewire::actingAs(Usuario::factory()->admin()->create())->test(ListaGastos::class)
        ->set('filtros.semana', '202502')
        ->assertSee('En semana 02')
        ->assertDontSee('En semana 11');
});

it('RF-31: el filtro de adjunto distingue los gastos con archivo de los que no tienen', function () {
    $con = Gasto::factory()->create(['concepto' => 'Con archivo']);
    Adjunto::factory()->create(['entidad_id' => $con->id]);
    Gasto::factory()->create(['concepto' => 'Sin archivo']);

    Livewire::actingAs(Usuario::factory()->admin()->create())->test(ListaGastos::class)
        ->set('filtros.adjunto', 'con')->assertSee('Con archivo')->assertDontSee('Sin archivo')
        ->set('filtros.adjunto', 'sin')->assertSee('Sin archivo')->assertDontSee('Con archivo');
});

it('RF-31: un valor ajeno en un filtro se ignora y no rompe la consulta', function () {
    Gasto::factory()->create(['concepto' => 'Sigue aquí']);

    Livewire::actingAs(Usuario::factory()->admin()->create())->test(ListaGastos::class)
        ->set('filtros.categoria', '999999')
        ->set('filtros.grupo', 'inventado')
        ->set('filtros.estatus', 'inventado')
        ->set('filtros.minimo', 'abc')
        ->set('filtros.semana', "1' OR 1=1")
        ->assertSee('Sigue aquí');
});

it('RF-31: un filtro muestra su ficha y se quita con la ✕', function () {
    Gasto::factory()->create();

    Livewire::actingAs(Usuario::factory()->admin()->create())->test(ListaGastos::class)
        ->set('filtros.estatus', 'revisado')
        ->assertSee('Revisión: Revisado')
        ->call('quitarFiltro', 'estatus')
        ->assertDontSee('Revisión: Revisado');
});

it('RF-84: sin gastos dice «Aún no hay gastos» y con filtros «No hay registros con estos filtros»', function () {
    Livewire::actingAs(Usuario::factory()->admin()->create())->test(ListaGastos::class)
        ->assertSee('Aún no hay gastos')
        ->assertSeeText('0 registros · Suma: $0.00')
        ->set('filtros.estatus', 'revisado')
        ->assertSee('No hay registros con estos filtros')
        ->assertSeeText('Suma: $0.00');
});

it('RF-31: «Nuevo gasto» y «Editar» siguen la política; consulta solo lee', function () {
    $gasto = Gasto::factory()->create();

    $this->actingAs(Usuario::factory()->create())->get('/gastos')
        ->assertSee(route('gastos.crear'), false)
        ->assertSee(route('gastos.editar', $gasto), false)
        ->assertDontSee('Eliminar');

    $this->actingAs(Usuario::factory()->consulta()->create())->get('/gastos')
        ->assertDontSee(route('gastos.crear'), false)
        ->assertDontSee(route('gastos.editar', $gasto), false);
});

it('RN-12: captura no ve «Editar» en un gasto revisado; el admin sí', function () {
    $gasto = Gasto::factory()->conEstatus(EstatusRevision::Revisado)->create();

    $this->actingAs(Usuario::factory()->create())->get('/gastos')
        ->assertDontSee(route('gastos.editar', $gasto), false);

    $this->actingAs(Usuario::factory()->admin()->create())->get('/gastos')
        ->assertSee(route('gastos.editar', $gasto), false);
});

it('RF-06: el admin elimina un gasto con motivo, queda en bitácora y «Deshacer» lo restaura', function () {
    $admin = Usuario::factory()->admin()->create();
    $gasto = Gasto::factory()->create(['concepto' => 'Por borrar']);

    $lista = Livewire::actingAs($admin)->test(ListaGastos::class)
        ->call('confirmarBorrado', $gasto->id)
        ->set('motivo', 'Captura duplicada')
        ->call('borrarConfirmado')
        ->assertDispatched('aviso', tipo: 'exito', mensaje: 'Eliminado', enlace: 'Deshacer', evento: 'deshacer-borrado', datos: ['id' => $gasto->id])
        ->assertDontSee('Por borrar');

    expect(Gasto::find($gasto->id))->toBeNull()
        ->and(Bitacora::where('tabla', 'gastos')->where('registro_id', $gasto->id)->where('accion', AccionBitacora::Eliminar)->exists())->toBeTrue();

    $lista->call('deshacer', $gasto->id)->assertSee('Por borrar');

    expect(Gasto::find($gasto->id))->not->toBeNull();
});

it('RN-20: captura no puede eliminar gastos', function () {
    $gasto = Gasto::factory()->create();

    Livewire::actingAs(Usuario::factory()->create())->test(ListaGastos::class)
        ->call('confirmarBorrado', $gasto->id)
        ->assertForbidden();

    expect(Gasto::find($gasto->id))->not->toBeNull();
});

it('RN-13: un gasto de obra sin proyecto aparece en la cola de RF-33 (filtro «sin proyecto»)', function () {
    $obra = Categoria::factory()->delGrupo(GrupoCategoria::Obra)->create();
    Gasto::factory()->create(['concepto' => 'Varilla sin obra', 'categoria_id' => $obra->id]);

    Livewire::actingAs(Usuario::factory()->admin()->create())->test(ListaGastos::class)
        ->set('filtros.proyecto', 'sin')
        ->assertSee('Varilla sin obra');
});

it('RF-81: la lista trae tabla para escritorio y tarjetas para móvil', function () {
    Gasto::factory()->create();

    Livewire::actingAs(Usuario::factory()->admin()->create())->test(ListaGastos::class)
        ->assertSeeHtml('hidden overflow-x-auto')
        ->assertSeeHtml('aria-label="Gastos"');
});
