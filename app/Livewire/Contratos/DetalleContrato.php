<?php

namespace App\Livewire\Contratos;

use App\Enums\EstatusContrato;
use App\Models\Contrato;
use App\Models\ContratoAjuste;
use App\Models\Factura;
use App\Models\Vistas\ContratoResumen;
use App\Models\Vistas\FacturaResumen;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * Detalle de un contrato (RF-40): los siete indicadores de `v_contratos_resumen` arriba y pestañas con sus
 * facturas («Nueva factura» ya ligada al contrato), ajustes, adendas y adjuntos. El historial llega en el
 * hito 3 (RF-09). Todo se lee de las vistas: aquí no se recalcula nada (RN-08).
 */
#[Layout('layouts.app', ['title' => 'Contrato'])]
class DetalleContrato extends Component
{
    private const PESTANAS = ['facturas' => 'Facturas', 'ajustes' => 'Ajustes', 'adendas' => 'Adendas', 'adjuntos' => 'Adjuntos'];

    #[Locked]
    public int $contratoId = 0;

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
            'puedeFacturar' => Gate::allows('create', Factura::class) && $contrato->estatus !== EstatusContrato::Cancelado,
        ]);
    }
}
