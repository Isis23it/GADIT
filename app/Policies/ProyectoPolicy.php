<?php

namespace App\Policies;

use App\Enums\RolUsuario;
use App\Models\Proyecto;
use App\Models\Usuario;

// Clientes y proyectos: admin=LCEB, captura=LCE, consulta=L (sección 6).
class ProyectoPolicy
{
    public function viewAny(Usuario $user): bool
    {
        return true;
    }

    public function view(Usuario $user, Proyecto $proyecto): bool
    {
        return true;
    }

    public function create(Usuario $user): bool
    {
        return $user->rol !== RolUsuario::Consulta;
    }

    public function update(Usuario $user, Proyecto $proyecto): bool
    {
        return $user->rol !== RolUsuario::Consulta;
    }

    public function delete(Usuario $user, Proyecto $proyecto): bool
    {
        return $user->rol === RolUsuario::Admin;
    }

    public function restore(Usuario $user, Proyecto $proyecto): bool
    {
        return $user->rol === RolUsuario::Admin;
    }
}
