<?php

namespace App\Livewire\Gastos;

use App\Enums\EstatusRevision;
use App\Enums\GrupoCategoria;
use App\Livewire\Concerns\ConAccionesMasivas;
use App\Livewire\Concerns\ConBorrado;
use App\Livewire\Concerns\ConListado;
use App\Models\Categoria;
use App\Models\Cuenta;
use App\Models\Gasto;
use App\Models\Proyecto;
use App\Support\Dinero;
use App\Support\Exportador;
use App\Support\Formato;
use App\Support\SemanaIso;
use Brick\Math\Exception\MathException;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Listado de gastos con filtros (RF-31): orden por fecha descendente, filtros guardados en la URL,
 * total de lo filtrado en el pie y borrado con confirmación (RF-06). Las acciones masivas son GAD-74.
 */
#[Layout('layouts.app', ['title' => 'Gastos'])]
class ListaGastos extends Component
{
    use ConAccionesMasivas, ConBorrado, ConListado;

    /** Clave pública de la columna => columna de la tabla. */
    private const COLUMNAS = [
        'fecha' => 'gastos.fecha',
        'semana' => 'gastos.semana_iso',
        'concepto' => 'gastos.concepto',
        'importe' => 'gastos.importe_con_iva',
        'estatus' => 'gastos.estatus_revision',
    ];

    private const ATAJOS_FECHA = [
        'hoy' => 'Hoy',
        'semana' => 'Esta semana',
        'mes' => 'Este mes',
        'mes_pasado' => 'Mes pasado',
    ];

    protected function modeloBorrable(): string
    {
        return Gasto::class;
    }

    public function eliminar(int $id): void
    {
        $gasto = Gasto::findOrFail($id);

        $this->borrarRegistro($gasto, fn () => $gasto->eliminarConMotivo($this->motivo), modal: 'borrar-gasto');
    }

    /** Gasto que se está por borrar, para el resumen de la confirmación. Solo lo fija el servidor. */
    #[Locked]
    public ?int $porBorrar = null;

    public function confirmarBorrado(int $id): void
    {
        Gate::authorize('delete', Gasto::findOrFail($id));

        $this->porBorrar = $id;
        $this->motivo = null;
        $this->errorBorrado = null;
        $this->dispatch('abrir-modal', nombre: 'borrar-gasto');
    }

    public function borrarConfirmado(): void
    {
        if ($this->porBorrar !== null) {
            $this->eliminar($this->porBorrar);
        }
    }

    /** @return array{0: ?string, 1: ?string} Rango del atajo de fecha en hora de México. */
    private function rangoDeAtajo(string $atajo): array
    {
        $hoy = now('America/Mexico_City');

        return match ($atajo) {
            'hoy' => [$hoy->toDateString(), $hoy->toDateString()],
            'semana' => [$hoy->copy()->startOfWeek()->toDateString(), $hoy->copy()->endOfWeek()->toDateString()],
            'mes' => [$hoy->copy()->startOfMonth()->toDateString(), $hoy->copy()->endOfMonth()->toDateString()],
            'mes_pasado' => [
                $hoy->copy()->subMonthNoOverflow()->startOfMonth()->toDateString(),
                $hoy->copy()->subMonthNoOverflow()->endOfMonth()->toDateString(),
            ],
            default => [null, null],
        };
    }

