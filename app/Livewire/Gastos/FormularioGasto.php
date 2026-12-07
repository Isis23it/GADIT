<?php

namespace App\Livewire\Gastos;

use App\Actions\Gastos\CrearGasto;
use App\Actions\Gastos\EditarGasto;
use App\Enums\EstatusProyecto;
use App\Enums\EstatusRevision;
use App\Enums\GrupoCategoria;
use App\Enums\RolUsuario;
use App\Livewire\Concerns\ConFormulario;
use App\Models\Categoria;
use App\Models\Cuenta;
use App\Models\Gasto;
use App\Models\Persona;
use App\Models\Proyecto;
use App\Models\Usuario;
use App\Support\Dinero;
use Brick\Math\Exception\MathException;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * Captura y edición de un gasto (RF-30): cinco campos obligatorios usables desde el celular, campos
 * condicionales que aparecen según la categoría, «Más datos» cerrado y aviso de posible duplicado.
 * Las reglas de negocio (RN-03, RN-10, RN-12, RN-25) las aplica la Action; aquí solo se valida la forma.
 */
#[Layout('layouts.app', ['title' => 'Gasto'])]
class FormularioGasto extends Component
{
    use ConFormulario;

    #[Locked]
    public ?int $gastoId = null;

    public ?string $fecha = null;

    public ?string $importe = null;

    public string $concepto = '';

    public int|string|null $categoriaId = null;

    public int|string|null $cuentaId = null;

    public int|string|null $proyectoId = null;

    public int|string|null $beneficiarioId = null;

    public ?string $ivaIncluido = null;

    public ?string $cfdiUuid = null;

    public ?string $periodoInicio = null;

    public ?string $periodoFin = null;

    public string $estatusRevision = 'sin_revisar';

    public ?string $observaciones = null;

    /** Gasto activo que parece repetido (RF-30, comportamiento 2); null si no hay aviso. */
    #[Locked]
    public ?int $duplicadoId = null;

    #[Locked]
    public bool $confirmarDuplicado = false;

    public function mount(?Gasto $gasto = null): void
    {
        if ($gasto === null || ! $gasto->exists) {
            Gate::authorize('create', Gasto::class);
            $this->abrirFormulario();
            $this->fecha = now('America/Mexico_City')->toDateString();

            return;
        }

        Gate::authorize('update', $gasto);
        $this->abrirFormulario($gasto);
        $this->gastoId = $gasto->id;
        $this->fecha = $gasto->fecha->toDateString();
        $this->importe = (string) $gasto->importe_con_iva;
        $this->concepto = $gasto->concepto;
        $this->categoriaId = $gasto->categoria_id;
        $this->cuentaId = $gasto->cuenta_id;
        $this->proyectoId = $gasto->proyecto_id;
        $this->beneficiarioId = $gasto->beneficiario_id;
        $this->ivaIncluido = $gasto->iva_incluido === null ? null : (string) $gasto->iva_incluido;
        $this->cfdiUuid = $gasto->cfdi_uuid;
        $this->periodoInicio = $gasto->periodo_inicio?->toDateString();
        $this->periodoFin = $gasto->periodo_fin?->toDateString();
        $this->estatusRevision = $gasto->estatus_revision->value;
        $this->observaciones = $gasto->observaciones;
    }

    /** @return array<string, mixed> */
    protected function rules(): array
    {
        return [
            'fecha' => ['required', 'date'],
            'importe' => ['required', $this->reglaDeImporte('El importe no es válido')],
            'concepto' => ['required', 'string', 'max:200'],
            'categoriaId' => ['required', Rule::exists('categorias', 'id')],
            'cuentaId' => ['required', Rule::exists('cuentas', 'id')],
            'proyectoId' => ['nullable', Rule::exists('proyectos', 'id')],
            'beneficiarioId' => ['nullable', Rule::exists('personas', 'id')],
            'ivaIncluido' => ['nullable', $this->reglaDeImporte('El IVA incluido no es válido')],
            'cfdiUuid' => ['nullable', 'string', 'max:36'],
            'periodoInicio' => ['nullable', 'date'],
            'periodoFin' => ['nullable', 'date'],
            'estatusRevision' => ['required', Rule::enum(EstatusRevision::class)],
            'observaciones' => ['nullable', 'string', 'max:255'],
        ];
    }

