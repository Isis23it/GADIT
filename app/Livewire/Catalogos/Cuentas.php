<?php

namespace App\Livewire\Catalogos;

use App\Actions\Cuentas\CrearCuenta;
use App\Actions\Cuentas\EditarCuenta;
use App\Enums\TipoCuenta;
use App\Livewire\Concerns\ConFormulario;
use App\Livewire\Concerns\ConListado;
use App\Models\Cuenta;
use App\Models\Persona;
use App\Models\Vistas\SaldoCuenta;
use App\Support\Dinero;
use App\Support\Formato;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;
use OverflowException;

/**
 * Cuentas (RF-26): listado con búsqueda por nombre y filtros de tipo y estado, con el saldo actual de
 * v_saldo_cuentas (RN-14); alta y edición en ventana modal y desactivar o reactivar (RN-24).
 * Solo el admin escribe y captura no entra (§6). Cambiar el saldo inicial o su fecha pide confirmar
 * y queda en la bitácora (RN-21, DEC-19). El dinero viaja siempre como texto (DEC-03).
 */
#[Layout('layouts.app', ['title' => 'Cuentas'])]
class Cuentas extends Component
{
    use ConFormulario, ConListado;

    /** Clave pública de la columna => columna de la tabla. */
    private const COLUMNAS = [
        'nombre' => 'nombre',
        'tipo' => 'tipo',
        'estado' => 'activa',
    ];

    #[Locked]
    public ?int $cuentaId = null;

    public string $nombre = '';

    public string $tipo = '';

    public string $personaId = '';

    public string $saldoInicial = '0.00';

    public string $fechaSaldoInicial = '';

    public bool $activa = true;

    public string $notas = '';

    /** Muestra el aviso de cambio de saldo inicial y cambia el pie del modal a «Volver» y «Sí, cambiar…». */
    #[Locked]
    public bool $confirmandoSaldo = false;

    /** El admin ya confirmó el cambio de saldo inicial que está en el formulario. */
    #[Locked]
    public bool $saldoConfirmado = false;

    /** Texto del aviso: se calcula una vez al pedir la confirmación, no en cada render. */
    #[Locked]
    public string $fraseConfirmacion = '';

    /** @return array<string, array<int, mixed>> */
    protected function rules(): array
    {
        return [
            'nombre' => ['required', 'string', 'max:100', Rule::unique('cuentas', 'nombre')->ignore($this->cuentaId)],
            'tipo' => ['required', Rule::enum(TipoCuenta::class)],
            'personaId' => ['nullable', 'integer', Rule::exists('personas', 'id')],
            'saldoInicial' => ['bail', 'required', 'regex:/^-?\d+(\.\d{1,2})?$/', function (string $atributo, mixed $valor, \Closure $falla): void {
                try {
                    Dinero::of((string) $valor);
                } catch (OverflowException) {
                    $falla('El saldo inicial no puede pasar de 999,999,999,999.99');
                }
            }],
            'fechaSaldoInicial' => [Rule::requiredIf(fn (): bool => ! $this->saldoEsCero()), 'nullable', 'date_format:Y-m-d'],
            'activa' => ['boolean', function (string $atributo, mixed $valor, \Closure $falla): void {
                $mensaje = $valor === false && $this->cuentaId !== null ? $this->bloqueoParaDesactivar(Cuenta::findOrFail($this->cuentaId)) : null;

                if ($mensaje !== null) {
                    $falla($mensaje);
                }
            }],
            'notas' => ['nullable', 'string', 'max:255'],
        ];
    }

    /** @return array<string, string> */
    protected function messages(): array
    {
        return [
            'nombre.unique' => 'Ya existe un registro con ese nombre',
            'tipo.required' => 'Elige un tipo',
            'tipo.enum' => 'Elige un tipo',
            'saldoInicial.required' => 'Escribe el saldo inicial; si no hay, deja 0.00',
            'saldoInicial.regex' => 'Escribe un importe válido, con hasta 2 decimales. Ejemplo: 1,250.50',
            'fechaSaldoInicial.required' => 'Indica la fecha del saldo inicial',
            'fechaSaldoInicial.date_format' => 'Indica una fecha válida',
        ];
    }

    /** @return array<string, string> */
    protected function validationAttributes(): array
    {
        return [
            'nombre' => 'nombre',
            'tipo' => 'tipo',
            'personaId' => 'custodio',
            'saldoInicial' => 'saldo inicial',
            'fechaSaldoInicial' => 'fecha del saldo inicial',
            'notas' => 'notas',
        ];
    }

