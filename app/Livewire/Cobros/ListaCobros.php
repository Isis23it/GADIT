<?php

namespace App\Livewire\Cobros;

use App\Actions\Cobros\CrearCobro;
use App\Actions\Cobros\EditarCobro;
use App\Actions\Cobros\EliminarCobro;
use App\Enums\TipoCuenta;
use App\Livewire\Concerns\ConExportacion;
use App\Livewire\Concerns\ConFormulario;
use App\Livewire\Concerns\ConListado;
use App\Models\Cliente;
use App\Models\Cobro;
use App\Models\Cuenta;
use App\Models\Factura;
use App\Models\Vistas\FacturaResumen;
use App\Support\Dinero;
use App\Support\Formato;
use Brick\Math\Exception\MathException;
use Closure;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use InvalidArgumentException;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Url;
use Livewire\Component;
use OverflowException;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Listado de cobros (RF-43): fecha, folio, cliente, cuenta, importe, IVA, total, forma de pago, referencia y
 * complemento («Sí», «Pendiente» o «No aplica» según RN-04). Los cobros borrados no se listan (RN-20).
 * Alta y edición en ventana modal con IVA propuesto por RN-06; borrar es lógico y solo del admin (RN-20).
 * `/cobros?factura=ID` abre el alta con esa factura elegida («Cobrar» desde facturas).
 */
#[Layout('layouts.app', ['title' => 'Cobros'])]
class ListaCobros extends Component
{
    use ConExportacion, ConFormulario, ConListado;

    /** Clave pública de la columna => columna SQL. */
    private const COLUMNAS = [
        'fecha' => 'cobros.fecha',
        'folio' => 'facturas.folio',
        'importe' => 'cobros.importe',
        'total' => 'total',
    ];

    /** Factura a la que se quiere cobrar, desde el enlace «Cobrar» de facturas. */
    #[Url(as: 'factura', except: '')]
    public string $cobrarFactura = '';

    /** Pide a la pantalla abrir el alta nada más cargar (el enlace «Cobrar»). */
    #[Locked]
    public bool $abrirAlCargar = false;

    #[Locked]
    public ?int $cobroId = null;

    public int|string|null $facturaId = null;

    public string $fecha = '';

    public int|string|null $cuentaId = null;

    public string $importe = '';

    public string $iva = '';

    public string $formaPago = '03';

    public ?string $referencia = null;

    public ?string $complementoUuid = null;

    public ?string $notas = null;

    /** Cobro que se está por borrar y el texto de la confirmación; solo los fija el servidor. */
    #[Locked]
    public ?int $porBorrar = null;

    #[Locked]
    public ?string $resumenPorBorrar = null;

    public function mount(): void
    {
        $pedida = $this->cobrarFactura !== '' ? $this->cobrarFactura : request()->query('factura');

        if (is_string($pedida) && ctype_digit($pedida) && Gate::allows('create', Cobro::class) && Factura::query()->whereKey((int) $pedida)->exists()) {
            $this->prepararAlta((int) $pedida);
            $this->abrirAlCargar = true;
        }
    }

    /** @return array<string, array<int, mixed>> */
    protected function rules(): array
    {
        return [
            'facturaId' => ['required', Rule::exists('facturas', 'id')],
            'fecha' => ['required', 'date'],
            'cuentaId' => ['required', Rule::exists('cuentas', 'id')->where('activa', true)],
            'importe' => ['required', $this->reglaDeNumero('El importe no es válido')],
            'iva' => ['nullable', $this->reglaDeNumero('El IVA no es válido')],
            'formaPago' => ['required', Rule::in(array_map('strval', array_keys(config('gadit.formas_pago'))))],
            'referencia' => ['nullable', 'string', 'max:80'],
            'complementoUuid' => ['nullable', 'string', 'regex:/^[0-9A-Fa-f]{8}-[0-9A-Fa-f]{4}-[0-9A-Fa-f]{4}-[0-9A-Fa-f]{4}-[0-9A-Fa-f]{12}$/'],
            'notas' => ['nullable', 'string', 'max:255'],
        ];
    }

    /** @return array<string, string> */
    protected function messages(): array
    {
        return [
            'facturaId.required' => 'Elige la factura',
            'fecha.required' => 'Indica la fecha del cobro',
            'cuentaId.required' => 'Elige la cuenta',
            'cuentaId.exists' => 'Elige una cuenta activa',
            'importe.required' => 'Indica el importe',
            'formaPago.required' => 'Elige la forma de pago',
            'formaPago.in' => 'Elige una forma de pago de la lista',
            'referencia.max' => 'La referencia no puede pasar de 80 caracteres',
            'complementoUuid.regex' => 'El UUID debe tener el formato 8-4-4-4-12',
            'notas.max' => 'Las notas no pueden pasar de 255 caracteres',
        ];
    }