    /** @return array<string, string> */
    protected function messages(): array
    {
        return [
            'fecha.required' => 'Indica la fecha',
            'importe.required' => 'Indica el importe',
            'concepto.required' => 'Escribe el concepto',
            'concepto.max' => 'El concepto no puede pasar de 200 caracteres',
            'categoriaId.required' => 'Elige una categoría',
            'cuentaId.required' => 'Elige la cuenta de donde salió el dinero',
        ];
    }

    /** @return array<string, string> */
    protected function validationAttributes(): array
    {
        return [
            'categoriaId' => 'categoría',
            'cuentaId' => 'cuenta',
            'proyectoId' => 'proyecto',
            'beneficiarioId' => 'beneficiario',
            'ivaIncluido' => 'IVA incluido',
            'cfdiUuid' => 'UUID del CFDI',
            'periodoInicio' => 'inicio del periodo',
            'periodoFin' => 'fin del periodo',
        ];
    }

    private function reglaDeImporte(string $mensaje): \Closure
    {
        return function (string $atributo, mixed $valor, \Closure $falla) use ($mensaje): void {
            try {
                Dinero::of($valor);
            } catch (MathException|\OverflowException|\InvalidArgumentException) {
                $falla($mensaje);
            }
        };
    }

    public function guardar(): void
    {
        $this->prepararGuardado();

        if ($this->hayDuplicado()) {
            return;
        }

        $this->guardarFormulario($this->accion());
    }

    public function guardarYCapturarOtro(): void
    {
        $this->prepararGuardado();

        if ($this->hayDuplicado()) {
            return;
        }

        $this->guardarFormulario($this->accion(), capturarOtro: true);
    }

    /** «Guardar de todos modos» ante el aviso de posible duplicado. */
    public function guardarDeTodosModos(): void
    {
        $this->confirmarDuplicado = true;
        $this->guardar();
    }

    public function descartarDuplicado(): void
    {
        $this->duplicadoId = null;
        $this->confirmarDuplicado = false;
    }

    /** Autoriza antes de validar y deja los textos sin espacios sobrantes (RN-26). */
    private function prepararGuardado(): void
    {
        if ($this->gastoId === null) {
            Gate::authorize('create', Gasto::class);
        } else {
            Gate::authorize('update', Gasto::findOrFail($this->gastoId));
        }

        $this->concepto = trim($this->concepto);

        foreach (['importe', 'ivaIncluido', 'cfdiUuid', 'periodoInicio', 'periodoFin', 'observaciones'] as $campo) {
            $valor = trim((string) $this->{$campo});
            $this->{$campo} = $valor === '' ? null : $valor;
        }

        foreach (['categoriaId', 'cuentaId', 'proyectoId', 'beneficiarioId'] as $campo) {
            $this->{$campo} = $this->{$campo} === '' ? null : $this->{$campo};
        }
    }

    /** Misma fecha, importe, cuenta y concepto (sin distinguir mayúsculas) que otro gasto activo. */
    private function hayDuplicado(): bool
    {
        $this->duplicadoId = null;

        if ($this->confirmarDuplicado || $this->validarForma() === false) {
            return false;
        }

        $otro = Gasto::query()
            ->whereDate('fecha', $this->fecha)
            ->where('importe_con_iva', (string) Dinero::of($this->importe))
            ->where('cuenta_id', $this->cuentaId)
            ->whereRaw('LOWER(concepto) = ?', [mb_strtolower($this->concepto)])
            ->when($this->gastoId, fn ($q) => $q->where('id', '!=', $this->gastoId))
            ->value('id');

        $this->duplicadoId = $otro;

        return $otro !== null;
    }

    private function validarForma(): bool
    {
        return validator($this->all(), $this->rules(), $this->messages())->passes();
    }

