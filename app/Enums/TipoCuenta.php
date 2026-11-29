<?php

namespace App\Enums;

enum TipoCuenta: string
{
    case Banco = 'banco';
    case Caja = 'caja';
    case Intermediario = 'intermediario';

    public function label(): string
    {
        return match ($this) {
            self::Banco => 'Banco',
            self::Caja => 'Caja en efectivo',
            self::Intermediario => 'Intermediario',
        };
    }
}
