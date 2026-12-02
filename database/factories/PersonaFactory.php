<?php

namespace Database\Factories;

use App\Models\Persona;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Persona> */
class PersonaFactory extends Factory
{
    protected $model = Persona::class;

    public function definition(): array
    {
        return [
            'nombre' => 'Persona '.fake()->unique()->numerify('########'),
            'alias' => null,
            'telefono' => null,
            'es_socio' => false,
            'activo' => true,
            'notas' => null,
        ];
    }

    public function socio(): static
    {
        return $this->state(['es_socio' => true]);
    }

    public function inactiva(): static
    {
        return $this->state(['activo' => false]);
    }
}
