<?php

namespace App\Models;

use App\Enums\EstatusFactura;
use App\Enums\MetodoPago;
use App\Enums\TipoFactura;
use App\Models\Concerns\Auditable;
use Database\Factories\FacturaFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * Las facturas se cancelan, no se borran (RN-20). Subtotal, IVA, total y saldo salen de `v_facturas`.
 *
 * @property MetodoPago|null $metodo_pago
 * @property TipoFactura $tipo
 * @property EstatusFactura $estatus
 * @property Carbon $fecha_emision
 * @property Carbon|null $fecha_vencimiento
 */
class Factura extends Model
{
    /** @use HasFactory<FacturaFactory> */
    use Auditable, HasFactory;

    protected $table = 'facturas';

    protected $fillable = [
        'contrato_id',
        'folio',
        'uuid',
        'metodo_pago',
        'forma_pago',
        'tipo',
        'numero_estimacion',
        'concepto',
        'fecha_emision',
        'fecha_vencimiento',
        'importe',
        'retencion_pct',
        'iva_pct',
        'estatus',
        'notas',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'metodo_pago' => MetodoPago::class,
            'tipo' => TipoFactura::class,
            'estatus' => EstatusFactura::class,
            'numero_estimacion' => 'integer',
            'fecha_emision' => 'date',
            'fecha_vencimiento' => 'date',
            'importe' => 'decimal:2',
            'retencion_pct' => 'decimal:2',
            'iva_pct' => 'decimal:2',
        ];
    }

    /** @return BelongsTo<Contrato, $this> */
    public function contrato(): BelongsTo
    {
        return $this->belongsTo(Contrato::class);
    }

    /** @return HasMany<Cobro, $this> */
    public function cobros(): HasMany
    {
        return $this->hasMany(Cobro::class);
    }
}
