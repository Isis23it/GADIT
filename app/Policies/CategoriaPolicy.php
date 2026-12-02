<?php

namespace App\Policies;

use App\Enums\RolUsuario;
use App\Models\Categoria;
use App\Models\Usuario;

// Categorías: admin=LCEB, captura=L, consulta=L (sección 6).
class CategoriaPolicy
{
    public function viewAny(Usuario $user): bool
    {
        return true;
    }

    public function view(Usuario $user, Categoria $categoria): bool
    {
        return true;
    }

    public function create(Usuario $user): bool
    {
        return $user->rol === RolUsuario::Admin;
    }

    public function update(Usuario $user, Categoria $categoria): bool
    {
        return $user->rol === RolUsuario::Admin;
    }

    public function delete(Usuario $user, Categoria $categoria): bool
    {
        return $user->rol === RolUsuario::Admin;
    }

    public function restore(Usuario $user, Categoria $categoria): bool
    {
        return $user->rol === RolUsuario::Admin;
    }
}
