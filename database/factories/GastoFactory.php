<?php

namespace Database\Factories;

use App\Enums\EstatusRevision;
use App\Models\Gasto;
use App\Models\Persona;
use App\Models\Proyecto;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\DB;

/** @extends Factory<Gasto> */
class GastoFactory extends Factory
{
    protected $model = Gasto::class;

    public function definition(): array
    {
        return [
            'fecha' => '2024-01-15',
            'concepto' => 'Gasto de prueba',
            'importe_con_iva' => '100.00',
            'estatus_revision' => EstatusRevision::SinRevisar,
            'categoria_id' => fn () => DB::table('categorias')->insertGetId([
                'nombre' => 'TEST-'.fake()->unique()->uuid(),
                'grupo' => 'otros',
            ]),
            'cuenta_id' => fn () => DB::table('cuentas')->insertGetId([
                'nombre' => 'TEST-'.fake()->unique()->uuid(),
                'tipo' => 'caja',
            ]),
        ];
    }

    public function deProyecto(?Proyecto $proyecto = null): static
    {
        return $this->state(['proyecto_id' => ($proyecto ?? Proyecto::factory()->create())->id]);
    }

    public function paraBeneficiario(?Persona $persona = null): static
    {
        return $this->state(['beneficiario_id' => ($persona ?? Persona::factory()->create())->id]);
    }

    /** Importe con IVA y el IVA incluido, como texto (DEC-03). */
    public function conImporte(string $importe, ?string $iva = null): static
    {
        return $this->state(['importe_con_iva' => $importe, 'iva_incluido' => $iva]);
    }

    public function conEstatus(EstatusRevision $estatus): static
    {
        return $this->state(['estatus_revision' => $estatus]);
    }
}
