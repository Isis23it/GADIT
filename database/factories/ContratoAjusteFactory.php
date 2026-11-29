<?php

namespace Database\Factories;

use App\Enums\TipoAjuste;
use App\Models\Contrato;
use App\Models\ContratoAjuste;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<ContratoAjuste> */
class ContratoAjusteFactory extends Factory
{
    protected $model = ContratoAjuste::class;

    public function definition(): array
    {
        return [
            'contrato_id' => Contrato::factory(),
            'tipo' => TipoAjuste::NoEjecutado,
            'concepto' => null,
            'importe' => '100.00',
            'fecha' => null,
        ];
    }

    public function deductiva(): static
    {
        return $this->state(['tipo' => TipoAjuste::Deductiva]);
    }

    public function descuento(): static
    {
        return $this->state(['tipo' => TipoAjuste::Descuento]);
    }
}
