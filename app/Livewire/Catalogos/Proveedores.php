<?php

namespace App\Livewire\Catalogos;

use App\Actions\Proveedores\CrearProveedor;
use App\Actions\Proveedores\EditarProveedor;
use App\Livewire\Concerns\ConFormulario;
use App\Livewire\Concerns\ConListado;
use App\Models\Proveedor;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * Proveedores (RF-23): listado con búsqueda por nombre, filtro de estado y saldo por pagar, alta y edición en
 * ventana modal (RF-02) y desactivar o reactivar (RN-24). Proveedores no usa borrado lógico: «borrar» es
 * desactivar, que en la matriz de la sección 6 es la B y solo la tiene el admin. Los datos bancarios son
 * GAD-117 y las cuentas por pagar GAD-122.
 */
#[Layout('layouts.app', ['title' => 'Proveedores'])]
class Proveedores extends Component
{
    use ConFormulario, ConListado;

    /** Clave pública de la columna => columna de la tabla. */
    private const COLUMNAS = [
        'nombre' => 'nombre',
        'rfc' => 'rfc',
        'telefono' => 'telefono',
        'credito' => 'dias_credito',
        'saldo' => 'saldo_por_pagar',
        'estado' => 'activo',
    ];

    #[Locked]
    public ?int $proveedorId = null;

    /** Caché por petición del proveedor en edición (no se guarda entre peticiones). */
    private ?Proveedor $proveedorCargado = null;

    public string $nombre = '';

    public ?string $rfc = null;

    public ?string $telefono = null;

    /** Texto del campo; se convierte a entero al guardar. */
    public ?string $diasCredito = null;

    public bool $activo = true;

    public ?string $notas = null;

