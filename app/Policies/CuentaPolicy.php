<?php

namespace App\Policies;

use App\Enums\RolUsuario;
use App\Models\Cuenta;
use App\Models\Usuario;

// Cuentas: admin=LCEB, captura=sin acceso (elige cuentas via selector, no pantalla), consulta=L (sección 6).
class CuentaPolicy
{
    public function viewAny(Usuario $user): bool
    {
        return $user->rol !== RolUsuario::Captura;
    }

    public function view(Usuario $user, Cuenta $cuenta): bool
    {
        return $user->rol !== RolUsuario::Captura;
    }

    public function create(Usuario $user): bool
    {
        return $user->rol === RolUsuario::Admin;
    }

    public function update(Usuario $user, Cuenta $cuenta): bool
    {
        return $user->rol === RolUsuario::Admin;
    }

    public function delete(Usuario $user, Cuenta $cuenta): bool
    {
        return $user->rol === RolUsuario::Admin;
    }

    public function restore(Usuario $user, Cuenta $cuenta): bool
    {
        return $user->rol === RolUsuario::Admin;
    }
}
