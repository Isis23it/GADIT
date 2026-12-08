<?php

namespace App\Livewire\Facturas;

use App\Actions\Facturas\CrearFactura;
use App\Actions\Facturas\EditarFactura;
use App\Actions\Facturas\ReglasDeFactura;
use App\Enums\EstatusContrato;
use App\Enums\MetodoPago;
use App\Enums\TipoFactura;
use App\Exceptions\ExcedeContratoNeto;
use App\Livewire\Concerns\ConFormulario;
use App\Models\Contrato;
use App\Models\Factura;
use App\Models\Vistas\ContratoResumen;
use App\Support\Dinero;
use Brick\Math\Exception\MathException;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * Captura y edición de una factura (RF-42). El panel lateral recalcula retención, subtotal, IVA y total
 * mientras se escribe (RN-02); lo que se guarda lo vuelve a calcular `v_facturas`. Las reglas de negocio
 * (RN-03, RN-04, RN-08, RN-25) las aplica la Action; aquí solo se valida la forma.
 */
#[Layout('layouts.app', ['title' => 'Factura'])]
class FormularioFactura extends Component
{
    use ConFormulario;

    #[Locked]
    public ?int $facturaId = null;

    public int|string|null $contratoId = null;

    public string $folio = '';

    public ?string $uuid = null;

    public string $metodoPago = 'PUE';

    public string $formaPago = '03';

    public string $tipo = 'estimacion';

    public ?string $numeroEstimacion = null;

    public string $concepto = '';

    public ?string $fechaEmision = null;

    public ?string $fechaVencimiento = null;

    public ?string $importe = null;

    public ?string $retencionPct = '0';

    public ?string $notas = null;

    /** Exceso sobre el contrato neto que la Action reportó (RN-08); null si no hay aviso. */
    #[Locked]
    public ?string $excesoPendiente = null;

    /** La persona ya vio el aviso de RN-08 y eligió continuar. Solo lo fija el servidor. */
    #[Locked]
    public bool $excesoConfirmado = false;

    public function mount(?Factura $factura = null): void
    {
        if ($factura === null || ! $factura->exists) {
            Gate::authorize('create', Factura::class);
            $this->abrirFormulario();
            $this->fechaEmision = now('America/Mexico_City')->toDateString();

            // «Nueva factura» desde el detalle de un contrato llega con ?contrato=ID
            $pedido = request()->query('contrato');
            if (is_string($pedido) && ctype_digit($pedido) && Contrato::query()->whereKey((int) $pedido)->exists()) {
                $this->contratoId = (int) $pedido;
            }

            return;
        }

        Gate::authorize('update', $factura);
        $this->abrirFormulario($factura);
        $this->facturaId = $factura->id;
        $this->contratoId = $factura->contrato_id;
        $this->folio = $factura->folio;
        $this->uuid = $factura->uuid;
        $this->metodoPago = $factura->metodo_pago->value ?? '';
        $this->formaPago = $factura->forma_pago ?? '';
        $this->tipo = $factura->tipo->value;
        $this->numeroEstimacion = $factura->numero_estimacion === null ? null : (string) $factura->numero_estimacion;
        $this->concepto = $factura->concepto;
        $this->fechaEmision = $factura->fecha_emision->toDateString();
        $this->fechaVencimiento = $factura->fecha_vencimiento?->toDateString();
        $this->importe = (string) $factura->importe;
        $this->retencionPct = (string) $factura->retencion_pct;
        $this->notas = $factura->notas;
    }

    /** @return array<string, mixed> */
    protected function rules(): array
    {
        return [
            'contratoId' => ['required', Rule::exists('contratos', 'id')],
            'folio' => ['required', 'string', 'max:30'],
            'uuid' => [$this->facturaId === null ? 'required' : 'nullable', 'string', 'max:36'],
            'metodoPago' => [$this->facturaId === null ? 'required' : 'nullable', Rule::enum(MetodoPago::class)],
            'formaPago' => ['nullable', 'string', 'max:2'],
            'tipo' => ['required', Rule::enum(TipoFactura::class)],
            'numeroEstimacion' => ['nullable', 'integer', 'between:1,99'],
            'concepto' => ['required', 'string', 'max:200'],
            'fechaEmision' => ['required', 'date'],
            'fechaVencimiento' => ['nullable', 'date'],
            'importe' => ['required', $this->reglaDeNumero('El importe no es válido')],
            'retencionPct' => ['nullable', $this->reglaDeNumero('La retención no es válida')],
            'notas' => ['nullable', 'string', 'max:255'],
        ];
    }

