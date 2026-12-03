<?php

namespace App\Models\Vistas;

/** Una fila por proyecto de v_rentabilidad_proyecto (facturado, cobrado y gastado). Solo lectura (TDD §8). */
class RentabilidadProyecto extends VistaSoloLectura
{
    protected $table = 'v_rentabilidad_proyecto';

    protected $primaryKey = 'proyecto_id';
}
