<?php

namespace App\Models;

use App\Enums\EstatusRevision;
use App\Models\Concerns\Auditable;
use Database\Factories\GastoFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;

/**
 * @property Carbon $fecha
 * @property EstatusRevision $estatus_revision
 * @property Carbon|null $periodo_inicio
 * @property Carbon|null $periodo_fin
 */
class Gasto extends Model
{
    /** @use HasFactory<GastoFactory> */
    use Auditable, HasFactory, SoftDeletes;

    protected $table = 'gastos';

    /*
     * proveedor_id, cuenta_por_pagar_id, prestamo_id y traspaso_id se llenan desde ya, pero sus relaciones
     * llegan con sus módulos del hito 2 (proveedores, cuentas por pagar, préstamos y traspasos).
     * origen y numero_origen los usa solo el importador del Excel (IMP-12, IMP-13).
     */
    protected $fillable = [
        'fecha',
        'concepto',
        'importe_con_iva',
        'iva_incluido',
        'cfdi_uuid',
        'categoria_id',
        'cuenta_id',
        'proyecto_id',
        'proveedor_id',
        'beneficiario_id',
        'cuenta_por_pagar_id',
        'prestamo_id',
        'traspaso_id',
        'periodo_inicio',
        'periodo_fin',
        'estatus_revision',
        'observaciones',
        'origen',
        'numero_origen',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'fecha' => 'date',
            'importe_con_iva' => 'decimal:2',
            'iva_incluido' => 'decimal:2',
            'periodo_inicio' => 'date',
            'periodo_fin' => 'date',
            'estatus_revision' => EstatusRevision::class,
        ];
    }

    /** @return BelongsTo<Categoria, $this> */
    public function categoria(): BelongsTo
    {
        return $this->belongsTo(Categoria::class);
    }

    /** @return BelongsTo<Cuenta, $this> */
    public function cuenta(): BelongsTo
    {
        return $this->belongsTo(Cuenta::class);
    }

    /** @return BelongsTo<Proyecto, $this> */
    public function proyecto(): BelongsTo
    {
        return $this->belongsTo(Proyecto::class);
    }

    /**
     * Persona que recibe el pago: comisión, reparto de utilidad, apoyo o viático (RN-10).
     *
     * @return BelongsTo<Persona, $this>
     */
    public function beneficiario(): BelongsTo
    {
        return $this->belongsTo(Persona::class, 'beneficiario_id');
    }

    /** @return MorphMany<Adjunto, $this> */
    public function adjuntos(): MorphMany
    {
        return $this->morphMany(Adjunto::class, 'entidad', 'entidad', 'entidad_id');
    }
}
