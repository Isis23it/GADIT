<?php

namespace App\Policies;

use App\Enums\RolUsuario;
use App\Models\Proveedor;
use App\Models\Usuario;

// Proveedores y cuentas por pagar: admin=LCEB, captura=LCE, consulta=L (sección 6).
class ProveedorPolicy
{
    public function viewAny(Usuario $user): bool
    {
        return true;
    }

    public function view(Usuario $user, Proveedor $proveedor): bool
    {
        return true;
    }

    public function create(Usuario $user): bool
    {
        return $user->rol !== RolUsuario::Consulta;
    }

    public function update(Usuario $user, Proveedor $proveedor): bool
    {
        return $user->rol !== RolUsuario::Consulta;
    }

    public function delete(Usuario $user, Proveedor $proveedor): bool
    {
        return $user->rol === RolUsuario::Admin;
    }

    public function restore(Usuario $user, Proveedor $proveedor): bool
    {
        return $user->rol === RolUsuario::Admin;
    }
}
