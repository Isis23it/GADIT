<?php

/** Descarga que dejó el componente, ya decodificada. Compartida por las pruebas de exportar (RF-07). */
function descargaDe($prueba): string
{
    return base64_decode($prueba->effects['download']['content']);
}