    /** Abre el formulario vacío (alta) o con la cuenta indicada (edición). */
    public function abrir(?int $id = null): void
    {
        $cuenta = $id === null ? null : Cuenta::findOrFail($id);

        if ($cuenta === null) {
            Gate::authorize('create', Cuenta::class);
        } else {
            Gate::authorize('update', $cuenta);
        }

        $this->abrirFormulario($cuenta);
        $this->cuentaId = $id;
        $this->nombre = $cuenta === null ? '' : $cuenta->nombre;
        $this->tipo = $cuenta === null ? '' : (string) $cuenta->getRawOriginal('tipo');
        $this->personaId = $cuenta?->persona_id === null ? '' : (string) $cuenta->persona_id;
        $this->saldoInicial = $cuenta === null ? '0.00' : (string) $cuenta->saldo_inicial;
        $this->fechaSaldoInicial = $cuenta === null ? '' : self::fechaDe($cuenta);
        $this->activa = $cuenta === null ? true : $cuenta->activa;
        $this->notas = $cuenta === null ? '' : (string) $cuenta->notas;
        $this->confirmandoSaldo = false;
        $this->saldoConfirmado = false;

        $this->dispatch('abrir-modal', nombre: 'cuenta');
    }

    /** Tocar el saldo o su fecha invalida el aviso y la confirmación anteriores. */
    public function updatedSaldoInicial(): void
    {
        $this->confirmandoSaldo = false;
        $this->saldoConfirmado = false;
    }

    public function updatedFechaSaldoInicial(): void
    {
        $this->confirmandoSaldo = false;
        $this->saldoConfirmado = false;
    }

    public function guardar(): void
    {
        $this->prepararGuardado();

        if ($this->pideConfirmarSaldo()) {
            return;
        }

        $this->guardarFormulario($this->accion(), modal: 'cuenta');
    }

    public function guardarYCapturarOtro(): void
    {
        $this->prepararGuardado();

        if ($this->pideConfirmarSaldo()) {
            return;
        }

        $this->guardarFormulario($this->accion(), capturarOtro: true, modal: 'cuenta');
    }

    /** «Sí, cambiar el saldo y guardar»: marca la confirmación y guarda. */
    public function confirmarCambioDeSaldo(): void
    {
        $this->saldoConfirmado = true;
        $this->guardar();
    }

    /** «Volver»: cierra el aviso y deja el formulario como estaba. */
    public function cancelarCambioDeSaldo(): void
    {
        $this->confirmandoSaldo = false;
        $this->saldoConfirmado = false;
    }

    /** Desactiva o reactiva una cuenta (RN-24). Con saldo distinto de 0 no se desactiva. */
    public function alternarActivo(int $id): void
    {
        $cuenta = Cuenta::findOrFail($id);

        Gate::authorize('delete', $cuenta);

        if ($cuenta->activa) {
            $bloqueo = $this->bloqueoParaDesactivar($cuenta);

            if ($bloqueo !== null) {
                $this->dispatch('aviso', tipo: 'error', mensaje: $bloqueo);

                return;
            }
        }

        $nuevo = ! $cuenta->activa;

        (new EditarCuenta)->handle($cuenta, (string) $cuenta->getAttribute('updated_at'), ['activa' => $nuevo]);

        $this->dispatch('aviso', tipo: 'exito', mensaje: $nuevo ? 'Cuenta reactivada' : 'Cuenta desactivada');
    }

    /** Motivo por el que no se puede desactivar (RN-24), o null si se puede. */
    private function bloqueoParaDesactivar(Cuenta $cuenta): ?string
    {
        if (! $cuenta->activa) {
            return null;
        }

        $saldo = $this->saldoActual($cuenta->id);

        if (Dinero::of($saldo)->isEqualTo(Dinero::of('0'))) {
            return null;
        }

        return 'No se puede desactivar: la cuenta tiene un saldo de '.Formato::moneda($saldo).'. Déjala en $0.00 antes de desactivarla';
    }

    /** Fecha del saldo inicial como aaaa-mm-dd, o vacío si no tiene. */
    private static function fechaDe(Cuenta $cuenta): string
    {
        $cruda = $cuenta->getRawOriginal('fecha_saldo_inicial');

        return $cruda === null ? '' : substr((string) $cruda, 0, 10);
    }

    private function saldoActual(int $cuentaId): string
    {
        return (string) (SaldoCuenta::query()->whereKey($cuentaId)->value('saldo') ?? '0.00');
    }

    private function saldoEsCero(): bool
    {
        if (preg_match('/^-?\d+(\.\d{1,2})?$/', $this->saldoInicial) !== 1) {
            return true;
        }

        try {
            return Dinero::of($this->saldoInicial)->isEqualTo(Dinero::of('0'));
        } catch (OverflowException) {
            return false;
        }
    }

