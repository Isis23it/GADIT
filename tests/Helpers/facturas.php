<?php

use App\Models\Contrato;

/** Datos válidos para CrearFactura; `$cambios` pisa cualquier campo. El contrato de prueba es de 10,000.00 sin IVA. */
function datosDeFactura(array $cambios = []): array
{
    return [
        'contrato_id' => Contrato::factory()->create()->id,
        'folio' => 'F'.fake()->unique()->numerify('#####'),
        'uuid' => fake()->unique()->uuid(),
        'metodo_pago' => 'PUE',
        'forma_pago' => '03',
        'tipo' => 'estimacion',
        'concepto' => 'Estimación 1',
        'fecha_emision' => now('America/Mexico_City')->toDateString(),
        'importe' => '1000.00',
        'retencion_pct' => '0',
        ...$cambios,
    ];
}
