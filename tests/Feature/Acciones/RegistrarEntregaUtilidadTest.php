<?php

use App\Actions\Reparto\RegistrarEntrega;
use App\Enums\GrupoCategoria;
use App\Exceptions\ReglaDeNegocioException;
use App\Models\Categoria;
use App\Models\Cuenta;
use App\Models\EsquemaReparto;
use App\Models\Persona;
use App\Models\Usuario;

function entregaBase(): array
{
    return [
        'fecha' => now('America/Mexico_City')->toDateString(),
        'concepto' => 'Entrega de utilidad',
        'importe_con_iva' => '10000.00',
        'cuenta_id' => Cuenta::factory()->create()->id,
    ];
}

function esquemaVigenteConSocio(?Persona $persona = null): array
{
    $persona ??= Persona::factory()->create();
    $esquema = EsquemaReparto::factory()->create(['vigente' => true, 'proyecto_id' => null]);
    $esquema->socios()->attach($persona->id, ['porcentaje' => '100.00']);

    return [$esquema, $persona];
}

// ── Happy path ────────────────────────────────────────────────────────────────

it('RegistrarEntrega crea el gasto con beneficiario y sin proyecto', function () {
    $usuario = Usuario::factory()->create();
    Categoria::factory()->delGrupo(GrupoCategoria::RepartoUtilidad)->create();
    [, $persona] = esquemaVigenteConSocio();

    $gasto = (new RegistrarEntrega)->handle($usuario, [
        ...entregaBase(),
        'persona_id' => $persona->id,
    ]);

    expect($gasto->beneficiario_id)->toBe($persona->id)
        ->and($gasto->proyecto_id)->toBeNull();
});

it('RegistrarEntrega usa la categoría de reparto_utilidad', function () {
    $usuario = Usuario::factory()->create();
    $cat = Categoria::factory()->delGrupo(GrupoCategoria::RepartoUtilidad)->create();
    [, $persona] = esquemaVigenteConSocio();

    $gasto = (new RegistrarEntrega)->handle($usuario, [
        ...entregaBase(),
        'persona_id' => $persona->id,
    ]);

    expect($gasto->categoria_id)->toBe($cat->id);
});

it('RN-21: RegistrarEntrega deja entrada en bitácora', function () {
    $usuario = Usuario::factory()->create();
    Categoria::factory()->delGrupo(GrupoCategoria::RepartoUtilidad)->create();
    [, $persona] = esquemaVigenteConSocio();

    $gasto = (new RegistrarEntrega)->handle($usuario, [
        ...entregaBase(),
        'persona_id' => $persona->id,
    ]);

    expect(\App\Models\Bitacora::where('tabla', 'gastos')
        ->where('registro_id', $gasto->id)
        ->where('accion', 'crear')
        ->exists()
    )->toBeTrue();
});

// ── Validaciones RN-19 ────────────────────────────────────────────────────────

it('RN-19: lanza excepción si no hay esquema general vigente', function () {
    $usuario = Usuario::factory()->create();
    Categoria::factory()->delGrupo(GrupoCategoria::RepartoUtilidad)->create();
    $persona = Persona::factory()->create();

    expect(fn () => (new RegistrarEntrega)->handle($usuario, [
        ...entregaBase(),
        'persona_id' => $persona->id,
    ]))->toThrow(ReglaDeNegocioException::class, 'vigente');
});

it('RN-19: lanza excepción si la persona no es socio del esquema vigente', function () {
    $usuario = Usuario::factory()->create();
    Categoria::factory()->delGrupo(GrupoCategoria::RepartoUtilidad)->create();
    esquemaVigenteConSocio(); // crea esquema con otro socio
    $foranea = Persona::factory()->create();

    expect(fn () => (new RegistrarEntrega)->handle($usuario, [
        ...entregaBase(),
        'persona_id' => $foranea->id,
    ]))->toThrow(ReglaDeNegocioException::class, 'socio');
});

it('lanza excepción si no hay categoría activa de reparto_utilidad', function () {
    $usuario = Usuario::factory()->create();
    [, $persona] = esquemaVigenteConSocio();

    expect(fn () => (new RegistrarEntrega)->handle($usuario, [
        ...entregaBase(),
        'persona_id' => $persona->id,
    ]))->toThrow(ReglaDeNegocioException::class, 'categoría');
});

it('rechaza importe cero (delegado a CrearGasto)', function () {
    $usuario = Usuario::factory()->create();
    Categoria::factory()->delGrupo(GrupoCategoria::RepartoUtilidad)->create();
    [, $persona] = esquemaVigenteConSocio();

    expect(fn () => (new RegistrarEntrega)->handle($usuario, [
        ...entregaBase(),
        'importe_con_iva' => '0.00',
        'persona_id' => $persona->id,
    ]))->toThrow(ReglaDeNegocioException::class);
});
