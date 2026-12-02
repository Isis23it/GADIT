<?php

use App\Models\Adjunto;
use App\Models\Gasto;
use App\Models\Usuario;

it('RF-34: sube adjuntos quien puede editar el gasto: admin y captura, no consulta', function () {
    $gasto = Gasto::factory()->create();

    expect(Usuario::factory()->admin()->create()->can('update', $gasto))->toBeTrue()
        ->and(Usuario::factory()->create()->can('update', $gasto))->toBeTrue()
        ->and(Usuario::factory()->consulta()->create()->can('update', $gasto))->toBeFalse();
});

it('RN-12: un gasto revisado solo lo edita el admin', function () {
    $gasto = Gasto::factory()->make();
    $gasto->setAttribute('estatus_revision', 'revisado');

    expect(Usuario::factory()->admin()->create()->can('update', $gasto))->toBeTrue()
        ->and(Usuario::factory()->create()->can('update', $gasto))->toBeFalse();
});

it('RF-34: solo el admin borra adjuntos', function () {
    $adjunto = Adjunto::factory()->create();

    expect(Usuario::factory()->admin()->create()->can('delete', $adjunto))->toBeTrue()
        ->and(Usuario::factory()->create()->can('delete', $adjunto))->toBeFalse()
        ->and(Usuario::factory()->consulta()->create()->can('delete', $adjunto))->toBeFalse();
});
