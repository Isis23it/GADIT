<?php

namespace App\Livewire\Concerns;

use App\Actions\Gastos\AccionMasivaGastos;
use App\Exceptions\ReglaDeNegocioException;
use App\Models\Gasto;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Locked;

/**
 * Casillas de selección y barra de acciones masivas del listado de gastos (RF-32): hasta 500 filas,
 * cada acción con una confirmación que dice cuántos registros afecta.
 */
trait ConAccionesMasivas
{
    /**
     * Ids marcados con la casilla; llegan del navegador y la Action vuelve a revisar todo.
     *
     * @var list<int|string>
     */
    public array $seleccion = [];

    /** Acción que espera confirmación (una de las constantes de AccionMasivaGastos). */
    #[Locked]
    public ?string $accionMasiva = null;

    public int|string|null $proyectoMasivo = null;

    public int|string|null $categoriaMasiva = null;

    public ?string $motivoMasivo = null;

    public ?string $errorMasivo = null;

    /** @return list<int> */
    protected function idsSeleccionados(): array
    {
        return array_values(array_unique(array_map('intval', $this->seleccion)));
    }

    /** @param  list<int|string>  $ids */
    public function seleccionarPagina(array $ids): void
    {
        $this->seleccion = array_values(array_unique([...$this->idsSeleccionados(), ...array_map('intval', $ids)]));
    }

    public function limpiarSeleccion(): void
    {
        $this->seleccion = [];
    }

    /** Abre la confirmación de una acción; antes revisa que haya selección y que el rol pueda. */
    public function prepararAccionMasiva(string $accion): void
    {
        Gate::authorize('create', Gasto::class);

        if (in_array($accion, [AccionMasivaGastos::REVISADO, AccionMasivaGastos::ELIMINAR], true)) {
            Gate::authorize('delete', new Gasto);
        }

        $this->errorMasivo = null;

        if ($this->idsSeleccionados() === []) {
            $this->dispatch('aviso', tipo: 'error', mensaje: 'Elige al menos un gasto');

            return;
        }

        if (count($this->idsSeleccionados()) > AccionMasivaGastos::MAXIMO) {
            $this->dispatch('aviso', tipo: 'error', mensaje: 'Solo se pueden elegir hasta '.AccionMasivaGastos::MAXIMO.' gastos a la vez');

            return;
        }

        $this->accionMasiva = $accion;
        $this->proyectoMasivo = null;
        $this->categoriaMasiva = null;
        $this->motivoMasivo = null;
        $this->dispatch('abrir-modal', nombre: 'accion-masiva');
    }

    public function confirmarAccionMasiva(): void
    {
        if ($this->accionMasiva === null) {
            return;
        }

        $usuario = Auth::user();
        abort_if($usuario === null, 401);

        $parametros = [
            'proyecto_id' => $this->proyectoMasivo,
            'categoria_id' => $this->categoriaMasiva,
            'motivo' => $this->motivoMasivo,
        ];

        try {
            $resultado = (new AccionMasivaGastos)->handle($usuario, $this->accionMasiva, $this->idsSeleccionados(), $parametros);
        } catch (ReglaDeNegocioException $e) {
            $this->errorMasivo = $e->getMessage();

            return;
        }

        $mensaje = $resultado['afectados'] === 1 ? 'Se actualizó 1 gasto' : 'Se actualizaron '.$resultado['afectados'].' gastos';

        if ($resultado['omitidos'] > 0) {
            $mensaje .= ' · '.$resultado['omitidos'].($resultado['omitidos'] === 1 ? ' omitido' : ' omitidos').' (revisados o ya no existen)';
        }

        $this->seleccion = [];
        $this->accionMasiva = null;
        $this->errorMasivo = null;
        $this->dispatch('aviso', tipo: 'exito', mensaje: $mensaje);
        $this->dispatch('cerrar-modal', nombre: 'accion-masiva');
    }
}
