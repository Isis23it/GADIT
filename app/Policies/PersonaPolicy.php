<?php

namespace App\Policies;

use App\Enums\RolUsuario;
use App\Models\Persona;
use App\Models\Usuario;

// Personas: admin=LCEB, captura=L, consulta=L (sección 6).
class PersonaPolicy
{
    public function viewAny(Usuario $user): bool
    {
        return true;
    }

    public function view(Usuario $user, Persona $persona): bool
    {
        return true;
    }

    public function create(Usuario $user): bool
    {
        return $user->rol === RolUsuario::Admin;
    }

    public function update(Usuario $user, Persona $persona): bool
    {
        return $user->rol === RolUsuario::Admin;
    }

    public function delete(Usuario $user, Persona $persona): bool
    {
        return $user->rol === RolUsuario::Admin;
    }

    public function restore(Usuario $user, Persona $persona): bool
    {
        return $user->rol === RolUsuario::Admin;
    }
}
