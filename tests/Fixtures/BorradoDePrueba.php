<?php

namespace Tests\Fixtures;

use App\Exceptions\ReglaDeNegocioException;
use App\Livewire\Concerns\ConBorrado;
use App\Models\Gasto;
use Livewire\Component;

/** Pantalla mínima para probar ConBorrado y la confirmación de borrado (GAD-53). */
class BorradoDePrueba extends Component
{
    use ConBorrado;

    /** Si trae texto, la acción lanza esa regla de negocio. */
    public ?string $mensajeRegla = null;

    protected function modeloBorrable(): string
    {
        return Gasto::class;
    }

    public function eliminar(int $id): void
    {
        $gasto = Gasto::findOrFail($id);

        $this->borrarRegistro($gasto, function () use ($gasto): void {
            if ($this->mensajeRegla !== null) {
                throw new ReglaDeNegocioException($this->mensajeRegla);
            }

            $gasto->eliminarConMotivo($this->motivo);
        }, modal: 'borrar');
    }

    public function render(): string
    {
        return <<<'HTML'
        <div>
            <x-confirmar-borrado nombre="borrar" registro="Gasto" :motivo="true" wire:click="eliminar(1)">Resumen</x-confirmar-borrado>
        </div>
        HTML;
    }
}
