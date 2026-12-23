<?php

namespace App\Enums;

enum EstatusCuentaPorPagar: string
{
    case Vigente = 'vigente';
    case Cancelada = 'cancelada';

    public function label(): string
    {
        return match ($this) {
            self::Vigente => 'Vigente',
            self::Cancelada => 'Cancelada',
        };
    }
}
