<?php

namespace App\Policies;

use App\Enums\RolUsuario;
use App\Models\DatoBancario;
use App\Models\Usuario;

// Datos bancarios: admin=LCEB + CLABE completa, captura=LCE + CLABE completa, consulta=L + CLABE enmascarada (sección 6).
class DatoBancarioPolicy
{
    public function viewAny(Usuario $user): bool
    {
        return true;
    }

    public function view(Usuario $user, DatoBancario $dato): bool
    {
        return true;
    }

    public function create(Usuario $user): bool
    {
        return $user->rol !== RolUsuario::Consulta;
    }

    public function update(Usuario $user, DatoBancario $dato): bool
    {
        return $user->rol !== RolUsuario::Consulta;
    }

    public function delete(Usuario $user, DatoBancario $dato): bool
    {
        return $user->rol === RolUsuario::Admin;
    }

    public function restore(Usuario $user, DatoBancario $dato): bool
    {
        return $user->rol === RolUsuario::Admin;
    }

    /** CLABE completa solo para admin y captura; consulta ve la CLABE enmascarada (SEG-07, RF-24). */
    public function viewFullClabe(Usuario $user, DatoBancario $dato): bool
    {
        return $user->rol !== RolUsuario::Consulta;
    }
}
