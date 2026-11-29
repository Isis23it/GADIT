<?php

namespace App\Enums;

enum MetodoPago: string
{
    case PUE = 'PUE';
    case PPD = 'PPD';

    public function label(): string
    {
        return match ($this) {
            self::PUE => 'Pago en una sola exhibición',
            self::PPD => 'Pago en parcialidades o diferido',
        };
    }
}
