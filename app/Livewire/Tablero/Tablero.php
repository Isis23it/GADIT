<?php

namespace App\Livewire\Tablero;

use App\Enums\EstatusRevision;
use App\Enums\GrupoCategoria;
use App\Enums\RolUsuario;
use App\Models\Vistas\ContratoResumen;
use App\Models\Vistas\FacturaResumen;
use App\Models\Vistas\SaldoCuenta;
use App\Support\Formato;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.app', ['title' => 'Tablero'])]
class Tablero extends Component
{
    public string $periodo = '';

    public function mount(): void
    {
        if (! $this->esCompleto()) {
            $this->periodo = 'mes_actual';
        }
    }

    public function esCompleto(): bool
    {
        return Auth::user()->rol !== RolUsuario::Captura;
    }

    /** @return array{desde: string, hasta: string}|null null = todo el tiempo */
    private function rango(): ?array
    {
        $hoy = Carbon::now('America/Mexico_City');

        return match ($this->periodo) {
            'semana_actual' => [
                'desde' => $hoy->clone()->startOfIsoWeek()->toDateString(),
                'hasta' => $hoy->clone()->endOfIsoWeek()->toDateString(),
            ],
            'mes_actual' => [
                'desde' => $hoy->clone()->startOfMonth()->toDateString(),
                'hasta' => $hoy->clone()->endOfMonth()->toDateString(),
            ],
            'mes_pasado' => [
                'desde' => $hoy->clone()->subMonthNoOverflow()->startOfMonth()->toDateString(),
                'hasta' => $hoy->clone()->subMonthNoOverflow()->endOfMonth()->toDateString(),
            ],
            'tres_meses' => [
                'desde' => $hoy->clone()->subMonths(3)->startOfMonth()->toDateString(),
                'hasta' => $hoy->toDateString(),
            ],
            'este_año' => [
                'desde' => $hoy->clone()->startOfYear()->toDateString(),
                'hasta' => $hoy->clone()->endOfYear()->toDateString(),
            ],
            default => null,
        };
    }

    /** Una fila de v_resumen_general: métricas generales (siempre 1 fila), todas como string (DEC-03). */
    #[Computed]
    public function resumen(): object
    {
        $r = DB::table('v_resumen_general')->first();

        $campos = ['contratado_sin_iva', 'facturado_sin_iva', 'cobrado_sin_iva', 'iva_cobrado',
                   'gastos_total', 'cxp_saldo', 'prestamos_saldo', 'reparto_pagado',
                   'utilidad_caja', 'utilidad_antes_reparto'];

        $datos = [];
        foreach ($campos as $campo) {
            $datos[$campo] = $r !== null ? (string) ($r->$campo ?? 0) : '0';
        }

        return (object) $datos;
    }

    /** Monto vencido (string) y conteo de facturas vencidas. */
    #[Computed]
    public function vencidas(): object
    {
        $r = DB::table('v_facturas')
            ->where('situacion', 'vencida')
            ->selectRaw('COALESCE(SUM(saldo), 0) AS monto, COUNT(*) AS conteo')
            ->first();

        return (object) ['monto' => (string) ($r->monto ?? 0), 'conteo' => (int) ($r->conteo ?? 0)];
    }

    /** Suma de importe_con_iva de gastos en el periodo seleccionado, como string (DEC-03). */
    #[Computed]
    public function gastosPeriodo(): string
    {
        $q = DB::table('gastos')->whereNull('deleted_at');

        $rango = $this->rango();
        if ($rango !== null) {
            $q->whereBetween('fecha', [$rango['desde'], $rango['hasta']]);
        }

        return (string) ($q->sum('importe_con_iva') ?? 0);
    }

    /** Colección de v_saldo_cuentas para la tabla y el contador de negativas. */
    #[Computed]
    public function saldoCuentas(): Collection
    {
        return SaldoCuenta::orderBy('nombre')->get();
    }

    /** Contratos ordenados de mayor a menor por_cobrar. */
    #[Computed]
    public function contratos(): \Illuminate\Database\Eloquent\Collection
    {
        return ContratoResumen::orderByDesc('por_cobrar')->get();
    }

    /** Facturas con saldo pendiente (hasta 10), vencidas primero. */
    #[Computed]
    public function facturasConSaldo(): \Illuminate\Database\Eloquent\Collection
    {
        return FacturaResumen::where('saldo', '>', 0.009)
            ->whereNotIn('situacion', ['cancelada', 'cobrada'])
            ->orderByRaw("situacion = 'vencida' DESC")
            ->orderBy('fecha_vencimiento')
            ->limit(10)
            ->get();
    }

