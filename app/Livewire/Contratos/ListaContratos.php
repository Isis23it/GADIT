<?php

namespace App\Livewire\Contratos;

use App\Enums\EstatusContrato;
use App\Enums\TipoContrato;
use App\Livewire\Concerns\ConExportacion;
use App\Livewire\Concerns\ConListado;
use App\Models\Cliente;
use App\Models\Contrato;
use App\Models\Proyecto;
use App\Models\Vistas\ContratoResumen;
use App\Support\Formato;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Listado de contratos (RF-40): lee `v_contratos_resumen`, así que contratado, ajustes, neto, facturado,
 * por facturar, cobrado y por cobrar nunca se capturan ni se recalculan aquí (sin IVA, RN-08).
 * Filtros por proyecto, cliente, tipo, estatus y texto, guardados en la URL; totales de lo filtrado al pie.
 */
#[Layout('layouts.app', ['title' => 'Contratos'])]
class ListaContratos extends Component
{
    use ConExportacion, ConListado;

    /** Clave pública de la columna => columna SQL. */
    private const COLUMNAS = [
        'proyecto' => 'proyectos.nombre',
        'concepto' => 'v_contratos_resumen.concepto',
        'contratado' => 'v_contratos_resumen.contratado',
        'neto' => 'v_contratos_resumen.neto',
        'por_facturar' => 'v_contratos_resumen.por_facturar',
        'por_cobrar' => 'v_contratos_resumen.por_cobrar',
    ];

    /**
     * @param  Builder<ContratoResumen>  $consulta
     * @param  array<int, string>  $clientes
     * @param  array<int, string>  $proyectos
     * @return array<string, string>
     */
    private function aplicarFiltros(Builder $consulta, array $clientes, array $proyectos): array
    {
        $fichas = [];

        foreach (['cliente' => ['proyectos.cliente_id', $clientes, 'Cliente'], 'proyecto' => ['v_contratos_resumen.proyecto_id', $proyectos, 'Proyecto']] as $clave => [$columna, $opciones, $etiqueta]) {
            $valor = $this->filtros[$clave] ?? null;

            if (is_numeric($valor) && array_key_exists((int) $valor, $opciones)) {
                $consulta->where($columna, (int) $valor);
                $fichas[$clave] = $etiqueta.': '.$opciones[(int) $valor];
            }
        }

        $tipo = $this->filtro('tipo', array_column(TipoContrato::cases(), 'value'));
        if ($tipo !== null) {
            $consulta->where('v_contratos_resumen.tipo', $tipo);
            $fichas['tipo'] = 'Tipo: '.TipoContrato::from($tipo)->label();
        }

        $estatus = $this->filtro('estatus', array_column(EstatusContrato::cases(), 'value'));
        if ($estatus !== null) {
            $consulta->where('contratos.estatus', $estatus);
            $fichas['estatus'] = 'Estatus: '.EstatusContrato::from($estatus)->label();
        }

        return $fichas;
    }