    private function reglaDeNumero(string $mensaje): Closure
    {
        return function (string $atributo, mixed $valor, Closure $falla) use ($mensaje): void {
            try {
                Dinero::of($valor);
            } catch (MathException|OverflowException|InvalidArgumentException) {
                $falla($mensaje);
            }
        };
    }

    /** Abre el alta vacía (con la factura elegida si viene de una) o la edición del cobro indicado. */
    public function abrir(?int $id = null): void
    {
        if ($id === null) {
            Gate::authorize('create', Cobro::class);
            $this->prepararAlta();
        } else {
            $cobro = Cobro::findOrFail($id);
            Gate::authorize('update', $cobro);

            $this->abrirFormulario($cobro);
            $this->cobroId = $cobro->id;
            $this->facturaId = $cobro->factura_id;
            $this->fecha = $cobro->fecha->toDateString();
            $this->cuentaId = $cobro->cuenta_id;
            $this->importe = (string) $cobro->importe;
            $this->iva = (string) $cobro->iva;
            $this->formaPago = (string) ($cobro->forma_pago ?? '');
            $this->referencia = $cobro->referencia;
            $this->complementoUuid = $cobro->complemento_uuid;
            $this->notas = $cobro->notas;
        }

        $this->dispatch('abrir-modal', nombre: 'cobro');
    }

    /** Deja el formulario de alta listo: hoy, la cuenta del cobro anterior o el banco, y lo propuesto por la factura. */
    private function prepararAlta(?int $facturaId = null): void
    {
        $this->abrirFormulario();
        $this->reset('cobroId', 'importe', 'iva', 'referencia', 'complementoUuid', 'notas');
        $this->facturaId = $facturaId;
        $this->fecha = now('America/Mexico_City')->toDateString();
        $this->formaPago = '03';
        $this->cuentaId = $this->cuentaPropuesta();

        if ($facturaId !== null) {
            $this->proponer(true);
        }
    }

    private function cuentaPropuesta(): ?int
    {
        $activas = Cuenta::query()->where('activa', true);

        $anterior = Cobro::query()->latest('id')->value('cuenta_id');
        if ($anterior !== null && (clone $activas)->whereKey($anterior)->exists()) {
            return (int) $anterior;
        }

        $banco = (clone $activas)->where('tipo', TipoCuenta::Banco)->orderBy('id')->value('id');

        return $banco === null ? null : (int) $banco;
    }

    /** Al elegir otra factura se propone el saldo pendiente sin IVA y su IVA (RN-05, RN-06). */
    public function updatedFacturaId(): void
    {
        if ($this->cobroId !== null) {
            return; // un cobro nunca se mueve a otra factura
        }

        $this->facturaId = $this->facturaId === '' ? null : $this->facturaId;
        $this->errorRegla = null;

        if ($this->facturaId !== null) {
            $this->proponer(true);
        }
    }

    /** Al cambiar el importe se vuelve a proponer el IVA; sigue siendo editable (RN-06). */
    public function updatedImporte(): void
    {
        $this->proponer(false);
    }

    private function proponer(bool $conImporte): void
    {
        $resumen = $this->resumenDeFactura();
        $factura = $this->facturaId === null ? null : Factura::query()->find((int) $this->facturaId);

        if ($resumen === null || $factura === null) {
            return;
        }

        $saldo = Dinero::of((string) $resumen->subtotal)->minus((string) $resumen->cobrado_sin_iva);

        if ($conImporte) {
            $this->importe = (string) ($saldo->isLessThan(Dinero::of('0')) ? Dinero::of('0')->round() : $saldo->round());
        }

        try {
            $importe = Dinero::of($this->importe)->round();
        } catch (MathException|OverflowException|InvalidArgumentException) {
            $this->iva = '';

            return;
        }

        if (! $saldo->minus($importe)->isGreaterThan(Dinero::of('0.01'))) {
            // Liquida la factura: el IVA que falta, para que no sobren ni falten centavos
            $falta = Dinero::of((string) $resumen->iva)->minus((string) $resumen->cobrado_iva);
            $this->iva = (string) ($falta->isLessThan(Dinero::of('0')) ? Dinero::of('0')->round() : $falta->round());
        } else {
            $this->iva = (string) $importe->times((string) $factura->iva_pct)->dividedBy('100')->round();
        }
    }

