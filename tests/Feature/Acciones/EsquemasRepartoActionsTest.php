<?php

use App\Actions\Reparto\CrearEsquema;
use App\Actions\Reparto\EditarEsquema;
use App\Exceptions\ReglaDeNegocioException;
use App\Models\EsquemaReparto;
use App\Models\Persona;

// ── CrearEsquema ─────────────────────────────────────────────────────────────

it('CrearEsquema crea el esquema con sus socios', function () {
    $personas = Persona::factory()->count(2)->create();
    $socios = sociosValidos($personas->all());

    $esquema = (new CrearEsquema)->handle(datosDeEsquema(), $socios);

    expect($esquema->nombre)->toBe('Esquema General')
        ->and($esquema->socios)->toHaveCount(2);
});

it('RN-19: CrearEsquema vigente desactiva el esquema general anterior', function () {
    $anterior = EsquemaReparto::factory()->create(['vigente' => true, 'proyecto_id' => null]);

    (new CrearEsquema)->handle(datosDeEsquema(), sociosValidos());

    expect($anterior->fresh()->vigente)->toBeFalse();
});

it('CrearEsquema de proyecto no desactiva el esquema general', function () {
    $general = EsquemaReparto::factory()->create(['vigente' => true, 'proyecto_id' => null]);
    $proyectoId = \App\Models\Proyecto::factory()->create()->id;

    (new CrearEsquema)->handle(datosDeEsquema(['proyecto_id' => $proyectoId, 'nombre' => 'P']), sociosValidos());

    expect($general->fresh()->vigente)->toBeTrue();
});

it('CrearEsquema inactivo no desactiva el esquema general anterior', function () {
    $anterior = EsquemaReparto::factory()->create(['vigente' => true, 'proyecto_id' => null]);

    (new CrearEsquema)->handle(datosDeEsquema(['vigente' => false]), sociosValidos());

    expect($anterior->fresh()->vigente)->toBeTrue();
});

it('CrearEsquema rechaza socios sin porcentajes que sumen 100', function () {
    $personas = Persona::factory()->count(2)->create();
    $socios = [
        ['persona_id' => $personas[0]->id, 'porcentaje' => '60.00'],
        ['persona_id' => $personas[1]->id, 'porcentaje' => '30.00'],
    ];

    expect(fn () => (new CrearEsquema)->handle(datosDeEsquema(), $socios))
        ->toThrow(ReglaDeNegocioException::class, '100');
});

it('CrearEsquema rechaza personas duplicadas', function () {
    $persona = Persona::factory()->create();
    $socios = [
        ['persona_id' => $persona->id, 'porcentaje' => '60.00'],
        ['persona_id' => $persona->id, 'porcentaje' => '40.00'],
    ];

    expect(fn () => (new CrearEsquema)->handle(datosDeEsquema(), $socios))
        ->toThrow(ReglaDeNegocioException::class, 'duplicadas');
});

it('CrearEsquema rechaza porcentaje cero o negativo', function () {
    $personas = Persona::factory()->count(2)->create();
    $socios = [
        ['persona_id' => $personas[0]->id, 'porcentaje' => '0.00'],
        ['persona_id' => $personas[1]->id, 'porcentaje' => '100.00'],
    ];

    expect(fn () => (new CrearEsquema)->handle(datosDeEsquema(), $socios))
        ->toThrow(ReglaDeNegocioException::class, 'mayor a cero');
});

it('CrearEsquema rechaza lista de socios vacía', function () {
    expect(fn () => (new CrearEsquema)->handle(datosDeEsquema(), []))
        ->toThrow(ReglaDeNegocioException::class, 'al menos un socio');
});

// ── EditarEsquema ─────────────────────────────────────────────────────────────

it('EditarEsquema actualiza nombre y socios', function () {
    $esquema = EsquemaReparto::factory()->create(['vigente' => false]);
    $esquema->socios()->attach(sociosValidos()[0]['persona_id'] ?? Persona::factory()->create()->id, ['porcentaje' => '100.00']);

    $nuevosPersonas = Persona::factory()->count(2)->create();
    $editado = (new EditarEsquema)->handle(
        $esquema,
        (string) $esquema->updated_at,
        datosDeEsquema(['nombre' => 'Nuevo nombre', 'vigente' => false]),
        sociosValidos($nuevosPersonas->all())
    );

    expect($editado->nombre)->toBe('Nuevo nombre')
        ->and($editado->socios)->toHaveCount(2);
});

it('RN-19: EditarEsquema activando desactiva el esquema general anterior', function () {
    $anterior = EsquemaReparto::factory()->create(['vigente' => true, 'proyecto_id' => null]);
    $esquema = EsquemaReparto::factory()->create(['vigente' => false, 'proyecto_id' => null]);

    (new EditarEsquema)->handle(
        $esquema,
        (string) $esquema->updated_at,
        datosDeEsquema(['vigente' => true]),
        sociosValidos()
    );

    expect($anterior->fresh()->vigente)->toBeFalse()
        ->and($esquema->fresh()->vigente)->toBeTrue();
});

it('DEC-12: EditarEsquema lanza excepción si el registro fue modificado', function () {
    $esquema = EsquemaReparto::factory()->create(['vigente' => false]);

    expect(fn () => (new EditarEsquema)->handle(
        $esquema,
        '2000-01-01 00:00:00',
        datosDeEsquema(['vigente' => false]),
        sociosValidos()
    ))->toThrow(ReglaDeNegocioException::class);
});

it('RN-21: CrearEsquema deja entrada en bitácora', function () {
    $esquema = (new CrearEsquema)->handle(datosDeEsquema(), sociosValidos());

    expect(\App\Models\Bitacora::where('tabla', 'esquemas_reparto')
        ->where('registro_id', $esquema->id)
        ->where('accion', 'crear')
        ->exists()
    )->toBeTrue();
});
