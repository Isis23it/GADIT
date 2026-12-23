<?php

namespace Database\Factories;

use App\Enums\EstatusCuentaPorPagar;
use App\Models\CuentaPorPagar;
use App\Models\Proyecto;
use App\Models\Proveedor;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<CuentaPorPagar> */
class CuentaPorPagarFactory extends Factory
{
    protected $model = CuentaPorPagar::class;

    public function definition(): array
    {
        return [
            'proveedor_id' => Proveedor::factory(),
            'proyecto_id' => null,
            'fecha' => '2026-01-01',
            'fecha_vencimiento' => null,
            'concepto' => 'Compra a credito',
            'importe' => '10000.00',
            'iva' => '0.00',
            'estatus' => EstatusCuentaPorPagar::Vigente,
            'notas' => null,
        ];
    }

    public function conIva(string $iva): static
    {
        return $this->state(['iva' => $iva]);
    }

    public function deProyecto(?Proyecto $proyecto = null): static
    {
        return $this->state(['proyecto_id' => ($proyecto ?? Proyecto::factory()->create())->id]);
    }

    public function cancelada(): static
    {
        return $this->state(['estatus' => EstatusCuentaPorPagar::Cancelada]);
    }
}
