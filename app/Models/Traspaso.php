<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Database\Factories\TraspasoFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * @property int $id
 * @property \Illuminate\Support\Carbon $fecha
 * @property string $monto
 * @property string|null $comision_pct
 */
class Traspaso extends Model
{
    /** @use HasFactory<TraspasoFactory> */
    use Auditable, HasFactory, SoftDeletes;

    protected $table = 'traspasos';

    protected $fillable = [
        'fecha',
        'cuenta_origen_id',
        'cuenta_destino_id',
        'monto',
        'comision_pct',
        'concepto',
        'notas',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'fecha' => 'date',
            'monto' => 'decimal:2',
            'comision_pct' => 'decimal:2',
        ];
    }

    /** @return BelongsTo<Cuenta, $this> */
    public function origen(): BelongsTo
    {
        return $this->belongsTo(Cuenta::class, 'cuenta_origen_id');
    }

    /** @return BelongsTo<Cuenta, $this> */
    public function destino(): BelongsTo
    {
        return $this->belongsTo(Cuenta::class, 'cuenta_destino_id');
    }

    /** @return HasMany<Gasto, $this> */
    public function comisiones(): HasMany
    {
        return $this->hasMany(Gasto::class, 'traspaso_id');
    }
}
