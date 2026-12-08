<?php

namespace App\Policies;

use App\Enums\RolUsuario;
use App\Models\Cobro;
use App\Models\Usuario;

// Cobros: admin=LCEB, captura=LCE, consulta=L (sección 6). Borrar (borrado lógico) y restaurar son del admin (RN-20).
class CobroPolicy
{
    public function viewAny(Usuario $user): bool
    {
        return true;
    }

    public function view(Usuario $user, Cobro $cobro): bool
    {
        return true;
    }

    public function create(Usuario $user): bool
    {
        return $user->rol !== RolUsuario::Consulta;
    }

    public function update(Usuario $user, Cobro $cobro): bool
    {
        return $user->rol !== RolUsuario::Consulta;
    }

    public function delete(Usuario $user, Cobro $cobro): bool
    {
        return $user->rol === RolUsuario::Admin;
    }

    public function restore(Usuario $user, Cobro $cobro): bool
    {
        return $user->rol === RolUsuario::Admin;
    }
}
