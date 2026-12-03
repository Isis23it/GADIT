<?php

namespace App\Models;

use App\Enums\GrupoCategoria;
use App\Models\Concerns\Auditable;
use Database\Factories\CategoriaFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property GrupoCategoria $grupo
 * @property bool $activa
 */
class Categoria extends Model
{
    /** @use HasFactory<CategoriaFactory> */
    use Auditable, HasFactory;

    protected $table = 'categorias';

    protected $fillable = [
        'nombre',
        'grupo',
        'activa',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'grupo' => GrupoCategoria::class,
            'activa' => 'boolean',
        ];
    }

    /** @return HasMany<Gasto, $this> */
    public function gastos(): HasMany
    {
        return $this->hasMany(Gasto::class);
    }
}
