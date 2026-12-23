<?php

namespace App\Livewire\Dinero;

use App\Livewire\Concerns\ConExportacion;
use App\Models\Cuenta;
use App\Models\Vistas\MovimientoCuenta;
use App\Models\Vistas\SaldoCuenta;
use App\Support\Dinero;
use App\Support\Formato;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Url;
use Livewire\Component;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Estado de cuenta (RF-53, RN-14): movimientos de una cuenta con saldo anterior y saldo acumulado por fila.
 * Saldo anterior = saldo_inicial + movimientos después del corte y antes del filtro «desde» (RN-14).
 * Se muestra hasta 500 filas con saldo acumulado; para más hay que filtrar por fechas y exportar.
 */
#[Layout('layouts.app', ['title' => 'Estado de cuenta'])]
class EstadoCuenta extends Component
{
    use ConExportacion;

    public const LIMITE_DISPLAY = 500;

    #[Locked]
    public int $cuentaId = 0;

    #[Url(as: 'desde', except: '')]
    public string $desde = '';

    #[Url(as: 'hasta', except: '')]
    public string $hasta = '';

    public function mount(Cuenta $cuenta): void
    {
        $this->cuentaId = $cuenta->id;
    }

    public function exportar(string $formato): ?StreamedResponse
    {
        $cuenta = Cuenta::findOrFail($this->cuentaId);
        $desde = $this->fechaValida($this->desde);
        $hasta = $this->fechaValida($this->hasta);

        $consulta = MovimientoCuenta::query()
            ->where('cuenta_id', $this->cuentaId)
            ->when($desde, fn ($q) => $q->where('fecha', '>=', $desde))
            ->when($hasta, fn ($q) => $q->where('fecha', '<=', $hasta))
            ->orderBy('fecha')->orderBy('ref_id');

        $saldoAcumulado = Dinero::of($this->calcularSaldoAnterior($cuenta, $desde));

        return $this->descargarListado(
            'estado-cuenta',
            $formato,
            'movimientos',
            $consulta,
            ['Fecha', 'Tipo', 'Concepto', 'Entrada', 'Salida', 'Saldo acumulado'],
            function (MovimientoCuenta $m) use (&$saldoAcumulado): array {
                $saldoAcumulado = $saldoAcumulado
                    ->plus((string) $m->entrada)
                    ->minus((string) $m->salida);

                return [
                    Formato::fecha($m->fecha),
                    $m->tipo->label(),
                    $m->concepto,
                    (string) $m->entrada,
                    (string) $m->salida,
                    (string) $saldoAcumulado->round(),
                ];
            },
            [3, 4, 5]
        );
    }

    public function render(): View
    {
        $cuenta = Cuenta::findOrFail($this->cuentaId);
        $saldoActual = (string) (SaldoCuenta::query()->whereKey($this->cuentaId)->value('saldo') ?? '0');

        $desde = $this->fechaValida($this->desde);
        $hasta = $this->fechaValida($this->hasta);
        $saldoAnterior = $this->calcularSaldoAnterior($cuenta, $desde);

        $consulta = MovimientoCuenta::query()
            ->where('cuenta_id', $this->cuentaId)
            ->when($desde, fn ($q) => $q->where('fecha', '>=', $desde))
            ->when($hasta, fn ($q) => $q->where('fecha', '<=', $hasta))
            ->orderBy('fecha')->orderBy('ref_id');

        $totalMovimientos = (clone $consulta)->count();
        $filas = [];

        if ($totalMovimientos <= self::LIMITE_DISPLAY) {
            $saldo = Dinero::of($saldoAnterior);
            foreach ($consulta->get() as $m) {
                $saldo = $saldo->plus((string) $m->entrada)->minus((string) $m->salida);
                $filas[] = [
                    'fecha'           => $m->fecha,
                    'tipo'            => $m->tipo,
                    'concepto'        => $m->concepto,
                    'entrada'         => (string) $m->entrada,
                    'salida'          => (string) $m->salida,
                    'saldo_acumulado' => (string) $saldo->round(),
                ];
            }
        }

        return view('livewire.dinero.estado-cuenta', [
            'cuenta'            => $cuenta,
            'saldoActual'       => $saldoActual,
            'saldoAnterior'     => $saldoAnterior,
            'filas'             => $filas,
            'totalMovimientos'  => $totalMovimientos,
            'limiteAlcanzado'   => $totalMovimientos > self::LIMITE_DISPLAY,
        ]);
    }

    /** Saldo de la cuenta al inicio del período (antes de $desde). RN-14. */
    private function calcularSaldoAnterior(Cuenta $cuenta, ?string $desde): string
    {
        if ($desde === null) {
            return (string) Dinero::of((string) $cuenta->saldo_inicial)->round();
        }

        $fechaCorte = $cuenta->getRawOriginal('fecha_saldo_inicial');

        $delta = DB::table('v_movimientos_cuenta')
            ->selectRaw('COALESCE(SUM(entrada), 0) - COALESCE(SUM(salida), 0) AS delta')
            ->where('cuenta_id', $cuenta->id)
            ->when($fechaCorte !== null, fn ($q) => $q->where('fecha', '>', $fechaCorte))
            ->where('fecha', '<', $desde)
            ->value('delta');

        return (string) Dinero::of((string) $cuenta->saldo_inicial)
            ->plus($delta !== null ? (string) $delta : '0')
            ->round();
    }

    private function fechaValida(string $valor): ?string
    {
        return preg_match('/^\d{4}-\d{2}-\d{2}$/', $valor) === 1 && strtotime($valor) !== false
            ? $valor
            : null;
    }
}
