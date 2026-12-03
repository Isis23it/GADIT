<?php

namespace App\Livewire\Catalogos;

use App\Actions\Clientes\CrearCliente;
use App\Actions\Clientes\EditarCliente;
use App\Enums\EstatusProyecto;
use App\Livewire\Concerns\ConFormulario;
use App\Livewire\Concerns\ConListado;
use App\Models\Cliente;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * Clientes (RF-20): listado con búsqueda por nombre y filtro de estado, alta y edición en ventana modal
 * (RF-02) y desactivar o reactivar (RN-24). Clientes no usa borrado lógico: «borrar» es desactivar,
 * que en la matriz de la sección 6 es la B y solo la tiene el admin.
 */
#[Layout('layouts.app', ['title' => 'Clientes'])]
class Clientes extends Component
{
    use ConFormulario, ConListado;

    /** Clave pública de la columna => columna de la tabla. */
    private const COLUMNAS = [
        'nombre' => 'nombre',
        'rfc' => 'rfc',
        'contacto' => 'contacto',
        'estado' => 'activo',
    ];

    #[Locked]
    public ?int $clienteId = null;

    public string $nombre = '';

    public ?string $rfc = null;

    public ?string $contacto = null;

    public bool $activo = true;

    /** @return array<string, array<int, mixed>> */
    protected function rules(): array
    {
        return [
            'nombre' => ['required', 'string', 'max:120', Rule::unique('clientes', 'nombre')->ignore($this->clienteId)],
            'rfc' => ['nullable', 'string', 'regex:/^[A-ZÑ&]{3,4}\d{6}[A-Z0-9]{3}$/u'],
            'contacto' => ['nullable', 'string', 'max:120'],
            'activo' => ['boolean'],
        ];
    }

    /** @return array<string, string> */
    protected function messages(): array
    {
        return [
            'nombre.unique' => 'Ya existe un registro con ese nombre',
            'rfc.regex' => 'El RFC debe tener 12 o 13 caracteres con el formato del SAT',
        ];
    }

    /** Abre el formulario vacío (alta) o con el cliente indicado (edición). */
    public function abrir(?int $id = null): void
    {
        $cliente = $id === null ? null : Cliente::findOrFail($id);

        if ($cliente === null) {
            Gate::authorize('create', Cliente::class);
        } else {
            Gate::authorize('update', $cliente);
        }

        $this->abrirFormulario($cliente);
        $this->clienteId = $id;
        $this->nombre = $cliente === null ? '' : $cliente->nombre;
        $this->rfc = $cliente?->rfc;
        $this->contacto = $cliente?->contacto;
        $this->activo = $cliente === null ? true : $cliente->activo;

        $this->dispatch('abrir-modal', nombre: 'cliente');
    }

    public function guardar(): void
    {
        $this->prepararGuardado();
        $this->guardarFormulario($this->accion(), modal: 'cliente');
    }

    public function guardarYCapturarOtro(): void
    {
        $this->prepararGuardado();
        $this->guardarFormulario($this->accion(), capturarOtro: true, modal: 'cliente');
    }

    /** Desactiva o reactiva un cliente (RN-24). Lo ya registrado no cambia. */
    public function alternarActivo(int $id): void
    {
        $cliente = Cliente::findOrFail($id);

        Gate::authorize('delete', $cliente);

        $nuevo = ! $cliente->activo;

        (new EditarCliente)->handle($cliente, (string) $cliente->getAttribute('updated_at'), ['activo' => $nuevo]);

        $this->dispatch('aviso', tipo: 'exito', mensaje: $nuevo ? 'Cliente reactivado' : 'Cliente desactivado');
    }

    /** Autoriza antes de validar y deja los textos sin espacios sobrantes, con el RFC en mayúsculas (RN-26). */
    private function prepararGuardado(): void
    {
        if ($this->clienteId === null) {
            Gate::authorize('create', Cliente::class);
        } else {
            Gate::authorize('update', Cliente::findOrFail($this->clienteId));
        }

        $this->nombre = trim($this->nombre);
        $this->rfc = $this->limpio($this->rfc, mayusculas: true);
        $this->contacto = $this->limpio($this->contacto);
    }

    private function limpio(?string $valor, bool $mayusculas = false): ?string
    {
        $valor = trim((string) $valor);

        if ($valor === '') {
            return null;
        }

        return $mayusculas ? mb_strtoupper($valor) : $valor;
    }

    /** Solo quien puede desactivar (B de la matriz) cambia el estado; para los demás el campo no cuenta. */
    private function puedeCambiarEstado(): bool
    {
        return Gate::allows('delete', new Cliente);
    }

    private function accion(): \Closure
    {
        return function (array $datos): void {
            if (! $this->puedeCambiarEstado()) {
                unset($datos['activo']);
            }

            if ($this->clienteId === null) {
                (new CrearCliente)->handle($datos + ['activo' => true]);

                return;
            }

            (new EditarCliente)->handle(Cliente::findOrFail($this->clienteId), (string) $this->actualizadoEn, $datos);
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
        $consulta = Cliente::query()->withCount([
            'proyectos as proyectos_activos' => fn ($proyectos) => $proyectos->where('estatus', EstatusProyecto::EnProceso),
        ]);

        $this->aplicarBusqueda($consulta, ['nombre']);

        $fichas = [];

        $estado = $this->filtro('estado', ['activo', 'inactivo']);
        if ($estado !== null) {
            $consulta->where('activo', $estado === 'activo');
            $fichas['estado'] = 'Estado: '.($estado === 'activo' ? 'Activo' : 'Inactivo');
        }

        $this->aplicarOrden($consulta, self::COLUMNAS, 'nombre');

        return view('livewire.catalogos.clientes', [
            'clientes' => $consulta->paginate($this->tamanoPagina()),
            'ordenActivo' => $this->columnaDeOrden(self::COLUMNAS, 'nombre'),
            'fichas' => $fichas,
            'hayFiltros' => $this->hayFiltrosActivos(),
        ]);
    }
}
