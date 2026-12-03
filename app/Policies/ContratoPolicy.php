<?php

namespace App\Policies;

use App\Enums\RolUsuario;
use App\Models\Contrato;
use App\Models\Usuario;

// Contratos: admin=LCEB, captura=LCE, consulta=L (sección 6).
class ContratoPolicy
{
    public function viewAny(Usuario $user): bool
    {
        return true;
    }

    public function view(Usuario $user, Contrato $contrato): bool
    {
        return true;
    }

    public function create(Usuario $user): bool
    {
        return $user->rol !== RolUsuario::Consulta;
    }

    public function update(Usuario $user, Contrato $contrato): bool
    {
        return $user->rol !== RolUsuario::Consulta;
    }

    public function delete(Usuario $user, Contrato $contrato): bool
    {
        return $user->rol === RolUsuario::Admin;
    }

    public function restore(Usuario $user, Contrato $contrato): bool
    {
        return $user->rol === RolUsuario::Admin;
    }
}
