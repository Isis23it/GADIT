<?php

namespace App\Enums;

enum TipoMovimiento: string
{
    case Cobro = 'cobro';
    case Prestamo = 'prestamo';
    case TraspasoEntrada = 'traspaso_entrada';
    case Gasto = 'gasto';
    case PagoPrestamo = 'pago_prestamo';
    case TraspasoSalida = 'traspaso_salida';

    public function label(): string
    {
        return match ($this) {
            self::Cobro => 'Cobro',
            self::Prestamo => 'Préstamo recibido',
            self::TraspasoEntrada => 'Traspaso recibido',
            self::Gasto => 'Gasto',
            self::PagoPrestamo => 'Pago de préstamo',
            self::TraspasoSalida => 'Traspaso enviado',
        };
    }
}
