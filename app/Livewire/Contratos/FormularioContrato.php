<?php

namespace App\Livewire\Contratos;

use App\Actions\Contratos\CrearAdenda;
use App\Actions\Contratos\CrearContrato;
use App\Actions\Contratos\EditarContrato;
use App\Enums\EstatusContrato;
use App\Enums\TipoContrato;
use App\Livewire\Concerns\ConFormulario;
use App\Models\Contrato;
use App\Models\Proyecto;
use App\Support\Dinero;
use Brick\Math\Exception\MathException;
use Closure;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use InvalidArgumentException;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;
use OverflowException;

/**
 * Alta y edición de un contrato, y alta de una adenda de otro contrato (RF-40). Las tres comparten pantalla:
 * en edición y en adenda el proyecto queda fijo (el de la adenda es el de su contrato). Los montos son
 * sin IVA y se guardan como texto con dos decimales (DEC-03).
 */
#[Layout('layouts.app', ['title' => 'Contrato'])]
class FormularioContrato extends Component
{
    use ConFormulario;

    /** `crear`, `editar` o `adenda`; solo lo fija el servidor al abrir. */
    #[Locked]
    public string $modo = 'crear';

    /** Contrato que se edita; null en alta y en adenda. */
    #[Locked]
    public ?int $contratoId = null;

    /** Contrato del que se crea una adenda. */
    #[Locked]
    public ?int $padreId = null;

    public int|string|null $proyectoId = null;

    public ?string $numeroPedido = null;

    public string $concepto = '';

    public ?string $importe = null;

    public ?string $ivaPct = null;

    public ?string $fecha = null;

    public string $estatus = 'vigente';

    public ?string $notas = null;

    public function mount(?Contrato $contrato = null, ?string $modo = null): void
    {
        $contrato = $contrato !== null && $contrato->exists ? $contrato : null;
        $modo ??= request()->routeIs('contratos.adenda') ? 'adenda' : ($contrato !== null ? 'editar' : 'crear');

        $this->modo = in_array($modo, ['crear', 'editar', 'adenda'], true) ? $modo : 'crear';

        if ($this->modo === 'crear') {
            Gate::authorize('create', Contrato::class);
            $this->abrirFormulario();
            $this->ivaPct = (string) config('gadit.iva_default');

            return;
        }

        if ($contrato === null) {
            abort(404);
        }

        if ($this->modo === 'adenda') {
            // RN-09: solo los contratos de tipo 'contrato' pueden tener adendas.
            if ($contrato->tipo !== TipoContrato::Contrato) {
                abort(404);
            }

            Gate::authorize('create', Contrato::class);
            $this->abrirFormulario();
            $this->padreId = $contrato->id;
            $this->proyectoId = $contrato->proyecto_id;
            $this->ivaPct = (string) $contrato->iva_pct;

            return;
        }

        Gate::authorize('update', $contrato);
        $this->abrirFormulario($contrato);
        $this->contratoId = $contrato->id;
        $this->proyectoId = $contrato->proyecto_id;
        $this->numeroPedido = $contrato->numero_pedido;
        $this->concepto = $contrato->concepto;
        $this->importe = (string) $contrato->importe;
        $this->ivaPct = (string) $contrato->iva_pct;
        $this->fecha = $contrato->fecha?->toDateString();
        $this->estatus = $contrato->estatus->value;
        $this->notas = $contrato->notas;
    }

    /** @return array<string, array<int, mixed>> */
    protected function rules(): array
    {
        return [
            'proyectoId' => ['required', Rule::exists('proyectos', 'id')],
            'numeroPedido' => ['nullable', 'string', 'max:60'],
            'concepto' => ['required', 'string', 'max:200'],
            'importe' => ['required', $this->reglaDeImporte()],
            'ivaPct' => ['required', $this->reglaDeIva()],
            'fecha' => ['nullable', 'date', $this->reglaDeFecha()],
            'estatus' => ['required', Rule::in(array_column(EstatusContrato::cases(), 'value'))],
            'notas' => ['nullable', 'string', 'max:255'],
        ];
    }

    /** @return array<string, string> */
    protected function messages(): array
    {
        return [
            'proyectoId.required' => 'Elige el proyecto',
            'numeroPedido.max' => 'El número de pedido no puede pasar de 60 caracteres',
            'concepto.required' => 'Escribe el concepto',
            'concepto.max' => 'El concepto no puede pasar de 200 caracteres',
            'importe.required' => 'Indica el importe',
            'ivaPct.required' => 'Indica el porcentaje de IVA',
            'fecha.date' => 'La fecha no es válida',
            'estatus.in' => 'Elige un estatus de la lista',
            'notas.max' => 'Las notas no pueden pasar de 255 caracteres',
        ];
    }

