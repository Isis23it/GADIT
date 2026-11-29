<?php

namespace App\Policies;

use App\Enums\RolUsuario;
use App\Models\Adjunto;
use App\Models\Usuario;

/** Adjuntos: ver y subir dependen del registro padre; borrar es solo del admin (sección 6, RF-34). */
class AdjuntoPolicy
{
    public function delete(Usuario $user, Adjunto $adjunto): bool
    {
        return $user->rol === RolUsuario::Admin;
    }
}
