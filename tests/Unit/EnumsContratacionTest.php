<?php

use App\Enums\EstatusContrato;
use App\Enums\EstatusFactura;
use App\Enums\MetodoPago;
use App\Enums\SituacionFactura;
use App\Enums\TipoAjuste;
use App\Enums\TipoContrato;
use App\Enums\TipoFactura;

it('TDD §9: cada enum de contratación tiene los valores y etiquetas del TDD', function (string $enum, array $esperado) {
    $etiquetas = collect($enum::cases())
        ->mapWithKeys(fn ($caso) => [$caso->value => $caso->label()])
        ->all();

    expect($etiquetas)->toBe($esperado);
})->with([
    'TipoContrato' => [TipoContrato::class, [
        'contrato' => 'Contrato',
        'adenda' => 'Adenda',
    ]],
    'EstatusContrato' => [EstatusContrato::class, [
        'vigente' => 'Vigente',
        'terminado' => 'Terminado',
        'cancelado' => 'Cancelado',
    ]],
    'TipoAjuste' => [TipoAjuste::class, [
        'no_ejecutado' => 'No ejecutado',
        'deductiva' => 'Deductiva',
        'descuento' => 'Descuento',
        'otro' => 'Otro',
    ]],
    'TipoFactura' => [TipoFactura::class, [
        'anticipo' => 'Anticipo',
        'estimacion' => 'Estimación',
        'finiquito' => 'Finiquito',
        'otro' => 'Otro',
    ]],
    'EstatusFactura' => [EstatusFactura::class, [
        'emitida' => 'Emitida',
        'cancelada' => 'Cancelada',
    ]],
    'MetodoPago' => [MetodoPago::class, [
        'PUE' => 'Pago en una sola exhibición',
        'PPD' => 'Pago en parcialidades o diferido',
    ]],
    'SituacionFactura' => [SituacionFactura::class, [
        'por_cobrar' => 'Por cobrar',
        'parcial' => 'Parcial',
        'cobrada' => 'Cobrada',
        'vencida' => 'Vencida',
        'cancelada' => 'Cancelada',
    ]],
]);
