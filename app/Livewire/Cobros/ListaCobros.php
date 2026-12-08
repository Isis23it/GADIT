<?php

namespace App\Livewire\Cobros;

use App\Livewire\Concerns\ConListado;
use App\Models\Cliente;
use App\Models\Cobro;
use App\Models\Cuenta;
use App\Support\Formato;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Component;

/**
 * Listado de cobros (RF-43): fecha, folio, cliente, cuenta, importe, IVA, total, forma de pago, referencia y
 * complemento («Sí», «Pendiente» o «No aplica» según RN-04). Los cobros borrados no se listan (RN-20).
 */
#[Layout('layouts.app', ['title' => 'Cobros'])]
class ListaCobros extends Component
{
    use ConListado;

    /** Clave pública de la columna => columna SQL. */
    private const COLUMNAS = [
        'fecha' => 'cobros.fecha',
        'folio' => 'facturas.folio',
        'importe' => 'cobros.importe',
        'total' => 'total',
    ];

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
        ]);
    }
}
