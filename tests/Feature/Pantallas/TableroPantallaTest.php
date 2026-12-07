<?php

use App\Enums\EstatusRevision;
use App\Enums\RolUsuario;
use App\Livewire\Tablero\Tablero;
use App\Models\Cuenta;
use App\Models\Gasto;
use App\Models\Usuario;
use App\Support\Formato;
use Livewire\Livewire;

// ── acceso ─────────────────────────────────────────────────────────────────

it('RF-10: un invitado que pide /tablero va al inicio de sesión', function () {
    $this->get('/tablero')->assertRedirect(route('login'));
});

it('RF-60: los tres roles acceden al tablero con 200', function () {
    foreach ([RolUsuario::Admin, RolUsuario::Captura, RolUsuario::Consulta] as $rol) {
        $this->actingAs(Usuario::factory()->create(['rol' => $rol]))
            ->get('/tablero')
            ->assertOk();
    }
});

// ── versión completa vs operativa ──────────────────────────────────────────

it('RF-60: admin y consulta ven la versión completa', function (RolUsuario $rol) {
    Livewire::actingAs(Usuario::factory()->create(['rol' => $rol]))->test(Tablero::class)
        ->assertSee('Contratado')
        ->assertSee('Gastos acumulados')
        ->assertSee('Utilidad de caja')
        ->assertSee('Dónde está el dinero')
        ->assertSee('Reparto de utilidad');
})->with([RolUsuario::Admin, RolUsuario::Consulta]);

it('RF-60: captura ve solo la versión operativa', function () {
    Livewire::actingAs(Usuario::factory()->create(['rol' => RolUsuario::Captura]))->test(Tablero::class)
        ->assertSee('Facturado')
        ->assertSee('Cobrado')
        ->assertSee('Gastos del periodo')
        ->assertDontSee('Contratado')
        ->assertDontSee('Gastos acumulados')
        ->assertDontSee('Utilidad de caja')
        ->assertDontSee('Dónde está el dinero')
        ->assertDontSee('Reparto de utilidad');
});

// ── periodo ────────────────────────────────────────────────────────────────

it('RF-60: captura empieza en mes_actual y no ve la opción «Todo el tiempo»', function () {
    Livewire::actingAs(Usuario::factory()->create(['rol' => RolUsuario::Captura]))->test(Tablero::class)
        ->assertSet('periodo', 'mes_actual')
        ->assertDontSeeHtml('value="">Todo el tiempo');
});

it('RF-60: admin empieza en «todo el tiempo» y ve todas las opciones de periodo', function () {
    Livewire::actingAs(Usuario::factory()->admin()->create())->test(Tablero::class)
        ->assertSet('periodo', '')
        ->assertSeeHtml('Todo el tiempo')
        ->assertSeeHtml('Mes pasado');
});

it('RF-60: cambiar el periodo actualiza la tarjeta de gastos del periodo', function () {
    $user = Usuario::factory()->admin()->create();

    Gasto::factory()->create([
        'fecha'           => now()->startOfMonth()->toDateString(),
        'importe_con_iva' => '2500.00',
    ]);

    $componente = Livewire::actingAs($user)->test(Tablero::class)
        ->set('periodo', 'mes_actual');

    expect((float) $componente->get('gastosPeriodo'))->toBeGreaterThanOrEqual(2500.0);
});

// ── alertas ────────────────────────────────────────────────────────────────

it('RF-60: sin datos todas las alertas son cero', function () {
    $alertas = Livewire::actingAs(Usuario::factory()->admin()->create())->test(Tablero::class)
        ->get('alertas');

    expect($alertas['facturas_vencidas'])->toBe(0);
    expect($alertas['complementos_pendientes'])->toBe(0);
    expect($alertas['gastos_sin_proyecto'])->toBe(0);
    expect($alertas['gastos_sin_comprobante'])->toBe(0);
    expect($alertas['cuentas_negativas'])->toBe(0);
    expect($alertas['prestamos_con_saldo'])->toBe(0);
});

it('RF-60: gastos_sin_proyecto cuenta los gastos sin proyecto_id', function () {
    Gasto::factory()->count(3)->create(['proyecto_id' => null]);

    $alertas = Livewire::actingAs(Usuario::factory()->admin()->create())->test(Tablero::class)
        ->get('alertas');

    expect($alertas['gastos_sin_proyecto'])->toBe(3);
});

it('RF-60: gastos_sin_comprobante cuenta los gastos con falta_comprobante', function () {
    Gasto::factory()->count(2)->conEstatus(EstatusRevision::FaltaComprobante)->create();

    $alertas = Livewire::actingAs(Usuario::factory()->admin()->create())->test(Tablero::class)
        ->get('alertas');

    expect($alertas['gastos_sin_comprobante'])->toBe(2);
});

it('RF-60: captura no recibe alertas de cuentas_negativas ni prestamos_con_saldo', function () {
    $alertas = Livewire::actingAs(Usuario::factory()->create(['rol' => RolUsuario::Captura]))->test(Tablero::class)
        ->get('alertas');

    expect($alertas)->not->toHaveKey('cuentas_negativas');
    expect($alertas)->not->toHaveKey('prestamos_con_saldo');
});

it('RN-14: una cuenta con saldo negativo aparece en la alerta cuentas_negativas', function () {
    Cuenta::factory()->conSaldoInicial('-5000.00', '2026-01-01')->create();

    $alertas = Livewire::actingAs(Usuario::factory()->admin()->create())->test(Tablero::class)
        ->get('alertas');

    expect($alertas['cuentas_negativas'])->toBeGreaterThanOrEqual(1);
});

// ── tarjetas y vista ───────────────────────────────────────────────────────

it('RF-60: las tarjetas se renderizan sin errores con base vacía', function () {
    Livewire::actingAs(Usuario::factory()->admin()->create())->test(Tablero::class)
        ->assertSee(Formato::moneda('0'))
        ->assertSee('Facturado')
        ->assertSee('Por cobrar')
        ->assertSee('Vencido')
        ->assertSee('Gastos del periodo');
});
