<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Database\Factories\PersonaFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

/**
 * @property int $id
 * @property bool $es_socio
 * @property bool $activo
 */
class Persona extends Model
{
    /** @use HasFactory<PersonaFactory> */
    use Auditable, HasFactory;

    protected $table = 'personas';

    protected $fillable = [
        'nombre',
        'alias',
        'telefono',
        'es_socio',
        'activo',
        'notas',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'es_socio' => 'boolean',
            'activo' => 'boolean',
        ];
    }

    /**
     * Motivos por los que no se puede desactivar (RN-24): préstamos con saldo (saldo de 0.01 o menos
     * cuenta como liquidado) o estar en un esquema de reparto vigente.
     *
     * @return list<string>
     */
    public function bloqueosParaDesactivar(): array
    {
        $motivos = [];

        if (DB::table('v_prestamos')->where('acreedor_id', $this->id)->where('saldo_capital', '>', '0.01')->exists()) {
            $motivos[] = 'tiene préstamos con saldo';
        }

        $enEsquemaVigente = DB::table('esquema_reparto_socios as s')
            ->join('esquemas_reparto as e', 'e.id', '=', 's.esquema_id')
            ->where('s.persona_id', $this->id)
            ->where('e.vigente', true)
            ->exists();

        if ($enEsquemaVigente) {
            $motivos[] = 'está en el esquema de reparto vigente';
        }

        return $motivos;
    }
}