    /** Exporta los contratos con la búsqueda, los filtros y el orden de la pantalla (RF-07). */
    public function exportar(string $formato): ?StreamedResponse
    {
        Gate::authorize('viewAny', Contrato::class);

        $clientes = Cliente::query()->pluck('nombre', 'id')->all();
        $proyectos = Proyecto::query()->pluck('nombre', 'id')->all();

        $consulta = ContratoResumen::query()
            ->join('contratos', 'contratos.id', '=', 'v_contratos_resumen.contrato_id')
            ->join('proyectos', 'proyectos.id', '=', 'v_contratos_resumen.proyecto_id')
            ->join('clientes', 'clientes.id', '=', 'proyectos.cliente_id')
            ->select([
                'v_contratos_resumen.*',
                'contratos.estatus as estatus',
                'contratos.fecha as fecha',
                'proyectos.nombre as proyecto_nombre',
                'clientes.nombre as cliente_nombre',
            ]);

        $this->aplicarBusqueda($consulta, ['v_contratos_resumen.concepto', 'v_contratos_resumen.numero_pedido', 'proyectos.nombre', 'clientes.nombre']);
        $this->aplicarFiltros($consulta, $clientes, $proyectos);

        // A propósito igual que render(): los contratos se listan por proyecto de la A a la Z y solo bajan
        // si se pide «desc». Los otros listados (fechas) arrancan en descendente cuando no hay columna elegida.
        $clave = $this->columnaDeOrden(self::COLUMNAS, 'proyecto');
        $direccion = $this->direccion === 'desc' ? 'desc' : 'asc';
        $consulta->orderBy(self::COLUMNAS[$clave], $direccion)->orderBy('v_contratos_resumen.contrato_id');

        return $this->descargarListado('contratos', $formato, 'contratos', $consulta, [
            'Proyecto', 'Cliente', 'Concepto', 'Pedido', 'Tipo', 'Estatus', 'Fecha', 'Contratado', 'Ajustes',
            'Neto', 'Facturado', 'Por facturar', 'Cobrado', 'Por cobrar',
        ], fn (ContratoResumen $c) => [
            $c->getAttribute('proyecto_nombre'),
            $c->getAttribute('cliente_nombre'),
            $c->concepto,
            $c->numero_pedido,
            $c->tipo->label(),
            EstatusContrato::tryFrom((string) $c->getAttribute('estatus'))?->label() ?? $c->getAttribute('estatus'),
            Formato::fecha($c->getAttribute('fecha')),
            (string) $c->contratado,
            (string) $c->ajustes,
            (string) $c->neto,
            (string) $c->facturado,
            (string) $c->por_facturar,
            (string) $c->cobrado,
            (string) $c->por_cobrar,
        ], [7, 8, 9, 10, 11, 12, 13]);
    }

    public function render(): View
    {
        $clientes = Cliente::query()->orderBy('nombre')->pluck('nombre', 'id')->all();
        $proyectos = Proyecto::query()->orderBy('nombre')->pluck('nombre', 'id')->all();

        $consulta = ContratoResumen::query()
            ->join('contratos', 'contratos.id', '=', 'v_contratos_resumen.contrato_id')
            ->join('proyectos', 'proyectos.id', '=', 'v_contratos_resumen.proyecto_id')
            ->join('clientes', 'clientes.id', '=', 'proyectos.cliente_id')
            ->select([
                'v_contratos_resumen.*',
                'contratos.estatus as estatus',
                'contratos.fecha as fecha',
                'proyectos.nombre as proyecto_nombre',
                'clientes.nombre as cliente_nombre',
            ]);

        $this->aplicarBusqueda($consulta, ['v_contratos_resumen.concepto', 'v_contratos_resumen.numero_pedido', 'proyectos.nombre', 'clientes.nombre']);
        $fichas = $this->aplicarFiltros($consulta, $clientes, $proyectos);

        $sumas = (array) ((clone $consulta)->toBase()->select(
            array_map(
                fn (string $c) => DB::raw("COALESCE(SUM(v_contratos_resumen.{$c}), 0) AS {$c}"),
                ['contratado', 'ajustes', 'neto', 'facturado', 'por_facturar', 'cobrado', 'por_cobrar'],
            )
        )->first());

        $clave = $this->columnaDeOrden(self::COLUMNAS, 'proyecto');
        $direccion = $this->direccion === 'desc' ? 'desc' : 'asc';
        $consulta->orderBy(self::COLUMNAS[$clave], $direccion)->orderBy('v_contratos_resumen.contrato_id');

        return view('livewire.contratos.lista-contratos', [
            'contratos' => $consulta->paginate($this->tamanoPagina()),
            'sumas' => $sumas,
            'clientesOpciones' => $clientes,
            'proyectosOpciones' => $proyectos,
            'tipos' => TipoContrato::cases(),
            'estatuses' => EstatusContrato::cases(),
            'ordenActivo' => $clave,
            'direccionActiva' => $direccion,
            'fichas' => $fichas,
            'hayFiltros' => $this->hayFiltrosActivos(),
            'puedeCrear' => Gate::allows('create', Contrato::class),
        ]);
    }
}
