<?php

namespace App\Models;

use App\Enums\TipoAjuste;
use App\Models\Concerns\Auditable;
use Database\Factories\ContratoAjusteFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Borrado físico, siempre con registro en la bitácora (TDD §8).
 *
 * @property TipoAjuste $tipo
 * @property Carbon|null $fecha
 */
class ContratoAjuste extends Model
{
    /** @use HasFactory<ContratoAjusteFactory> */
    use Auditable, HasFactory;

    protected $table = 'contrato_ajustes';

    protected $fillable = [
        'contrato_id',
        'tipo',
        'concepto',
        'importe',
        'fecha',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'tipo' => TipoAjuste::class,
            'importe' => 'decimal:2',
            'fecha' => 'date',
        ];
    }

    /** @return BelongsTo<Contrato, $this> */
    public function contrato(): BelongsTo
    {
        return $this->belongsTo(Contrato::class);
    }
}
