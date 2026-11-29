<?php

namespace App\Enums;

enum TipoFactura: string
{
    case Anticipo = 'anticipo';
    case Estimacion = 'estimacion';
    case Finiquito = 'finiquito';
    case Otro = 'otro';

    public function label(): string
    {
        return match ($this) {
            self::Anticipo => 'Anticipo',
            self::Estimacion => 'Estimación',
            self::Finiquito => 'Finiquito',
            self::Otro => 'Otro',
        };
    }
}