    /**
     * Al editar con otro saldo inicial u otra fecha, valida y muestra el aviso en vez de guardar (RF-26).
     * Devuelve true si hay que esperar la confirmación.
     */
    private function pideConfirmarSaldo(): bool
    {
        if ($this->cuentaId === null || $this->saldoConfirmado) {
            return false;
        }

        $cuenta = Cuenta::findOrFail($this->cuentaId);

        $mismoSaldo = preg_match('/^-?\d+(\.\d{1,2})?$/', $this->saldoInicial) === 1
            && Dinero::of($this->saldoInicial)->isEqualTo(Dinero::of((string) $cuenta->saldo_inicial));
        $mismaFecha = self::fechaDe($cuenta) === $this->fechaSaldoInicial;

        if ($mismoSaldo && $mismaFecha) {
            return false;
        }

        $this->validate();
        $this->fraseConfirmacion = 'Cambiar el saldo inicial o su fecha cambia el saldo actual de esta cuenta, que hoy es '
            .Formato::moneda($this->saldoActual($cuenta->id)).'. ¿Continuar?';
        $this->confirmandoSaldo = true;

        return true;
    }

    /** Autoriza antes de validar y deja los textos sin espacios sobrantes y el importe sin comas (RN-26, RN-01). */
    private function prepararGuardado(): void
    {
        if ($this->cuentaId === null) {
            Gate::authorize('create', Cuenta::class);
        } else {
            Gate::authorize('update', Cuenta::findOrFail($this->cuentaId));
        }

        $this->nombre = trim($this->nombre);
        $this->notas = trim($this->notas);
        $this->saldoInicial = str_replace(',', '', trim($this->saldoInicial));
        $this->fechaSaldoInicial = trim($this->fechaSaldoInicial);
    }

    private function accion(): \Closure
    {
        return function (array $datos): void {
            $columnas = [
                'nombre' => $datos['nombre'],
                'tipo' => $datos['tipo'],
                'persona_id' => $datos['personaId'] === null || $datos['personaId'] === '' ? null : (int) $datos['personaId'],
                'saldo_inicial' => (string) Dinero::of($datos['saldoInicial'])->round(),
                'fecha_saldo_inicial' => $datos['fechaSaldoInicial'] === null || $datos['fechaSaldoInicial'] === '' ? null : $datos['fechaSaldoInicial'],
                'activa' => $datos['activa'],
                'notas' => $datos['notas'] === null || $datos['notas'] === '' ? null : $datos['notas'],
            ];

            if ($this->cuentaId === null) {
                (new CrearCuenta)->handle($columnas);

                return;
            }

            (new EditarCuenta)->handle(Cuenta::findOrFail($this->cuentaId), (string) $this->actualizadoEn, $columnas);
        };
    }

    /** Deja el formulario vacío sin perder la búsqueda, el orden ni los filtros del listado. */
    protected function reiniciarFormulario(): void
    {
        $this->resetExcept('buscar', 'orden', 'direccion', 'porPagina', 'filtros', 'paginators');
        $this->resetValidation();
    }

    public function render(): View
    {
        $consulta = Cuenta::query()->with(['persona', 'saldo']);

        $this->aplicarBusqueda($consulta, ['nombre']);

        $fichas = [];

        $estado = $this->filtro('estado', ['activa', 'inactiva']);
        if ($estado !== null) {
            $consulta->where('activa', $estado === 'activa');
            $fichas['estado'] = 'Estado: '.($estado === 'activa' ? 'Activa' : 'Inactiva');
        }

        $tipo = $this->filtro('tipo', array_map(fn (TipoCuenta $t): string => $t->value, TipoCuenta::cases()));
        if ($tipo !== null) {
            $consulta->where('tipo', $tipo);
            $fichas['tipo'] = 'Tipo: '.TipoCuenta::from($tipo)->label();
        }

        $this->aplicarOrden($consulta, self::COLUMNAS, 'nombre');

        $custodios = Persona::query()
            ->where('activo', true)
            ->when($this->personaId !== '', fn ($q) => $q->orWhere('id', (int) $this->personaId))
            ->orderBy('nombre')
            ->get(['id', 'nombre']);

        return view('livewire.catalogos.cuentas', [
            'cuentas' => $consulta->paginate($this->tamanoPagina()),
            'tipos' => TipoCuenta::cases(),
            'custodios' => $custodios,
            'ordenActivo' => $this->columnaDeOrden(self::COLUMNAS, 'nombre'),
            'fichas' => $fichas,
            'hayFiltros' => $this->hayFiltrosActivos(),
        ]);
    }
}
