<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Database\Factories\PersonaFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Persona extends Model
{
    /** @use HasFactory<PersonaFactory> */
    use Auditable, HasFactory;

    protected $table = 'personas';

    protected $fillable = [
        'nombre',
        'alias',
        'telefono',
        'es_socio',
        'activo',
        'notas',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'es_socio' => 'boolean',
            'activo' => 'boolean',
        ];
    }
}
