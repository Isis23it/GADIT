<?php

namespace Database\Factories;

use App\Models\DatoBancario;
use App\Models\Persona;
use App\Models\Proveedor;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<DatoBancario> */
class DatoBancarioFactory extends Factory
{
    protected $model = DatoBancario::class;

    public function definition(): array
    {
        return [
            'proveedor_id' => Proveedor::factory(),
            'persona_id' => null,
            'banco' => 'BBVA',
            'clabe' => '002180001234567896',
            'clabe_ultimos4' => '7896',
            'titular' => null,
            'principal' => false,
            'activa' => true,
            'notas' => null,
        ];
    }

    public function deProveedor(Proveedor $proveedor): static
    {
        return $this->state(['proveedor_id' => $proveedor->id, 'persona_id' => null]);
    }

    public function dePersona(Persona $persona): static
    {
        return $this->state(['persona_id' => $persona->id, 'proveedor_id' => null]);
    }

    public function principal(): static
    {
        return $this->state(['principal' => true]);
    }

    public function inactiva(): static
    {
        return $this->state(['activa' => false]);
    }
}
