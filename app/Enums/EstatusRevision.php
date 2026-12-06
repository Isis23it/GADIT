<?php

namespace App\Enums;

enum EstatusRevision: string
{
    case SinRevisar = 'sin_revisar';
    case Revisado = 'revisado';
    case FaltaComprobante = 'falta_comprobante';

    public function label(): string
    {
        return match ($this) {
            self::SinRevisar => 'Sin revisar',
            self::Revisado => 'Revisado',
            self::FaltaComprobante => 'Falta comprobante',
        };
    }
}
