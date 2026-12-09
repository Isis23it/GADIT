<?php

namespace App\Livewire\Facturas;

use App\Actions\Facturas\CancelarFactura;
use App\Actions\Facturas\ReactivarFactura;
use App\Enums\MetodoPago;
use App\Enums\SituacionFactura;
use App\Exceptions\ReglaDeNegocioException;
use App\Livewire\Concerns\ConExportacion;
use App\Livewire\Concerns\ConListado;
use App\Models\Cliente;
use App\Models\Cobro;
use App\Models\Contrato;
use App\Models\Factura;
use App\Models\Proyecto;
use App\Models\Vistas\FacturaResumen;
use App\Support\Formato;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Listado de facturas (RF-42): lee `v_facturas`, así que subtotal, IVA, total, cobrado, saldo y situación
 * nunca se capturan ni se recalculan aquí. Filtros guardados en la URL y sumas de lo filtrado en el pie.
 * Cancelar (con motivo) y reactivar son del admin (RN-20).
 */
#[Layout('layouts.app', ['title' => 'Facturas'])]
class ListaFacturas extends Component
{
    use ConExportacion, ConListado;

    /** Clave pública de la columna => columna de la vista. */
    private const COLUMNAS = [
        'folio' => 'v_facturas.folio',
        'emision' => 'v_facturas.fecha_emision',
        'vencimiento' => 'v_facturas.fecha_vencimiento',
        'subtotal' => 'v_facturas.subtotal',
        'total' => 'v_facturas.total',
        'saldo' => 'v_facturas.saldo',
    ];

    /** Factura que se está por cancelar y su `updated_at` al abrir la ventana (DEC-12). Solo los fija el servidor. */
    #[Locked]
    public ?int $porCancelar = null;

    #[Locked]
    public ?string $versionPorCancelar = null;

    public string $motivoCancelacion = '';

    /** Regla de negocio que impidió cancelar (se muestra dentro de la ventana). */
    public ?string $errorCancelar = null;

    /** Regla de negocio que impidió reactivar (se muestra arriba del listado). */
    public ?string $errorAccion = null;

    public function confirmarCancelacion(int $id): void
    {
        $factura = Factura::findOrFail($id);
        Gate::authorize('delete', $factura);

        $this->porCancelar = $id;
        $this->versionPorCancelar = (string) $factura->updated_at;
        $this->motivoCancelacion = '';
        $this->errorCancelar = null;
        $this->dispatch('abrir-modal', nombre: 'cancelar-factura');
    }

    public function cancelar(): void
    {
        if ($this->porCancelar === null) {
            return;
        }

        $factura = Factura::findOrFail($this->porCancelar);
        Gate::authorize('delete', $factura);

        try {
            (new CancelarFactura)->handle($factura, (string) $this->versionPorCancelar, $this->motivoCancelacion);
        } catch (ReglaDeNegocioException $e) {
            $this->errorCancelar = $e->getMessage();

            return;
        }

        $this->reset('porCancelar', 'versionPorCancelar', 'motivoCancelacion', 'errorCancelar');
        $this->dispatch('cerrar-modal', nombre: 'cancelar-factura');
        $this->dispatch('aviso', tipo: 'exito', mensaje: 'Factura cancelada');
    }

