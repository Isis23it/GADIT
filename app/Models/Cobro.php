<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Database\Factories\CobroFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;

/** @property Carbon $fecha */
class Cobro extends Model
{
    /** @use HasFactory<CobroFactory> */
    use Auditable, HasFactory, SoftDeletes;

    protected $table = 'cobros';

    protected $fillable = [
        'factura_id',
        'cuenta_id',
        'fecha',
        'importe',
        'iva',
        'forma_pago',
        'referencia',
        'complemento_uuid',
        'notas',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'fecha' => 'date',
            'importe' => 'decimal:2',
            'iva' => 'decimal:2',
        ];
    }

    /** @return BelongsTo<Factura, $this> */
    public function factura(): BelongsTo
    {
        return $this->belongsTo(Factura::class);
    }

    /**
     * La cuenta a la que entró el dinero.
     *
     * @return BelongsTo<Cuenta, $this>
     */
    public function cuenta(): BelongsTo
    {
        return $this->belongsTo(Cuenta::class);
    }
}
