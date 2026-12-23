<?php

namespace Database\Factories;

use App\Models\Cuenta;
use App\Models\Traspaso;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Traspaso> */
class TraspasoFactory extends Factory
{
    protected $model = Traspaso::class;

    public function definition(): array
    {
        return [
            'fecha' => '2026-01-15',
            'cuenta_origen_id' => fn () => Cuenta::factory()->create()->id,
            'cuenta_destino_id' => fn () => Cuenta::factory()->create()->id,
            'monto' => '10000.00',
            'comision_pct' => null,
            'concepto' => null,
            'notas' => null,
        ];
    }

    public function conComision(string $pct): static
    {
        return $this->state(['comision_pct' => $pct]);
    }
}