    private function resumenDeFactura(): ?FacturaResumen
    {
        if ($this->facturaId === null || $this->facturaId === '' || ! is_numeric($this->facturaId)) {
            return null;
        }

        return FacturaResumen::query()->find((int) $this->facturaId);
    }

    public function guardar(): void
    {
        $this->prepararGuardado();

        if ($this->guardarFormulario($this->accion(), modal: 'cobro')) {
            $this->avisarNuevoSaldo();
            $this->reset('abrirAlCargar', 'cobrarFactura');
        }
    }

    private function prepararGuardado(): void
    {
        if ($this->cobroId === null) {
            Gate::authorize('create', Cobro::class);
        } else {
            Gate::authorize('update', Cobro::findOrFail($this->cobroId));
        }

        $this->facturaId = $this->facturaId === '' ? null : $this->facturaId;
        $this->cuentaId = $this->cuentaId === '' ? null : $this->cuentaId;
        $this->referencia = $this->limpio($this->referencia);
        $this->complementoUuid = $this->limpio($this->complementoUuid);
        $this->notas = $this->limpio($this->notas);
    }

    private function limpio(?string $valor): ?string
    {
        $valor = trim((string) $valor);

        return $valor === '' ? null : $valor;
    }

    private function accion(): Closure
    {
        return function (array $datos): void {
            $atributos = [
                'cuenta_id' => (int) $datos['cuentaId'],
                'fecha' => $datos['fecha'],
                'importe' => (string) Dinero::of($datos['importe'])->round(),
                'iva' => trim((string) ($datos['iva'] ?? '')) === '' ? '0.00' : (string) Dinero::of($datos['iva'])->round(),
                'forma_pago' => $datos['formaPago'],
                'referencia' => $datos['referencia'] ?? null,
                'complemento_uuid' => isset($datos['complementoUuid']) ? strtolower($datos['complementoUuid']) : null,
                'notas' => $datos['notas'] ?? null,
            ];

            if ($this->cobroId === null) {
                (new CrearCobro)->handle(Factura::findOrFail((int) $datos['facturaId']), $atributos);

                return;
            }

            (new EditarCobro)->handle(Cobro::findOrFail($this->cobroId), (string) $this->actualizadoEn, $atributos);
        };
    }

    /** Tras guardar o borrar se muestra cómo quedó la factura: saldo y situación (RF-43). */
    private function avisarNuevoSaldo(): void
    {
        $resumen = $this->resumenDeFactura();

        if ($resumen !== null) {
            $this->dispatch('aviso', tipo: 'exito', mensaje: "Factura {$resumen->folio}: saldo ".Formato::moneda($resumen->saldo).' · '.$resumen->situacion->label());
        }
    }

    /** Abre la confirmación de borrado de un cobro (solo admin, RN-20). */
    public function confirmarBorrado(int $id): void
    {
        $cobro = Cobro::query()->with('factura:id,folio')->findOrFail($id);

        Gate::authorize('delete', $cobro);

        $this->porBorrar = $cobro->id;
        $this->resumenPorBorrar = "Cobro de {$cobro->factura->folio} del ".Formato::fecha($cobro->fecha).' por '.Formato::moneda((string) Dinero::of($cobro->importe)->plus($cobro->iva));

        $this->dispatch('abrir-modal', nombre: 'borrar-cobro');
    }

    public function borrar(): void
    {
        if ($this->porBorrar === null) {
            return;
        }

        $cobro = Cobro::findOrFail($this->porBorrar);

        Gate::authorize('delete', $cobro);

        (new EliminarCobro)->handle($cobro);

        $this->facturaId = $cobro->factura_id;
        $this->reset('porBorrar', 'resumenPorBorrar');

        $this->dispatch('aviso', tipo: 'exito', mensaje: 'Eliminado');
        $this->avisarNuevoSaldo();
        $this->reset('facturaId');
    }

    /** Deja el formulario vacío sin perder la búsqueda, el orden ni los filtros del listado. */
    protected function reiniciarFormulario(): void
    {
        $this->resetExcept('buscar', 'orden', 'direccion', 'porPagina', 'filtros', 'paginators');
        $this->resetValidation();
    }