    public function reactivar(int $id): void
    {
        $factura = Factura::findOrFail($id);
        Gate::authorize('restore', $factura);

        $this->errorAccion = null;

        try {
            (new ReactivarFactura)->handle($factura, (string) $factura->updated_at);
        } catch (ReglaDeNegocioException $e) {
            $this->errorAccion = $e->getMessage();

            return;
        }

        $this->dispatch('aviso', tipo: 'exito', mensaje: 'Factura reactivada');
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

    /**
     * Aplica los filtros y devuelve las fichas de los activos.
     *
     * @param  Builder<FacturaResumen>  $consulta
     * @param  array<int, string>  $clientes
     * @param  array<int, string>  $proyectos
     * @param  array<int, string>  $contratos
     * @return array<string, string>
     */
    private function aplicarFiltros(Builder $consulta, array $clientes, array $proyectos, array $contratos): array
    {
        $fichas = [];

        $situacion = $this->filtro('situacion', array_column(SituacionFactura::cases(), 'value'));
        if ($situacion !== null) {
            $consulta->where('v_facturas.situacion', $situacion);
            $fichas['situacion'] = 'Situación: '.SituacionFactura::from($situacion)->label();
        }

        foreach (['cliente' => ['v_facturas.cliente_id', $clientes, 'Cliente'], 'proyecto' => ['v_facturas.proyecto_id', $proyectos, 'Proyecto'], 'contrato' => ['v_facturas.contrato_id', $contratos, 'Contrato']] as $clave => [$columna, $opciones, $etiqueta]) {
            $id = $this->idDe($clave, array_keys($opciones));

            if ($id !== null) {
                $consulta->where($columna, $id);
                $fichas[$clave] = $etiqueta.': '.$opciones[$id];
            }
        }

        $rangos = [
            'emision_desde' => ['v_facturas.fecha_emision', '>=', 'Emitida desde: '],
            'emision_hasta' => ['v_facturas.fecha_emision', '<=', 'Emitida hasta: '],
            'vence_desde' => ['v_facturas.fecha_vencimiento', '>=', 'Vence desde: '],
            'vence_hasta' => ['v_facturas.fecha_vencimiento', '<=', 'Vence hasta: '],
        ];

        foreach ($rangos as $clave => [$columna, $operador, $etiqueta]) {
            $fecha = $this->fechaValida($clave);

            if ($fecha !== null) {
                $consulta->whereDate($columna, $operador, $fecha);
                $fichas[$clave] = $etiqueta.Formato::fecha($fecha);
            }
        }

        $metodo = $this->filtro('metodo', array_column(MetodoPago::cases(), 'value'));
        if ($metodo !== null) {
            $consulta->where('v_facturas.metodo_pago', $metodo);
            $fichas['metodo'] = 'Método: '.$metodo;
        }

        // «Solo con saldo»: una factura cancelada no cobra nada, así que no cuenta aunque su saldo calculado sea positivo
        if (($this->filtros['saldo'] ?? null) === '1') {
            $consulta->where('v_facturas.saldo', '>', 0)->where('v_facturas.estatus', '<>', 'cancelada');
            $fichas['saldo'] = 'Solo con saldo';
        }

        return $fichas;
    }

    /** Exporta las facturas con la búsqueda, los filtros y el orden de la pantalla (RF-07). */
    public function exportar(string $formato): ?StreamedResponse
    {
        Gate::authorize('viewAny', Factura::class);

        $clientes = Cliente::query()->pluck('nombre', 'id')->all();
        $proyectos = Proyecto::query()->pluck('nombre', 'id')->all();
        $contratos = Contrato::query()->with('proyecto:id,nombre')->get()
            ->mapWithKeys(fn (Contrato $c) => [$c->id => $c->proyecto->nombre.' · '.$c->concepto.($c->numero_pedido !== null ? ' · '.$c->numero_pedido : '')])
            ->all();

        $consulta = FacturaResumen::query()
            ->join('clientes', 'clientes.id', '=', 'v_facturas.cliente_id')
            ->join('proyectos', 'proyectos.id', '=', 'v_facturas.proyecto_id')
            ->join('contratos', 'contratos.id', '=', 'v_facturas.contrato_id')
            ->select([
                'v_facturas.*',
                'clientes.nombre as cliente_nombre',
                'proyectos.nombre as proyecto_nombre',
                'contratos.concepto as contrato_concepto',
            ]);

        $this->aplicarBusqueda($consulta, ['v_facturas.folio', 'v_facturas.uuid', 'v_facturas.concepto']);
        $this->aplicarFiltros($consulta, $clientes, $proyectos, $contratos);

        $clave = $this->columnaDeOrden(self::COLUMNAS, 'emision');
        $direccion = $this->orden === '' ? 'desc' : ($this->direccion === 'desc' ? 'desc' : 'asc');
        $consulta->orderBy(self::COLUMNAS[$clave], $direccion)->orderBy('v_facturas.id', $direccion);

        return $this->descargarListado('facturas', $formato, 'facturas', $consulta, [
            'Folio', 'UUID', 'Cliente', 'Proyecto', 'Contrato', 'Concepto', 'Tipo', 'Método de pago', 'Emisión',
            'Vencimiento', 'Subtotal', 'IVA', 'Total', 'Cobrado', 'Saldo', 'Situación',
        ], fn (FacturaResumen $f) => [
            $f->folio,
            $f->uuid,
            $f->getAttribute('cliente_nombre'),
            $f->getAttribute('proyecto_nombre'),
            $f->getAttribute('contrato_concepto'),
            $f->concepto,
            $f->tipo->label(),
            $f->metodo_pago?->value,
            Formato::fecha($f->fecha_emision),
            Formato::fecha($f->fecha_vencimiento),
            (string) $f->subtotal,
            (string) $f->iva,
            (string) $f->total,
            (string) $f->cobrado_total,
            (string) $f->saldo,
            $f->situacion->label(),
        ], [10, 11, 12, 13, 14]);
    }

    public function render(): View
    {
        $clientes = Cliente::query()->orderBy('nombre')->pluck('nombre', 'id')->all();
        $proyectos = Proyecto::query()->orderBy('nombre')->pluck('nombre', 'id')->all();
        $contratos = Contrato::query()->with('proyecto:id,nombre')->orderBy('id')->get()
            ->mapWithKeys(fn (Contrato $c) => [$c->id => $c->proyecto->nombre.' · '.$c->concepto.($c->numero_pedido !== null ? ' · '.$c->numero_pedido : '')])
            ->all();

        $consulta = FacturaResumen::query()
            ->join('clientes', 'clientes.id', '=', 'v_facturas.cliente_id')
            ->join('proyectos', 'proyectos.id', '=', 'v_facturas.proyecto_id')
            ->join('contratos', 'contratos.id', '=', 'v_facturas.contrato_id')
            ->select([
                'v_facturas.*',
                'clientes.nombre as cliente_nombre',
                'proyectos.nombre as proyecto_nombre',
                'contratos.concepto as contrato_concepto',
            ]);

        $this->aplicarBusqueda($consulta, ['v_facturas.folio', 'v_facturas.uuid', 'v_facturas.concepto']);
        $fichas = $this->aplicarFiltros($consulta, $clientes, $proyectos, $contratos);

        $sumas = (array) ((clone $consulta)->toBase()->select([
            DB::raw('COALESCE(SUM(v_facturas.subtotal), 0) AS subtotal'),
            DB::raw('COALESCE(SUM(v_facturas.iva), 0) AS iva'),
            DB::raw('COALESCE(SUM(v_facturas.total), 0) AS total'),
            DB::raw('COALESCE(SUM(v_facturas.cobrado_total), 0) AS cobrado'),
            DB::raw('COALESCE(SUM(v_facturas.saldo), 0) AS saldo'),
        ])->first());

        $clave = $this->columnaDeOrden(self::COLUMNAS, 'emision');
        $direccion = $this->orden === '' ? 'desc' : ($this->direccion === 'desc' ? 'desc' : 'asc');
        $consulta->orderBy(self::COLUMNAS[$clave], $direccion)->orderBy('v_facturas.id', $direccion);

        return view('livewire.facturas.lista-facturas', [
            'facturas' => $consulta->paginate($this->tamanoPagina()),
            'sumas' => $sumas,
            'clientesOpciones' => $clientes,
            'proyectosOpciones' => $proyectos,
            'contratosOpciones' => $contratos,
            'situaciones' => SituacionFactura::cases(),
            'ordenActivo' => $this->orden === '' ? 'emision' : $clave,
            'direccionActiva' => $direccion,
            'fichas' => $fichas,
            'hayFiltros' => $this->hayFiltrosActivos(),
            'hoy' => now('America/Mexico_City')->startOfDay(),
            // La Policy se pregunta con el modelo real: las filas son de `v_facturas`, que no tiene Policy
            'puedeEditar' => Gate::allows('update', new Factura),
            'puedeCobrar' => Gate::allows('create', Cobro::class),
            'puedeCancelar' => Gate::allows('delete', new Factura),
            'puedeReactivar' => Gate::allows('restore', new Factura),
        ]);
    }
}
