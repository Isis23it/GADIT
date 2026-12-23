<?php

use App\Enums\RolUsuario;
use App\Livewire\Dinero\EstadoCuenta;
use App\Models\Cobro;
use App\Models\Cuenta;
use App\Models\Gasto;
use App\Models\Usuario;
use App\Support\Formato;
use Livewire\Livewire;

// ── Acceso ────────────────────────────────────────────────────────────────────

it('RF-53: un invitado que pide el estado de cuenta va al inicio de sesión', function () {
    $cuenta = Cuenta::factory()->create();
    $this->get("/cuentas/{$cuenta->id}/estado")->assertRedirect(route('login'));
});

it('RF-53: captura no puede ver el estado de cuenta (política)', function () {
    $cuenta = Cuenta::factory()->create();
    $captura = Usuario::factory()->create(['rol' => RolUsuario::Captura]);

    // La policy CuentaPolicy::view devuelve false para captura; lo verifica la ruta con can:view,cuenta.
    expect(\Illuminate\Support\Facades\Gate::forUser($captura)->denies('view', $cuenta))->toBeTrue();
});

it('RF-53: admin y consulta ven el componente sin errores', function () {
    $cuenta = Cuenta::factory()->create(['nombre' => 'Cuenta Prueba']);

    foreach ([RolUsuario::Admin, RolUsuario::Consulta] as $rol) {
        Livewire::actingAs(Usuario::factory()->create(['rol' => $rol]))
            ->test(EstadoCuenta::class, ['cuenta' => $cuenta])
            ->assertSee('Cuenta Prueba');
    }
});

// ── Pantalla básica ───────────────────────────────────────────────────────────

it('RF-53: muestra el nombre de la cuenta y el saldo actual', function () {
    $cuenta = Cuenta::factory()->conSaldoInicial('50000.00', '2026-01-01')->create(['nombre' => 'Caja Norte']);

    Livewire::actingAs(Usuario::factory()->admin()->create())
        ->test(EstadoCuenta::class, ['cuenta' => $cuenta])
        ->assertSee('Caja Norte')
        ->assertSee(Formato::moneda('50000.00'));
});

it('RF-53: sin movimientos muestra mensaje de vacío', function () {
    $cuenta = Cuenta::factory()->create();

    Livewire::actingAs(Usuario::factory()->admin()->create())
        ->test(EstadoCuenta::class, ['cuenta' => $cuenta])
        ->assertSee('No hay movimientos');
});

it('RF-53: muestra los movimientos de la cuenta', function () {
    $cuenta = Cuenta::factory()->create();
    Gasto::factory()->create(['cuenta_id' => $cuenta->id, 'concepto' => 'Pago de renta', 'fecha' => '2026-03-01']);

    Livewire::actingAs(Usuario::factory()->admin()->create())
        ->test(EstadoCuenta::class, ['cuenta' => $cuenta])
        ->assertSee('Pago de renta');
});

// ── RN-14: saldo anterior ─────────────────────────────────────────────────────

it('RN-14: sin filtro desde, saldo anterior = saldo_inicial de la cuenta', function () {
    $cuenta = Cuenta::factory()->conSaldoInicial('100000.00', '2026-01-01')->create();
    Gasto::factory()->create(['cuenta_id' => $cuenta->id, 'fecha' => '2026-02-01', 'importe_con_iva' => '5000.00']);

    Livewire::actingAs(Usuario::factory()->admin()->create())
        ->test(EstadoCuenta::class, ['cuenta' => $cuenta])
        ->assertSee('Saldo anterior')
        ->assertSee(Formato::moneda('100000.00'));
});

