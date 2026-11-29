<?php

namespace App\Enums;

/** La calcula la vista `v_facturas` (RN-07); no es una columna de `facturas`. */
enum SituacionFactura: string
{
    case PorCobrar = 'por_cobrar';
    case Parcial = 'parcial';
    case Cobrada = 'cobrada';
    case Vencida = 'vencida';
    case Cancelada = 'cancelada';

    public function label(): string
    {
        return match ($this) {
            self::PorCobrar => 'Por cobrar',
            self::Parcial => 'Parcial',
            self::Cobrada => 'Cobrada',
            self::Vencida => 'Vencida',
            self::Cancelada => 'Cancelada',
        };
    }
}
