<?php

namespace App\Livewire\Cobros;

use App\Actions\Cobros\RegistrarComplemento;
use App\Exceptions\ReglaDeNegocioException;
use App\Livewire\Concerns\ConFormulario;
use App\Livewire\Concerns\ConListado;
use App\Models\Cliente;
use App\Models\Cobro;
use App\Models\Vistas\ComplementoPendiente;
use App\Support\Formato;
use Closure;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Component;

/**
 * Complementos de pago pendientes (RF-44, RN-04): cobros de facturas PPD sin UUID de complemento, del más antiguo
 * al más reciente, con los días transcurridos. Se eligen uno o varios y «Registrar complemento» les asigna el
 * mismo UUID. El resaltado por antigüedad lo define `gadit.complemento_alerta_dias` (vacío = sin resaltar, PEN-12).
 */
#[Layout('layouts.app', ['title' => 'Complementos pendientes'])]
class ComplementosPendientes extends Component
{
    use ConFormulario, ConListado;

    /** Clave pública de la columna => columna SQL. */
    private const COLUMNAS = [
        'fecha' => 'v.fecha',
        'folio' => 'v.folio',
        'monto' => 'v.monto',
    ];

    /** @var list<int|string> */
    public array $seleccion = [];

    public string $complementoUuid = '';

    /** @return array<string, array<int, mixed>> */
    protected function rules(): array
    {
        return [
            'complementoUuid' => ['required', 'regex:/^[0-9a-fA-F]{8}-[0-9a-fA-F]{4}-[0-9a-fA-F]{4}-[0-9a-fA-F]{4}-[0-9a-fA-F]{12}$/'],
        ];
    }

    /** @return array<string, string> */
    protected function messages(): array
    {
        return [
            'complementoUuid.required' => 'Escribe el UUID del complemento de pago',
            'complementoUuid.regex' => 'El UUID debe tener el formato 8-4-4-4-12 con letras de la a a la f y números',
        ];
    }

    public function updatedFiltros(): void
    {
        $this->resetPage();
        $this->seleccion = [];
    }

    public function updatedBuscar(): void
    {
        $this->resetPage();
        $this->seleccion = [];
    }

    /** Abre el modal para asignar el UUID a lo seleccionado. */
    public function abrirRegistro(): void
    {
        Gate::authorize('update', new Cobro);

        $this->abrirFormulario();
        $this->complementoUuid = '';

        if ($this->idsPendientes() === []) {
            $this->errorRegla = 'Elige al menos un cobro pendiente.';
        }

        $this->dispatch('abrir-modal', nombre: 'complemento');
    }

    public function guardar(): void
    {
        Gate::authorize('update', new Cobro);

        if ($this->guardarFormulario($this->accion(), modal: 'complemento')) {
            $this->reset('seleccion', 'complementoUuid');
        }
    }

    private function accion(): Closure
    {
        return function (array $datos): void {
            $ids = $this->idsPendientes();

            if ($ids === []) {
                throw new ReglaDeNegocioException('Elige al menos un cobro pendiente.');
            }

            $cobros = Cobro::query()->with('factura')->whereIn('id', $ids)->get();
            $total = (new RegistrarComplemento)->handle($cobros, $datos['complementoUuid']);

            $this->dispatch('aviso', tipo: 'exito', mensaje: $total === 1
                ? 'Complemento registrado en 1 cobro'
                : "Complemento registrado en {$total} cobros");
        };
    }

    /**
     * Los ids elegidos que de verdad siguen pendientes (otra persona pudo registrarlos mientras tanto).
     *
     * @return list<int>
     */
    private function idsPendientes(): array
    {
        $pedidos = array_values(array_unique(array_map('intval', array_filter($this->seleccion, 'is_numeric'))));

        if ($pedidos === []) {
            return [];
        }

        return array_values(ComplementoPendiente::query()->whereIn('cobro_id', $pedidos)->pluck('cobro_id')->map(fn ($id): int => (int) $id)->all());
    }

    /** Días con alerta; vacío o no numérico = sin resaltado (PEN-12). */
    private function diasDeAlerta(): ?int
    {
        $dias = config('gadit.complemento_alerta_dias');

        return is_numeric($dias) && (int) $dias > 0 ? (int) $dias : null;
    }

    public function render(): View
    {
        $clientes = Cliente::query()->orderBy('nombre')->pluck('nombre', 'id')->all();

        $consulta = ComplementoPendiente::query()
            ->from('v_complementos_pendientes as v')
            ->join('cobros', 'cobros.id', '=', 'v.cobro_id')
            ->join('contratos', 'contratos.id', '=', 'v.contrato_id')
            ->join('proyectos', 'proyectos.id', '=', 'contratos.proyecto_id')
            ->join('clientes', 'clientes.id', '=', 'proyectos.cliente_id')
            ->select(['v.*', 'cobros.factura_id', 'clientes.nombre as cliente_nombre']);

        $this->aplicarBusqueda($consulta, ['v.folio', 'v.factura_uuid', 'clientes.nombre']);

        $fichas = [];
        $cliente = $this->filtros['cliente'] ?? null;
        if (is_numeric($cliente) && array_key_exists((int) $cliente, $clientes)) {
            $consulta->where('proyectos.cliente_id', (int) $cliente);
            $fichas['cliente'] = 'Cliente: '.$clientes[(int) $cliente];
        }

        $fila = (clone $consulta)->toBase()->select([DB::raw('COALESCE(SUM(v.monto), 0) AS suma')])->first();
        $suma = (string) ($fila->suma ?? '0');

        $clave = $this->columnaDeOrden(self::COLUMNAS, 'fecha');
        $direccion = $this->orden === '' ? 'asc' : ($this->direccion === 'desc' ? 'desc' : 'asc');
        $consulta->orderBy(self::COLUMNAS[$clave], $direccion)->orderBy('v.cobro_id', $direccion);

        return view('livewire.cobros.complementos-pendientes', [
            'pendientes' => $consulta->paginate($this->tamanoPagina()),
            'suma' => Formato::moneda($suma),
            'clientesOpciones' => $clientes,
            'fichas' => $fichas,
            'hayFiltros' => $this->hayFiltrosActivos(),
            'ordenActivo' => $clave,
            'direccionActiva' => $direccion,
            'puedeRegistrar' => Gate::allows('update', new Cobro),
            'hoy' => Carbon::parse(now('America/Mexico_City')->toDateString()),
            'diasAlerta' => $this->diasDeAlerta(),
        ]);
    }
}
