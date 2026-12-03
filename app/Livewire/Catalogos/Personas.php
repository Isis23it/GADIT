<?php

namespace App\Livewire\Catalogos;

use App\Actions\Personas\CrearPersona;
use App\Actions\Personas\EditarPersona;
use App\Livewire\Concerns\ConFormulario;
use App\Livewire\Concerns\ConListado;
use App\Models\Persona;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * Personas (RF-22): listado con búsqueda por nombre o alias y filtros de estado y socio, alta y edición en
 * ventana modal y desactivar o reactivar (RN-24). Personas no usa borrado lógico: «borrar» es desactivar,
 * y en la matriz de la sección 6 solo el admin crea, edita o desactiva; captura y consulta solo leen.
 */
#[Layout('layouts.app', ['title' => 'Personas'])]
class Personas extends Component
{
    use ConFormulario, ConListado;

    /** Clave pública de la columna => columna de la tabla. */
    private const COLUMNAS = [
        'nombre' => 'nombre',
        'alias' => 'alias',
        'telefono' => 'telefono',
        'socio' => 'es_socio',
        'estado' => 'activo',
    ];

    #[Locked]
    public ?int $personaId = null;

    public string $nombre = '';

    public ?string $alias = null;

    public ?string $telefono = null;

    public bool $esSocio = false;

    public bool $activo = true;

    public ?string $notas = null;

    /** @return array<string, array<int, mixed>> */
    protected function rules(): array
    {
        return [
            'nombre' => ['required', 'string', 'max:120', Rule::unique('personas', 'nombre')->ignore($this->personaId)],
            'alias' => ['nullable', 'string', 'max:60'],
            'telefono' => ['nullable', 'string', 'max:30'],
            'esSocio' => ['boolean'],
            // Desactivar desde el formulario aplica el mismo bloqueo de RN-24 que el botón de la fila.
            'activo' => ['boolean', function (string $atributo, mixed $valor, \Closure $fallar): void {
                if ($valor !== false || $this->personaId === null) {
                    return;
                }

                $persona = Persona::find($this->personaId);
                $motivos = $persona !== null && $persona->activo ? $persona->bloqueosParaDesactivar() : [];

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
        ];
    }

    /** @return array<string, string> */
    protected function validationAttributes(): array
    {
        return [
            'nombre' => 'nombre',
            'alias' => 'alias',
            'telefono' => 'teléfono',
            'notas' => 'notas',
        ];
    }

    /** @param  list<string>  $motivos */
    private static function mensajeDeBloqueo(array $motivos): string
    {
        return 'No se puede desactivar: '.implode(' y ', $motivos);
    }

    /** Abre el formulario vacío (alta) o con la persona indicada (edición). */
    public function abrir(?int $id = null): void
    {
        $persona = $id === null ? null : Persona::findOrFail($id);

        if ($persona === null) {
            Gate::authorize('create', Persona::class);
        } else {
            Gate::authorize('update', $persona);
        }

        $this->abrirFormulario($persona);
        $this->personaId = $id;
        $this->nombre = $persona === null ? '' : $persona->nombre;
        $this->alias = $persona?->alias;
        $this->telefono = $persona?->telefono;
        $this->esSocio = $persona === null ? false : $persona->es_socio;
        $this->activo = $persona === null ? true : $persona->activo;
        $this->notas = $persona?->notas;

        $this->dispatch('abrir-modal', nombre: 'persona');
    }

    public function guardar(): void
    {
        $this->prepararGuardado();
        $this->guardarFormulario($this->accion(), modal: 'persona');
    }

    public function guardarYCapturarOtro(): void
    {
        $this->prepararGuardado();
        $this->guardarFormulario($this->accion(), capturarOtro: true, modal: 'persona');
    }

    /** Desactiva o reactiva una persona (RN-24). Lo ya registrado no cambia. */
    public function alternarActivo(int $id): void
    {
        $persona = Persona::findOrFail($id);

        Gate::authorize('delete', $persona);

        if ($persona->activo) {
            $motivos = $persona->bloqueosParaDesactivar();

            if ($motivos !== []) {
                $this->dispatch('aviso', tipo: 'error', mensaje: self::mensajeDeBloqueo($motivos));

                return;
            }
        }

        $nuevo = ! $persona->activo;

        (new EditarPersona)->handle($persona, (string) $persona->getAttribute('updated_at'), ['activo' => $nuevo]);

        $this->dispatch('aviso', tipo: 'exito', mensaje: $nuevo ? 'Persona reactivada' : 'Persona desactivada');
    }

    /** Autoriza antes de validar y deja los textos sin espacios sobrantes (RN-26). */
    private function prepararGuardado(): void
    {
        if ($this->personaId === null) {
            Gate::authorize('create', Persona::class);
        } else {
            Gate::authorize('update', Persona::findOrFail($this->personaId));
        }

        $this->nombre = trim($this->nombre);
        $this->alias = $this->limpio($this->alias);
        $this->telefono = $this->limpio($this->telefono);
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
            $columnas = [
                'nombre' => $datos['nombre'],
                'alias' => $datos['alias'],
                'telefono' => $datos['telefono'],
                'es_socio' => $datos['esSocio'],
                'activo' => $datos['activo'],
                'notas' => $datos['notas'],
            ];

            if ($this->personaId === null) {
                (new CrearPersona)->handle($columnas);

                return;
            }

            (new EditarPersona)->handle(Persona::findOrFail($this->personaId), (string) $this->actualizadoEn, $columnas);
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
        $consulta = Persona::query();

        $this->aplicarBusqueda($consulta, ['nombre', 'alias']);

        $fichas = [];

        $estado = $this->filtro('estado', ['activo', 'inactivo']);
        if ($estado !== null) {
            $consulta->where('activo', $estado === 'activo');
            $fichas['estado'] = 'Estado: '.($estado === 'activo' ? 'Activo' : 'Inactivo');
        }

        $socio = $this->filtro('socio', ['si', 'no']);
        if ($socio !== null) {
            $consulta->where('es_socio', $socio === 'si');
            $fichas['socio'] = 'Socio: '.($socio === 'si' ? 'Sí' : 'No');
        }

        $this->aplicarOrden($consulta, self::COLUMNAS, 'nombre');

        return view('livewire.catalogos.personas', [
            'personas' => $consulta->paginate($this->tamanoPagina()),
            'ordenActivo' => $this->columnaDeOrden(self::COLUMNAS, 'nombre'),
            'fichas' => $fichas,
            'hayFiltros' => $this->hayFiltrosActivos(),
        ]);
    }
}