    /** @return array<string, string> */
    protected function messages(): array
    {
        return [
            'contratoId.required' => 'Elige el contrato',
            'folio.required' => 'Escribe el folio',
            'folio.max' => 'El folio no puede pasar de 30 caracteres',
            'uuid.required' => 'Escribe el UUID del CFDI',
            'metodoPago.required' => 'Elige el método de pago',
            'concepto.required' => 'Escribe el concepto',
            'concepto.max' => 'El concepto no puede pasar de 200 caracteres',
            'fechaEmision.required' => 'Indica la fecha de emisión',
            'importe.required' => 'Indica el importe',
            'numeroEstimacion.integer' => 'El número de estimación debe ser un entero de 1 a 99',
            'numeroEstimacion.between' => 'El número de estimación debe ser un entero de 1 a 99',
        ];
    }

    /** @return array<string, string> */
    protected function validationAttributes(): array
    {
        return [
            'contratoId' => 'contrato',
            'metodoPago' => 'método de pago',
            'formaPago' => 'forma de pago',
            'numeroEstimacion' => 'número de estimación',
            'fechaEmision' => 'fecha de emisión',
            'fechaVencimiento' => 'fecha de vencimiento',
            'retencionPct' => 'retención',
        ];
    }

    private function reglaDeNumero(string $mensaje): \Closure
    {
        return function (string $atributo, mixed $valor, \Closure $falla) use ($mensaje): void {
            try {
                Dinero::of($valor);
            } catch (MathException|\OverflowException|\InvalidArgumentException) {
                $falla($mensaje);
            }
        };
    }

    /** RN-04: con PPD la forma de pago es 99 y no se elige; al volver a PUE se propone transferencia. */
    public function updatedMetodoPago(string $valor): void
    {
        if ($valor === MetodoPago::PPD->value) {
            $this->formaPago = '99';
        } elseif ($this->formaPago === '99' || $this->formaPago === '') {
            $this->formaPago = '03';
        }
    }

    /** Cambiar contrato, importe o retención invalida la confirmación de RN-08: el exceso ya no es el mismo. */
    public function updatedContratoId(): void
    {
        $this->olvidarExceso();
    }

    public function updatedImporte(): void
    {
        $this->olvidarExceso();
    }

    public function updatedRetencionPct(): void
    {
        $this->olvidarExceso();
    }

    private function olvidarExceso(): void
    {
        $this->excesoPendiente = null;
        $this->excesoConfirmado = false;
    }

    public function guardar(): void
    {
        $this->prepararGuardado();
        $this->guardarFormulario($this->accion());
        $this->mostrarAvisoDeExceso();
    }

    public function guardarYCapturarOtro(): void
    {
        $this->prepararGuardado();
        $this->guardarFormulario($this->accion(), capturarOtro: true);
        $this->mostrarAvisoDeExceso();
    }

    /** «Continuar» ante el aviso de RN-08: la confirmación queda en la bitácora de la factura. */
    public function guardarConExceso(): void
    {
        if ($this->excesoPendiente === null) {
            return;
        }

        $this->excesoConfirmado = true;
        $this->guardar();
    }

    public function volverDelExceso(): void
    {
        $this->olvidarExceso();
        $this->errorRegla = null;
    }

    /** El aviso de RN-08 tiene su propio panel con botones; el aviso rojo genérico sobra. */
    private function mostrarAvisoDeExceso(): void
    {
        if ($this->excesoPendiente !== null) {
            $this->errorRegla = null;
        }
    }

    /** Autoriza antes de validar y deja los textos sin espacios sobrantes (RN-26). */
    private function prepararGuardado(): void
    {
        if ($this->facturaId === null) {
            Gate::authorize('create', Factura::class);
        } else {
            Gate::authorize('update', Factura::findOrFail($this->facturaId));
        }

        $this->folio = trim($this->folio);
        $this->concepto = trim($this->concepto);

        foreach (['uuid', 'numeroEstimacion', 'fechaVencimiento', 'importe', 'retencionPct', 'notas'] as $campo) {
            $valor = trim((string) $this->{$campo});
            $this->{$campo} = $valor === '' ? null : $valor;
        }

        $this->contratoId = $this->contratoId === '' ? null : $this->contratoId;
    }

