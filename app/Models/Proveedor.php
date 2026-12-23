<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Database\Factories\ProveedorFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;

/**
 * @property int $id
 * @property bool $activo
 */
class Proveedor extends Model
{
    /** @use HasFactory<ProveedorFactory> */
    use Auditable, HasFactory;

    protected $table = 'proveedores';

    protected $fillable = [
        'nombre',
        'rfc',
        'telefono',
        'dias_credito',
        'activo',
        'notas',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'dias_credito' => 'integer',
            'activo' => 'boolean',
        ];
    }

    /** @return HasMany<DatoBancario, $this> */
    public function datosBancarios(): HasMany
    {
        return $this->hasMany(DatoBancario::class);
    }

    /**
     * Motivos por los que no se puede desactivar (RN-24): cuentas por pagar con saldo.
     *
     * @return list<string>
     */
    public function bloqueosParaDesactivar(): array
    {
        $motivos = [];

        if (DB::table('v_cuentas_por_pagar')->where('proveedor_id', $this->id)->where('estatus', 'vigente')->whereRaw('saldo > 0.01')->exists()) {
            $motivos[] = 'tiene cuentas por pagar con saldo';
        }

        return $motivos;
    }
}