    /** @return array<string, array<int, mixed>> */
    protected function rules(): array
    {
        return [
            'nombre' => ['required', 'string', 'max:140', Rule::unique('proveedores', 'nombre')->ignore($this->proveedorId)],
            'rfc' => ['nullable', 'string', 'regex:/^[A-ZÑ&]{3,4}\d{6}[A-Z0-9]{3}$/u'],
            'telefono' => ['nullable', 'string', 'max:30'],
            'diasCredito' => ['nullable', 'integer', 'min:0', 'max:365'],
            // Desactivar desde el formulario aplica el mismo bloqueo de RN-24 que el botón de la fila.
            // Un proveedor nuevo aún no tiene cuentas por pagar, así que darlo de alta inactivo no se bloquea.
            'activo' => ['boolean', function (string $atributo, mixed $valor, \Closure $fallar): void {
                if ($valor !== false || $this->proveedorId === null) {
                    return;
                }

                $proveedor = $this->proveedorEnEdicion();
                $motivos = $proveedor->activo ? $proveedor->bloqueosParaDesactivar() : [];

                if ($motivos !== []) {
                    $fallar(self::mensajeDeBloqueo($motivos));
                }
            }],
            'notas' => ['nullable', 'string', 'max:255'],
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

    /** @return array<string, string> */
    protected function validationAttributes(): array
    {
        return [
            'nombre' => 'nombre',
            'telefono' => 'teléfono',
            'diasCredito' => 'días de crédito',
            'notas' => 'notas',
        ];
    }

    /** @param  list<string>  $motivos */
    private static function mensajeDeBloqueo(array $motivos): string
    {
        return 'No se puede desactivar: '.implode(' y ', $motivos);
    }

    /** Abre el formulario vacío (alta) o con el proveedor indicado (edición). */
    public function abrir(?int $id = null): void
    {
        $proveedor = $id === null ? null : Proveedor::findOrFail($id);

        if ($proveedor === null) {
            Gate::authorize('create', Proveedor::class);
        } else {
            Gate::authorize('update', $proveedor);
        }

        $this->abrirFormulario($proveedor);
        $this->proveedorId = $id;
        $this->nombre = $proveedor === null ? '' : $proveedor->nombre;
        $this->rfc = $proveedor?->rfc;
        $this->telefono = $proveedor?->telefono;
        $this->diasCredito = $proveedor?->dias_credito === null ? null : (string) $proveedor->dias_credito;
        $this->activo = $proveedor === null ? true : $proveedor->activo;
        $this->notas = $proveedor?->notas;

        $this->dispatch('abrir-modal', nombre: 'proveedor');
    }

    public function guardar(): void
    {
        $this->prepararGuardado();
        $this->guardarFormulario($this->accion(), modal: 'proveedor');
    }

    public function guardarYCapturarOtro(): void
    {
        $this->prepararGuardado();
        $this->guardarFormulario($this->accion(), capturarOtro: true, modal: 'proveedor');
    }

    /** Desactiva o reactiva un proveedor (RN-24). Lo ya registrado no cambia. */
    public function alternarActivo(int $id): void
    {
        $proveedor = Proveedor::findOrFail($id);

        Gate::authorize('delete', $proveedor);

        if ($proveedor->activo) {
            $motivos = $proveedor->bloqueosParaDesactivar();

            if ($motivos !== []) {
                $this->dispatch('aviso', tipo: 'error', mensaje: self::mensajeDeBloqueo($motivos));

                return;
            }
        }

        $nuevo = ! $proveedor->activo;

        (new EditarProveedor)->handle($proveedor, (string) $proveedor->getAttribute('updated_at'), ['activo' => $nuevo]);

        $this->dispatch('aviso', tipo: 'exito', mensaje: $nuevo ? 'Proveedor reactivado' : 'Proveedor desactivado');
    }

    /** Autoriza antes de validar y deja los textos sin espacios sobrantes, con el RFC en mayúsculas (RN-26). */
    private function prepararGuardado(): void
    {
        if ($this->proveedorId === null) {
            Gate::authorize('create', Proveedor::class);
        } else {
            Gate::authorize('update', $this->proveedorEnEdicion());
        }

        $this->nombre = trim($this->nombre);
        $this->rfc = $this->limpio($this->rfc, mayusculas: true);
        $this->telefono = $this->limpio($this->telefono);
        $this->diasCredito = $this->limpio($this->diasCredito);
        $this->notas = $this->limpio($this->notas);
    }

    /** El proveedor que se edita, consultado una sola vez por petición (autorizar, validar y guardar). */
    private function proveedorEnEdicion(): Proveedor
    {
        $id = $this->proveedorId ?? throw new \LogicException('No hay un proveedor en edición.');

        if ($this->proveedorCargado?->id !== $id) {
            $this->proveedorCargado = Proveedor::findOrFail($id);
        }

        return $this->proveedorCargado;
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
        return Gate::allows('delete', new Proveedor);
    }

    private function accion(): \Closure
    {
        return function (array $datos): void {
            $columnas = [
                'nombre' => $datos['nombre'],
                'rfc' => $datos['rfc'],
                'telefono' => $datos['telefono'],
                'dias_credito' => $datos['diasCredito'] === null ? null : (int) $datos['diasCredito'],
                'notas' => $datos['notas'],
            ];

            if ($this->puedeCambiarEstado()) {
                $columnas['activo'] = $datos['activo'];
            }

            if ($this->proveedorId === null) {
                (new CrearProveedor)->handle($columnas + ['activo' => true]);

                return;
            }

            (new EditarProveedor)->handle($this->proveedorEnEdicion(), (string) $this->actualizadoEn, $columnas);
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
        // Saldo por pagar: suma de las cuentas vigentes del proveedor (RN-16), sin consultas por fila.
        $saldo = DB::table('v_cuentas_por_pagar')
            ->selectRaw('COALESCE(SUM(saldo), 0)')
            ->whereColumn('v_cuentas_por_pagar.proveedor_id', 'proveedores.id')
            ->where('v_cuentas_por_pagar.estatus', 'vigente');

        $consulta = Proveedor::query()->select('proveedores.*')->selectSub($saldo, 'saldo_por_pagar');

        $this->aplicarBusqueda($consulta, ['nombre']);

        $fichas = [];

        $estado = $this->filtro('estado', ['activo', 'inactivo']);
        if ($estado !== null) {
            $consulta->where('activo', $estado === 'activo');
            $fichas['estado'] = 'Estado: '.($estado === 'activo' ? 'Activo' : 'Inactivo');
        }

        $this->aplicarOrden($consulta, self::COLUMNAS, 'nombre');

        return view('livewire.catalogos.proveedores', [
            'proveedores' => $consulta->paginate($this->tamanoPagina()),
            'ordenActivo' => $this->columnaDeOrden(self::COLUMNAS, 'nombre'),
            'fichas' => $fichas,
            'hayFiltros' => $this->hayFiltrosActivos(),
        ]);
    }
}