    private function accion(): \Closure
    {
        return function (array $datos): void {
            $categoria = Categoria::find($datos['categoriaId']);
            $grupo = $categoria?->grupo;
            $pideBeneficiario = in_array($grupo, [GrupoCategoria::Comisiones, GrupoCategoria::RepartoUtilidad], true);
            $pidePeriodo = in_array($grupo, [GrupoCategoria::Nomina, GrupoCategoria::Impuestos], true);

            $atributos = [
                'fecha' => $datos['fecha'],
                'concepto' => $datos['concepto'],
                'importe_con_iva' => (string) Dinero::of($datos['importe']),
                'iva_incluido' => ($datos['ivaIncluido'] ?? null) === null ? null : (string) Dinero::of($datos['ivaIncluido']),
                'cfdi_uuid' => $datos['cfdiUuid'] ?? null,
                'categoria_id' => (int) $datos['categoriaId'],
                'cuenta_id' => (int) $datos['cuentaId'],
                'proyecto_id' => ($datos['proyectoId'] ?? null) === null ? null : (int) $datos['proyectoId'],
                'beneficiario_id' => $pideBeneficiario && ($datos['beneficiarioId'] ?? null) !== null ? (int) $datos['beneficiarioId'] : null,
                'periodo_inicio' => $pidePeriodo ? ($datos['periodoInicio'] ?? null) : null,
                'periodo_fin' => $pidePeriodo ? ($datos['periodoFin'] ?? null) : null,
                'estatus_revision' => $datos['estatusRevision'],
                'observaciones' => $datos['observaciones'] ?? null,
            ];

            /** @var Usuario $usuario */
            $usuario = Auth::user();

            if ($this->gastoId === null) {
                $gasto = (new CrearGasto)->handle($usuario, $atributos);
            } else {
                $gasto = (new EditarGasto)->handle($usuario, Gasto::findOrFail($this->gastoId), (string) $this->actualizadoEn, $atributos);
            }

            // Tras guardar, la pantalla queda en modo edición: ahí se agrega el comprobante (RF-34).
            $this->gastoId = $gasto->id;
            $this->actualizadoEn = (string) $gasto->updated_at;
            $this->duplicadoId = null;
            $this->confirmarDuplicado = false;
        };
    }

    /** «Guardar y capturar otro» conserva fecha, cuenta, proyecto y categoría; limpia el resto (RF-30). */
    protected function reiniciarFormulario(): void
    {
        $this->resetExcept('fecha', 'cuentaId', 'proyectoId', 'categoriaId');
        $this->actualizadoEn = null;
        $this->resetValidation();
    }

    public function render(): View
    {
        $categorias = Categoria::query()
            ->where(fn ($q) => $q->where('activa', true)->when($this->categoriaId, fn ($q) => $q->orWhere('id', $this->categoriaId)))
            ->orderBy('grupo')->orderBy('nombre')->get();

        $grupo = $categorias->firstWhere('id', (int) $this->categoriaId)?->grupo;
        $rol = Auth::user()?->rol;

        return view('livewire.gastos.formulario-gasto', [
            'categoriasPorGrupo' => $categorias->groupBy(fn (Categoria $c) => $c->grupo->label()),
            'cuentas' => Cuenta::query()
                ->where(fn ($q) => $q->where('activa', true)->when($this->cuentaId, fn ($q) => $q->orWhere('id', $this->cuentaId)))
                ->orderBy('nombre')->get(['id', 'nombre']),
            'proyectos' => Proyecto::query()
                ->where(fn ($q) => $q->where('estatus', EstatusProyecto::EnProceso)->when($this->proyectoId, fn ($q) => $q->orWhere('id', $this->proyectoId)))
                ->orderBy('nombre')->get(['id', 'nombre']),
            'personas' => Persona::query()
                ->where(fn ($q) => $q->where('activo', true)->when($this->beneficiarioId, fn ($q) => $q->orWhere('id', $this->beneficiarioId)))
                ->orderBy('nombre')->get(['id', 'nombre']),
            'pideBeneficiario' => in_array($grupo, [GrupoCategoria::Comisiones, GrupoCategoria::RepartoUtilidad], true),
            'pidePeriodo' => in_array($grupo, [GrupoCategoria::Nomina, GrupoCategoria::Impuestos], true),
            'avisoSinProyecto' => $grupo === GrupoCategoria::Obra && empty($this->proyectoId),
            'estatusOpciones' => $rol === RolUsuario::Admin
                ? EstatusRevision::cases()
                : [EstatusRevision::SinRevisar, EstatusRevision::FaltaComprobante],
            'editando' => $this->gastoId !== null,
        ]);
    }
}
