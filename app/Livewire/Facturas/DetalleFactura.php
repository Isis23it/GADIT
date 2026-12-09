<?php

namespace App\Livewire\Facturas;

use App\Actions\Facturas\CancelarFactura;
use App\Enums\MetodoPago;
use App\Exceptions\ReglaDeNegocioException;
use App\Models\Cobro;
use App\Models\Factura;
use App\Models\Vistas\FacturaResumen;
use App\Support\Dinero;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * Detalle de una factura (RF-42): totales de `v_facturas`, cobros, complementos de pago (RN-04) y adjuntos.
 * El historial llega en el hito 3 (RF-09). «Cancelar» (con motivo) es solo del admin (RN-20).
 */
#[Layout('layouts.app', ['title' => 'Factura'])]
class DetalleFactura extends Component
{
    #[Locked]
    public int $facturaId = 0;

    /** `updated_at` al abrir la ventana de cancelar (DEC-12); solo lo fija el servidor. */
    #[Locked]
    public ?string $versionPorCancelar = null;

    public string $motivoCancelacion = '';

    /** Regla de negocio que impidió cancelar (se muestra dentro de la ventana). */
    public ?string $errorCancelar = null;

    public function mount(Factura $factura): void
    {
        $this->facturaId = $factura->id;
    }

    public function confirmarCancelacion(): void
    {
        $factura = Factura::findOrFail($this->facturaId);
        Gate::authorize('delete', $factura);

        $this->versionPorCancelar = (string) $factura->updated_at;
        $this->motivoCancelacion = '';
        $this->errorCancelar = null;
        $this->dispatch('abrir-modal', nombre: 'cancelar-factura');
    }

    public function cancelar(): void
    {
        if ($this->versionPorCancelar === null) {
            return;
        }

        $factura = Factura::findOrFail($this->facturaId);
        Gate::authorize('delete', $factura);

        try {
            (new CancelarFactura)->handle($factura, $this->versionPorCancelar, $this->motivoCancelacion);
        } catch (ReglaDeNegocioException $e) {
            $this->errorCancelar = $e->getMessage();

            return;
        }

        $this->reset('versionPorCancelar', 'motivoCancelacion', 'errorCancelar');
        $this->dispatch('cerrar-modal', nombre: 'cancelar-factura');
        $this->dispatch('aviso', tipo: 'exito', mensaje: 'Factura cancelada');
    }

    public function render(): View
    {
        $factura = Factura::query()->findOrFail($this->facturaId);

        $resumen = FacturaResumen::query()
            ->join('clientes', 'clientes.id', '=', 'v_facturas.cliente_id')
            ->join('proyectos', 'proyectos.id', '=', 'v_facturas.proyecto_id')
            ->join('contratos', 'contratos.id', '=', 'v_facturas.contrato_id')
            ->select([
                'v_facturas.*',
                'clientes.nombre as cliente_nombre',
                'proyectos.nombre as proyecto_nombre',
                'contratos.concepto as contrato_concepto',
            ])
            ->where('v_facturas.id', $this->facturaId)
            ->firstOrFail();

        $cobros = Cobro::query()
            ->join('cuentas', 'cuentas.id', '=', 'cobros.cuenta_id')
            ->select(['cobros.*', 'cuentas.nombre as cuenta_nombre'])
            ->where('cobros.factura_id', $this->facturaId)
            ->orderBy('cobros.fecha')
            ->orderBy('cobros.id')
            ->get();

        $esPpd = $factura->metodo_pago === MetodoPago::PPD;

        return view('livewire.facturas.detalle-factura', [
            'factura' => $factura,
            'resumen' => $resumen,
            'cobros' => $cobros,
            'esPpd' => $esPpd,
            'complementos' => $this->complementos($cobros),
            'sinComplemento' => $esPpd ? $cobros->whereNull('complemento_uuid')->count() : 0,
            'vencidaParcial' => $resumen->situacion->value === 'parcial'
                && $resumen->fecha_vencimiento !== null
                && $resumen->fecha_vencimiento->lt(now()->startOfDay()),
            'puedeEditar' => Gate::allows('update', $factura),
            'puedeCobrar' => Gate::allows('create', Cobro::class) && $factura->estatus->value === 'emitida' && Dinero::of((string) $resumen->saldo)->isGreaterThan(Dinero::of('0.01')),
            'puedeCancelar' => Gate::allows('delete', $factura) && $factura->estatus->value === 'emitida',
        ]);
    }

    /**
     * Un renglón por UUID de complemento, con los cobros que cubre y su monto (importe + IVA).
     *
     * @param  Collection<int, Cobro>  $cobros
     * @return list<array{uuid: string, cobros: int, monto: string}>
     */
    private function complementos(Collection $cobros): array
    {
        $renglones = [];

        foreach ($cobros->whereNotNull('complemento_uuid')->groupBy('complemento_uuid') as $uuid => $grupo) {
            $monto = Dinero::of('0');
            foreach ($grupo as $cobro) {
                $monto = $monto->plus($cobro->importe)->plus($cobro->iva);
            }

            $renglones[] = ['uuid' => (string) $uuid, 'cobros' => $grupo->count(), 'monto' => (string) $monto];
        }

        return $renglones;
    }
}
