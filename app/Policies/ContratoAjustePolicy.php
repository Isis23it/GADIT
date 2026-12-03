<?php

namespace App\Policies;

use App\Enums\RolUsuario;
use App\Models\ContratoAjuste;
use App\Models\Usuario;

// Ajustes de contrato: admin=LCEB, captura=LCE, consulta=L (sección 6).
class ContratoAjustePolicy
{
    public function viewAny(Usuario $user): bool
    {
        return true;
    }

    public function view(Usuario $user, ContratoAjuste $ajuste): bool
    {
        return true;
    }

    public function create(Usuario $user): bool
    {
        return $user->rol !== RolUsuario::Consulta;
    }

    public function update(Usuario $user, ContratoAjuste $ajuste): bool
    {
        return $user->rol !== RolUsuario::Consulta;
    }

    public function delete(Usuario $user, ContratoAjuste $ajuste): bool
    {
        return $user->rol === RolUsuario::Admin;
    }
}
