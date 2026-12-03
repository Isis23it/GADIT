<?php

namespace App\Models;

use App\Enums\EstatusProyecto;
use App\Models\Concerns\Auditable;
use App\Models\Vistas\ContratoResumen;
use App\Models\Vistas\RentabilidadProyecto;
use Database\Factories\ProyectoFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Carbon;

/**
 * @property EstatusProyecto $estatus
 * @property Carbon|null $fecha_inicio
 * @property Carbon|null $fecha_fin
 */
class Proyecto extends Model
{
    /** @use HasFactory<ProyectoFactory> */
    use Auditable, HasFactory;

    protected $table = 'proyectos';

    protected $fillable = [
        'cliente_id',
        'codigo',
        'nombre',
        'ubicacion',
        'estatus',
        'fecha_inicio',
        'fecha_fin',
        'notas',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'estatus' => EstatusProyecto::class,
            'fecha_inicio' => 'date',
            'fecha_fin' => 'date',
        ];
    }

    /** @return BelongsTo<Cliente, $this> */
    public function cliente(): BelongsTo
    {
        return $this->belongsTo(Cliente::class);
    }

    /** @return HasMany<Contrato, $this> */
    public function contratos(): HasMany
    {
        return $this->hasMany(Contrato::class);
    }

    /** @return HasMany<ContratoResumen, $this> */
    public function contratosResumen(): HasMany
    {
        return $this->hasMany(ContratoResumen::class, 'proyecto_id');
    }

    /** @return HasOne<RentabilidadProyecto, $this> */
    public function rentabilidad(): HasOne
    {
        return $this->hasOne(RentabilidadProyecto::class, 'proyecto_id');
    }
}
