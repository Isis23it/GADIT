<?php

use App\Actions\Gastos\AccionMasivaGastos;
use App\Enums\AccionBitacora;
use App\Enums\EstatusRevision;
use App\Enums\GrupoCategoria;
use App\Exceptions\ReglaDeNegocioException;
use App\Models\Bitacora;
use App\Models\Categoria;
use App\Models\Gasto;
use App\Models\Persona;
use App\Models\Proyecto;
use App\Models\Usuario;
use Illuminate\Auth\Access\AuthorizationException;

it('RF-32: asignar proyecto cambia todos los gastos elegidos y deja una fila de bitácora por gasto', function () {
    $admin = Usuario::factory()->admin()->create();
    $this->actingAs($admin);
    $proyecto = Proyecto::factory()->create();
    $gastos = Gasto::factory()->count(3)->create();

    $resultado = (new AccionMasivaGastos)->handle($admin, 'asignar_proyecto', idsDe($gastos), ['proyecto_id' => $proyecto->id]);

    expect($resultado)->toBe(['afectados' => 3, 'omitidos' => 0])
        ->and(Gasto::where('proyecto_id', $proyecto->id)->count())->toBe(3)
        ->and(Bitacora::where('tabla', 'gastos')->where('accion', AccionBitacora::Editar)->whereIn('registro_id', idsDe($gastos))->count())->toBe(3);
});

it('RN-12: captura se salta los gastos revisados al asignar proyecto y se cuentan como omitidos', function () {
    $captura = Usuario::factory()->create();
    $this->actingAs($captura);
    $proyecto = Proyecto::factory()->create();
    $libre = Gasto::factory()->create();
    $revisado = Gasto::factory()->conEstatus(EstatusRevision::Revisado)->create();

    $resultado = (new AccionMasivaGastos)->handle($captura, 'asignar_proyecto', [$libre->id, $revisado->id], ['proyecto_id' => $proyecto->id]);

    expect($resultado)->toBe(['afectados' => 1, 'omitidos' => 1])
        ->and($libre->fresh()->proyecto_id)->toBe($proyecto->id)
        ->and($revisado->fresh()->proyecto_id)->toBeNull();
});

it('RN-12: el admin sí cambia gastos revisados', function () {
    $admin = Usuario::factory()->admin()->create();
    $this->actingAs($admin);
    $proyecto = Proyecto::factory()->create();
    $revisado = Gasto::factory()->conEstatus(EstatusRevision::Revisado)->create();

    expect((new AccionMasivaGastos)->handle($admin, 'asignar_proyecto', [$revisado->id], ['proyecto_id' => $proyecto->id])['afectados'])->toBe(1);
});

it('RN-12: captura no cambia a «falta comprobante» un gasto ya revisado: se omite sin error', function () {
    $captura = Usuario::factory()->create();
    $this->actingAs($captura);
    $revisado = Gasto::factory()->conEstatus(EstatusRevision::Revisado)->create();

    $resultado = (new AccionMasivaGastos)->handle($captura, 'falta_comprobante', [$revisado->id]);

    expect($resultado)->toBe(['afectados' => 0, 'omitidos' => 1])
        ->and($revisado->fresh()->estatus_revision)->toBe(EstatusRevision::Revisado);
});

it('PEN-08: asignar proyecto acepta uno terminado o suspendido', function () {
    $admin = Usuario::factory()->admin()->create();
    $this->actingAs($admin);
    $terminado = Proyecto::factory()->terminado()->create();
    $suspendido = Proyecto::factory()->suspendido()->create();
    $gastos = Gasto::factory()->count(2)->create();

    (new AccionMasivaGastos)->handle($admin, 'asignar_proyecto', [$gastos[0]->id], ['proyecto_id' => $terminado->id]);
    (new AccionMasivaGastos)->handle($admin, 'asignar_proyecto', [$gastos[1]->id], ['proyecto_id' => $suspendido->id]);

    expect($gastos[0]->fresh()->proyecto_id)->toBe($terminado->id)
        ->and($gastos[1]->fresh()->proyecto_id)->toBe($suspendido->id);
});

