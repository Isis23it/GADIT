<?php

namespace App\Enums;

enum EstatusProyecto: string
{
    case EnProceso = 'en_proceso';
    case Terminado = 'terminado';
    case Suspendido = 'suspendido';

    public function label(): string
    {
        return match ($this) {
            self::EnProceso => 'En proceso',
            self::Terminado => 'Terminado',
            self::Suspendido => 'Suspendido',
        };
    }
}
