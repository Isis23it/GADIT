<?php

namespace Database\Factories;

use App\Enums\EstatusProyecto;
use App\Models\Cliente;
use App\Models\Proyecto;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Proyecto> */
class ProyectoFactory extends Factory
{
    protected $model = Proyecto::class;

    public function definition(): array
    {
        return [
            'cliente_id' => Cliente::factory(),
            'codigo' => null,
            'nombre' => 'Proyecto '.fake()->unique()->numerify('########'),
            'ubicacion' => null,
            'estatus' => EstatusProyecto::EnProceso,
            'fecha_inicio' => null,
            'fecha_fin' => null,
            'notas' => null,
        ];
    }

    public function terminado(): static
    {
        return $this->state(['estatus' => EstatusProyecto::Terminado]);
    }

    public function suspendido(): static
    {
        return $this->state(['estatus' => EstatusProyecto::Suspendido]);
    }
}
