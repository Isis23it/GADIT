<?php

namespace Database\Factories;

use App\Enums\EstatusFactura;
use App\Enums\MetodoPago;
use App\Enums\TipoFactura;
use App\Models\Contrato;
use App\Models\Factura;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Factura> */
class FacturaFactory extends Factory
{
    protected $model = Factura::class;

    public function definition(): array
    {
        return [
            'contrato_id' => Contrato::factory(),
            'folio' => 'A'.fake()->unique()->numerify('######'),
            'uuid' => null,
            'metodo_pago' => MetodoPago::PUE,
            'forma_pago' => '03',
            'tipo' => TipoFactura::Estimacion,
            'numero_estimacion' => null,
            'concepto' => 'Estimación de prueba',
            'fecha_emision' => '2025-04-01',
            'fecha_vencimiento' => null,
            'importe' => '1000.00',
            'retencion_pct' => '0.00',
            'iva_pct' => '16.00',
            'estatus' => EstatusFactura::Emitida,
            'notas' => null,
        ];
    }

    /** Importe base, antes de retención e IVA. Texto, nunca float (DEC-03). */
    public function conImporte(string $importe): static
    {
        return $this->state(['importe' => $importe]);
    }

    public function conRetencion(string $porcentaje): static
    {
        return $this->state(['retencion_pct' => $porcentaje]);
    }

    public function cancelada(): static
    {
        return $this->state(['estatus' => EstatusFactura::Cancelada]);
    }

    /** Con PPD la forma de pago se fija en 99 (RN-04). */
    public function ppd(): static
    {
        return $this->state(['metodo_pago' => MetodoPago::PPD, 'forma_pago' => '99']);
    }

    public function pue(): static
    {
        return $this->state(['metodo_pago' => MetodoPago::PUE, 'forma_pago' => '03']);
    }

    /** Vencimiento en el pasado, para la situación «vencida» (RN-07). */
    public function vencida(): static
    {
        return $this->state(['fecha_vencimiento' => '2020-01-01']);
    }
}
