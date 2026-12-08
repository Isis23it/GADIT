<?php

namespace App\Livewire\Contratos;

use App\Actions\ContratoAjustes\CrearAjuste;
use App\Actions\ContratoAjustes\EditarAjuste;
use App\Actions\ContratoAjustes\EliminarAjuste;
use App\Enums\EstatusContrato;
use App\Enums\TipoAjuste;
use App\Enums\TipoContrato;
use App\Livewire\Concerns\ConFormulario;
use App\Models\Contrato;
use App\Models\ContratoAjuste;
use App\Models\Factura;
use App\Models\Vistas\ContratoResumen;
use App\Models\Vistas\FacturaResumen;
use App\Support\Dinero;
use App\Support\Formato;
use Brick\Math\Exception\MathException;
use Closure;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use InvalidArgumentException;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Url;
use Livewire\Component;
use OverflowException;

/**
 * Detalle de un contrato (RF-40): los siete indicadores de `v_contratos_resumen` arriba y pestañas con sus
 * facturas («Nueva factura» ya ligada al contrato), ajustes, adendas y adjuntos. El historial llega en el
 * hito 3 (RF-09). Todo se lee de las vistas: aquí no se recalcula nada (RN-08).
 * Ajustes (RF-41): alta y edición en modal; el borrado es físico y solo del admin, y queda en bitácora (RN-20).
 */
#[Layout('layouts.app', ['title' => 'Contrato'])]
class DetalleContrato extends Component
{
    use ConFormulario;

    private const PESTANAS = ['facturas' => 'Facturas', 'ajustes' => 'Ajustes', 'adendas' => 'Adendas', 'adjuntos' => 'Adjuntos'];

    #[Locked]
    public int $contratoId = 0;

    #[Locked]
    public ?int $ajusteId = null;

    public string $tipoAjuste = 'no_ejecutado';

    public ?string $conceptoAjuste = null;

    public string $importeAjuste = '';

    public ?string $fechaAjuste = null;

    /** Ajuste que se está por borrar y el texto de la confirmación; solo los fija el servidor. */
    #[Locked]
    public ?int $porBorrar = null;

    #[Locked]
    public ?string $resumenPorBorrar = null;

    #[Url(as: 'pestana', except: 'facturas')]
    public string $pestana = 'facturas';

    public function mount(Contrato $contrato): void
    {
        $this->contratoId = $contrato->id;
    }

    public function elegirPestana(string $clave): void
    {
        $this->pestana = array_key_exists($clave, self::PESTANAS) ? $clave : 'facturas';
    }

    /** @return array<string, array<int, mixed>> */
    protected function rules(): array
    {
        return [
            'tipoAjuste' => ['required', Rule::in(array_column(TipoAjuste::cases(), 'value'))],
            'conceptoAjuste' => ['nullable', 'string', 'max:200'],
            'importeAjuste' => ['required', $this->reglaDeImporte()],
            'fechaAjuste' => ['nullable', 'date', $this->reglaDeFecha()],
        ];
    }

