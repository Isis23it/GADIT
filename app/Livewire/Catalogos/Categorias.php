<?php

namespace App\Livewire\Catalogos;

use App\Actions\Categorias\CrearCategoria;
use App\Actions\Categorias\EditarCategoria;
use App\Enums\GrupoCategoria;
use App\Livewire\Concerns\ConFormulario;
use App\Livewire\Concerns\ConListado;
use App\Models\Categoria;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * Categorías (RF-25): listado con búsqueda por nombre y filtros de grupo y estado, con el número de gastos
 * y su total; alta y edición en ventana modal y desactivar o reactivar (RN-24). Solo el admin escribe (§6).
 * Cambiar el grupo de una categoría existente pide confirmar, porque cambia los reportes anteriores.
 */
#[Layout('layouts.app', ['title' => 'Categorías'])]
class Categorias extends Component
{
    use ConFormulario, ConListado;

    /** Clave pública de la columna => columna de la tabla. */
    private const COLUMNAS = [
        'nombre' => 'nombre',
        'grupo' => 'grupo',
        'estado' => 'activa',
    ];

    #[Locked]
    public ?int $categoriaId = null;

    public string $nombre = '';

    public string $grupo = '';

    public bool $activa = true;

    /** Muestra el aviso de cambio de grupo y cambia el pie del modal a «Volver» y «Sí, cambiar…». */
    #[Locked]
    public bool $confirmandoGrupo = false;

    /** El admin ya confirmó el cambio de grupo que está en el formulario. */
    #[Locked]
    public bool $grupoConfirmado = false;

    /** Texto del aviso de cambio de grupo: se calcula una vez al pedir la confirmación, no en cada render. */
    #[Locked]
    public string $fraseConfirmacion = '';

    /** @return array<string, array<int, mixed>> */
    protected function rules(): array
    {
        return [
            'nombre' => ['required', 'string', 'max:80', Rule::unique('categorias', 'nombre')->ignore($this->categoriaId)],
            'grupo' => ['required', Rule::enum(GrupoCategoria::class)],
            'activa' => ['boolean'],
        ];
    }

    /** @return array<string, string> */
    protected function messages(): array
    {
        return [
            'nombre.unique' => 'Ya existe un registro con ese nombre',
            'grupo.required' => 'Elige un grupo',
            'grupo.enum' => 'Elige un grupo',
        ];
    }

    /** @return array<string, string> */
    protected function validationAttributes(): array
    {
        return [
            'nombre' => 'nombre',
            'grupo' => 'grupo',
        ];
    }

    /** Abre el formulario vacío (alta) o con la categoría indicada (edición). */
    public function abrir(?int $id = null): void
    {
        $categoria = $id === null ? null : Categoria::findOrFail($id);

        if ($categoria === null) {
            Gate::authorize('create', Categoria::class);
        } else {
            Gate::authorize('update', $categoria);
        }

        $this->abrirFormulario($categoria);
        $this->categoriaId = $id;
        $this->nombre = $categoria === null ? '' : $categoria->nombre;
        $this->grupo = $categoria === null ? '' : $categoria->grupo->value;
        $this->activa = $categoria === null ? true : $categoria->activa;
        $this->confirmandoGrupo = false;
        $this->grupoConfirmado = false;

        $this->dispatch('abrir-modal', nombre: 'categoria');
    }

    /** Elegir otro grupo invalida el aviso y la confirmación anteriores. */
    public function updatedGrupo(): void
    {
        $this->confirmandoGrupo = false;
        $this->grupoConfirmado = false;
    }

    public function guardar(): void
    {
        $this->prepararGuardado();

        if ($this->pideConfirmarGrupo()) {
            return;
        }

        $this->guardarFormulario($this->accion(), modal: 'categoria');
    }

    public function guardarYCapturarOtro(): void
    {
        $this->prepararGuardado();

        if ($this->pideConfirmarGrupo()) {
            return;
        }

        $this->guardarFormulario($this->accion(), capturarOtro: true, modal: 'categoria');
    }

    /** «Sí, cambiar el grupo y guardar»: marca la confirmación y guarda. */
    public function confirmarCambioDeGrupo(): void
    {
        $this->grupoConfirmado = true;
        $this->guardar();
    }