    /**
     * @param  Builder<Cobro>  $consulta
     * @param  array<int, string>  $clientes
     * @param  array<int, string>  $cuentas
     * @return array<string, string>
     */
    private function aplicarFiltros(Builder $consulta, array $clientes, array $cuentas): array
    {
        $fichas = [];

        foreach (['desde' => ['>=', 'Desde: '], 'hasta' => ['<=', 'Hasta: ']] as $clave => [$operador, $etiqueta]) {
            $fecha = $this->fechaValida($clave);

            if ($fecha !== null) {
                $consulta->whereDate('cobros.fecha', $operador, $fecha);
                $fichas[$clave] = $etiqueta.Formato::fecha($fecha);
            }
        }

        foreach (['cuenta' => ['cobros.cuenta_id', $cuentas, 'Cuenta'], 'cliente' => ['proyectos.cliente_id', $clientes, 'Cliente']] as $clave => [$columna, $opciones, $etiqueta]) {
            $id = $this->idDe($clave, array_keys($opciones));

            if ($id !== null) {
                $consulta->where($columna, $id);
                $fichas[$clave] = $etiqueta.': '.$opciones[$id];
            }
        }

        $forma = $this->filtro('forma', array_map('strval', array_keys(config('gadit.formas_pago'))));
        if ($forma !== null) {
            $consulta->where('cobros.forma_pago', $forma);
            $fichas['forma'] = 'Forma de pago: '.$forma;
        }

        // RN-04: pendiente = factura PPD y cobro sin UUID de complemento
        if (($this->filtros['complemento'] ?? null) === 'pendiente') {
            $consulta->where('facturas.metodo_pago', 'PPD')->whereNull('cobros.complemento_uuid');
            $fichas['complemento'] = 'Complemento pendiente';
        }

        return $fichas;
    }

