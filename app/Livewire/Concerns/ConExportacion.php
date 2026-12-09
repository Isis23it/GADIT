<?php

namespace App\Livewire\Concerns;

use App\Support\Exportador;
use Closure;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Exportar un listado (RF-07): el componente arma su consulta con los mismos filtros, búsqueda y orden
 * que la pantalla y este trait valida el formato, cuenta las filas y entrega el archivo.
 * Más de 20,000 filas no se exportan: se pide filtrar para que nada se corte sin avisar.
 */
trait ConExportacion
{
    /**
     * @template TModel of Model
     *
     * @param  Builder<TModel>  $consulta  ya filtrada y ordenada
     * @param  list<string>  $encabezados
     * @param  Closure(TModel): list<scalar|null>  $fila
     * @param  list<int>  $columnasDinero
     */
    protected function descargarListado(string $modulo, string $formato, string $etiquetaPlural, Builder $consulta, array $encabezados, Closure $fila, array $columnasDinero = []): ?StreamedResponse
    {
        if (! in_array($formato, Exportador::FORMATOS, true)) {
            abort(404);
        }

        // La consulta ya trae sus with(): toBase() solo los quita del conteo, no de la exportación
        if ((clone $consulta)->toBase()->count() > Exportador::limite()) {
            $this->addError('exportar', 'Hay más de '.number_format(Exportador::limite())." {$etiquetaPlural} con estos filtros. Filtra por fechas o por otro criterio y vuelve a exportar.");

            return null;
        }

        $filas = [];
        foreach ($consulta->limit(Exportador::limite())->get() as $registro) {
            $filas[] = $fila($registro);
        }

        return Exportador::descargar($modulo, $formato, $encabezados, $filas, $columnasDinero);
    }
}
