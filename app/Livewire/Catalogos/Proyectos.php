<?php

namespace App\Livewire\Catalogos;

use App\Actions\Proyectos\CrearProyecto;
use App\Actions\Proyectos\EditarProyecto;
use App\Enums\EstatusProyecto;
use App\Livewire\Concerns\ConFormulario;
use App\Livewire\Concerns\ConListado;
use App\Models\Cliente;
use App\Models\Proyecto;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * Proyectos (RF-21): listado con búsqueda por nombre o código y filtro de estatus, alta y edición en
 * ventana modal. Contratado sale de v_contratos_resumen y gastado de v_rentabilidad_proyecto.
 * Un proyecto no se da de baja: su ciclo de vida es el estatus (en proceso, terminado, suspendido).
 */
#[Layout('layouts.app', ['title' => 'Proyectos'])]
class Proyectos extends Component
{
    use ConFormulario, ConListado;

    /** Clave pública de la columna => columna de la tabla. */
    private const COLUMNAS = [
        'codigo' => 'codigo',
        'nombre' => 'nombre',
        'estatus' => 'estatus',
        'inicio' => 'fecha_inicio',
        'fin' => 'fecha_fin',
    ];

    #[Locked]
    public ?int $proyectoId = null;

    public int|string|null $clienteId = null;

    public ?string $codigo = null;

    public string $nombre = '';

    public ?string $ubicacion = null;

    public string $estatus = 'en_proceso';

    public ?string $fechaInicio = null;

    public ?string $fechaFin = null;

    public ?string $notas = null;

    /** @return array<string, mixed> */
    protected function rules(): array
    {
        $original = $this->proyectoId === null ? null : Proyecto::whereKey($this->proyectoId)->value('cliente_id');

        return [
            'clienteId' => ['required', Rule::exists('clientes', 'id')->where(
                fn ($q) => $q->where(fn ($q) => $q->where('activo', true)->when($original, fn ($q) => $q->orWhere('id', $original)))
            )],
            'codigo' => ['nullable', 'string', 'max:30', Rule::unique('proyectos', 'codigo')->ignore($this->proyectoId)],
            'nombre' => ['required', 'string', 'max:160'],
            'ubicacion' => ['nullable', 'string', 'max:160'],
            'estatus' => ['required', Rule::enum(EstatusProyecto::class)],
            'fechaInicio' => ['nullable', 'date'],
            'fechaFin' => ['nullable', 'date', ...($this->fechaInicio ? ['after_or_equal:fechaInicio'] : [])],
            'notas' => ['nullable', 'string', 'max:255'],
        ];
    }

    /** @return array<string, string> */
    protected function messages(): array
    {
        return [
            'clienteId.required' => 'Elige un cliente',
            'clienteId.exists' => 'Elige un cliente activo',
            'codigo.unique' => 'Ya existe un registro con ese código',
            'fechaFin.after_or_equal' => 'La fecha de fin no puede ser menor que la de inicio',
        ];
    }

    /** @return array<string, string> */
    protected function validationAttributes(): array
    {
        return [
            'clienteId' => 'cliente',
            'codigo' => 'código',
            'ubicacion' => 'ubicación',
            'fechaInicio' => 'fecha de inicio',
            'fechaFin' => 'fecha de fin',
        ];
    }

    /** Abre el formulario vacío (alta) o con el proyecto indicado (edición). */
    public function abrir(?int $id = null): void
    {
        $proyecto = $id === null ? null : Proyecto::findOrFail($id);

        if ($proyecto === null) {
            Gate::authorize('create', Proyecto::class);
        } else {
            Gate::authorize('update', $proyecto);
        }

        $this->abrirFormulario($proyecto);
        $this->proyectoId = $id;
        $this->clienteId = $proyecto?->cliente_id;
        $this->codigo = $proyecto?->codigo;
        $this->nombre = $proyecto === null ? '' : $proyecto->nombre;
        $this->ubicacion = $proyecto?->ubicacion;
        $this->estatus = $proyecto === null ? EstatusProyecto::EnProceso->value : $proyecto->estatus->value;
        $this->fechaInicio = $proyecto?->fecha_inicio?->toDateString();
        $this->fechaFin = $proyecto?->fecha_fin?->toDateString();
        $this->notas = $proyecto?->notas;

        $this->dispatch('abrir-modal', nombre: 'proyecto');
    }

