<?php

namespace App\Policies;

use App\Enums\RolUsuario;
use App\Models\Gasto;
use App\Models\Usuario;

class GastoPolicy
{
    // Todos los roles ven gastos (sección 6: L C B)
    public function view(Usuario $user, Gasto $gasto): bool
    {
        return true;
    }

    // Editar: admin siempre; captura solo si el gasto no está revisado (sección 6, RN-12).
    // La columna estatus_revision llega con los modelos de gastos (GAD-69): mientras no exista el atributo es null y no restringe.
    public function update(Usuario $user, Gasto $gasto): bool
    {
        return match ($user->rol) {
            RolUsuario::Admin => true,
            RolUsuario::Captura => $gasto->getAttribute('estatus_revision') !== 'revisado',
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