    private function fechaValida(string $clave): ?string
    {
        $valor = $this->filtros[$clave] ?? null;

        return is_string($valor) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $valor) === 1 && strtotime($valor) !== false ? $valor : null;
    }

    /** @param  list<int>  $ids */
    private function idDe(string $clave, array $ids): ?int
    {
        $valor = $this->filtros[$clave] ?? null;

        return is_numeric($valor) && in_array((int) $valor, $ids, true) ? (int) $valor : null;
    }

    /** Exporta los cobros con la búsqueda, los filtros y el orden de la pantalla (RF-07). */
    public function exportar(string $formato): ?StreamedResponse
    {
        Gate::authorize('viewAny', Cobro::class);

        $clientes = Cliente::query()->pluck('nombre', 'id')->all();
        $cuentas = Cuenta::query()->pluck('nombre', 'id')->all();

        $consulta = Cobro::query()
            ->join('facturas', 'facturas.id', '=', 'cobros.factura_id')
            ->join('contratos', 'contratos.id', '=', 'facturas.contrato_id')
            ->join('proyectos', 'proyectos.id', '=', 'contratos.proyecto_id')
            ->join('clientes', 'clientes.id', '=', 'proyectos.cliente_id')
            ->join('cuentas', 'cuentas.id', '=', 'cobros.cuenta_id')
            ->select([
                'cobros.*',
                'facturas.folio as factura_folio',
                'facturas.metodo_pago as factura_metodo',
                'clientes.nombre as cliente_nombre',
                'cuentas.nombre as cuenta_nombre',
                DB::raw('(cobros.importe + cobros.iva) AS total'),
            ]);

        $this->aplicarBusqueda($consulta, ['facturas.folio', 'cobros.referencia', 'cobros.complemento_uuid']);
        $this->aplicarFiltros($consulta, $clientes, $cuentas);

        $clave = $this->columnaDeOrden(self::COLUMNAS, 'fecha');
        $direccion = $this->orden === '' ? 'desc' : ($this->direccion === 'desc' ? 'desc' : 'asc');
        $consulta->orderBy(self::COLUMNAS[$clave], $direccion)->orderBy('cobros.id', $direccion);

        return $this->descargarListado('cobros', $formato, 'cobros', $consulta, [
            'Fecha', 'Folio de factura', 'Cliente', 'Cuenta', 'Importe', 'IVA', 'Total', 'Forma de pago',
            'Referencia', 'UUID del complemento', 'Complemento',
        ], fn (Cobro $c) => [
            Formato::fecha($c->fecha),
            $c->getAttribute('factura_folio'),
            $c->getAttribute('cliente_nombre'),
            $c->getAttribute('cuenta_nombre'),
            (string) $c->importe,
            (string) $c->iva,
            bcadd((string) $c->importe, (string) $c->iva, 2),
            $c->forma_pago,
            $c->referencia,
            $c->complemento_uuid,
            $c->complemento_uuid ? 'Sí' : ($c->getAttribute('factura_metodo') === 'PPD' ? 'Pendiente' : 'No aplica'),
        ], [4, 5, 6]);
    }

    public function render(): View
    {
        $clientes = Cliente::query()->orderBy('nombre')->pluck('nombre', 'id')->all();
        $cuentas = Cuenta::query()->orderBy('nombre')->pluck('nombre', 'id')->all();

        $consulta = Cobro::query()
            ->join('facturas', 'facturas.id', '=', 'cobros.factura_id')
            ->join('contratos', 'contratos.id', '=', 'facturas.contrato_id')
            ->join('proyectos', 'proyectos.id', '=', 'contratos.proyecto_id')
            ->join('clientes', 'clientes.id', '=', 'proyectos.cliente_id')
            ->join('cuentas', 'cuentas.id', '=', 'cobros.cuenta_id')
            ->select([
                'cobros.*',
                'facturas.folio as factura_folio',
                'facturas.metodo_pago as factura_metodo',
                'clientes.nombre as cliente_nombre',
                'cuentas.nombre as cuenta_nombre',
                DB::raw('(cobros.importe + cobros.iva) AS total'),
            ]);

        $this->aplicarBusqueda($consulta, ['facturas.folio', 'cobros.referencia', 'cobros.complemento_uuid']);
        $fichas = $this->aplicarFiltros($consulta, $clientes, $cuentas);

        $sumas = (array) ((clone $consulta)->toBase()->select([
            DB::raw('COALESCE(SUM(cobros.importe), 0) AS importe'),
            DB::raw('COALESCE(SUM(cobros.iva), 0) AS iva'),
            DB::raw('COALESCE(SUM(cobros.importe + cobros.iva), 0) AS total'),
        ])->first());

        $clave = $this->columnaDeOrden(self::COLUMNAS, 'fecha');
        $direccion = $this->orden === '' ? 'desc' : ($this->direccion === 'desc' ? 'desc' : 'asc');
        $consulta->orderBy(self::COLUMNAS[$clave], $direccion)->orderBy('cobros.id', $direccion);

        return view('livewire.cobros.lista-cobros', [
            'cobros' => $consulta->paginate($this->tamanoPagina()),
            'sumas' => $sumas,
            'clientesOpciones' => $clientes,
            'cuentasOpciones' => $cuentas,
            'formasPago' => config('gadit.formas_pago'),
            'ordenActivo' => $this->orden === '' ? 'fecha' : $clave,
            'direccionActiva' => $direccion,
            'fichas' => $fichas,
            'hayFiltros' => $this->hayFiltrosActivos(),
            'puedeCrear' => Gate::allows('create', Cobro::class),
            'puedeEditar' => Gate::allows('update', new Cobro),
            'puedeBorrar' => Gate::allows('delete', new Cobro),
            'facturasOpciones' => $this->facturasOpciones(),
            'cuentasActivas' => Cuenta::query()->where('activa', true)->orderBy('nombre')->pluck('nombre', 'id')->all(),
            'resumenFactura' => $this->resumenDeFactura(),
        ]);
    }

    /**
     * Facturas a las que se puede cobrar (emitidas y con saldo) más la elegida, con su saldo con IVA.
     *
     * @return array<int, string>
     */
    private function facturasOpciones(): array
    {
        $elegida = is_numeric($this->facturaId) ? (int) $this->facturaId : null;

        return FacturaResumen::query()
            ->join('clientes', 'clientes.id', '=', 'v_facturas.cliente_id')
            ->select(['v_facturas.id', 'v_facturas.folio', 'v_facturas.saldo', 'clientes.nombre as cliente_nombre'])
            ->where(function (Builder $q) use ($elegida): void {
                $q->where(fn (Builder $q) => $q->where('v_facturas.estatus', '<>', 'cancelada')->where('v_facturas.saldo', '>', '0.01'))
                    ->when($elegida !== null, fn (Builder $q) => $q->orWhere('v_facturas.id', $elegida));
            })
            ->orderBy('v_facturas.folio')
            ->limit(500)
            ->get()
            ->mapWithKeys(fn (FacturaResumen $f) => [(int) $f->getAttribute('id') => $f->getAttribute('folio').' · '.$f->getAttribute('cliente_nombre').' · saldo '.Formato::moneda($f->getAttribute('saldo'))])
            ->all();
    }
}