    private function accion(): \Closure
    {
        return function (array $datos): void {
            $atributos = [
                'contrato_id' => (int) $datos['contratoId'],
                'folio' => $datos['folio'],
                'uuid' => $datos['uuid'] ?? null,
                'metodo_pago' => $datos['metodoPago'] ?? null,
                'forma_pago' => ($datos['metodoPago'] ?? null) === MetodoPago::PPD->value ? '99' : ($datos['formaPago'] ?? null),
                'tipo' => $datos['tipo'],
                'numero_estimacion' => $datos['tipo'] === TipoFactura::Estimacion->value ? ($datos['numeroEstimacion'] ?? null) : null,
                'concepto' => $datos['concepto'],
                'fecha_emision' => $datos['fechaEmision'],
                'fecha_vencimiento' => $datos['fechaVencimiento'] ?? null,
                'importe' => $datos['importe'],
                'retencion_pct' => $datos['retencionPct'] ?? '0',
                'notas' => $datos['notas'] ?? null,
            ];

            try {
                if ($this->facturaId === null) {
                    $factura = (new CrearFactura)->handle($atributos, $this->excesoConfirmado);
                } else {
                    $factura = (new EditarFactura)->handle(Factura::findOrFail($this->facturaId), (string) $this->actualizadoEn, $atributos, $this->excesoConfirmado);
                }
            } catch (ExcedeContratoNeto $e) {
                $this->excesoPendiente = $e->exceso;

                throw $e;
            }

            // Tras guardar, la pantalla queda en modo edición
            $this->facturaId = $factura->id;
            $this->actualizadoEn = (string) $factura->updated_at;
            $this->excesoPendiente = null;
            $this->excesoConfirmado = false;
        };
    }

    /** «Guardar y capturar otro» conserva contrato, tipo, método, forma y emisión; limpia el resto. */
    protected function reiniciarFormulario(): void
    {
        $this->resetExcept('contratoId', 'tipo', 'metodoPago', 'formaPago', 'fechaEmision');
        $this->actualizadoEn = null;
        $this->resetValidation();
    }

    /**
     * Panel en vivo (RN-02): null mientras el importe o la retención no sean números válidos.
     *
     * @return array{retencion: Dinero, subtotal: Dinero, iva: Dinero, total: Dinero}|null
     */
    private function desglose(?Contrato $contrato, ?Factura $factura): ?array
    {
        if ($contrato === null || trim((string) $this->importe) === '') {
            return null;
        }

        try {
            $retencion = trim((string) $this->retencionPct) === '' ? '0' : (string) $this->retencionPct;
            // Una factura que ya existe conserva su IVA mientras no cambie de contrato
            $iva = $factura !== null && (int) $factura->contrato_id === (int) $contrato->id
                ? (string) $factura->iva_pct
                : (string) $contrato->iva_pct;

            return ReglasDeFactura::desglose((string) Dinero::of($this->importe), (string) Dinero::of($retencion), $iva);
        } catch (MathException|\OverflowException|\InvalidArgumentException) {
            return null;
        }
    }

    public function render(): View
    {
        $contratos = Contrato::query()
            ->with('proyecto:id,nombre')
            ->where(fn ($q) => $q->where('estatus', '<>', EstatusContrato::Cancelado)->when($this->contratoId, fn ($q) => $q->orWhere('id', $this->contratoId)))
            ->orderBy('id')->get();

        $contrato = $this->contratoId === null || $this->contratoId === '' ? null : $contratos->firstWhere('id', (int) $this->contratoId);
        $factura = $this->facturaId === null ? null : Factura::query()->find($this->facturaId);
        $desglose = $this->desglose($contrato, $factura);
        $porFacturar = $contrato === null ? null : (string) (ContratoResumen::query()->find($contrato->id)?->getAttribute('por_facturar') ?? '0');

        // Aviso informativo: la confirmación real ocurre al guardar (RN-08)
        $exceso = null;
        if ($desglose !== null && $porFacturar !== null && $this->facturaId === null) {
            $dif = $desglose['subtotal']->minus($porFacturar);
            $exceso = $dif->isGreaterThan(Dinero::of('0')) ? (string) $dif->round() : null;
        }

        return view('livewire.facturas.formulario-factura', [
            'contratos' => $contratos->mapWithKeys(fn (Contrato $c) => [$c->id => $c->proyecto->nombre.' · '.$c->concepto.($c->numero_pedido !== null ? ' · '.$c->numero_pedido : '')])->all(),
            'contrato' => $contrato,
            'tipos' => TipoFactura::cases(),
            'formasPago' => config('gadit.formas_pago'),
            'desglose' => $desglose,
            'porFacturar' => $porFacturar,
            'excesoVivo' => $exceso,
            'bloqueados' => $factura !== null && $factura->cobros()->exists(),
            'editando' => $this->facturaId !== null,
        ]);
    }
}