    private function reglaDeImporte(): Closure
    {
        return function (string $atributo, mixed $valor, Closure $falla): void {
            try {
                if (! Dinero::of($valor)->isGreaterThan(Dinero::of('0'))) {
                    $falla('El importe debe ser mayor a cero');
                }
            } catch (MathException|OverflowException|InvalidArgumentException) {
                $falla('El importe no es válido');
            }
        };
    }

    private function reglaDeIva(): Closure
    {
        return function (string $atributo, mixed $valor, Closure $falla): void {
            try {
                $iva = Dinero::of($valor);

                if ($iva->isLessThan(Dinero::of('0')) || $iva->isGreaterThan(Dinero::of('100'))) {
                    $falla('El IVA debe estar entre 0 y 100');
                }
            } catch (MathException|OverflowException|InvalidArgumentException) {
                $falla('El IVA no es válido');
            }
        };
    }

    /** RN-25: sin fechas futuras ni anteriores a 2020. */
    private function reglaDeFecha(): Closure
    {
        return function (string $atributo, mixed $valor, Closure $falla): void {
            $fecha = (string) $valor;

            if ($fecha > now('America/Mexico_City')->toDateString()) {
                $falla('La fecha no puede ser posterior a hoy');
            } elseif ($fecha < '2020-01-01') {
                $falla('La fecha no puede ser anterior al 01/01/2020');
            }
        };
    }

    public function guardar(): void
    {
        $this->autorizarGuardado();
        $this->limpiarTextos();

        $this->guardarFormulario($this->accion());
    }

    private function autorizarGuardado(): void
    {
        if ($this->modo === 'editar') {
            Gate::authorize('update', Contrato::findOrFail($this->contratoId));

            return;
        }

        Gate::authorize('create', Contrato::class);
    }

    /** RN-26: textos sin espacios sobrantes; lo vacío se guarda como nulo. */
    private function limpiarTextos(): void
    {
        $this->concepto = trim($this->concepto);

        foreach (['numeroPedido', 'importe', 'ivaPct', 'fecha', 'notas'] as $campo) {
            $valor = trim((string) $this->{$campo});
            $this->{$campo} = $valor === '' ? null : $valor;
        }

        $this->proyectoId = $this->proyectoId === '' ? null : $this->proyectoId;
    }

    private function accion(): Closure
    {
        return function (array $datos): void {
            $atributos = [
                'proyecto_id' => (int) $datos['proyectoId'],
                'numero_pedido' => $datos['numeroPedido'] ?? null,
                'concepto' => $datos['concepto'],
                'importe' => (string) Dinero::of($datos['importe'])->round(),
                'iva_pct' => (string) Dinero::of($datos['ivaPct'])->round(),
                'fecha' => $datos['fecha'] ?? null,
                'estatus' => $this->modo === 'crear' || $this->modo === 'adenda' ? EstatusContrato::Vigente->value : $datos['estatus'],
                'notas' => $datos['notas'] ?? null,
            ];

            if ($this->modo === 'editar') {
                unset($atributos['proyecto_id']); // un contrato no cambia de proyecto

                $contrato = (new EditarContrato)->handle(Contrato::findOrFail($this->contratoId), (string) $this->actualizadoEn, $atributos);
            } elseif ($this->modo === 'adenda') {
                $padre = Contrato::findOrFail($this->padreId);
                $atributos['proyecto_id'] = $padre->proyecto_id; // la adenda siempre es del proyecto de su contrato

                $contrato = (new CrearAdenda)->handle($padre, $atributos);
            } else {
                $contrato = (new CrearContrato)->handle([...$atributos, 'tipo' => TipoContrato::Contrato]);
            }

            // Tras guardar, la pantalla queda en modo edición del contrato guardado
            $this->modo = 'editar';
            $this->padreId = null;
            $this->contratoId = $contrato->id;
            $this->actualizadoEn = (string) $contrato->updated_at;
        };
    }

    public function render(): View
    {
        $contrato = $this->contratoId === null ? null : Contrato::query()->find($this->contratoId);
        $padre = $this->padreId === null ? null : Contrato::query()->find($this->padreId);

        return view('livewire.contratos.formulario-contrato', [
            'proyectos' => Proyecto::query()->orderBy('nombre')->pluck('nombre', 'id')->all(),
            'estatuses' => EstatusContrato::cases(),
            'contrato' => $contrato,
            'padre' => $padre,
            'proyectoFijo' => $this->modo !== 'crear',
            'titulo' => match (true) {
                $padre !== null => 'Nueva adenda de '.$padre->concepto,
                $this->modo === 'editar' => 'Editar contrato',
                default => 'Nuevo contrato',
            },
        ]);
    }
}
