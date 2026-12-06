<?php

namespace App\Policies;

use App\Enums\EstatusRevision;
use App\Enums\RolUsuario;
use App\Models\Gasto;
use App\Models\Usuario;

class GastoPolicy
{
    public function viewAny(Usuario $user): bool
    {
        return true;
    }

    // Capturar: admin y captura (sección 6: consulta solo lee)
    public function create(Usuario $user): bool
    {
        return $user->rol !== RolUsuario::Consulta;
    }

    // Todos los roles ven gastos (sección 6: L C B)
    public function view(Usuario $user, Gasto $gasto): bool
    {
        return true;
    }

    // Editar: admin siempre; captura solo si el gasto no está revisado (sección 6, RN-12).
    public function update(Usuario $user, Gasto $gasto): bool
    {
        return match ($user->rol) {
            RolUsuario::Admin => true,
            RolUsuario::Captura => $gasto->estatus_revision !== EstatusRevision::Revisado,
            RolUsuario::Consulta => false,
        };
    }

    // Eliminar (borrado lógico) y restaurar: solo admin (sección 6, RN-20)
    public function delete(Usuario $user, Gasto $gasto): bool
    {
        return $user->rol === RolUsuario::Admin;
    }

    public function restore(Usuario $user, Gasto $gasto): bool
    {
        return $user->rol === RolUsuario::Admin;
    }
}
