<?php

namespace App\Enums;

enum TipoAjuste: string
{
    case NoEjecutado = 'no_ejecutado';
    case Deductiva = 'deductiva';
    case Descuento = 'descuento';
    case Otro = 'otro';

    public function label(): string
    {
        return match ($this) {
            self::NoEjecutado => 'No ejecutado',
            self::Deductiva => 'Deductiva',
            self::Descuento => 'Descuento',
            self::Otro => 'Otro',
        };
    }
}
