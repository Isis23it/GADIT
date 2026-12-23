<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Database\Factories\EsquemaRepartoFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

/**
 * @property int $id
 * @property bool $vigente
 */
class EsquemaReparto extends Model
{
    /** @use HasFactory<EsquemaRepartoFactory> */
    use Auditable, HasFactory;

    protected $table = 'esquemas_reparto';

    protected $fillable = [
        'nombre',
        'proyecto_id',
        'vigente',
        'notas',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'vigente' => 'boolean',
        ];
    }

    /** @return BelongsToMany<Persona, $this> */
    public function socios(): BelongsToMany
    {
        return $this->belongsToMany(Persona::class, 'esquema_reparto_socios', 'esquema_id', 'persona_id')
            ->withPivot('porcentaje');
    }

    /** @return BelongsTo<Proyecto, $this> */
    public function proyecto(): BelongsTo
    {
        return $this->belongsTo(Proyecto::class);
    }
}