    public function guardar(): void
    {
        $this->prepararGuardado();
        $this->guardarFormulario($this->accion(), modal: 'proyecto');
    }

    public function guardarYCapturarOtro(): void
    {
        $this->prepararGuardado();
        $this->guardarFormulario($this->accion(), capturarOtro: true, modal: 'proyecto');
    }

    /** Autoriza antes de validar y deja los textos sin espacios sobrantes (RN-26). */
    private function prepararGuardado(): void
    {
        if ($this->proyectoId === null) {
            Gate::authorize('create', Proyecto::class);
        } else {
            Gate::authorize('update', Proyecto::findOrFail($this->proyectoId));
        }

        $this->nombre = trim($this->nombre);
        $this->clienteId = $this->clienteId === '' ? null : $this->clienteId;
        $this->codigo = $this->limpio($this->codigo);
        $this->ubicacion = $this->limpio($this->ubicacion);
        $this->fechaInicio = $this->limpio($this->fechaInicio);
        $this->fechaFin = $this->limpio($this->fechaFin);
        $this->notas = $this->limpio($this->notas);
    }

    private function limpio(?string $valor): ?string
    {
        $valor = trim((string) $valor);

        return $valor === '' ? null : $valor;
    }

    private function accion(): \Closure
    {
        return function (array $datos): void {
            $atributos = [
                'cliente_id' => (int) $datos['clienteId'],
                'codigo' => $datos['codigo'] ?? null,
                'nombre' => $datos['nombre'],
                'ubicacion' => $datos['ubicacion'] ?? null,
                'estatus' => $datos['estatus'],
                'fecha_inicio' => $datos['fechaInicio'] ?? null,
                'fecha_fin' => $datos['fechaFin'] ?? null,
                'notas' => $datos['notas'] ?? null,
            ];

            if ($this->proyectoId === null) {
                (new CrearProyecto)->handle($atributos);

                return;
            }

            (new EditarProyecto)->handle(Proyecto::findOrFail($this->proyectoId), (string) $this->actualizadoEn, $atributos);
        };
    }

    /** Deja el formulario vacío sin perder la búsqueda, el orden ni los filtros del listado. */
    protected function reiniciarFormulario(): void
    {
        $this->resetExcept('buscar', 'orden', 'direccion', 'porPagina', 'filtros', 'paginators');
        $this->resetValidation();
    }

    public function render(): View
    {
        $consulta = Proyecto::query()
            ->with('cliente:id,nombre')
            ->withSum('contratosResumen as contratado', 'contratado')
            // «rentabilidad» es HasOne (una fila por proyecto, ya precalculada en la vista):
            // el withSum suma esa única fila a propósito, para traer «gastado» en la misma consulta.
            // «contratosResumen» sí es HasMany (un contrato por fila), por eso ahí suma de verdad.
            ->withSum('rentabilidad as gastado', 'gastos_con_iva');

        $this->aplicarBusqueda($consulta, ['nombre', 'codigo']);

        $fichas = [];

        $estatus = $this->filtro('estatus', array_column(EstatusProyecto::cases(), 'value'));
        if ($estatus !== null) {
            $consulta->where('estatus', $estatus);
            $fichas['estatus'] = 'Estatus: '.EstatusProyecto::from($estatus)->label();
        }

        $this->aplicarOrden($consulta, self::COLUMNAS, 'nombre');

        $clientes = Cliente::query()
            ->where('activo', true)
            ->when($this->clienteId, fn ($q) => $q->orWhere('id', $this->clienteId))
            ->orderBy('nombre')
            ->get(['id', 'nombre']);

        return view('livewire.catalogos.proyectos', [
            'proyectos' => $consulta->paginate($this->tamanoPagina()),
            'clientesDisponibles' => $clientes,
            'estatusOpciones' => EstatusProyecto::cases(),
            'ordenActivo' => $this->columnaDeOrden(self::COLUMNAS, 'nombre'),
            'fichas' => $fichas,
            'hayFiltros' => $this->hayFiltrosActivos(),
        ]);
    }
}
