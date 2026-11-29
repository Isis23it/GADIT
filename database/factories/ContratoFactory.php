<?php

namespace Database\Factories;

use App\Enums\EstatusContrato;
use App\Enums\TipoContrato;
use App\Models\Contrato;
use App\Models\Proyecto;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Contrato> */
class ContratoFactory extends Factory
{
    protected $model = Contrato::class;

    public function definition(): array
    {
        return [
            'proyecto_id' => Proyecto::factory(),
            'contrato_padre_id' => null,
            'tipo' => TipoContrato::Contrato,
            'numero_pedido' => null,
            'concepto' => 'Contrato de prueba',
            'importe' => '10000.00',
            'iva_pct' => '16.00',
            'fecha' => null,
            'estatus' => EstatusContrato::Vigente,
            'notas' => null,
        ];
    }

    /** Importe como texto, nunca como float (DEC-03). */
    public function conImporte(string $importe): static
    {
        return $this->state(['importe' => $importe]);
    }

    public function terminado(): static
    {
        return $this->state(['estatus' => EstatusContrato::Terminado]);
    }

    public function cancelado(): static
    {
        return $this->state(['estatus' => EstatusContrato::Cancelado]);
    }

    /** Una adenda es otro contrato del mismo proyecto que apunta a su padre (RN-09). */
    public function adendaDe(Contrato $padre): static
    {
        return $this->state([
            'tipo' => TipoContrato::Adenda,
            'contrato_padre_id' => $padre->id,
            'proyecto_id' => $padre->proyecto_id,
        ]);
    }
}
