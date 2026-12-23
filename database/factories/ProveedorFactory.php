<?php

namespace Database\Factories;

use App\Models\Proveedor;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Proveedor> */
class ProveedorFactory extends Factory
{
    protected $model = Proveedor::class;

    public function definition(): array
    {
        return [
            'nombre' => 'Proveedor '.fake()->unique()->numerify('########'),
            'rfc' => null,
            'telefono' => null,
            'dias_credito' => null,
            'activo' => true,
            'notas' => null,
        ];
    }

    public function inactivo(): static
    {
        return $this->state(['activo' => false]);
    }
}