    /** @return array<string, string> */
    protected function messages(): array
    {
        return [
            'tipoAjuste.required' => 'Elige el tipo de ajuste',
            'tipoAjuste.in' => 'Elige un tipo de la lista',
            'conceptoAjuste.max' => 'El concepto no puede pasar de 200 caracteres',
            'importeAjuste.required' => 'Indica el importe',
            'fechaAjuste.date' => 'La fecha no es válida',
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

    /** Abre el alta vacía o la edición del ajuste indicado (solo de este contrato). */
    public function abrirAjuste(?int $id = null): void
    {
        $this->pestana = 'ajustes';

        if ($id === null) {
            Gate::authorize('create', ContratoAjuste::class);
            $this->abrirFormulario();
            $this->reset('ajusteId', 'conceptoAjuste', 'importeAjuste', 'fechaAjuste');
            $this->tipoAjuste = TipoAjuste::NoEjecutado->value;
        } else {
            $ajuste = ContratoAjuste::query()->where('contrato_id', $this->contratoId)->findOrFail($id);
            Gate::authorize('update', $ajuste);

            $this->abrirFormulario($ajuste);
            $this->ajusteId = $ajuste->id;
            $this->tipoAjuste = $ajuste->tipo->value;
            $this->conceptoAjuste = $ajuste->concepto;
            $this->importeAjuste = (string) $ajuste->importe;
            $this->fechaAjuste = $ajuste->fecha?->toDateString();
        }

        $this->dispatch('abrir-modal', nombre: 'ajuste');
    }

    public function guardarAjuste(): void
    {
        $this->authorizeGuardado();

        $this->guardarFormulario(function (array $datos): void {
            $atributos = [
                'tipo' => $datos['tipoAjuste'],
                'concepto' => isset($datos['conceptoAjuste']) && trim($datos['conceptoAjuste']) !== '' ? trim($datos['conceptoAjuste']) : null,
                'importe' => (string) Dinero::of($datos['importeAjuste'])->round(),
                'fecha' => $datos['fechaAjuste'] ?? null,
            ];

            if ($this->ajusteId === null) {
                (new CrearAjuste)->handle(Contrato::findOrFail($this->contratoId), $atributos);

                return;
            }

            $ajuste = ContratoAjuste::query()->where('contrato_id', $this->contratoId)->findOrFail($this->ajusteId);
            (new EditarAjuste)->handle($ajuste, (string) $this->actualizadoEn, $atributos);
        }, modal: 'ajuste');
    }

    private function authorizeGuardado(): void
    {
        if ($this->ajusteId === null) {
            Gate::authorize('create', ContratoAjuste::class);

            return;
        }

        Gate::authorize('update', ContratoAjuste::query()->where('contrato_id', $this->contratoId)->findOrFail($this->ajusteId));
    }

    /** Abre la confirmación de borrado de un ajuste (solo admin; el borrado es físico y queda en bitácora). */
    public function confirmarBorradoAjuste(int $id): void
    {
        $ajuste = ContratoAjuste::query()->where('contrato_id', $this->contratoId)->findOrFail($id);

        Gate::authorize('delete', $ajuste);

        $this->porBorrar = $ajuste->id;
        $this->resumenPorBorrar = 'Ajuste '.mb_strtolower($ajuste->tipo->label()).($ajuste->concepto !== null ? " «{$ajuste->concepto}»" : '').' por '.Formato::moneda($ajuste->importe);

        $this->dispatch('abrir-modal', nombre: 'borrar-ajuste');
    }

    public function borrarAjuste(): void
    {
        if ($this->porBorrar === null) {
            return;
        }

        $ajuste = ContratoAjuste::query()->where('contrato_id', $this->contratoId)->findOrFail($this->porBorrar);

        Gate::authorize('delete', $ajuste);

        (new EliminarAjuste)->handle($ajuste);

        $this->reset('porBorrar', 'resumenPorBorrar');
        $this->dispatch('cerrar-modal', nombre: 'borrar-ajuste');
        $this->dispatch('aviso', tipo: 'exito', mensaje: 'Eliminado');
    }

    public function render(): View
    {
        $contrato = Contrato::query()->with('padre:id,concepto,numero_pedido')->findOrFail($this->contratoId);
        $pestana = array_key_exists($this->pestana, self::PESTANAS) ? $this->pestana : 'facturas';

        $resumen = ContratoResumen::query()
            ->join('proyectos', 'proyectos.id', '=', 'v_contratos_resumen.proyecto_id')
            ->join('clientes', 'clientes.id', '=', 'proyectos.cliente_id')
            ->select(['v_contratos_resumen.*', 'proyectos.nombre as proyecto_nombre', 'clientes.nombre as cliente_nombre'])
            ->where('v_contratos_resumen.contrato_id', $this->contratoId)
            ->firstOrFail();

        $facturas = FacturaResumen::query()
            ->where('contrato_id', $this->contratoId)
            ->orderByDesc('fecha_emision')
            ->orderByDesc('id')
            ->get();

        $ajustes = ContratoAjuste::query()
            ->where('contrato_id', $this->contratoId)
            ->orderByRaw('fecha IS NULL')
            ->orderBy('fecha')
            ->orderBy('id')
            ->get();

        $adendas = ContratoResumen::query()
            ->join('contratos', 'contratos.id', '=', 'v_contratos_resumen.contrato_id')
            ->select(['v_contratos_resumen.*', 'contratos.estatus as estatus'])
            ->where('contratos.contrato_padre_id', $this->contratoId)
            ->orderBy('v_contratos_resumen.contrato_id')
            ->get();

        return view('livewire.contratos.detalle-contrato', [
            'contrato' => $contrato,
            'resumen' => $resumen,
            'facturas' => $facturas,
            'ajustes' => $ajustes,
            'adendas' => $adendas,
            'pestanas' => self::PESTANAS,
            'pestana' => $pestana,
            'conteos' => ['facturas' => $facturas->count(), 'ajustes' => $ajustes->count(), 'adendas' => $adendas->count()],
            'tiposAjuste' => TipoAjuste::cases(),
            'puedeCrearAjuste' => Gate::allows('create', ContratoAjuste::class),
            'puedeEditarAjuste' => Gate::allows('update', new ContratoAjuste),
            'puedeBorrarAjuste' => Gate::allows('delete', new ContratoAjuste),
            'puedeEditar' => Gate::allows('update', $contrato),
            'puedeAdenda' => Gate::allows('create', Contrato::class) && $contrato->tipo === TipoContrato::Contrato,
            'puedeFacturar' => Gate::allows('create', Factura::class) && $contrato->estatus !== EstatusContrato::Cancelado,
        ]);
    }
}
