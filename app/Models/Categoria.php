<?php

namespace App\Models;

use App\Enums\GrupoCategoria;
use App\Models\Concerns\Auditable;
use Database\Factories\CategoriaFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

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
}
