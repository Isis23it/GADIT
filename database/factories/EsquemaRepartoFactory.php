<?php

namespace Database\Factories;

use App\Models\EsquemaReparto;
use App\Models\Proyecto;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<EsquemaReparto> */
class EsquemaRepartoFactory extends Factory
{
    protected $model = EsquemaReparto::class;

    public function definition(): array
    {
        return [
            'nombre' => 'Esquema '.fake()->unique()->numerify('########'),
            'proyecto_id' => null,
            'vigente' => true,
            'notas' => null,
        ];
    }

    public function inactivo(): static
    {
        return $this->state(['vigente' => false]);
    }

    public function deProyecto(?Proyecto $proyecto = null): static
    {
        return $this->state(['proyecto_id' => ($proyecto ?? Proyecto::factory()->create())->id]);
    }
}