it('RN-14: con filtro desde, saldo anterior incluye movimientos previos al periodo', function () {
    // Saldo inicial 100,000 el 31/03; gasto de 1,500 el 10/04; filtro desde el 01/05
    $cuenta = Cuenta::factory()->conSaldoInicial('100000.00', '2025-03-31')->create();
    Gasto::factory()->create(['cuenta_id' => $cuenta->id, 'fecha' => '2025-04-10', 'importe_con_iva' => '1500.00']);

    Livewire::actingAs(Usuario::factory()->admin()->create())
        ->test(EstadoCuenta::class, ['cuenta' => $cuenta])
        ->set('desde', '2025-05-01')
        // saldo_anterior = 100,000 − 1,500 = 98,500
        ->assertSee(Formato::moneda('98500.00'));
});

it('RN-14: movimiento del mismo día del corte NO entra en saldo anterior', function () {
    // RN-14: solo movimientos *posteriores* a fecha_saldo_inicial cuentan
    $cuenta = Cuenta::factory()->conSaldoInicial('100000.00', '2025-03-31')->create();
    // Gasto del mismo día del corte: NO debe restar del saldo anterior
    Gasto::factory()->create(['cuenta_id' => $cuenta->id, 'fecha' => '2025-03-31', 'importe_con_iva' => '700.00']);

    Livewire::actingAs(Usuario::factory()->admin()->create())
        ->test(EstadoCuenta::class, ['cuenta' => $cuenta])
        ->set('desde', '2025-04-01')
        // saldo_anterior = 100,000 (el gasto del 31/03 no cuenta)
        ->assertSee(Formato::moneda('100000.00'));
});

// ── Saldo acumulado ───────────────────────────────────────────────────────────

it('RF-53: el saldo acumulado crece con cada entrada y baja con cada salida', function () {
    // cuenta sin saldo inicial, cobro 20,000 y gasto 3,000
    $cuenta = Cuenta::factory()->create(['saldo_inicial' => '0.00']);
    Cobro::factory()->conImporte('20000.00', '0.00')->create(['cuenta_id' => $cuenta->id, 'fecha' => '2026-04-01']);
    Gasto::factory()->create(['cuenta_id' => $cuenta->id, 'fecha' => '2026-04-02', 'importe_con_iva' => '3000.00']);

    $componente = Livewire::actingAs(Usuario::factory()->admin()->create())
        ->test(EstadoCuenta::class, ['cuenta' => $cuenta]);

    // Debe verse 20,000.00 (tras cobro) y 17,000.00 (tras gasto)
    $componente->assertSee(Formato::moneda('20000.00'))
               ->assertSee(Formato::moneda('17000.00'));
});

it('RN-14: saldo negativo se muestra en rojo', function () {
    $cuenta = Cuenta::factory()->create(['saldo_inicial' => '0.00']);
    Gasto::factory()->create(['cuenta_id' => $cuenta->id, 'fecha' => '2026-01-05', 'importe_con_iva' => '100.00']);

    Livewire::actingAs(Usuario::factory()->admin()->create())
        ->test(EstadoCuenta::class, ['cuenta' => $cuenta])
        ->assertSeeHtml('text-red-700');
});

// ── Filtros de fecha ──────────────────────────────────────────────────────────

it('RF-53: el filtro desde y hasta muestra solo los movimientos del periodo', function () {
    $cuenta = Cuenta::factory()->create();
    Gasto::factory()->create(['cuenta_id' => $cuenta->id, 'concepto' => 'Antes', 'fecha' => '2026-01-01', 'importe_con_iva' => '100.00']);
    Gasto::factory()->create(['cuenta_id' => $cuenta->id, 'concepto' => 'Dentro', 'fecha' => '2026-02-15', 'importe_con_iva' => '200.00']);
    Gasto::factory()->create(['cuenta_id' => $cuenta->id, 'concepto' => 'Después', 'fecha' => '2026-03-01', 'importe_con_iva' => '300.00']);

    Livewire::actingAs(Usuario::factory()->admin()->create())
        ->test(EstadoCuenta::class, ['cuenta' => $cuenta])
        ->set('desde', '2026-02-01')
        ->set('hasta', '2026-02-28')
        ->assertSee('Dentro')
        ->assertDontSee('Antes')
        ->assertDontSee('Después');
});