    private function fechaValida(string $clave): ?string
    {
        $valor = $this->filtros[$clave] ?? null;

        return is_string($valor) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $valor) === 1 && strtotime($valor) !== false ? $valor : null;
    }

    private function importeValido(string $clave): ?string
    {
        $valor = $this->filtros[$clave] ?? null;

        if (! is_string($valor)) {
            return null;
        }

        try {
            return (string) Dinero::of($valor);
        } catch (MathException|\OverflowException|\InvalidArgumentException) {
            return null;
        }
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
     * @param  Builder<Gasto>  $consulta
     * @param  array<int, string>  $categorias
     * @param  array<int, string>  $cuentas
     * @param  array<int, string>  $proyectos
     * @return array<string, string>
     */
    private function aplicarFiltros(Builder $consulta, array $categorias, array $cuentas, array $proyectos): array
    {
        $fichas = [];

        $atajo = $this->filtro('atajo', array_keys(self::ATAJOS_FECHA));
        $desde = $this->fechaValida('desde');
        $hasta = $this->fechaValida('hasta');

        if ($atajo !== null) {
            [$desde, $hasta] = $this->rangoDeAtajo($atajo);
            $fichas['atajo'] = 'Fecha: '.self::ATAJOS_FECHA[$atajo];
        } else {
            if ($desde !== null) {
                $fichas['desde'] = 'Desde: '.Formato::fecha($desde);
            }
            if ($hasta !== null) {
                $fichas['hasta'] = 'Hasta: '.Formato::fecha($hasta);
            }
        }

        $consulta->when($desde, fn ($q) => $q->whereDate('gastos.fecha', '>=', $desde))
            ->when($hasta, fn ($q) => $q->whereDate('gastos.fecha', '<=', $hasta));

        $semana = $this->filtros['semana'] ?? null;
        if (is_string($semana) && preg_match('/^\d{6}$/', $semana) === 1) {
            $consulta->where('gastos.semana_iso', (int) $semana);
            $fichas['semana'] = 'Semana: '.SemanaIso::formatear((int) $semana);
        }

        $categoria = $this->idDe('categoria', array_keys($categorias));
        if ($categoria !== null) {
            $consulta->where('gastos.categoria_id', $categoria);
            $fichas['categoria'] = 'Categoría: '.$categorias[$categoria];
        }

        $grupo = $this->filtro('grupo', array_column(GrupoCategoria::cases(), 'value'));
        if ($grupo !== null) {
            $consulta->whereHas('categoria', fn ($q) => $q->where('grupo', $grupo));
            $fichas['grupo'] = 'Grupo: '.GrupoCategoria::from($grupo)->label();
        }

        $cuenta = $this->idDe('cuenta', array_keys($cuentas));
        if ($cuenta !== null) {
            $consulta->where('gastos.cuenta_id', $cuenta);
            $fichas['cuenta'] = 'Cuenta: '.$cuentas[$cuenta];
        }

        if (($this->filtros['proyecto'] ?? null) === 'sin') {
            $consulta->whereNull('gastos.proyecto_id');
            $fichas['proyecto'] = 'Proyecto: Sin proyecto';
        } elseif (($proyecto = $this->idDe('proyecto', array_keys($proyectos))) !== null) {
            $consulta->where('gastos.proyecto_id', $proyecto);
            $fichas['proyecto'] = 'Proyecto: '.$proyectos[$proyecto];
        }

        $estatus = $this->filtro('estatus', array_column(EstatusRevision::cases(), 'value'));
        if ($estatus !== null) {
            $consulta->where('gastos.estatus_revision', $estatus);
            $fichas['estatus'] = 'Revisión: '.EstatusRevision::from($estatus)->label();
        }

        if (($minimo = $this->importeValido('minimo')) !== null) {
            $consulta->where('gastos.importe_con_iva', '>=', $minimo);
            $fichas['minimo'] = 'Importe desde '.Formato::moneda($minimo);
        }

        if (($maximo = $this->importeValido('maximo')) !== null) {
            $consulta->where('gastos.importe_con_iva', '<=', $maximo);
            $fichas['maximo'] = 'Importe hasta '.Formato::moneda($maximo);
        }

        $adjunto = $this->filtro('adjunto', ['con', 'sin']);
        if ($adjunto !== null) {
            $adjunto === 'con' ? $consulta->whereHas('adjuntos') : $consulta->whereDoesntHave('adjuntos');
            $fichas['adjunto'] = $adjunto === 'con' ? 'Con adjunto' : 'Sin adjunto';
        }

        $cfdi = $this->filtro('cfdi', ['con', 'sin']);
        if ($cfdi !== null) {
            $cfdi === 'con' ? $consulta->whereNotNull('gastos.cfdi_uuid') : $consulta->whereNull('gastos.cfdi_uuid');
            $fichas['cfdi'] = $cfdi === 'con' ? 'Con CFDI' : 'Sin CFDI';
        }

        $origen = $this->filtro('origen', ['capturado', 'importado']);
        if ($origen !== null) {
            $origen === 'capturado' ? $consulta->whereNull('gastos.origen') : $consulta->whereNotNull('gastos.origen');
            $fichas['origen'] = $origen === 'capturado' ? 'Capturados' : 'Importados';
        }

        return $fichas;
    }

    /**
     * Exporta lo que el listado muestra con sus filtros, búsqueda y orden actuales (RF-07):
     * hasta 20,000 filas, sin paginar. Si hay más, no se exporta y se pide filtrar.
     */
    public function exportar(string $formato): ?StreamedResponse
    {
        Gate::authorize('viewAny', Gasto::class);

        if (! in_array($formato, Exportador::FORMATOS, true)) {
            abort(404);
        }

        $categorias = Categoria::query()->pluck('nombre', 'id')->all();
        $cuentas = Cuenta::query()->pluck('nombre', 'id')->all();
        $proyectos = Proyecto::query()->pluck('nombre', 'id')->all();

        $consulta = Gasto::query()->with(['categoria:id,nombre,grupo', 'cuenta:id,nombre', 'proyecto:id,nombre', 'beneficiario:id,nombre']);
        $this->aplicarBusqueda($consulta, ['gastos.concepto', 'gastos.observaciones']);
        $this->aplicarFiltros($consulta, $categorias, $cuentas, $proyectos);

        if ((clone $consulta)->toBase()->count() > Exportador::LIMITE_FILAS) {
            $this->addError('exportar', 'Hay más de 20,000 gastos con estos filtros. Filtra por fechas o categoría y vuelve a exportar.');

            return null;
        }

        $clave = $this->columnaDeOrden(self::COLUMNAS, 'fecha');
        $direccion = $this->orden === '' ? 'desc' : ($this->direccion === 'desc' ? 'desc' : 'asc');
        $consulta->orderBy(self::COLUMNAS[$clave], $direccion)->orderBy('gastos.id', $direccion);

        $filas = [];
        foreach ($consulta->limit(Exportador::LIMITE_FILAS)->get() as $gasto) {
            $filas[] = [
                Formato::fecha($gasto->fecha),
                SemanaIso::formatear((int) $gasto->semana_iso),
                $gasto->concepto,
                (string) $gasto->importe_con_iva,
                (string) $gasto->iva_incluido,
                $gasto->categoria?->nombre,
                $gasto->categoria?->grupo->label(),
                $gasto->cuenta?->nombre,
                $gasto->proyecto?->nombre,
                $gasto->beneficiario?->nombre,
                $gasto->estatus_revision->label(),
                $gasto->cfdi_uuid,
                $gasto->origen === null ? 'Capturado' : 'Importado',
                $gasto->observaciones,
            ];
        }

        return Exportador::descargar('gastos', $formato, [
            'Fecha', 'Semana', 'Concepto', 'Importe con IVA', 'IVA incluido', 'Categoría', 'Grupo',
            'Cuenta', 'Proyecto', 'Beneficiario', 'Revisión', 'UUID CFDI', 'Origen', 'Observaciones',
        ], $filas, [3, 4]);
    }

    public function render(): View
    {
        $categorias = Categoria::query()->orderBy('nombre')->pluck('nombre', 'id')->all();
        // La ventana de acciones masivas solo ofrece categorías activas (la Action rechaza las inactivas)
        $categoriasActivas = Categoria::query()->where('activa', true)->orderBy('nombre')->pluck('nombre', 'id')->all();
        $cuentas = Cuenta::query()->orderBy('nombre')->pluck('nombre', 'id')->all();
        $proyectos = Proyecto::query()->orderBy('nombre')->pluck('nombre', 'id')->all();

        $consulta = Gasto::query()
            ->with(['categoria:id,nombre,grupo', 'cuenta:id,nombre', 'proyecto:id,nombre', 'beneficiario:id,nombre'])
            ->withCount('adjuntos');

        $this->aplicarBusqueda($consulta, ['gastos.concepto', 'gastos.observaciones']);
        $fichas = $this->aplicarFiltros($consulta, $categorias, $cuentas, $proyectos);

        $total = (string) (clone $consulta)->toBase()->sum('gastos.importe_con_iva');

        $clave = $this->columnaDeOrden(self::COLUMNAS, 'fecha');
        $direccion = $this->orden === '' ? 'desc' : ($this->direccion === 'desc' ? 'desc' : 'asc');
        $consulta->orderBy(self::COLUMNAS[$clave], $direccion)->orderBy('gastos.id', $direccion);

        $porBorrar = $this->porBorrar === null ? null : Gasto::query()->find($this->porBorrar);

        return view('livewire.gastos.lista-gastos', [
            'gastos' => $consulta->paginate($this->tamanoPagina()),
            'total' => $total,
            'categoriasOpciones' => $categorias,
            'categoriasActivas' => $categoriasActivas,
            'cuentasOpciones' => $cuentas,
            'proyectosOpciones' => $proyectos,
            'gruposOpciones' => GrupoCategoria::cases(),
            'estatusOpciones' => EstatusRevision::cases(),
            'atajos' => self::ATAJOS_FECHA,
            'ordenActivo' => $this->orden === '' ? 'fecha' : $clave,
            'direccionActiva' => $direccion,
            'fichas' => $fichas,
            'hayFiltros' => $this->hayFiltrosActivos(),
            'porBorrarGasto' => $porBorrar,
        ]);
    }
}
