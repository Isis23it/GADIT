<?php

namespace App\Enums;

enum EstatusFactura: string
{
    case Emitida = 'emitida';
    case Cancelada = 'cancelada';

    public function label(): string
    {
        return match ($this) {
            self::Emitida => 'Emitida',
            self::Cancelada => 'Cancelada',
        };
    }
}
