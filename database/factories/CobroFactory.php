<?php

namespace Database\Factories;

use App\Models\Cobro;
use App\Models\Cuenta;
use App\Models\Factura;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Cobro> */
class CobroFactory extends Factory
{
    protected $model = Cobro::class;

    public function definition(): array
    {
        return [
            'factura_id' => Factura::factory(),
            'cuenta_id' => Cuenta::factory(),
            'fecha' => '2025-04-15',
            'importe' => '100.00',
            'iva' => '16.00',
            'forma_pago' => '03',
            'referencia' => null,
            'complemento_uuid' => null,
            'notas' => null,
        ];
    }

    /** Importe sin IVA y el IVA cobrado, como texto (DEC-03). */
    public function conImporte(string $importe, string $iva): static
    {
        return $this->state(['importe' => $importe, 'iva' => $iva]);
    }

    public function conComplemento(string $uuid): static
    {
        return $this->state(['complemento_uuid' => $uuid]);
    }
}
