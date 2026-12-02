<?php

namespace App\Livewire\Concerns;

use App\Exceptions\ReglaDeNegocioException;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;

/**
 * Borrado con confirmación, motivo opcional y «Deshacer» (RF-06, RN-20, RN-21).
 *
 * El componente que lo use define modeloBorrable() y un método público que llama a borrarRegistro()
 * con la Action (o el borrado) correspondiente. La confirmación es <x-confirmar-borrado :motivo="true">.
 */
trait ConBorrado // @phpstan-ignore trait.unused (primer uso real en GAD-58; hoy solo lo usa el componente de prueba)
{
    /** Motivo opcional que escribe quien borra; va a bitacora.despues.motivo (RF-06). */
    public ?string $motivo = null;

    /** Texto de la regla de negocio que impidió borrar (RN-20), para mostrarlo en la pantalla. */
    public ?string $errorBorrado = null;

    /**
     * Ids borrados en esta pantalla que «Deshacer» puede restaurar. Solo el servidor los llena:
     * el cliente no puede pedir que se restaure un registro que no acaba de borrar.
     *
     * @var list<int>
     */
    #[Locked]
    public array $borrados = [];

    /** @return class-string<Model> */
    abstract protected function modeloBorrable(): string;

    /**
     * Autoriza con la Policy (delete), ejecuta el borrado y avisa «Eliminado» (RF-06).
     * El aviso ofrece «Deshacer» solo si el rol puede restaurar (RN-20).
     *
     * @param  \Closure(): mixed  $accion  Hace el borrado; debe usar eliminarConMotivo($this->motivo).
     */
    protected function borrarRegistro(Model $registro, \Closure $accion, ?string $modal = null): bool
    {
        Gate::authorize('delete', $registro);

        $this->errorBorrado = null;

        try {
            $accion();
        } catch (ReglaDeNegocioException $e) {
            $this->errorBorrado = $e->getMessage();

            return false;
        }

        $id = (int) $registro->getKey();
        $this->motivo = null;
        $this->borrados[] = $id;

        $aviso = ['tipo' => 'exito', 'mensaje' => 'Eliminado'];

        if (Gate::allows('restore', $registro)) {
            $aviso += ['enlace' => 'Deshacer', 'evento' => 'deshacer-borrado', 'datos' => ['id' => $id]];
        }

        $this->dispatch('aviso', ...$aviso);

        if ($modal !== null) {
            $this->dispatch('cerrar-modal', nombre: $modal);
        }

        return true;
    }

    /** «Deshacer» del aviso: restaura el registro si es uno de los que esta pantalla acaba de borrar. */
    #[On('deshacer-borrado')]
    public function deshacer(int $id): void
    {
        if (! in_array($id, $this->borrados, true)) {
            return;
        }

        $registro = $this->modeloBorrable()::query()->withTrashed()->findOrFail($id);

        Gate::authorize('restore', $registro);

        $registro->restore();
        $this->borrados = array_values(array_diff($this->borrados, [$id]));

        $this->dispatch('aviso', tipo: 'exito', mensaje: 'Restaurado');
    }
}