    /** «Volver»: cierra el aviso y deja el formulario como estaba. */
    public function cancelarCambioDeGrupo(): void
    {
        $this->confirmandoGrupo = false;
        $this->grupoConfirmado = false;
    }

    /** Desactiva o reactiva una categoría (RN-24). Lo ya registrado no cambia. */
    public function alternarActivo(int $id): void
    {
        $categoria = Categoria::findOrFail($id);

        Gate::authorize('delete', $categoria);

        $nuevo = ! $categoria->activa;

        (new EditarCategoria)->handle($categoria, (string) $categoria->getAttribute('updated_at'), ['activa' => $nuevo]);

        $this->dispatch('aviso', tipo: 'exito', mensaje: $nuevo ? 'Categoría reactivada' : 'Categoría desactivada');
    }

    /**
     * Al editar con otro grupo, valida y muestra el aviso en vez de guardar (RF-25).
     * Devuelve true si hay que esperar la confirmación.
     */
    private function pideConfirmarGrupo(): bool
    {
        if ($this->categoriaId === null || $this->grupoConfirmado) {
            return false;
        }

        if (Categoria::findOrFail($this->categoriaId)->grupo->value === $this->grupo) {
            return false;
        }

        $this->validate();
        $this->fraseConfirmacion = self::fraseDeGastos(Categoria::withCount('gastos')->findOrFail($this->categoriaId)->gastos_count);
        $this->confirmandoGrupo = true;

        return true;
    }

    /** Autoriza antes de validar y deja el nombre sin espacios sobrantes (RN-26). */
    private function prepararGuardado(): void
    {
        if ($this->categoriaId === null) {
            Gate::authorize('create', Categoria::class);
        } else {
            Gate::authorize('update', Categoria::findOrFail($this->categoriaId));
        }

        $this->nombre = trim($this->nombre);
    }

    private function accion(): \Closure
    {
        return function (array $datos): void {
            $columnas = [
                'nombre' => $datos['nombre'],
                'grupo' => $datos['grupo'],
                'activa' => $datos['activa'],
            ];

            if ($this->categoriaId === null) {
                (new CrearCategoria)->handle($columnas);

                return;
            }

            (new EditarCategoria)->handle(Categoria::findOrFail($this->categoriaId), (string) $this->actualizadoEn, $columnas);
        };
    }

    /** Deja el formulario vacío sin perder la búsqueda, el orden ni los filtros del listado. */
    protected function reiniciarFormulario(): void
    {
        $this->resetExcept('buscar', 'orden', 'direccion', 'porPagina', 'filtros', 'paginators');
        $this->resetValidation();
    }

    private static function fraseDeGastos(int $gastos): string
    {
        return match (true) {
            $gastos === 0 => 'no tiene gastos',
            $gastos === 1 => 'tiene 1 gasto',
            default => "tiene {$gastos} gastos",
        };
    }

    public function render(): View
    {
        $consulta = Categoria::query()->withCount('gastos')->withSum('gastos', 'importe_con_iva');

        $this->aplicarBusqueda($consulta, ['nombre']);

        $fichas = [];

        $estado = $this->filtro('estado', ['activa', 'inactiva']);
        if ($estado !== null) {
            $consulta->where('activa', $estado === 'activa');
            $fichas['estado'] = 'Estado: '.($estado === 'activa' ? 'Activa' : 'Inactiva');
        }

        $grupo = $this->filtro('grupo', array_map(fn (GrupoCategoria $g): string => $g->value, GrupoCategoria::cases()));
        if ($grupo !== null) {
            $consulta->where('grupo', $grupo);
            $fichas['grupo'] = 'Grupo: '.GrupoCategoria::from($grupo)->label();
        }

        $this->aplicarOrden($consulta, self::COLUMNAS, 'nombre');

        return view('livewire.catalogos.categorias', [
            'categorias' => $consulta->paginate($this->tamanoPagina()),
            'grupos' => GrupoCategoria::cases(),
            'ordenActivo' => $this->columnaDeOrden(self::COLUMNAS, 'nombre'),
            'fichas' => $fichas,
            'hayFiltros' => $this->hayFiltrosActivos(),
        ]);
    }
}