it('RF-32: asignar proyecto exige que el proyecto exista y no toca nada si no', function () {
    $admin = Usuario::factory()->admin()->create();
    $gasto = Gasto::factory()->create();

    expect(fn () => (new AccionMasivaGastos)->handle($admin, 'asignar_proyecto', [$gasto->id], ['proyecto_id' => 999999]))
        ->toThrow(ReglaDeNegocioException::class, 'proyecto');

    expect($gasto->fresh()->proyecto_id)->toBeNull();
});

it('RF-32: cambiar categoría exige una categoría activa', function () {
    $admin = Usuario::factory()->admin()->create();
    $gasto = Gasto::factory()->create();
    $inactiva = Categoria::factory()->inactiva()->create();

    expect(fn () => (new AccionMasivaGastos)->handle($admin, 'cambiar_categoria', [$gasto->id], ['categoria_id' => $inactiva->id]))
        ->toThrow(ReglaDeNegocioException::class, 'activa');
});

it('RF-32: cambiar categoría cambia todos los gastos elegidos', function () {
    $admin = Usuario::factory()->admin()->create();
    $this->actingAs($admin);
    $categoria = Categoria::factory()->create();
    $gastos = Gasto::factory()->count(2)->create();

    (new AccionMasivaGastos)->handle($admin, 'cambiar_categoria', idsDe($gastos), ['categoria_id' => $categoria->id]);

    expect(Gasto::where('categoria_id', $categoria->id)->count())->toBe(2);
});

it('RN-10: una categoría de comisiones sin beneficiario en algún gasto no cambia ninguno', function () {
    $admin = Usuario::factory()->admin()->create();
    $this->actingAs($admin);
    $comision = Categoria::factory()->delGrupo(GrupoCategoria::Comisiones)->create();
    $conBeneficiario = Gasto::factory()->paraBeneficiario(Persona::factory()->create())->create();
    $sinBeneficiario = Gasto::factory()->create();
    $categoriaOriginal = $conBeneficiario->categoria_id;

    expect(fn () => (new AccionMasivaGastos)->handle($admin, 'cambiar_categoria', [$conBeneficiario->id, $sinBeneficiario->id], ['categoria_id' => $comision->id]))
        ->toThrow(ReglaDeNegocioException::class, 'beneficiario');

    expect($conBeneficiario->fresh()->categoria_id)->toBe($categoriaOriginal);
});

it('RN-12: captura marca «falta comprobante» y el admin marca revisado', function () {
    $captura = Usuario::factory()->create();
    $admin = Usuario::factory()->admin()->create();
    $gasto = Gasto::factory()->create();

    // el usuario autenticado es quien actúa: la bitácora lo firma
    $this->actingAs($captura);
    (new AccionMasivaGastos)->handle($captura, 'falta_comprobante', [$gasto->id]);
    expect($gasto->fresh()->estatus_revision)->toBe(EstatusRevision::FaltaComprobante)
        ->and(Bitacora::where('tabla', 'gastos')->where('registro_id', $gasto->id)->where('accion', AccionBitacora::Editar)->latest('id')->value('usuario_id'))
        ->toEqual($captura->id);

    $this->actingAs($admin);
    (new AccionMasivaGastos)->handle($admin, 'revisado', [$gasto->id]);
    expect($gasto->fresh()->estatus_revision)->toBe(EstatusRevision::Revisado);
});

it('RN-12: captura no puede marcar revisado ni eliminar; consulta no puede nada', function (string $accion) {
    $gasto = Gasto::factory()->create();

    expect(fn () => (new AccionMasivaGastos)->handle(Usuario::factory()->create(), $accion, [$gasto->id]))
        ->toThrow(AuthorizationException::class);
    expect(fn () => (new AccionMasivaGastos)->handle(Usuario::factory()->consulta()->create(), $accion, [$gasto->id]))
        ->toThrow(AuthorizationException::class);

    expect($gasto->fresh()->estatus_revision)->toBe(EstatusRevision::SinRevisar)
        ->and(Gasto::find($gasto->id))->not->toBeNull();
})->with(['revisado', 'eliminar']);

