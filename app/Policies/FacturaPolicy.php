<?php

namespace App\Policies;

use App\Enums\RolUsuario;
use App\Models\Factura;
use App\Models\Usuario;

// Facturas: admin=LCEB (delete=cancelar, restore=reactivar), captura=LCE, consulta=L (sección 6).
class FacturaPolicy
{
    public function viewAny(Usuario $user): bool
    {
        return true;
    }

    public function view(Usuario $user, Factura $factura): bool
    {
        return true;
    }

    public function create(Usuario $user): bool
    {
        return $user->rol !== RolUsuario::Consulta;
    }

    public function update(Usuario $user, Factura $factura): bool
    {
        return $user->rol !== RolUsuario::Consulta;
    }

    public function delete(Usuario $user, Factura $factura): bool
    {
        return $user->rol === RolUsuario::Admin;
    }

    public function restore(Usuario $user, Factura $factura): bool
    {
        return $user->rol === RolUsuario::Admin;
    }
}
