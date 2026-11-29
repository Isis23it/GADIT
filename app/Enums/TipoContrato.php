<?php

namespace App\Enums;

enum TipoContrato: string
{
    case Contrato = 'contrato';
    case Adenda = 'adenda';

    public function label(): string
    {
        return match ($this) {
            self::Contrato => 'Contrato',
            self::Adenda => 'Adenda',
        };
    }
}