it('RN-20: el admin elimina en lote con motivo y queda una fila Eliminar por gasto', function () {
    $admin = Usuario::factory()->admin()->create();
    $this->actingAs($admin);
    $gastos = Gasto::factory()->count(2)->create();

    $resultado = (new AccionMasivaGastos)->handle($admin, 'eliminar', idsDe($gastos), ['motivo' => 'Limpieza del historial']);

    expect($resultado['afectados'])->toBe(2)
        ->and(Gasto::whereIn('id', idsDe($gastos))->count())->toBe(0)
        ->and(Bitacora::where('tabla', 'gastos')->where('accion', AccionBitacora::Eliminar)->whereIn('registro_id', idsDe($gastos))->count())->toBe(2)
        ->and(Bitacora::where('tabla', 'gastos')->where('accion', AccionBitacora::Eliminar)->first()->despues)->toBe(['motivo' => 'Limpieza del historial']);
});

it('RF-32: sin gastos elegidos o con más de 500 se rechaza', function () {
    $admin = Usuario::factory()->admin()->create();

    expect(fn () => (new AccionMasivaGastos)->handle($admin, 'revisado', []))
        ->toThrow(ReglaDeNegocioException::class, 'al menos un gasto');
    expect(fn () => (new AccionMasivaGastos)->handle($admin, 'revisado', range(1, 501)))
        ->toThrow(ReglaDeNegocioException::class, '500');
});

it('RF-32: una acción desconocida se rechaza y los ids repetidos o inexistentes cuentan como omitidos', function () {
    $admin = Usuario::factory()->admin()->create();
    $this->actingAs($admin);
    $gasto = Gasto::factory()->create();

    expect(fn () => (new AccionMasivaGastos)->handle($admin, 'inventada', [$gasto->id]))
        ->toThrow(ReglaDeNegocioException::class, 'no existe');

    $resultado = (new AccionMasivaGastos)->handle($admin, 'revisado', [$gasto->id, $gasto->id, 999999]);

    expect($resultado)->toBe(['afectados' => 1, 'omitidos' => 1]);
});

it('RF-32: todo va en una transacción: si falla a la mitad no queda nada cambiado', function () {
    $admin = Usuario::factory()->admin()->create();
    $this->actingAs($admin);
    $comision = Categoria::factory()->delGrupo(GrupoCategoria::Comisiones)->create();
    $primero = Gasto::factory()->paraBeneficiario(Persona::factory()->create())->create();
    $segundo = Gasto::factory()->create();

    try {
        (new AccionMasivaGastos)->handle($admin, 'cambiar_categoria', [$primero->id, $segundo->id], ['categoria_id' => $comision->id]);
    } catch (ReglaDeNegocioException) {
    }

    expect(Gasto::where('categoria_id', $comision->id)->count())->toBe(0)
        ->and(Bitacora::where('tabla', 'gastos')->where('accion', AccionBitacora::Editar)->count())->toBe(0);
});

it('RF-32: un gasto borrado entre la selección y la acción se omite sin error y no cambia nada', function () {
    $admin = Usuario::factory()->admin()->create();
    $this->actingAs($admin);
    $vivo = Gasto::factory()->create();
    $borrado = Gasto::factory()->create();
    $borrado->delete();

    $resultado = (new AccionMasivaGastos)->handle($admin, 'revisado', [$vivo->id, $borrado->id]);

    expect($resultado)->toBe(['afectados' => 1, 'omitidos' => 1])
        ->and(Gasto::withTrashed()->find($borrado->id)->estatus_revision)->not->toBe(EstatusRevision::Revisado)
        ->and(Bitacora::where('tabla', 'gastos')->where('registro_id', $borrado->id)->where('accion', AccionBitacora::Editar)->count())->toBe(0);
});
