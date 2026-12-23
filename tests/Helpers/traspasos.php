<?php

use App\Enums\GrupoCategoria;
use App\Models\Categoria;
use App\Models\Cuenta;

/** Datos válidos para CrearTraspaso; `$cambios` pisa cualquier campo. */
function datosDeTraspaso(array $cambios = []): array
{
    return [
        'fecha' => '2026-01-15',
        'cuenta_origen_id' => Cuenta::factory()->create()->id,
        'cuenta_destino_id' => Cuenta::factory()->create()->id,
        'monto' => '10000.00',
        ...$cambios,
    ];
}

/** Crea (o recupera) la categoría del sistema requerida por RN-15. */
function categoriaComision(): Categoria
{
    return Categoria::firstOrCreate(
        ['nombre' => 'COMISION INTERMEDIARIO'],
        ['grupo' => GrupoCategoria::Comisiones, 'activa' => true]
    );
}
