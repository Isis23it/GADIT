<?php

use App\Enums\EstatusProyecto;
use App\Enums\GrupoCategoria;
use App\Enums\TipoCuenta;
use App\Models\Bitacora;
use App\Models\Categoria;
use App\Models\Cliente;
use App\Models\Cuenta;
use App\Models\Gasto;
use App\Models\Persona;
use App\Models\Proyecto;

it('TDD §8: cada modelo del catálogo declara su tabla', function () {
    expect((new Cliente)->getTable())->toBe('clientes')
        ->and((new Proyecto)->getTable())->toBe('proyectos')
        ->and((new Persona)->getTable())->toBe('personas')
        ->and((new Categoria)->getTable())->toBe('categorias')
        ->and((new Cuenta)->getTable())->toBe('cuentas');
});

it('TDD §8: Cliente tiene proyectos y Proyecto tiene su cliente', function () {
    $cliente = Cliente::factory()->create();
    $proyecto = Proyecto::factory()->for($cliente)->create();

    expect($cliente->proyectos)->toHaveCount(1)
        ->and($cliente->proyectos->first()->is($proyecto))->toBeTrue()
        ->and($proyecto->cliente->is($cliente))->toBeTrue();
});

it('TDD §8: Cuenta tiene a la persona que la custodia', function () {
    $persona = Persona::factory()->create();
    $cuenta = Cuenta::factory()->create(['persona_id' => $persona->id]);

    expect($cuenta->persona->is($persona))->toBeTrue()
        ->and(Cuenta::factory()->create()->persona)->toBeNull();
});

it('TDD §8: Gasto resuelve su categoría y su cuenta', function () {
    $gasto = Gasto::factory()->create();

    expect($gasto->categoria)->toBeInstanceOf(Categoria::class)
        ->and($gasto->cuenta)->toBeInstanceOf(Cuenta::class);
});

it('TDD §8: los valores cerrados se leen como enums', function () {
    expect(Proyecto::factory()->create()->fresh()->estatus)->toBe(EstatusProyecto::EnProceso)
        ->and(Cuenta::factory()->banco()->create()->fresh()->tipo)->toBe(TipoCuenta::Banco)
        ->and(Categoria::factory()->delGrupo(GrupoCategoria::Nomina)->create()->fresh()->grupo)->toBe(GrupoCategoria::Nomina);
});

it('TDD §8: los booleanos y las fechas se castean', function () {
    $persona = Persona::factory()->socio()->create()->fresh();
    $proyecto = Proyecto::factory()->create(['fecha_inicio' => '2026-02-03'])->fresh();

    expect($persona->es_socio)->toBeTrue()
        ->and($persona->activo)->toBeTrue()
        ->and(Persona::factory()->inactiva()->create()->fresh()->activo)->toBeFalse()
        ->and(Categoria::factory()->inactiva()->create()->fresh()->activa)->toBeFalse()
        ->and($proyecto->fecha_inicio->toDateString())->toBe('2026-02-03');
});

it('DEC-03: el saldo inicial se lee como texto con dos decimales, nunca como float', function () {
    $cuenta = Cuenta::factory()->conSaldoInicial('100000.5', '2025-03-31')->create()->fresh();

    expect($cuenta->saldo_inicial)->toBeString()->toBe('100000.50')
        ->and($cuenta->fecha_saldo_inicial->toDateString())->toBe('2025-03-31')
        ->and(Cuenta::factory()->create()->fresh()->saldo_inicial)->toBe('0.00')
        ->and((new Cuenta(['saldo_inicial' => '100000.5']))->saldo_inicial)->toBe('100000.50');
});

it('TDD §18: las fábricas ofrecen estados con nombre', function () {
    expect(Cuenta::factory()->caja()->create()->tipo)->toBe(TipoCuenta::Caja)
        ->and(Cuenta::factory()->intermediario()->create()->tipo)->toBe(TipoCuenta::Intermediario)
        ->and(Proyecto::factory()->terminado()->create()->estatus)->toBe(EstatusProyecto::Terminado)
        ->and(Proyecto::factory()->suspendido()->create()->estatus)->toBe(EstatusProyecto::Suspendido)
        ->and(Cliente::factory()->inactivo()->create()->activo)->toBeFalse();
});

it('RN-21: crear un modelo del catálogo deja su fila en la bitácora', function () {
    foreach ([Cliente::class, Proyecto::class, Persona::class, Categoria::class, Cuenta::class] as $clase) {
        $modelo = $clase::factory()->create();

        expect(
            Bitacora::where('tabla', $modelo->getTable())
                ->where('registro_id', $modelo->id)
                ->where('accion', 'crear')
                ->exists()
        )->toBeTrue("$clase no registró en la bitácora");
    }
});

it('RN-21: cambiar el saldo inicial de una cuenta queda en la bitácora', function () {
    $cuenta = Cuenta::factory()->conSaldoInicial('100.00', '2025-03-31')->create();

    $cuenta->update(['saldo_inicial' => '500.00']);

    $fila = Bitacora::where('tabla', 'cuentas')
        ->where('registro_id', $cuenta->id)
        ->where('accion', 'editar')
        ->firstOrFail();

    expect($fila->despues['saldo_inicial'])->toBe('500.00');
});
