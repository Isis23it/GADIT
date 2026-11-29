<?php

namespace Database\Factories;

use App\Enums\GrupoCategoria;
use App\Models\Categoria;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Categoria> */
class CategoriaFactory extends Factory
{
    protected $model = Categoria::class;

    public function definition(): array
    {
        return [
            'nombre' => 'Categoria '.fake()->unique()->numerify('########'),
            'grupo' => GrupoCategoria::Otros,
            'activa' => true,
        ];
    }

    public function delGrupo(GrupoCategoria $grupo): static
    {
        return $this->state(['grupo' => $grupo]);
    }

    public function inactiva(): static
    {
        return $this->state(['activa' => false]);
    }
}
