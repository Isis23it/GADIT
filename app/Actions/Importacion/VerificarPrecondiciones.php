<?php

namespace App\Actions\Importacion;

use App\Actions\Action;
use App\Models\Categoria;
use App\Models\Cuenta;
use App\Models\Persona;

class VerificarPrecondiciones extends Action
{
    /**
     * Verifica que existan las cuentas, categorías y personas socios requeridas (IMP-01).
     *
     * @return list<string> Faltantes; vacío si todas las precondiciones se cumplen.
     */
    public function handle(): array
    {
        $faltantes = [];

        foreach ($this->cuentasRequeridas() as $nombre) {
            if (! Cuenta::where('nombre', $nombre)->where('activa', true)->exists()) {
                $faltantes[] = "Cuenta: {$nombre}";
            }
        }

        foreach ($this->categoriasRequeridas() as $nombre) {
            if (! Categoria::where('nombre', $nombre)->where('activa', true)->exists()) {
                $faltantes[] = "Categoría: {$nombre}";
            }
        }

        foreach ($this->personasRequeridas() as $nombre) {
            if (! Persona::where('nombre', $nombre)->where('es_socio', true)->where('activo', true)->exists()) {
                $faltantes[] = "Persona socio: {$nombre}";
            }
        }

        return $faltantes;
    }

    /** @return list<string> */
    private function cuentasRequeridas(): array
    {
        /** @var array<string, string> $responsables */
        $responsables = config('importacion.responsables');

        return array_values(array_unique($responsables));
    }

    /** @return list<string> */
    private function categoriasRequeridas(): array
    {
        /** @var list<string> $categorias */
        $categorias = config('importacion.categorias_requeridas');

        return $categorias;
    }

    /** @return list<string> */
    private function personasRequeridas(): array
    {
        /** @var array<string, string> $socios */
        $socios = config('importacion.socios_utilidad');

        return array_values(array_unique($socios));
    }
}
