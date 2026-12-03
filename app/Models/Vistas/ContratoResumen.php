<?php

namespace App\Models\Vistas;

/** Una fila por contrato de v_contratos_resumen, con sus saldos. Solo lectura (TDD §8). */
class ContratoResumen extends VistaSoloLectura
{
    protected $table = 'v_contratos_resumen';

    protected $primaryKey = 'contrato_id';
}
