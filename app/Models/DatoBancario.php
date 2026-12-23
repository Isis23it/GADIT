<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Database\Factories\DatoBancarioFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property bool $principal
 * @property bool $activa
 */
class DatoBancario extends Model
{
    /** @use HasFactory<DatoBancarioFactory> */
    use Auditable, HasFactory;

    protected $table = 'datos_bancarios';

    protected $fillable = [
        'proveedor_id',
        'persona_id',
        'banco',
        'clabe',
        'clabe_ultimos4',
        'titular',
        'principal',
        'activa',
        'notas',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'clabe' => 'encrypted',
            'principal' => 'boolean',
            'activa' => 'boolean',
        ];
    }

    /** @return BelongsTo<Proveedor, $this> */
    public function proveedor(): BelongsTo
    {
        return $this->belongsTo(Proveedor::class);
    }

    /** @return BelongsTo<Persona, $this> */
    public function persona(): BelongsTo
    {
        return $this->belongsTo(Persona::class);
    }
}
