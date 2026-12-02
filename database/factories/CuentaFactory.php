<?php

namespace Database\Factories;

use App\Enums\TipoCuenta;
use App\Models\Cuenta;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Cuenta> */
class CuentaFactory extends Factory
{
    protected $model = Cuenta::class;

    public function definition(): array
    {
        return [
            'nombre' => 'Cuenta '.fake()->unique()->numerify('########'),
            'tipo' => TipoCuenta::Caja,
            'persona_id' => null,
            'activa' => true,
            'saldo_inicial' => '0.00',
            'fecha_saldo_inicial' => null,
            'notas' => null,
        ];
    }

    public function banco(): static
    {
        return $this->state(['tipo' => TipoCuenta::Banco]);
    }

    public function caja(): static
    {
        return $this->state(['tipo' => TipoCuenta::Caja]);
    }

    public function intermediario(): static
    {
        return $this->state(['tipo' => TipoCuenta::Intermediario]);
    }

    /** Importe como texto, nunca como float (DEC-03). */
    public function conSaldoInicial(string $monto, string $fecha): static
    {
        return $this->state([
            'saldo_inicial' => $monto,
            'fecha_saldo_inicial' => $fecha,
        ]);
    }

    public function inactiva(): static
    {
        return $this->state(['activa' => false]);
    }
}
