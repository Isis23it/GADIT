<?php

namespace App\Models\Concerns;

use App\Enums\AccionBitacora;
use App\Models\Bitacora;
use Illuminate\Support\Facades\Auth;

trait Auditable
{
    /** Motivo del borrado en curso; solo vive durante eliminarConMotivo() (RF-06). */
    public ?string $motivoBitacora = null;

    /** Borra de forma lógica y deja el motivo opcional en bitacora.despues.motivo (RF-06). */
    public function eliminarConMotivo(?string $motivo): ?bool
    {
        $motivo = $motivo === null ? null : trim($motivo);
        $this->motivoBitacora = $motivo === '' ? null : $motivo;

        try {
            return $this->delete();
        } finally {
            $this->motivoBitacora = null;
        }
    }

    public static function bootAuditable(): void
    {
        static::created(fn ($m) => static::registrarBitacora($m, AccionBitacora::Crear));
        static::updated(fn ($m) => static::registrarBitacora($m, AccionBitacora::Editar));
        static::deleted(fn ($m) => static::registrarBitacora($m, AccionBitacora::Eliminar));
    }

    protected static function registrarBitacora(mixed $model, AccionBitacora $accion): void
    {
        $excluidos = ['password', 'remember_token', 'clabe', 'updated_at'];
        $dirty = $model->getDirty();

        [$antes, $despues] = match ($accion) {
            AccionBitacora::Crear => [
                null,
                array_merge(
                    static::filtrarAtributos($model->getAttributes(), $excluidos),
                    $model->motivoBitacora !== null ? ['motivo' => $model->motivoBitacora] : []
                ) ?: null,
            ],
            AccionBitacora::Editar => [
                static::filtrarAtributos(array_intersect_key($model->getOriginal(), $dirty), $excluidos) ?: null,
                array_merge(
                    static::filtrarAtributos($dirty, $excluidos),
                    $model->motivoBitacora !== null ? ['motivo' => $model->motivoBitacora] : []
                ) ?: null,
            ],
            AccionBitacora::Eliminar => [
                static::filtrarAtributos($model->getAttributes(), $excluidos) ?: null,
                $model->motivoBitacora !== null ? ['motivo' => $model->motivoBitacora] : null,
            ],
        };

        // Ignorar si el único cambio fue en campos excluidos (p.ej. solo updated_at)
        if ($accion === AccionBitacora::Editar && $antes === null && $despues === null) {
            return;
        }

        Bitacora::create([
            'usuario_id' => Auth::id(),  // null en consola (RN-21)
            'tabla' => $model->getTable(),
            'registro_id' => $model->getKey(),
            'accion' => $accion,
            'antes' => $antes,
            'despues' => $despues,
        ]);
    }

    /** @param  array<string, mixed>  $attrs
     * @param  list<string>  $excluidos
     * @return array<string, mixed> */
    protected static function filtrarAtributos(array $attrs, array $excluidos): array
    {
        return array_diff_key($attrs, array_flip($excluidos));
    }
}
