<?php

namespace App\Models;

use App\Enums\EstatusContrato;
use App\Enums\TipoContrato;
use App\Models\Concerns\Auditable;
use Database\Factories\ContratoFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property EstatusContrato $estatus
 * @property TipoContrato $tipo
 * @property Carbon|null $fecha
 */
class Contrato extends Model
{
    /** @use HasFactory<ContratoFactory> */
    use Auditable, HasFactory;

    protected $table = 'contratos';

    protected $fillable = [
        'proyecto_id',
        'contrato_padre_id',
        'tipo',
        'numero_pedido',
        'concepto',
        'importe',
        'iva_pct',
        'fecha',
        'estatus',
        'notas',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'tipo' => TipoContrato::class,
            'estatus' => EstatusContrato::class,
            'importe' => 'decimal:2',
            'iva_pct' => 'decimal:2',
            'fecha' => 'date',
        ];
    }

    /** @return BelongsTo<Proyecto, $this> */
    public function proyecto(): BelongsTo
    {
        return $this->belongsTo(Proyecto::class);
    }

    /**
     * El contrato al que pertenece una adenda.
     *
     * @return BelongsTo<Contrato, $this>
     */
    public function padre(): BelongsTo
    {
        return $this->belongsTo(self::class, 'contrato_padre_id');
    }

    /** @return HasMany<Contrato, $this> */
    public function adendas(): HasMany
    {
        return $this->hasMany(self::class, 'contrato_padre_id');
    }

    /** @return HasMany<ContratoAjuste, $this> */
    public function ajustes(): HasMany
    {
        return $this->hasMany(ContratoAjuste::class);
    }

    /** @return HasMany<Factura, $this> */
    public function facturas(): HasMany
    {
        return $this->hasMany(Factura::class);
    }
}
