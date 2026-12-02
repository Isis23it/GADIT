<?php

namespace App\Enums;

enum GrupoCategoria: string
{
    case Obra = 'obra';
    case Nomina = 'nomina';
    case Impuestos = 'impuestos';
    case Comisiones = 'comisiones';
    case RepartoUtilidad = 'reparto_utilidad';
    case Financiamiento = 'financiamiento';
    case Logistica = 'logistica';
    case Administracion = 'administracion';
    case Otros = 'otros';

    public function label(): string
    {
        return match ($this) {
            self::Obra => 'Obra',
            self::Nomina => 'Nómina',
            self::Impuestos => 'Impuestos y seguridad social',
            self::Comisiones => 'Comisiones',
            self::RepartoUtilidad => 'Reparto de utilidad',
            self::Financiamiento => 'Financiamiento',
            self::Logistica => 'Logística y viáticos',
            self::Administracion => 'Administración',
            self::Otros => 'Otros',
        };
    }
}
