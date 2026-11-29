<?php

namespace App\Models\Vistas;

use Illuminate\Database\Eloquent\Model;
use LogicException;

/** Base de los modelos de vistas SQL: se leen, nunca se guardan ni se borran (TDD §8). */
abstract class VistaSoloLectura extends Model
{
    public $timestamps = false;

    public $incrementing = false;

    /** @param  array<string, mixed>  $options */
    public function save(array $options = []): never
    {
        throw new LogicException(static::class.' es una vista de solo lectura.');
    }

    public function delete(): never
    {
        throw new LogicException(static::class.' es una vista de solo lectura.');
    }
}
