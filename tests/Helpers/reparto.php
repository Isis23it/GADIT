<?php

use App\Models\Persona;

/** Datos válidos para CrearEsquema; `$cambios` pisa cualquier campo. */
function datosDeEsquema(array $cambios = []): array
{
    return array_merge([
        'nombre' => 'Esquema General',
        'proyecto_id' => null,
        'vigente' => true,
        'notas' => null,
    ], $cambios);
}

/** Un arreglo de socios válido que suma exactamente 100. */
function sociosValidos(array $personas = []): array
{
    if (empty($personas)) {
        $personas = Persona::factory()->count(2)->create()->all();
    }

    return [
        ['persona_id' => $personas[0]->id, 'porcentaje' => '60.00'],
        ['persona_id' => $personas[1]->id, 'porcentaje' => '40.00'],
    ];
}
