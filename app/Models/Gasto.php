<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Database\Factories\GastoFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Gasto extends Model
{
    /** @use HasFactory<GastoFactory> */
    use Auditable, HasFactory, SoftDeletes;

    protected $table = 'gastos';

    protected $fillable = [
        'fecha',
        'concepto',
        'importe_con_iva',
        'categoria_id',
        'cuenta_id',
        'beneficiario_id',
        'observaciones',
        'origen',
        'numero_origen',
    ];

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

    /** @return MorphMany<Adjunto, $this> */
    public function adjuntos(): MorphMany
    {
        return $this->morphMany(Adjunto::class, 'entidad', 'entidad', 'entidad_id');
    }
}