    /** Esquema de reparto vigente con importes como string (DEC-03). */
    #[Computed]
    public function reparto(): Collection
    {
        return DB::table('v_reparto_utilidad')->get()->map(fn (object $r) => (object) [
            'persona_id'     => $r->persona_id,
            'socio'          => $r->socio,
            'porcentaje'     => (string) ($r->porcentaje ?? 0),
            'le_corresponde' => (string) ($r->le_corresponde ?? 0),
            'ya_entregado'   => (string) ($r->ya_entregado ?? 0),
            'pendiente'      => (string) ($r->pendiente ?? 0),
        ]);
    }

    /** Suma de saldos de cuentas como string (DEC-03); evita que Collection::sum() devuelva float. */
    #[Computed]
    public function saldoTotal(): string
    {
        return (string) DB::table('v_saldo_cuentas')->sum('saldo');
    }

    /** Últimas 12 semanas (ascendentes) para la gráfica de semana. */
    #[Computed]
    public function gastosSemana(): Collection
    {
        return DB::table('v_gastos_semana')
            ->orderByDesc('semana_iso')
            ->limit(12)
            ->get()
            ->reverse()
            ->values();
    }

    /**
     * Gasto por grupo en el periodo seleccionado, ordenado de mayor a menor,
     * con la etiqueta del enum lista para Chart.js.
     */
    #[Computed]
    public function gastosPorGrupo(): Collection
    {
        $q = DB::table('gastos')
            ->join('categorias', 'categorias.id', '=', 'gastos.categoria_id')
            ->whereNull('gastos.deleted_at')
            ->selectRaw('categorias.grupo, COALESCE(SUM(gastos.importe_con_iva), 0) AS total')
            ->groupBy('categorias.grupo')
            ->orderByDesc('total');

        $rango = $this->rango();
        if ($rango !== null) {
            $q->whereBetween('gastos.fecha', [$rango['desde'], $rango['hasta']]);
        }

        return $q->get()->map(fn (object $fila) => [
            'grupo'  => $fila->grupo,
            'label'  => GrupoCategoria::from($fila->grupo)->label(),
            'total'  => (string) $fila->total,
        ]);
    }

    /** Rentabilidad por proyecto. */
    #[Computed]
    public function rentabilidad(): Collection
    {
        return DB::table('v_rentabilidad_proyecto')->get();
    }

    /**
     * Contadores de alertas.  Reutiliza vencidas y saldoCuentas (ya cacheados).
     *
     * @return array<string, int>
     */
    #[Computed]
    public function alertas(): array
    {
        $hoy = Carbon::now('America/Mexico_City');

        $complementos = DB::table('v_complementos_pendientes')->count();

        $cxpProximas = DB::table('v_cuentas_por_pagar')
            ->where('saldo', '>', 0)
            ->where('estatus', 'vigente')
            ->whereNotNull('fecha_vencimiento')
            ->where('fecha_vencimiento', '<=', $hoy->clone()->addDays(7)->toDateString())
            ->count();

        $sinProyecto = DB::table('gastos')
            ->whereNull('proyecto_id')
            ->whereNull('deleted_at')
            ->count();

        $sinComprobante = DB::table('gastos')
            ->where('estatus_revision', EstatusRevision::FaltaComprobante->value)
            ->whereNull('deleted_at')
            ->count();

        $resultado = [
            'facturas_vencidas'      => (int) $this->vencidas->conteo,
            'complementos_pendientes' => $complementos,
            'cxp_proximas'           => $cxpProximas,
            'gastos_sin_proyecto'    => $sinProyecto,
            'gastos_sin_comprobante' => $sinComprobante,
        ];

        if ($this->esCompleto()) {
            $resultado['cuentas_negativas'] = $this->saldoCuentas
                ->filter(fn (SaldoCuenta $c) => bccomp((string) $c->saldo, '0', 2) < 0)
                ->count();

            $resultado['prestamos_con_saldo'] = DB::table('v_prestamos')
                ->where('saldo_capital', '>', 0.009)
                ->count();
        }

        return $resultado;
    }

    public function render(): View
    {
        return view('livewire.tablero.tablero', [
            'fmt'              => Formato::class,
            'etiquetasAlertas' => [
                'facturas_vencidas'       => 'Facturas vencidas',
                'complementos_pendientes' => 'Complementos pendientes',
                'cxp_proximas'            => 'CxP próximas a vencer',
                'gastos_sin_proyecto'     => 'Gastos sin proyecto',
                'gastos_sin_comprobante'  => 'Sin comprobante',
                'cuentas_negativas'       => 'Cuentas en negativo',
                'prestamos_con_saldo'     => 'Préstamos con saldo',
            ],
        ]);
    }
}
