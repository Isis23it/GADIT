<?php

namespace App\Enums;

enum EstatusContrato: string
{
    case Vigente = 'vigente';
    case Terminado = 'terminado';
    case Cancelado = 'cancelado';

    public function label(): string
    {
        return match ($this) {
            self::Vigente => 'Vigente',
            self::Terminado => 'Terminado',
            self::Cancelado => 'Cancelado',
        };
    }
}
