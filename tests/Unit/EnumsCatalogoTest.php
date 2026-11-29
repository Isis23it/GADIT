<?php

use App\Enums\EstatusProyecto;
use App\Enums\GrupoCategoria;
use App\Enums\TipoCuenta;

function etiquetas(string $enum): array
{
    return collect($enum::cases())
        ->mapWithKeys(fn ($caso) => [$caso->value => $caso->label()])
        ->all();
}

it('TDD §9: EstatusProyecto tiene los valores y etiquetas del TDD', function () {
    expect(etiquetas(EstatusProyecto::class))->toBe([
        'en_proceso' => 'En proceso',
        'terminado' => 'Terminado',
        'suspendido' => 'Suspendido',
    ]);
});

it('TDD §9: TipoCuenta tiene los valores y etiquetas del TDD', function () {
    expect(etiquetas(TipoCuenta::class))->toBe([
        'banco' => 'Banco',
        'caja' => 'Caja en efectivo',
        'intermediario' => 'Intermediario',
    ]);
});

it('TDD §9: GrupoCategoria tiene los valores y etiquetas del TDD', function () {
    expect(etiquetas(GrupoCategoria::class))->toBe([
        'obra' => 'Obra',
        'nomina' => 'Nómina',
        'impuestos' => 'Impuestos y seguridad social',
        'comisiones' => 'Comisiones',
        'reparto_utilidad' => 'Reparto de utilidad',
        'financiamiento' => 'Financiamiento',
        'logistica' => 'Logística y viáticos',
        'administracion' => 'Administración',
        'otros' => 'Otros',
    ]);
});
