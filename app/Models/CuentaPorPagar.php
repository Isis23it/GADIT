<?php

namespace App\Models;

use App\Enums\EstatusCuentaPorPagar;
use App\Models\Concerns\Auditable;
use Database\Factories\CuentaPorPagarFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * @property int $id
 * @property EstatusCuentaPorPagar $estatus
 */
class CuentaPorPagar extends Model
{
    /** @use HasFactory<CuentaPorPagarFactory> */
    use Auditable, HasFactory, SoftDeletes;

    protected $table = 'cuentas_por_pagar';

    protected $fillable = [
        'proveedor_id',
        'proyecto_id',
        'fecha',
        'fecha_vencimiento',
        'concepto',
        'importe',
        'iva',
        'estatus',
        'notas',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'fecha' => 'date',
            'fecha_vencimiento' => 'date',
            'importe' => 'decimal:2',
            'iva' => 'decimal:2',
            'estatus' => EstatusCuentaPorPagar::class,
        ];
    }

    /** @return BelongsTo<Proveedor, $this> */
    public function proveedor(): BelongsTo
    {
        return $this->belongsTo(Proveedor::class);
    }

    /** @return BelongsTo<Proyecto, $this> */
    public function proyecto(): BelongsTo
    {
        return $this->belongsTo(Proyecto::class);
    }

    /** Gastos que registran un pago a esta cuenta (RN-16). @return HasMany<Gasto, $this> */
    public function pagos(): HasMany
    {
        return $this->hasMany(Gasto::class, 'cuenta_por_pagar_id');
    }
}
